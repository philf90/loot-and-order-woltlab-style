<?php

namespace wcf\system\lootandorder;

use wcf\system\WCF;
use wcf\system\database\util\PreparedStatementConditionBuilder;

/**
 * Aufstiege der Charaktere (Tabelle `lootandorder_character_level_up`): vergleicht vor jedem Schreiben die gespeicherte mit der
 * neuen Stufe. Bis 0.25.0 Teil von CharacterStore.
 *
 * @license MIT
 */
final class CharacterLevelUps
{
    /**
     * Aufbewahrung der Aufstiege (Entscheidung des Inhabers 2026-12-11: 30 Tage).
     */
    public const MAX_AGE = 30 * 86400;

    /**
     * Gespeicherte lokale ID und Stufe je Blizzard-Charakter-ID (nur bekannte Charaktere).
     *
     * @param list<int> $blizzardCharacterIDs
     * @return array<int, array{characterID: int, level: int}>
     */
    public static function getLevels(string $region, array $blizzardCharacterIDs): array
    {
        if ($blizzardCharacterIDs === []) {
            return [];
        }

        $conditions = new PreparedStatementConditionBuilder();
        $conditions->add('region = ?', [$region]);
        $conditions->add('blizzardCharacterID IN (?)', [$blizzardCharacterIDs]);
        $sql = "SELECT  blizzardCharacterID, characterID, level
                FROM    wcf1_lootandorder_character
                {$conditions}";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute($conditions->getParameters());
        $levels = [];
        while ($row = $statement->fetchArray()) {
            $levels[(int)$row['blizzardCharacterID']] = [
                'characterID' => (int)$row['characterID'],
                'level' => (int)$row['level'],
            ];
        }

        return $levels;
    }

    /**
     * Aufstiege aus dem Vergleich der gespeicherten mit den neuen Stufen (ohne Datenbank, für den Logiktest):
     * nur bekannte Charaktere mit 0 < alte Stufe < neue Stufe. Ein Sprung über mehrere Stufen ergibt einen Eintrag;
     * neue Charaktere und sinkende Stufen ergeben keinen.
     *
     * @param array<int, array{characterID: int, level: int}> $known Ergebnis von getLevels()
     * @param list<array> $characters Datensätze aus CharacterData (blizzardCharacterID, level)
     * @return list<array{characterID: int, oldLevel: int, newLevel: int}>
     */
    public static function detect(array $known, array $characters): array
    {
        $levelUps = [];
        foreach ($characters as $character) {
            $old = $known[$character['blizzardCharacterID']] ?? null;
            if ($old === null || $old['level'] <= 0 || $character['level'] <= $old['level']) {
                continue;
            }
            $levelUps[$old['characterID']] = [
                'characterID' => $old['characterID'],
                'oldLevel' => $old['level'],
                'newLevel' => $character['level'],
            ];
        }

        return \array_values($levelUps);
    }

    /**
     * @param list<array{characterID: int, oldLevel: int, newLevel: int}> $levelUps
     */
    public static function record(array $levelUps, int $time): void
    {
        if ($levelUps === []) {
            return;
        }

        $sql = "INSERT IGNORE INTO  wcf1_lootandorder_character_level_up
                                    (characterID, oldLevel, newLevel, time)
                VALUES              (?, ?, ?, ?)";
        $statement = WCF::getDB()->prepare($sql);
        foreach ($levelUps as $levelUp) {
            $statement->execute([$levelUp['characterID'], $levelUp['oldLevel'], $levelUp['newLevel'], $time]);
        }
    }

    /**
     * Löscht Aufstiege, die vor $before festgehalten wurden (MAX_AGE); liefert die Anzahl.
     */
    public static function deleteExpired(int $before): int
    {
        $sql = "DELETE FROM wcf1_lootandorder_character_level_up
                WHERE       time < ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$before]);

        return $statement->getAffectedRows();
    }
}
