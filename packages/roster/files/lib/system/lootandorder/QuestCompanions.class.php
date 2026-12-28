<?php

namespace wcf\system\lootandorder;

use wcf\data\lootandorder\character\Character;
use wcf\system\WCF;

/**
 * Quest-Gefährten (ab Roster 0.28.0, docs/roster-0.28.0-plan.md §6): Welche offenen Quests haben mehrere Charaktere der Gilde
 * gleichzeitig? Nur Auswertung, die Ausgabe liegt bei LootAndOrderGuildHallQuestsPage und LootAndOrderQuestBoxController.
 *
 * Gezählt werden Charaktere der eingestellten Region, die in der Gilde sind, deren Questlog aus einem Login der letzten
 * MAX_LOGIN_AGE stammt und deren Besitzer die Quests nicht ausgeblendet hat. Verglichen wird die Quest-ID, nicht der Titel
 * („Verborgene Feinde“ gibt es offen als zwei verschiedene Quests). Mehrere Charaktere desselben Benutzers gelten als einer; bei
 * nicht verknüpften Charakteren ist das nicht erkennbar.
 *
 * @phpstan-type Quest array{questID: int, title: string, typeName: string, mine: bool, characters: list<array{character: Character, mine: bool}>}
 * @phpstan-type Area array{name: string, characters: int, quests: list<Quest>}
 *
 * @license MIT
 */
final class QuestCompanions
{
    /** Entscheidung des Inhabers 2026-12-27 (E4) */
    public const MAX_LOGIN_AGE = 14 * 86400;

    private function __construct()
    {
    }

    /**
     * @param bool $onlyMine nur Quests, die ein Charakter dieses Benutzers offen hat
     * @return array{dungeons: list<Area>, shared: list<Area>, wanted: list<Area>, sharedQuests: int, hasOwn: bool}
     */
    public static function get(int $viewerUserID, bool $onlyMine = false, int $time = \TIME_NOW): array
    {
        return self::evaluate(self::read(BlizzardApiClient::getRegion(), $time), $viewerUserID, $onlyMine);
    }

    /**
     * Zeitpunkt, zu dem Blizzard die Quests zuletzt bestätigt hat; 0 ohne Questdaten eines Gildenmitglieds.
     */
    public static function getLastUpdate(): int
    {
        $sql = "SELECT      MAX(a.questTime)
                FROM        wcf1_lootandorder_character_activity a
                INNER JOIN  wcf1_lootandorder_character c
                ON          c.characterID = a.characterID
                WHERE       c.region = ?
                        AND c.guildRank IS NOT NULL";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([BlizzardApiClient::getRegion()]);

        return (int)$statement->fetchSingleColumn();
    }

    /**
     * Offene Quests der gezählten Charaktere, nach Gebiet, Titel und Charaktername sortiert.
     *
     * @return list<array{questID: int, title: string, areaName: string, typeID: int, typeName: string, userID: ?int, character: Character}>
     */
    private static function read(string $region, int $time): array
    {
        $sql = "SELECT      c.*, ctu.userID, cq.questID, q.title AS questTitle, q.areaName, q.typeID, q.typeName
                FROM        wcf1_lootandorder_character c
                INNER JOIN  wcf1_lootandorder_character_activity a
                ON          a.characterID = c.characterID
                INNER JOIN  wcf1_lootandorder_character_quest cq
                ON          cq.characterID = c.characterID
                INNER JOIN  wcf1_lootandorder_quest q
                ON          q.questID = cq.questID
                LEFT JOIN   wcf1_lootandorder_character_to_user ctu
                ON          ctu.characterID = c.characterID
                WHERE       c.region = ?
                        AND c.guildRank IS NOT NULL
                        AND a.questLogin >= ?
                        AND COALESCE(ctu.hideQuests, 0) = 0
                ORDER BY    q.areaName, q.title, cq.questID, c.name, c.surname, c.characterID";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$region, $time - self::MAX_LOGIN_AGE]);

        $rows = $characters = [];
        while ($row = $statement->fetchArray()) {
            $rows[] = [
                'questID' => (int)$row['questID'],
                'title' => (string)$row['questTitle'],
                'areaName' => (string)$row['areaName'],
                'typeID' => (int)$row['typeID'],
                'typeName' => (string)$row['typeName'],
                'userID' => $row['userID'] !== null ? (int)$row['userID'] : null,
                'character' => $characters[(int)$row['characterID']] ??= new Character(null, $row),
            ];
        }

        return $rows;
    }

    /**
     * Ordnet die Zeilen aus read(): `dungeons` = Dungeon-Quests mit mindestens zwei Spielern, `shared` = übrige Quests mit
     * mindestens zwei Spielern, `wanted` = Dungeon-Quests mit nur einem. `sharedQuests` zählt dungeons und shared; `hasOwn`:
     * Der Betrachter hat einen gezählten Charakter mit offenen Quests.
     *
     * @param list<array{questID: int, title: string, areaName: string, typeID: int, typeName: string, userID: ?int, character: object}> $rows
     * @return array{dungeons: list<Area>, shared: list<Area>, wanted: list<Area>, sharedQuests: int, hasOwn: bool}
     */
    public static function evaluate(array $rows, int $viewerUserID, bool $onlyMine): array
    {
        $quests = $players = [];
        $hasOwn = false;
        foreach ($rows as $row) {
            $questID = $row['questID'];
            $mine = $viewerUserID > 0 && $row['userID'] === $viewerUserID;
            $hasOwn = $hasOwn || $mine;
            $quests[$questID] ??= $row + ['mine' => false, 'characters' => []];
            $quests[$questID]['mine'] = $quests[$questID]['mine'] || $mine;
            $quests[$questID]['characters'][] = ['character' => $row['character'], 'mine' => $mine];
            $player = $row['userID'] !== null ? "user-{$row['userID']}" : "character-{$row['character']->characterID}";
            $players[$questID][$player] = true;
        }

        $areas = ['dungeons' => [], 'shared' => [], 'wanted' => []];
        $sharedQuests = 0;
        foreach ($quests as $questID => $quest) {
            $isDungeon = $quest['typeID'] === ActivityData::TYPE_DUNGEON;
            $isShared = \count($players[$questID]) > 1;
            if ((!$isShared && !$isDungeon) || ($onlyMine && !$quest['mine'])) {
                continue;
            }
            $sharedQuests += $isShared ? 1 : 0;
            $list = $isShared ? ($isDungeon ? 'dungeons' : 'shared') : 'wanted';
            $areas[$list][$quest['areaName']][] = [
                'questID' => $questID,
                'title' => $quest['title'],
                'typeName' => $isDungeon ? '' : $quest['typeName'],
                'mine' => $quest['mine'],
                // eigene Charaktere zuerst (ab 0.28.1), sonst Reihenfolge aus read()
                'characters' => [
                    ...\array_filter($quest['characters'], static fn (array $entry) => $entry['mine']),
                    ...\array_filter($quest['characters'], static fn (array $entry) => !$entry['mine']),
                ],
            ];
        }

        return \array_map(self::toList(...), $areas) + ['sharedQuests' => $sharedQuests, 'hasOwn' => $hasOwn];
    }

    /**
     * Gebiete als Liste: zuerst die mit eigenen Charakteren, darin die mit den meisten Quests (ab 0.28.1, damit „Mehr anzeigen“
     * nichts Wichtiges verdeckt). Quests ohne Gebiet (`name` leer) stehen jeweils am Ende.
     *
     * @param array<array-key, list<Quest>> $areas
     * @return list<Area>
     */
    private static function toList(array $areas): array
    {
        $result = [];
        foreach ($areas as $name => $quests) {
            $characterIDs = [];
            foreach ($quests as $quest) {
                foreach ($quest['characters'] as $entry) {
                    $characterIDs[$entry['character']->characterID] = true;
                }
            }
            $result[] = ['name' => (string)$name, 'characters' => \count($characterIDs), 'quests' => $quests];
        }
        $rank = static fn (array $area): array => [
            !\in_array(true, \array_column($area['quests'], 'mine'), true),
            $area['name'] === '',
            -\count($area['quests']),
        ];
        // stabil: bei Gleichstand bleibt die Reihenfolge nach Namen aus read()
        \usort($result, static fn (array $a, array $b) => $rank($a) <=> $rank($b));

        return $result;
    }
}
