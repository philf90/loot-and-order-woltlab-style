<?php

namespace wcf\system\lootandorder\raid;

use wcf\data\lootandorder\raid\Raid;
use wcf\system\database\util\PreparedStatementConditionBuilder;
use wcf\system\WCF;

/**
 * Datenzugriff auf Anmeldungen, Raidleiter und Kategorie-Zuordnung (Tabellen siehe Datenbankskript).
 *
 * @license MIT
 */
final class RaidStore
{
    /**
     * @var array<int, Raid|null> categoryID => Vorlage
     */
    private static array $raidByCategory = [];

    private function __construct()
    {
    }

    public static function getRaidByCategory(int $categoryID): ?Raid
    {
        if (!\array_key_exists($categoryID, self::$raidByCategory)) {
            $sql = "SELECT  raid.*
                    FROM    wcf1_lootandorder_raid_category raid_category
                    JOIN    wcf1_lootandorder_raid raid
                    ON      raid.raidID = raid_category.raidID
                    WHERE   raid_category.categoryID = ?";
            $statement = WCF::getDB()->prepare($sql, 1);
            $statement->execute([$categoryID]);
            $raid = $statement->fetchObject(Raid::class);
            self::$raidByCategory[$categoryID] = $raid instanceof Raid ? $raid : null;
        }

        return self::$raidByCategory[$categoryID];
    }

    /**
     * @return array<int, array{characterID: int|null, specializationID: int|null, role: string, tankMark: string, decision: string, time: int, isOverride: bool}>
     */
    public static function getSignups(int $eventDateID): array
    {
        $sql = "SELECT  *
                FROM    wcf1_lootandorder_raid_signup
                WHERE   eventDateID = ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$eventDateID]);
        $signups = [];
        while ($row = $statement->fetchArray()) {
            $signups[(int)$row['userID']] = self::normalizeRow($row);
        }

        return $signups;
    }

    /**
     * @return array{characterID: int|null, specializationID: int|null, role: string, tankMark: string, decision: string, time: int, isOverride: bool}|null
     */
    public static function getSignup(int $eventDateID, int $userID): ?array
    {
        $sql = "SELECT  *
                FROM    wcf1_lootandorder_raid_signup
                WHERE   eventDateID = ?
                    AND userID = ?";
        $statement = WCF::getDB()->prepare($sql, 1);
        $statement->execute([$eventDateID, $userID]);
        $row = $statement->fetchArray();

        return $row ? self::normalizeRow($row) : null;
    }

    /**
     * Speichert eine Anmeldung. Das Tank-Kennzeichen bleibt nur bei Zusage „ja“ als Tank erhalten (E16); das entscheidet
     * die Datenbank in derselben Anweisung. Vorher gelesen und danach geschrieben könnte es ein inzwischen vergebenes
     * Kennzeichen wiederherstellen (zwei Main Tanks, K15).
     *
     * @param bool $isOverride Eintrag der Raidleitung (F6); eine Anmeldung des Benutzers selbst hebt ihn auf
     */
    public static function saveSignup(
        int $eventDateID,
        int $userID,
        ?int $characterID,
        ?int $specializationID,
        string $role,
        string $decision,
        bool $isOverride = false,
    ): void {
        $sql = "INSERT INTO             wcf1_lootandorder_raid_signup
                                        (eventDateID, userID, characterID, specializationID, role, decision, isOverride, time)
                VALUES                  (?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE tankMark = CASE
                                            WHEN VALUES(role) = 'tank' AND VALUES(decision) = 'yes' THEN tankMark
                                            ELSE ''
                                        END,
                                        characterID = VALUES(characterID),
                                        specializationID = VALUES(specializationID),
                                        role = VALUES(role),
                                        decision = VALUES(decision),
                                        isOverride = VALUES(isOverride),
                                        time = VALUES(time)";
        WCF::getDB()->prepare($sql)->execute([
            $eventDateID,
            $userID,
            $characterID,
            $specializationID,
            $role,
            $decision,
            $isOverride ? 1 : 0,
            \TIME_NOW,
        ]);
    }

    /**
     * Besitzer der Charaktere (Zuordnung des Roster-Pakets).
     *
     * @param list<int> $characterIDs
     * @return array<int, int> characterID => userID
     */
    public static function getCharacterOwners(array $characterIDs): array
    {
        if ($characterIDs === []) {
            return [];
        }
        $conditions = new PreparedStatementConditionBuilder();
        $conditions->add('characterID IN (?)', [$characterIDs]);
        $sql = "SELECT  characterID, userID
                FROM    wcf1_lootandorder_character_to_user
                {$conditions}";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute($conditions->getParameters());

        return \array_map('intval', $statement->fetchMap('characterID', 'userID'));
    }

    public static function deleteSignup(int $eventDateID, int $userID): void
    {
        $sql = "DELETE FROM wcf1_lootandorder_raid_signup
                WHERE       eventDateID = ?
                        AND userID = ?";
        WCF::getDB()->prepare($sql)->execute([$eventDateID, $userID]);
    }

    public static function getLeaderUserID(int $eventDateID): ?int
    {
        $sql = "SELECT  leaderUserID
                FROM    wcf1_lootandorder_raid_date
                WHERE   eventDateID = ?";
        $statement = WCF::getDB()->prepare($sql, 1);
        $statement->execute([$eventDateID]);
        $leaderUserID = $statement->fetchSingleColumn();

        return $leaderUserID ? (int)$leaderUserID : null;
    }

    public static function setLeader(int $eventDateID, ?int $leaderUserID, int $setByUserID): void
    {
        $sql = "INSERT INTO             wcf1_lootandorder_raid_date
                                        (eventDateID, leaderUserID, setByUserID, time)
                VALUES                  (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE leaderUserID = VALUES(leaderUserID),
                                        setByUserID = VALUES(setByUserID),
                                        time = VALUES(time)";
        WCF::getDB()->prepare($sql)->execute([$eventDateID, $leaderUserID, $setByUserID ?: null, \TIME_NOW]);
    }

    /**
     * Setzt das Tank-Kennzeichen ('' | 'main' | 'off'); ein neuer Main Tank löst den bisherigen ab (E16). Sperrt dazu die
     * Anmeldungen des Termin-Datums: Sonst bekäme das Kennzeichen, wer zwischen Prüfung und Schreiben die Rolle wechselt.
     *
     * @return bool false, wenn der Benutzer inzwischen nicht mehr als Tank zugesagt hat
     */
    public static function setTankMark(int $eventDateID, int $userID, string $mark): bool
    {
        WCF::getDB()->beginTransaction();
        try {
            $sql = "SELECT      userID, role, decision
                    FROM        wcf1_lootandorder_raid_signup
                    WHERE       eventDateID = ?
                    ORDER BY    userID
                    FOR UPDATE";
            $statement = WCF::getDB()->prepare($sql);
            $statement->execute([$eventDateID]);
            $isTank = false;
            while ($row = $statement->fetchArray()) {
                if ((int)$row['userID'] === $userID) {
                    $isTank = $row['role'] === 'tank' && $row['decision'] === 'yes';
                }
            }
            if ($mark !== '' && !$isTank) {
                WCF::getDB()->rollBackTransaction();

                return false;
            }

            if ($mark === 'main') {
                $sql = "UPDATE  wcf1_lootandorder_raid_signup
                        SET     tankMark = ''
                        WHERE   eventDateID = ?
                            AND tankMark = 'main'";
                WCF::getDB()->prepare($sql)->execute([$eventDateID]);
            }
            $sql = "UPDATE  wcf1_lootandorder_raid_signup
                    SET     tankMark = ?
                    WHERE   eventDateID = ?
                        AND userID = ?";
            WCF::getDB()->prepare($sql)->execute([$mark, $eventDateID, $userID]);
            WCF::getDB()->commitTransaction();
        } catch (\Throwable $e) {
            WCF::getDB()->rollBackTransaction();

            throw $e;
        }

        return true;
    }

    /**
     * Termin-Datum-IDs mit Anmeldungen oder Raidleiter, aufsteigend ab dem Cursor (E26).
     *
     * @return list<int>
     */
    public static function getEventDateIDsAfter(int $cursor, int $limit): array
    {
        $sql = "SELECT    eventDateID
                FROM      (
                              SELECT eventDateID FROM wcf1_lootandorder_raid_signup
                              UNION
                              SELECT eventDateID FROM wcf1_lootandorder_raid_date
                          ) ids
                WHERE     eventDateID > ?
                ORDER BY  eventDateID";
        $statement = WCF::getDB()->prepare($sql, \max(1, $limit));
        $statement->execute([$cursor]);

        return \array_map('intval', $statement->fetchAll(\PDO::FETCH_COLUMN));
    }

    /**
     * Löscht Anmeldungen und Raidleiter der Termin-Daten (E26).
     *
     * @param list<int> $eventDateIDs
     */
    public static function deleteEventDates(array $eventDateIDs): void
    {
        if ($eventDateIDs === []) {
            return;
        }
        foreach (['wcf1_lootandorder_raid_signup', 'wcf1_lootandorder_raid_date'] as $table) {
            $conditions = new PreparedStatementConditionBuilder();
            $conditions->add('eventDateID IN (?)', [$eventDateIDs]);
            $sql = "DELETE FROM {$table}
                    {$conditions}";
            WCF::getDB()->prepare($sql)->execute($conditions->getParameters());
        }
    }

    /**
     * Konten zusammenführen (Q1, ab 0.4.0): Anmeldungen und Raidleitung gehen auf das Zielkonto über. Gibt es zum selben
     * Termin-Datum mehrere Anmeldungen, bleibt die des Zielkontos, sonst die zuletzt gespeicherte; die übrigen löscht
     * der Fremdschlüssel mit den alten Konten.
     *
     * @param list<int> $userIDs alte Konten, ohne das Zielkonto
     */
    public static function mergeUsers(array $userIDs, int $destinationUserID): void
    {
        if ($userIDs === []) {
            return;
        }
        WCF::getDB()->beginTransaction();
        try {
            $conditions = new PreparedStatementConditionBuilder();
            $conditions->add('userID IN (?)', [$userIDs]);
            // IGNORE überspringt Zeilen, deren Schlüssel (Termin-Datum, Zielkonto) schon vergeben ist
            $sql = "UPDATE IGNORE   wcf1_lootandorder_raid_signup
                    SET             userID = ?
                    {$conditions}
                    ORDER BY        time DESC, userID";
            WCF::getDB()->prepare($sql)->execute([$destinationUserID, ...$conditions->getParameters()]);

            foreach (['leaderUserID', 'setByUserID'] as $column) {
                $conditions = new PreparedStatementConditionBuilder();
                $conditions->add("{$column} IN (?)", [$userIDs]);
                $sql = "UPDATE  wcf1_lootandorder_raid_date
                        SET     {$column} = ?
                        {$conditions}";
                WCF::getDB()->prepare($sql)->execute([$destinationUserID, ...$conditions->getParameters()]);
            }
            WCF::getDB()->commitTransaction();
        } catch (\Throwable $e) {
            WCF::getDB()->rollBackTransaction();

            throw $e;
        }
    }

    /**
     * Anmeldungen eines Benutzers mit dem Namen des Charakters (Export persönlicher Daten).
     *
     * @return list<array<string, mixed>>
     */
    public static function getUserSignups(int $userID): array
    {
        $sql = "SELECT      signup.*, c.name AS characterName, c.surname AS characterSurname
                FROM        wcf1_lootandorder_raid_signup signup
                LEFT JOIN   wcf1_lootandorder_character c
                ON          c.characterID = signup.characterID
                WHERE       signup.userID = ?
                ORDER BY    signup.eventDateID";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$userID]);

        return $statement->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Termin-Daten, deren Raidleiter der Benutzer ist (Export persönlicher Daten).
     *
     * @return list<int>
     */
    public static function getLeaderEventDateIDs(int $userID): array
    {
        $sql = "SELECT      eventDateID
                FROM        wcf1_lootandorder_raid_date
                WHERE       leaderUserID = ?
                ORDER BY    eventDateID";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$userID]);

        return \array_map('intval', $statement->fetchAll(\PDO::FETCH_COLUMN));
    }

    /**
     * @param array<string, mixed> $row
     * @return array{characterID: int|null, specializationID: int|null, role: string, tankMark: string, decision: string, time: int, isOverride: bool}
     */
    private static function normalizeRow(array $row): array
    {
        return [
            'characterID' => $row['characterID'] !== null ? (int)$row['characterID'] : null,
            'specializationID' => $row['specializationID'] !== null ? (int)$row['specializationID'] : null,
            'role' => (string)$row['role'],
            'tankMark' => (string)$row['tankMark'],
            'decision' => (string)$row['decision'],
            'time' => (int)$row['time'],
            // während des Updates auf 0.3.0 fehlt die Spalte kurz (Dateien vor der Datenbank)
            'isOverride' => (bool)($row['isOverride'] ?? false),
        ];
    }
}
