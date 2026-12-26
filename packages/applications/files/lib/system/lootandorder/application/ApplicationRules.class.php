<?php

namespace wcf\system\lootandorder\application;

/**
 * Regeln des Bewerbungsmoduls ohne Abhängigkeit zum Core, damit tests/applications/application-rules-test.php sie
 * direkt prüfen kann (docs/application-concept.md §6, Entscheidungen E5, E10, E11).
 *
 * - Zugangslink: 160 Bit Zufall (Konzept: mindestens 128), gespeichert nur als SHA-256 (§6.2).
 * - Battle.net-Konto-ID: nur als HMAC-SHA-256 mit dem geheimen Schlüssel der Installation (E11).
 * - Löschfristen (E5, E16): abgelehnt 30 Tage nach der Entscheidung; angenommen 30 Tage nach der Entscheidung, wenn
 *   sie nicht ins Benutzerkonto übernommen wurde; übernommen 30 Tage nach der Übernahme (statt nach der Entscheidung);
 *   ohne Entscheidung 90 Tage nach der letzten Aktivität. Zurückgezogene Bewerbungen löscht die Rückzugsaktion sofort;
 *   sie kommen hier nicht vor.
 * - Übernahme (E13, E14): nur angenommene Bewerbungen ohne Benutzerkonto, nur einmal.
 * - 30-Tage-Regel (E10): Charakterdaten offener Bewerbungen alle 7 Tage auffrischen, nach einem Fehlschlag frühestens
 *   nach einem Tag erneut; nach 30 Tagen ohne erfolgreiche Auffrischung entfernen (Name und Freitext bleiben).
 *   Gleiches gilt für die Armory (E17, ab 0.2.0); nach der Übernahme wird nicht mehr aufgefrischt.
 *
 * @license MIT
 */
final class ApplicationRules
{
    public const STATUS_NEW = 'new';

    public const STATUS_REVIEW = 'review';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_REJECTED = 'rejected';

    public const STATUSES = [self::STATUS_NEW, self::STATUS_REVIEW, self::STATUS_ACCEPTED, self::STATUS_REJECTED];

    /**
     * Gleiche Werte und Reihenfolge wie GameData::ROLES des Roster-Pakets (ab Roster 0.9.0, geprüft in
     * scripts/build-applications.sh): Symbole und Template __lootAndOrderRoleIcon kommen von dort (ab 0.2.3; bis
     * 0.2.2 Font-Awesome-Symbole des Core).
     */
    public const ROLES = ['tank', 'healer', 'damage'];

    /**
     * Ab dieser Stufe legt das offizielle WoW-Armory laut Inhaber (2026-12-11) ein Profil an, das dann vermutlich über
     * die API abrufbar ist; nicht selbst geprüft. Darunter zeigt das Formular einen Hinweis, der Charakter bleibt
     * wählbar (ab 0.2.3).
     */
    public const ARMORY_MIN_LEVEL = 10;

    public const DAYS = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];

    public const DAY = 86400;

    public const DELETE_REJECTED_AFTER = 30 * self::DAY;

    public const DELETE_ACCEPTED_AFTER = 30 * self::DAY;

    public const DELETE_INACTIVE_AFTER = 90 * self::DAY;

    public const DELETE_CLAIMED_AFTER = 30 * self::DAY;

    /**
     * Wartezeit nach einer Ablehnung bis zur nächsten Bewerbung (F4, ab 0.4.0); auch, wenn die abgelehnte Bewerbung
     * vorher zurückgezogen oder gelöscht wurde.
     */
    public const REAPPLY_AFTER = 30 * self::DAY;

    /**
     * Aufbewahrung der Einträge über Löschungen durch die Gilde (K11, ab 0.4.0).
     */
    public const KEEP_DELETIONS = 90 * self::DAY;

    /**
     * So lange nach dem Absenden meldet die Seite „Armory wird abgerufen“; danach hat der stündliche Cronjob es versucht.
     */
    public const ARMORY_PENDING_TIME = 3600;

    public const REFRESH_AGE = 7 * self::DAY;

    public const RETRY_AFTER = self::DAY;

    public const EXPIRE_AGE = 30 * self::DAY;

    public const TOKEN_BYTES = 20;

    /**
     * Gültigkeit der Charakterauswahl nach der Battle.net-Anmeldung (Sitzung).
     */
    public const SELECTION_LIFETIME = 3600;

    public const MAX_TEXT_LENGTH = 5000;

    public const MAX_ONLINE_TIME_LENGTH = 100;

    public static function generateToken(): string
    {
        return \bin2hex(\random_bytes(self::TOKEN_BYTES));
    }

    public static function isTokenFormat(#[\SensitiveParameter] string $token): bool
    {
        return \strlen($token) === 2 * self::TOKEN_BYTES && \ctype_xdigit($token) && \strtolower($token) === $token;
    }

    public static function hashToken(#[\SensitiveParameter] string $token): string
    {
        return \hash('sha256', $token);
    }

    public static function hashAccount(
        string $region,
        #[\SensitiveParameter] string $accountID,
        #[\SensitiveParameter] string $secret
    ): string {
        if ($secret === '') {
            throw new \InvalidArgumentException('empty secret');
        }

        return \hash_hmac('sha256', 'lootandorder.application.account|' . $region . '|' . $accountID, $secret);
    }

    public static function fullName(string $name, string $surname): string
    {
        $surname = \trim($surname);

        return $surname === '' ? $name : $name . ' ' . $surname;
    }

    public static function isOpen(string $status): bool
    {
        return $status === self::STATUS_NEW || $status === self::STATUS_REVIEW;
    }

    /**
     * Statuswechsel durch die Gilde: in Prüfung, annehmen, ablehnen; jeweils nur in einen anderen Status.
     */
    public static function canChangeStatus(string $from, string $to): bool
    {
        return \in_array($from, self::STATUSES, true)
            && \in_array($to, [self::STATUS_REVIEW, self::STATUS_ACCEPTED, self::STATUS_REJECTED], true)
            && $from !== $to;
    }

    /**
     * Charaktere der Fraktion der Gilde (Feld `faction` aus CharacterData, z. B. HORDE); ohne bekannte Fraktion keiner.
     *
     * @param list<array> $characters
     * @return list<array>
     */
    public static function filterByFaction(array $characters, string $faction): array
    {
        if ($faction === '') {
            return [];
        }

        return \array_values(\array_filter(
            $characters,
            static fn (array $character): bool => ($character['faction'] ?? '') === $faction
        ));
    }

    /**
     * @param array{status: string, lastActivity: int, decisionTime: int, claimTime?: int} $application
     */
    public static function isDue(array $application, int $now): bool
    {
        if (($application['claimTime'] ?? 0) > 0) {
            return $application['claimTime'] < $now - self::DELETE_CLAIMED_AFTER;
        }

        return match ($application['status']) {
            self::STATUS_REJECTED => $application['decisionTime'] < $now - self::DELETE_REJECTED_AFTER,
            self::STATUS_ACCEPTED => $application['decisionTime'] < $now - self::DELETE_ACCEPTED_AFTER,
            default => $application['lastActivity'] < $now - self::DELETE_INACTIVE_AFTER,
        };
    }

    /**
     * Trennt Charaktere, die laut Roster schon in der Gilde sind, von der Auswahl (ab 0.4.1).
     *
     * @param list<array> $characters
     * @param list<int> $guildCharacterIDs Blizzard-Charakter-IDs
     * @return array{0: list<array>, 1: list<string>} wählbare Charaktere und die Namen der übrigen
     */
    public static function splitGuildMembers(array $characters, array $guildCharacterIDs): array
    {
        $available = $members = [];
        foreach ($characters as $character) {
            if (\in_array((int)$character['blizzardCharacterID'], $guildCharacterIDs, true)) {
                $members[] = self::fullName($character['name'], $character['surname'] ?? '');
            } else {
                $available[] = $character;
            }
        }

        return [$available, $members];
    }

    /**
     * Zeitpunkt, ab dem nach einer Ablehnung eine neue Bewerbung möglich ist; 0, wenn schon möglich (F4).
     */
    public static function reapplyTime(int $rejectedTime, int $now): int
    {
        $time = $rejectedTime + self::REAPPLY_AFTER;

        return $rejectedTime > 0 && $time > $now ? $time : 0;
    }

    /**
     * Darf die Bewerbung in ein Benutzerkonto übernommen werden (E13, E14)? Nur angenommen, ohne Konto, nicht schon
     * übernommen.
     */
    public static function canClaim(string $status, ?int $userID, int $claimTime): bool
    {
        return $status === self::STATUS_ACCEPTED && !$userID && $claimTime === 0;
    }

    /**
     * @param array{status: string, characterExpired: int|bool, characterSlug: string, characterUpdated: int,
     *        characterAttempt: int} $application
     */
    public static function needsRefresh(array $application, int $now): bool
    {
        return self::isOpen($application['status'])
            && !$application['characterExpired']
            && $application['characterSlug'] !== ''
            && $application['characterUpdated'] < $now - self::REFRESH_AGE
            && $application['characterAttempt'] < $now - self::RETRY_AFTER;
    }

    /**
     * 30-Tage-Regel (E10), unabhängig vom Status (ab 0.3.1, A4): Die Löschfristen beginnen erst mit der Entscheidung,
     * bis dahin können die Daten schon 30 Tage alt sein.
     *
     * @param array{characterExpired: int|bool, characterUpdated: int} $application
     */
    public static function isCharacterDataExpired(array $application, int $now): bool
    {
        return !$application['characterExpired']
            && $application['characterUpdated'] < $now - self::EXPIRE_AGE;
    }

    /**
     * Armory abrufen (E17): offen, nicht übernommen, Charakterdaten vorhanden; noch kein Stand oder der letzte
     * erfolgreiche Abruf älter als REFRESH_AGE und der letzte Versuch älter als RETRY_AFTER.
     *
     * @param array{status: string, claimTime?: int, characterExpired: int|bool, characterSlug: string} $application
     * @param ?array{lastFetch: int, lastAttempt: int} $armory
     */
    public static function needsArmoryRefresh(array $application, ?array $armory, int $now): bool
    {
        if (
            !self::isOpen($application['status'])
            || ($application['claimTime'] ?? 0) > 0
            || $application['characterExpired']
            || $application['characterSlug'] === ''
        ) {
            return false;
        }

        return $armory === null
            || ($armory['lastFetch'] < $now - self::REFRESH_AGE && $armory['lastAttempt'] < $now - self::RETRY_AFTER);
    }

    /**
     * 30-Tage-Regel für die Armory (E10, E17): 30 Tage ohne erfolgreichen Abruf; ohne jeden Erfolg 30 Tage nach dem
     * letzten Versuch.
     *
     * @param array{lastFetch: int, lastAttempt: int} $armory
     */
    public static function isArmoryExpired(array $armory, int $now): bool
    {
        return ($armory['lastFetch'] > 0 ? $armory['lastFetch'] : $armory['lastAttempt']) < $now - self::EXPIRE_AGE;
    }

    /**
     * Kommagetrennte Liste aus erlaubten Schlüsseln in fester Reihenfolge; Unbekanntes fällt weg.
     *
     * @param list<string> $values
     * @param list<string> $allowed
     */
    public static function joinKeys(array $values, array $allowed): string
    {
        return \implode(',', \array_values(\array_intersect($allowed, $values)));
    }

    /**
     * @param list<string> $allowed
     * @return list<string>
     */
    public static function splitKeys(string $value, array $allowed): array
    {
        return \array_values(\array_intersect($allowed, \explode(',', $value)));
    }
}
