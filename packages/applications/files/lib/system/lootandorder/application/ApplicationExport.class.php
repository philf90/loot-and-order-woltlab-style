<?php

namespace wcf\system\lootandorder\application;

use wcf\data\lootandorder\application\Application;
use wcf\data\lootandorder\character\Character;
use wcf\system\database\util\PreparedStatementConditionBuilder;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\WCF;

/**
 * Bewerbungen eines Benutzers für den Export persönlicher Daten (UserExportGdprAction, Q1, ab 0.5.0).
 *
 * Dazu gehören Bewerbungen des Kontos und solche, die mit dem jetzt verknüpften Battle.net-Konto ohne Benutzerkonto
 * gestellt wurden. Der Umfang entspricht der Seite des Bewerbers. Zeiten sind Unix-Zeitstempel wie im Export des Core.
 * Nicht enthalten: interne Kommentare der Gilde, Namen der Bearbeiter,
 * Prüfsummen von Link und Battle.net-Konto sowie Bilder (docs/applications-package.md, „Export persönlicher Daten“).
 *
 * @license MIT
 */
final class ApplicationExport
{
    private function __construct()
    {
    }

    /**
     * @return array{applications: list<array<string, mixed>>, reapplyTime: int}
     */
    public static function export(int $userID): array
    {
        $accountHash = self::getAccountHash($userID);
        $conditions = new PreparedStatementConditionBuilder(false, 'OR');
        $conditions->add('userID = ?', [$userID]);
        if ($accountHash !== null) {
            $conditions->add('(userID IS NULL AND accountHash = ?)', [$accountHash]);
        }
        $sql = "SELECT      *
                FROM        wcf1_lootandorder_application
                WHERE       {$conditions}
                ORDER BY    applicationID";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute($conditions->getParameters());

        return [
            'applications' => \array_map(self::exportApplication(...), $statement->fetchObjects(Application::class)),
            // Wartezeit nach einer Ablehnung, wenn die Bewerbung selbst schon gelöscht ist (F4)
            'reapplyTime' => $accountHash !== null ? ApplicationDeletion::getReapplyTime($accountHash) : 0,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function exportApplication(Application $application): array
    {
        // Namen von Klasse und Volk wie im Roster
        $character = new Character(null, [
            'characterID' => 0,
            'classID' => (int)$application->classID,
            'raceID' => (int)$application->raceID,
        ]);
        $armory = ApplicationArmory::read((int)$application->applicationID);

        $sql = "SELECT      fromApplicant, message, time
                FROM        wcf1_lootandorder_application_message
                WHERE       applicationID = ?
                ORDER BY    time, messageID";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$application->applicationID]);
        $messages = [];
        while ($row = $statement->fetchArray()) {
            $messages[] = [
                'from' => $row['fromApplicant'] ? 'applicant' : 'guild',
                'message' => $row['message'],
                'time' => (int)$row['time'],
            ];
        }

        return [
            'applicationID' => (int)$application->applicationID,
            'status' => $application->status,
            'time' => (int)$application->time,
            'lastActivity' => (int)$application->lastActivity,
            'decisionTime' => (int)$application->decisionTime,
            'claimTime' => (int)$application->claimTime,
            'region' => $application->region,
            'blizzardCharacterID' => $application->blizzardCharacterID !== null ? (int)$application->blizzardCharacterID : null,
            'characterName' => $application->characterName,
            'characterSurname' => $application->characterSurname,
            'level' => (int)$application->level,
            'class' => $character->getClassName(),
            'race' => $character->getRaceName(),
            'characterUpdated' => (int)$application->characterUpdated,
            'roles' => ApplicationRules::splitKeys($application->roles, ApplicationRules::ROLES),
            'playDays' => ApplicationRules::splitKeys($application->playDays, ApplicationRules::DAYS),
            'onlineTime' => $application->onlineTime,
            'experience' => $application->experience,
            'motivation' => $application->motivation,
            'messages' => $messages,
            'armory' => $armory['data'] ?? null,
            'armoryTime' => $armory['lastFetch'] ?? 0,
        ];
    }

    /**
     * Prüfsumme des Battle.net-Kontos, mit dem der Benutzer im Roster verknüpft ist, oder null.
     */
    private static function getAccountHash(int $userID): ?string
    {
        $sql = "SELECT  accountID
                FROM    wcf1_lootandorder_battlenet_account
                WHERE   userID = ?
                    AND region = ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$userID, BlizzardApiClient::getRegion()]);
        $accountID = $statement->fetchSingleColumn();

        return $accountID !== false ? ApplicationService::hashAccount((string)$accountID) : null;
    }
}
