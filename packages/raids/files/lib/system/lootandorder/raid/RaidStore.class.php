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
     * @return array<int, array{characterID: int|null, specializationID: int|null, role: string, tankMark: string, decision: string, time: int}>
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
     * @return array{characterID: int|null, specializationID: int|null, role: string, tankMark: string, decision: string, time: int}|null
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

    public static function saveSignup(
        int $eventDateID,
        int $userID,
        ?int $characterID,
        ?int $specializationID,
        string $role,
        string $decision,
    ): void {
        WCF::getDB()->beginTransaction();
        $previous = self::getSignup($eventDateID, $userID);
        $tankMark = RaidRoster::keptTankMark($previous['tankMark'] ?? '', $role, $decision);

        $sql = "INSERT INTO             wcf1_lootandorder_raid_signup
                                        (eventDateID, userID, characterID, specializationID, role, tankMark, decision, time)
                VALUES                  (?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE characterID = VALUES(characterID),
                                        specializationID = VALUES(specializationID),
                                        role = VALUES(role),
                                        tankMark = VALUES(tankMark),
                                        decision = VALUES(decision),
                                        time = VALUES(time)";
        WCF::getDB()->prepare($sql)->execute([
            $eventDateID,
            $userID,
            $characterID,
            $specializationID,
            $role,
            $tankMark,
            $decision,
            \TIME_NOW,
        ]);
        WCF::getDB()->commitTransaction();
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
     * Setzt das Tank-Kennzeichen ('' | 'main' | 'off'); ein neuer Main Tank löst den bisherigen ab (E16).
     */
    public static function setTankMark(int $eventDateID, int $userID, string $mark): void
    {
        WCF::getDB()->beginTransaction();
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
     * @param array<string, mixed> $row
     * @return array{characterID: int|null, specializationID: int|null, role: string, tankMark: string, decision: string, time: int}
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
        ];
    }
}
