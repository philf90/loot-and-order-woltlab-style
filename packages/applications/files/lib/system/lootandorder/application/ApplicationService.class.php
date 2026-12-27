<?php

namespace wcf\system\lootandorder\application;

use wcf\data\lootandorder\application\Application;
use wcf\data\lootandorder\application\ApplicationEditor;
use wcf\data\lootandorder\application\log\ApplicationLogEntry;
use wcf\system\database\util\PreparedStatementConditionBuilder;
use wcf\system\flood\FloodControl;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\WCF;

/**
 * Schreibende Vorgänge des Bewerbungsmoduls an einer Stelle: anlegen, Link neu ausstellen, Nachrichten, Statuswechsel,
 * Konten zusammenführen (docs/application-concept.md §6.1–6.3). Ab 0.7.0 in eigenen Klassen: Benachrichtigungen
 * (ApplicationNotifications) und Löschen samt Wartezeit (ApplicationDeletion).
 *
 * @license MIT
 */
final class ApplicationService
{
    public const COMMENT_OBJECT_TYPE = 'de.pf90.lootandorder.application.comment';

    public const FLOOD_CONTROL_APPLICATION = 'de.pf90.lootandorder.application';

    /**
     * Höchstzahl neuer Bewerbungen in 24 Stunden je Internetanschluss (Gäste) bzw. Benutzerkonto.
     */
    public const FLOOD_LIMIT = 3;

    /**
     * Höchstzahl der Antworten je Stunde je Internetanschluss (Gäste) bzw. Benutzerkonto.
     */
    public const FLOOD_LIMIT_REPLY = 5;

    public const FLOOD_CONTROL_REPLY = 'de.pf90.lootandorder.application.reply';

    /**
     * Charakterauswahl nach der Battle.net-Anmeldung: accountHash, characters, time.
     */
    public const SESSION_SELECTION = 'de.pf90.lootandorder.applications.selection';

    /**
     * Gerade (neu) ausgestellter Link: applicationID und token. Die Statusseite zeigt ihn einmal an und entfernt ihn
     * dabei aus der Sitzung (ab 0.4.0; bis 0.3.1 stand der Schlüssel in der Adresse).
     */
    public const SESSION_ISSUED = 'de.pf90.lootandorder.applications.issued';

    /**
     * Übernahme nach der Registrierung (E13): applicationID und accessTokenHash der Bewerbung, deren Statusseite die
     * Registrierung angestoßen hat. Bleibt beim Benutzerwechsel der Registrierung erhalten (Ereignis
     * PreserveVariablesCollecting im Bootstrap); ausgewertet von LootAndOrderApplicationRegisterListener.
     */
    public const SESSION_CLAIM = 'de.pf90.lootandorder.applications.claim';

    /**
     * Zeitpunkt, ab dem der aktuelle Besucher wieder eine Bewerbung absenden kann, auf die volle Minute aufgerundet;
     * 0, wenn er es sofort kann (ab 0.8.1).
     */
    public static function getNextApplicationTime(): int
    {
        return self::getNextTime(self::FLOOD_CONTROL_APPLICATION, self::FLOOD_LIMIT, 86400);
    }

    /**
     * Wie getNextApplicationTime() für Antworten auf der Statusseite (ab 0.8.3).
     */
    public static function getNextReplyTime(): int
    {
        return self::getNextTime(self::FLOOD_CONTROL_REPLY, self::FLOOD_LIMIT_REPLY, 3600);
    }

    private static function getNextTime(string $objectType, int $limit, int $seconds): int
    {
        $time = \TIME_NOW;
        while (true) {
            $requests = FloodControl::getInstance()->countContent(
                $objectType,
                new \DateInterval("PT{$seconds}S"),
                $time
            );
            if ($requests['count'] < $limit) {
                break;
            }

            // dann zählt der älteste Eintrag des Zeitraums nicht mehr mit
            $time = (int)$requests['earliestTime'] + $seconds;
        }

        return $time === \TIME_NOW ? 0 : (int)\ceil($time / 60) * 60;
    }

    public static function hashAccount(#[\SensitiveParameter] string $accountID): string
    {
        return ApplicationRules::hashAccount(BlizzardApiClient::getRegion(), $accountID, \SIGNATURE_SECRET);
    }

    public static function findByToken(#[\SensitiveParameter] string $token): ?Application
    {
        if (!ApplicationRules::isTokenFormat($token)) {
            return null;
        }

        return self::findBy('accessTokenHash', ApplicationRules::hashToken($token));
    }

    public static function findByAccountHash(string $accountHash): ?Application
    {
        return self::findBy('accountHash', $accountHash);
    }

    public static function findByUser(int $userID): ?Application
    {
        $sql = "SELECT      *
                FROM        wcf1_lootandorder_application
                WHERE       userID = ?
                ORDER BY    time DESC";
        $statement = WCF::getDB()->prepare($sql, 1);
        $statement->execute([$userID]);
        $application = $statement->fetchObject(Application::class);

        return $application ?: null;
    }

    /**
     * Legt die Bewerbung an; liefert den Klartext-Link-Schlüssel (nur jetzt bekannt, gespeichert ist der Hash).
     *
     * @param array{blizzardCharacterID: int, slug: string, name: string, level: int, classID: int, raceID: int} $character
     * @param array{roles: list<string>, playDays: list<string>, onlineTime: string, experience: string, motivation: string} $fields
     * @return array{0: Application, 1: string}
     */
    public static function create(string $accountHash, array $character, array $fields): array
    {
        $token = ApplicationRules::generateToken();
        $application = ApplicationEditor::create([
            'status' => ApplicationRules::STATUS_NEW,
            'accessTokenHash' => ApplicationRules::hashToken($token),
            'accountHash' => $accountHash,
            'userID' => WCF::getUser()->userID ?: null,
            'region' => BlizzardApiClient::getRegion(),
            'blizzardCharacterID' => $character['blizzardCharacterID'],
            'characterSlug' => $character['slug'],
            'characterName' => $character['name'],
            'characterSurname' => $character['surname'] ?? '',
            'level' => $character['level'],
            'classID' => $character['classID'],
            'raceID' => $character['raceID'],
            'characterUpdated' => \TIME_NOW,
            'roles' => ApplicationRules::joinKeys($fields['roles'], ApplicationRules::ROLES),
            'playDays' => ApplicationRules::joinKeys($fields['playDays'], ApplicationRules::DAYS),
            'onlineTime' => $fields['onlineTime'],
            'experience' => $fields['experience'],
            'motivation' => $fields['motivation'],
            'time' => \TIME_NOW,
            'lastActivity' => \TIME_NOW,
        ]);
        self::log($application, ApplicationLogEntry::ACTION_CREATED, true);
        ApplicationNotifications::notify('application', $application);

        return [$application, $token];
    }

    /**
     * Neuer Link nach erneuter Battle.net-Anmeldung (E11); der alte wird damit ungültig.
     */
    public static function renewToken(Application $application): string
    {
        $token = ApplicationRules::generateToken();
        (new ApplicationEditor($application))->update([
            'accessTokenHash' => ApplicationRules::hashToken($token),
            'lastActivity' => \TIME_NOW,
        ]);
        self::log($application, ApplicationLogEntry::ACTION_LINK_RENEWED, true);

        return $token;
    }

    /**
     * Übernahme ins Benutzerkonto (E13–E16): ordnet das Konto zu, macht den Statuslink ungültig (neuer Hash eines nie
     * ausgegebenen Schlüssels, E14), löscht die Kopie der Charakterdaten und die Armory (E16; Name, Freitext,
     * Nachrichten, Kommentare und Verlauf bleiben), protokolliert und benachrichtigt die Gilde (E15). Keine Gruppe wird
     * zugewiesen (E15). Atomar: false, wenn die Bewerbung nicht (mehr) übernommen werden kann (z. B. zweiter Tab).
     * `$registered`: über die Registrierung übernommen (Text der Benachrichtigung), sonst einem bestehenden Konto
     * zugeordnet.
     */
    public static function claim(Application $application, int $userID, bool $registered = false): bool
    {
        if ($userID <= 0) {
            return false;
        }

        $sql = "UPDATE  wcf1_lootandorder_application
                SET     userID = ?,
                        claimTime = ?,
                        accessTokenHash = ?,
                        blizzardCharacterID = NULL,
                        characterSlug = '',
                        level = 0,
                        classID = 0,
                        raceID = 0,
                        characterExpired = 1,
                        lastActivity = ?
                WHERE   applicationID = ?
                    AND status = ?
                    AND userID IS NULL
                    AND claimTime = 0";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([
            $userID,
            \TIME_NOW,
            ApplicationRules::hashToken(ApplicationRules::generateToken()),
            \TIME_NOW,
            $application->applicationID,
            ApplicationRules::STATUS_ACCEPTED,
        ]);
        if ($statement->getAffectedRows() !== 1) {
            return false;
        }

        ApplicationArmory::delete([$application->applicationID]);
        $application = new Application($application->applicationID);
        self::log($application, ApplicationLogEntry::ACTION_CLAIMED, false);
        ApplicationNotifications::notify('claimed', $application, ['registered' => $registered]);

        return true;
    }

    public static function addMessage(Application $application, string $message, bool $fromApplicant): void
    {
        $sql = "INSERT INTO wcf1_lootandorder_application_message
                            (applicationID, fromApplicant, userID, username, message, time)
                VALUES      (?, ?, ?, ?, ?, ?)";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([
            $application->applicationID,
            $fromApplicant ? 1 : 0,
            WCF::getUser()->userID ?: null,
            $fromApplicant ? '' : WCF::getUser()->username,
            $message,
            \TIME_NOW,
        ]);
        (new ApplicationEditor($application))->update(['lastActivity' => \TIME_NOW]);
        self::log(
            $application,
            $fromApplicant ? ApplicationLogEntry::ACTION_REPLY : ApplicationLogEntry::ACTION_MESSAGE,
            $fromApplicant
        );
        if ($fromApplicant) {
            ApplicationNotifications::notify('reply', $application);
        }
    }

    /**
     * Stellt nach Absenden oder erneuter Battle.net-Anmeldung den Zugriff her, ohne den Link in eine Adresse zu schreiben.
     */
    public static function issueAccess(int $applicationID, #[\SensitiveParameter] string $token): void
    {
        // neu laden: gemerkt wird der Hash des neuen Links
        ApplicationAccess::grant(new Application($applicationID));
        WCF::getSession()->register(self::SESSION_ISSUED, ['applicationID' => $applicationID, 'token' => $token]);
    }

    /**
     * Interner Kommentar oder Antwort darauf (K11, ab 0.4.0): zählt als Aktivität (Löschfrist offener Bewerbungen) und
     * benachrichtigt die Gilde außer der Person, die ihn schreibt.
     */
    public static function commentAdded(Application $application): void
    {
        (new ApplicationEditor($application))->update(['lastActivity' => \TIME_NOW]);
        ApplicationNotifications::notify('comment', $application, authorID: WCF::getUser()->userID ?: null);
    }

    /**
     * Wechselt den Status nur, wenn er noch dem in `$application` entspricht (K9, ab 0.4.0). false, wenn ihn inzwischen
     * jemand geändert hat; dann ändert sich nichts.
     */
    public static function changeStatus(Application $application, string $status): bool
    {
        if (!ApplicationRules::canChangeStatus($application->status, $status)) {
            throw new \InvalidArgumentException("invalid status change to '{$status}'");
        }

        $sql = "UPDATE  wcf1_lootandorder_application
                SET     status = ?,
                        decisionTime = ?,
                        lastActivity = ?
                WHERE   applicationID = ?
                    AND status = ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([
            $status,
            $status === ApplicationRules::STATUS_REVIEW ? 0 : \TIME_NOW,
            \TIME_NOW,
            $application->applicationID,
            $application->status,
        ]);
        if ($statement->getAffectedRows() !== 1) {
            return false;
        }
        self::log($application, $status, false);

        return true;
    }

    /**
     * Letzter Statuswechsel im Verlauf (für den Hinweis bei gleichzeitigen Entscheidungen).
     */
    public static function getLastStatusChange(int $applicationID): ?ApplicationLogEntry
    {
        $conditions = new PreparedStatementConditionBuilder();
        $conditions->add('applicationID = ?', [$applicationID]);
        $conditions->add('action IN (?)', [[
            ApplicationLogEntry::ACTION_REVIEW,
            ApplicationLogEntry::ACTION_ACCEPTED,
            ApplicationLogEntry::ACTION_REJECTED,
        ]]);
        $sql = "SELECT      *
                FROM        wcf1_lootandorder_application_log
                {$conditions}
                ORDER BY    logID DESC";
        $statement = WCF::getDB()->prepare($sql, 1);
        $statement->execute($conditions->getParameters());

        return $statement->fetchObject(ApplicationLogEntry::class) ?: null;
    }

    /**
     * Statusverlauf; Vorgänge des Bewerbers ohne Benutzername (auch wenn er angemeldet ist, steht dort „Bewerber“).
     */
    public static function log(Application $application, string $action, bool $byApplicant, int $time = 0): void
    {
        $sql = "INSERT INTO wcf1_lootandorder_application_log
                            (applicationID, action, userID, username, time)
                VALUES      (?, ?, ?, ?, ?)";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([
            $application->applicationID,
            $action,
            $byApplicant ? null : (WCF::getUser()->userID ?: null),
            $byApplicant ? '' : WCF::getUser()->username,
            $time ?: \TIME_NOW,
        ]);
    }

    /**
     * Konten zusammenführen (Q1, ab 0.5.0): Bewerbungen, Nachrichten, Protokoll und Löschvermerke gehen auf das
     * Zielkonto über. Zwei Bewerbungen bleiben beide erhalten; findByUser() zeigt die neuere. Ein leerer Name
     * kennzeichnet Einträge des Bewerbers und bleibt leer.
     *
     * @param list<int> $userIDs alte Konten, ohne das Zielkonto
     */
    public static function mergeUsers(array $userIDs, int $destinationUserID, string $destinationUsername): void
    {
        if ($userIDs === []) {
            return;
        }
        $conditions = new PreparedStatementConditionBuilder();
        $conditions->add('userID IN (?)', [$userIDs]);
        WCF::getDB()->beginTransaction();
        try {
            $sql = "UPDATE  wcf1_lootandorder_application
                    SET     userID = ?
                    {$conditions}";
            WCF::getDB()->prepare($sql)->execute([$destinationUserID, ...$conditions->getParameters()]);
            foreach (['message', 'log', 'deletion'] as $table) {
                $sql = "UPDATE  wcf1_lootandorder_application_{$table}
                        SET     userID = ?,
                                username = IF(username = '', '', ?)
                        {$conditions}";
                WCF::getDB()->prepare($sql)->execute([
                    $destinationUserID,
                    $destinationUsername,
                    ...$conditions->getParameters(),
                ]);
            }
            WCF::getDB()->commitTransaction();
        } catch (\Throwable $e) {
            WCF::getDB()->rollBackTransaction();

            throw $e;
        }
    }

    private static function findBy(string $column, string $value): ?Application
    {
        $sql = "SELECT  *
                FROM    wcf1_lootandorder_application
                WHERE   {$column} = ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$value]);
        $application = $statement->fetchObject(Application::class);

        return $application ?: null;
    }
}
