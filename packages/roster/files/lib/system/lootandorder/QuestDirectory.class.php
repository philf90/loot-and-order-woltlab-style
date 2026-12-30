<?php

namespace wcf\system\lootandorder;

use wcf\system\WCF;

/**
 * Verzeichnis aller Quests aus WoW Forever für die Suche im Editor (Tabelle wcf1_lootandorder_quest_directory, ab Roster 0.33.0,
 * docs/roster-0.33.0-plan.md). Anders als bei den Gegenständen gibt es keine zweite Quelle: Was Forever nicht kennt, steht nicht darin.
 *
 * Die Tabelle wcf1_lootandorder_quest bleibt davon getrennt: Sie enthält nur Quests, die ein Charakter offen hat, auch solche ohne
 * Eintrag bei Blizzard.
 *
 * @license MIT
 */
final class QuestDirectory
{
    /** Object Type der eingebetteten Quests (objectType.xml) */
    public const EMBEDDED_OBJECT_TYPE = 'de.pf90.lootandorder.roster.quest';

    private const NAME_LENGTH = 191;

    private const TYPE_LENGTH = 100;

    private const STORE_BATCH = 500;

    /**
     * Ist das ein Name für Spieler? Interne Einträge heißen z. B. „<TXT> ZUL, ST, MAR“ oder „Jims Lied <ZU TRATSCH WECHSELN>“
     * (geprüft 2026-12-29: 196 ohne Namen, 15 mit spitzer Klammer, alle davon intern).
     */
    public static function isPublicName(string $name): bool
    {
        return $name !== '' && !\str_contains($name, '<');
    }

    /**
     * Stammt diese Antwort aus WoW Forever? Jede nennt in `_links` den Namespace mit Spielversion, z. B. `static-1.60.1_70399-forever-eu`.
     */
    public static function isForever(array $response): bool
    {
        $href = $response['_links']['self']['href'] ?? null;

        return \is_string($href) && \preg_match('~[?&]namespace=static-(?:[\d._]+-)?forever-~', $href) === 1;
    }

    /**
     * Speichert die Quests einer Gruppe. Gebiete und Kategorien überschneiden sich nicht; die Art kommt aus eigenen Gruppen dazu, in
     * beliebiger Reihenfolge.
     *
     * @param 'type'|'area'|'category' $kind
     * @param int $seen Beginn des Durchgangs
     * @return int Zahl der gespeicherten Quests
     */
    public static function storeGroup(string $kind, array $group, int $seen): int
    {
        $isType = $kind === 'type';
        $groupName = self::text($group[$kind] ?? null, $isType ? self::TYPE_LENGTH : self::NAME_LENGTH);
        $rows = [];
        foreach (\is_array($group['quests'] ?? null) ? $group['quests'] : [] as $quest) {
            $name = self::text($quest['name'] ?? null, self::NAME_LENGTH);
            if (\is_int($quest['id'] ?? null) && $quest['id'] > 0 && self::isPublicName($name)) {
                $rows[] = [$quest['id'], $name, $groupName, $seen];
            }
        }

        $column = $isType ? 'typeName' : 'areaName';
        // Vor `lastSeen`, weil die Datenbank von links nach rechts zuweist: Eine Art aus einem früheren Durchgang gilt nicht mehr
        $reset = $isType ? '' : "typeName = IF(lastSeen = VALUES(lastSeen), typeName, ''),";
        foreach (\array_chunk($rows, self::STORE_BATCH) as $batch) {
            $sql = "INSERT INTO wcf1_lootandorder_quest_directory
                                (questID, name, {$column}, lastSeen)
                    VALUES      (?, ?, ?, ?)" . \str_repeat(', (?, ?, ?, ?)', \count($batch) - 1) . "
                    ON DUPLICATE KEY UPDATE
                                name = VALUES(name),
                                {$reset}
                                {$column} = VALUES({$column}),
                                lastSeen = VALUES(lastSeen)";
            WCF::getDB()->prepare($sql)->execute(\array_merge(...$batch));
        }

        return \count($rows);
    }

    /**
     * @param mixed $value Text oder `{"name": …}`
     */
    private static function text(mixed $value, int $length): string
    {
        $value = \is_array($value) ? $value['name'] ?? null : $value;

        return \is_string($value) ? \mb_substr(\trim($value), 0, $length) : '';
    }

    /**
     * Löscht Quests, die Blizzard seit ProfileRefresh::EXPIRE_AGE nicht mehr nennt. Verlinkte und offene bleiben.
     */
    public static function deleteExpired(int $time): void
    {
        $sql = "DELETE FROM wcf1_lootandorder_quest_directory
                WHERE       lastSeen < ?
                        AND questID NOT IN (" . self::getUsedSql() . ")";
        WCF::getDB()->prepare($sql)->execute([$time - ProfileRefresh::EXPIRE_AGE]);
    }

    /**
     * Fragt die Angaben aller Quests neu ab, sobald sie gebraucht werden (andere Sprache oder anderer Namespace); die alten bleiben bis
     * dahin stehen.
     */
    public static function invalidate(): void
    {
        WCF::getDB()->prepare("UPDATE wcf1_lootandorder_quest_directory SET lastFetch = 0, lastAttempt = 0")->execute();
    }

    /**
     * Nummern der Quests, deren Name alle Wörter der Suche enthält, bei einer Zahl auch der Quest mit dieser Nummer. Namen mit der Suche am
     * Anfang vor den übrigen, kurze vor langen.
     *
     * @return list<int>
     */
    public static function search(string $query, int $limit): array
    {
        $db = WCF::getDB();
        $names = $parameters = [];
        foreach (\preg_split('~\s+~u', $query, -1, \PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            $names[] = 'name LIKE ?';
            $parameters[] = '%' . $db->escapeLikeValue($word) . '%';
        }
        if ($names === []) {
            return [];
        }
        $sql = "SELECT      questID
                FROM        wcf1_lootandorder_quest_directory
                WHERE       (" . \implode(' AND ', $names) . ")
                        OR  questID = ?
                ORDER BY    questID = ? DESC, name LIKE ? DESC, CHAR_LENGTH(name), name, areaName, questID";
        $questID = \preg_match('~^[1-9]\d{0,8}$~', $query) ? (int)$query : 0;
        $statement = $db->prepare($sql, $limit);
        $statement->execute([...$parameters, $questID, $questID, $db->escapeLikeValue($query) . '%']);

        return \array_map('intval', $statement->fetchAll(\PDO::FETCH_COLUMN));
    }

    /**
     * Welche dieser Quests teilen sich Name und Gebiet mit einer anderen? In der Suche unterscheidet sie erst die Belohnung.
     *
     * @param list<int> $questIDs
     * @return list<int>
     */
    public static function getAmbiguous(array $questIDs): array
    {
        if ($questIDs === []) {
            return [];
        }
        $sql = "SELECT      DISTINCT quest.questID
                FROM        wcf1_lootandorder_quest_directory quest
                INNER JOIN  wcf1_lootandorder_quest_directory other
                ON          other.name = quest.name
                        AND other.areaName = quest.areaName
                        AND other.questID <> quest.questID
                WHERE       quest.questID IN (?" . \str_repeat(',?', \count($questIDs) - 1) . ")
                ORDER BY    quest.questID";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute($questIDs);

        return \array_map('intval', $statement->fetchAll(\PDO::FETCH_COLUMN));
    }

    /**
     * Unterabfrage der Nummern, die in Beiträgen verlinkt sind.
     */
    public static function getLinkedSql(): string
    {
        return "SELECT  embedded.embeddedObjectID
                FROM    wcf1_message_embedded_object embedded
                INNER JOIN wcf1_object_type objectType
                ON      objectType.objectTypeID = embedded.embeddedObjectTypeID
                WHERE   objectType.objectType = '" . self::EMBEDDED_OBJECT_TYPE . "'";
    }

    /**
     * Unterabfrage der Nummern, deren Angaben gebraucht werden: verlinkte und offene Quests der Charaktere (Gildenhalle), ab 0.39.0 auch die der
     * Einstimmung, sobald ein Charakter der Gilde die Mindeststufe hat. Steht auch in deleteExpired(), darf also das Verzeichnis nicht selbst lesen
     * (MySQL-Fehler 1093).
     */
    public static function getUsedSql(): string
    {
        $steps = \implode(' UNION ALL SELECT ', RaidAttunement::getSteps());

        return self::getLinkedSql() . " UNION SELECT questID FROM wcf1_lootandorder_character_quest
                UNION
                SELECT  step.questID
                FROM    (SELECT 0 AS questID UNION ALL SELECT {$steps}) step
                WHERE   step.questID <> 0
                    AND EXISTS (
                            SELECT  1
                            FROM    wcf1_lootandorder_character
                            WHERE   guildRank IS NOT NULL
                                AND level >= " . RaidAttunement::MIN_LEVEL . "
                        )";
    }

    /**
     * Zahlen für die ACP-Übersicht. `linked` zählt verlinkte Quests, `used` auch offene, `usedLoaded` davon die mit Angaben.
     *
     * @return array{total: int, linked: int, used: int, usedLoaded: int}
     */
    public static function getCounts(): array
    {
        $sql = "SELECT  (SELECT COUNT(*) FROM wcf1_lootandorder_quest_directory) AS total,
                        (SELECT COUNT(*) FROM wcf1_lootandorder_quest_directory WHERE questID IN (" . self::getLinkedSql() . ")) AS linked,
                        COUNT(*) AS used, SUM(details IS NOT NULL) AS usedLoaded
                FROM    wcf1_lootandorder_quest_directory
                WHERE   questID IN (" . self::getUsedSql() . ")";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute();

        return \array_map('intval', $statement->fetchArray());
    }
}
