<?php

namespace wcf\system\lootandorder;

use wcf\data\lootandorder\character\Character;
use wcf\system\WCF;
use wcf\util\JSON;

/**
 * Daten eines Benutzers für den Export persönlicher Daten (UserExportGdprAction, Q1, ab 0.23.0).
 *
 * Enthält die Battle.net-Verknüpfung und alle zugeordneten Charaktere, auch ruhende Zuordnungen, mit Berufen, Rezepten,
 * Aufstiegen, offenen Quests, Dungeon-Siegen (ab 0.28.0), Statistikwerten mit Zuwachs je Monat (ab 0.29.0), Ruf (ab 0.38.0), Einstimmung (ab 0.39.0) und dem gespeicherten Armory-Stand. Zeiten sind Unix-Zeitstempel wie im Export des Core.
 * Nicht enthalten: Bilder (Darstellungen von Blizzard, nur zwischengespeichert), wer einen Charakter zugeordnet hat
 * (Daten eines anderen Benutzers) und interne Zähler der Abrufe.
 *
 * @license MIT
 */
final class CharacterExport
{
    private function __construct()
    {
    }

    /**
     * @return array{battleNetAccount: ?array<string, mixed>, characters: list<array<string, mixed>>}
     */
    public static function export(int $userID): array
    {
        $account = self::fetch(
            "SELECT region, accountID, time, lastUpdate FROM wcf1_lootandorder_battlenet_account WHERE userID = ?",
            $userID
        )[0] ?? null;

        $sql = "SELECT      c.*, character_to_user.verification, character_to_user.isMain, character_to_user.specializationID,
                            character_to_user.role, character_to_user.hideQuests, character_to_user.hideStatistics, character_to_user.hideReputation,
                            character_to_user.time AS assignmentTime,
                            armory.data AS armoryData, armory.lastFetch AS armoryTime
                FROM        wcf1_lootandorder_character_to_user character_to_user
                INNER JOIN  wcf1_lootandorder_character c
                ON          c.characterID = character_to_user.characterID
                LEFT JOIN   wcf1_lootandorder_character_armory armory
                ON          armory.characterID = c.characterID
                WHERE       character_to_user.userID = ?
                ORDER BY    character_to_user.isMain DESC, c.characterID";
        $characters = [];
        foreach (self::fetch($sql, $userID) as $row) {
            $characters[] = self::exportCharacter($row);
        }

        return ['battleNetAccount' => $account, 'characters' => $characters];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function exportCharacter(array $row): array
    {
        $characterID = (int)$row['characterID'];
        $character = new Character(null, $row);

        return [
            'region' => $row['region'],
            'blizzardCharacterID' => (int)$row['blizzardCharacterID'],
            'name' => $row['name'],
            'surname' => $row['surname'],
            'level' => (int)$row['level'],
            'class' => $character->getClassName(),
            'race' => $character->getRaceName(),
            'faction' => $row['faction'],
            'guildRank' => $row['guildRank'] !== null ? (int)$row['guildRank'] : null,
            'lastLogin' => $row['lastLogin'] !== null ? (int)$row['lastLogin'] : null,
            'time' => (int)$row['time'],
            'lastUpdate' => (int)$row['lastUpdate'],
            'assignment' => [
                'verification' => $row['verification'],
                'time' => (int)$row['assignmentTime'],
                'isMain' => (bool)$row['isMain'],
                'specialization' => $character->getSpecializationName(),
                'role' => $row['role'],
                'hideQuests' => (bool)$row['hideQuests'],
                'hideStatistics' => (bool)$row['hideStatistics'],
                'hideReputation' => (bool)$row['hideReputation'],
            ],
            'professions' => self::fetch(
                "SELECT     name, skill, maxSkill, isPrimary, time
                FROM        wcf1_lootandorder_character_profession
                WHERE       characterID = ?
                ORDER BY    isPrimary DESC, name",
                $characterID
            ),
            'recipes' => self::fetch(
                "SELECT     character_recipe.recipeID, recipe.name, character_recipe.time
                FROM        wcf1_lootandorder_character_recipe character_recipe
                LEFT JOIN   wcf1_lootandorder_recipe recipe
                ON          recipe.recipeID = character_recipe.recipeID
                WHERE       character_recipe.characterID = ?
                ORDER BY    character_recipe.recipeID",
                $characterID
            ),
            'levelUps' => self::fetch(
                "SELECT     oldLevel, newLevel, time
                FROM        wcf1_lootandorder_character_level_up
                WHERE       characterID = ?
                ORDER BY    time",
                $characterID
            ),
            'openQuests' => self::fetch(
                "SELECT     character_quest.questID, quest.title, quest.areaName
                FROM        wcf1_lootandorder_character_quest character_quest
                LEFT JOIN   wcf1_lootandorder_quest quest
                ON          quest.questID = character_quest.questID
                WHERE       character_quest.characterID = ?
                ORDER BY    character_quest.questID",
                $characterID
            ),
            'bossKills' => self::fetch(
                "SELECT     statisticID, name, quantity, time
                FROM        wcf1_lootandorder_character_boss_kill
                WHERE       characterID = ?
                ORDER BY    time, statisticID",
                $characterID
            ),
            'statistics' => self::nameStatistics(self::fetch(
                "SELECT     statisticID, value
                FROM        wcf1_lootandorder_character_statistic
                WHERE       characterID = ?
                ORDER BY    statisticID",
                $characterID
            )),
            'statisticGains' => self::nameStatistics(self::fetch(
                "SELECT     month, statisticID, gain
                FROM        wcf1_lootandorder_character_statistic_gain
                WHERE       characterID = ?
                ORDER BY    month, statisticID",
                $characterID
            )),
            'reputations' => self::fetch(
                "SELECT     factionID, name, tierName, value, valueMax
                FROM        wcf1_lootandorder_character_reputation
                WHERE       characterID = ?
                ORDER BY    tier DESC, value DESC, name",
                $characterID
            ),
            // ab 0.39.0: erledigte Quests der Einstimmung für Onyxias Hort
            'attunementQuests' => self::fetch(
                "SELECT     attunement.questID, quest.name
                FROM        wcf1_lootandorder_character_attunement attunement
                LEFT JOIN   wcf1_lootandorder_quest_directory quest
                ON          quest.questID = attunement.questID
                WHERE       attunement.characterID = ?
                ORDER BY    attunement.questID",
                $characterID
            ),
            'armory' => self::decodeArmory($row['armoryData']),
            'armoryTime' => (int)$row['armoryTime'],
        ];
    }

    /**
     * Ergänzt die Bezeichnung in der Sprache des Benutzers.
     *
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private static function nameStatistics(array $rows): array
    {
        $keys = \array_flip(ActivityData::STATISTICS);

        return \array_map(static fn (array $row) => $row + [
            'name' => WCF::getLanguage()->get('wcf.lootandorder.statistic.' . $keys[$row['statisticID']]),
        ], $rows);
    }

    /**
     * Gespeicherter Armory-Stand (ArmoryData) als Struktur; null ohne lesbaren Stand.
     *
     * @return ?array<string, mixed>
     */
    private static function decodeArmory(?string $data): ?array
    {
        if ($data === null || $data === '') {
            return null;
        }
        try {
            $data = JSON::decode($data, true);
        } catch (\Throwable) {
            return null;
        }

        return \is_array($data) ? $data : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function fetch(string $sql, int $id): array
    {
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$id]);

        return $statement->fetchAll(\PDO::FETCH_ASSOC);
    }
}
