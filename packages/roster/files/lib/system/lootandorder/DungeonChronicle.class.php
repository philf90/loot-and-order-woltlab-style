<?php

namespace wcf\system\lootandorder;

use wcf\data\lootandorder\character\Character;
use wcf\system\WCF;

/**
 * Dungeon-Chronik (ab Roster 0.29.0, docs/roster-0.29.0-plan.md §3.1): Wann hat die Gilde welchen Endgegner zum ersten Mal
 * besiegt? Nur Auswertung der gespeicherten Siege (CharacterActivity), die Ausgabe liegt bei LootAndOrderGuildHallChroniclePage
 * und LootAndOrderGuildHallPage.
 *
 * Gezählt werden Charaktere der eingestellten Region, die in der Gilde sind. Blizzards Zeitpunkt gehört zum letzten Sieg und
 * taugt nur als Tag. Der erste Tag ist deshalb nur belegt, wenn der älteste Eintrag jedes Charakters genau einen Sieg nennt;
 * sonst gilt `exact` = false („bis“): Der erste Sieg war spätestens an diesem Tag.
 *
 * @phpstan-type Entry array{statisticID: int, name: string, dungeon: string, time: int, exact: bool, kills: int, first: list<object>, others: list<object>}
 *
 * @license MIT
 */
final class DungeonChronicle
{
    private function __construct()
    {
    }

    /**
     * Endgegner nach Tag des ersten Siegs, neueste zuerst.
     *
     * @return list<Entry>
     */
    public static function get(): array
    {
        // eigene Aliase: Die Charaktertabelle hat ebenfalls Spalten `name` und `time`
        $sql = "SELECT      c.*, k.statisticID, k.name AS killName, k.quantity, k.time AS killTime
                FROM        wcf1_lootandorder_character_boss_kill k
                INNER JOIN  wcf1_lootandorder_character c
                ON          c.characterID = k.characterID
                WHERE       c.region = ?
                        AND c.guildRank IS NOT NULL
                ORDER BY    c.name, c.surname, c.characterID, k.quantity";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([BlizzardApiClient::getRegion()]);

        $rows = $characters = [];
        while ($row = $statement->fetchArray()) {
            $rows[] = [
                'statisticID' => (int)$row['statisticID'],
                'name' => (string)$row['killName'],
                'quantity' => (int)$row['quantity'],
                'time' => (int)$row['killTime'],
                'character' => $characters[(int)$row['characterID']] ??= new Character(null, $row),
            ];
        }

        return self::evaluate($rows, WCF::getUser()->getTimeZone());
    }

    /**
     * `first` sind die Charaktere, deren ältester Eintrag auf den ersten Tag fällt, `others` alle übrigen. Ob Charaktere desselben
     * Tages in einer Gruppe waren, ist nicht erkennbar.
     *
     * @param list<array{statisticID: int, name: string, quantity: int, time: int, character: object}> $rows
     * @return list<Entry>
     */
    public static function evaluate(array $rows, \DateTimeZone $timeZone): array
    {
        // Endgegner => Charakter => ältester Eintrag und höchste Anzahl
        $bosses = $names = [];
        foreach ($rows as $row) {
            $names[$row['statisticID']] ??= $row['name'];
            $known = $bosses[$row['statisticID']][$row['character']->characterID] ?? null;
            $oldest = $known === null || $row['quantity'] < $known['quantity'] ? $row : $known;
            $bosses[$row['statisticID']][$row['character']->characterID] = [
                'character' => $row['character'],
                'quantity' => $oldest['quantity'],
                'time' => $oldest['time'],
                'kills' => \max($row['quantity'], $known['kills'] ?? 0),
            ];
        }

        $day = static fn (int $time): string => (new \DateTimeImmutable("@{$time}"))->setTimezone($timeZone)->format('Y-m-d');
        $result = [];
        foreach ($bosses as $statisticID => $entries) {
            $time = \min(\array_column($entries, 'time'));
            $first = $others = [];
            foreach ($entries as $entry) {
                if ($day($entry['time']) === $day($time)) {
                    $first[] = $entry['character'];
                } else {
                    $others[] = $entry['character'];
                }
            }
            $parts = ActivityData::splitBossKillName($names[$statisticID]);
            $result[] = [
                'statisticID' => $statisticID,
                'name' => $parts !== null ? ActivityData::bossTitle($parts['boss']) : $names[$statisticID],
                'dungeon' => $parts['dungeon'] ?? '',
                'time' => $time,
                'exact' => \max(\array_column($entries, 'quantity')) === 1,
                'kills' => (int)\array_sum(\array_column($entries, 'kills')),
                'first' => $first,
                'others' => $others,
            ];
        }
        // gleicher Tag: nach Namen, denn die Uhrzeit sagt nichts aus
        \usort($result, static fn (array $a, array $b) => [$day($b['time']), $a['name']] <=> [$day($a['time']), $b['name']]);

        return $result;
    }
}
