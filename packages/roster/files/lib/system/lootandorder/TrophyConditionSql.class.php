<?php

namespace wcf\system\lootandorder;

/**
 * SQL der Trophäen-Bedingungen (ab 0.13.0, docs/roster-0.13.0-plan.md §3.1). Ohne Core aufrufbar (Logiktest
 * tests/roster/trophy-condition-test.php, SQL-Test gegen MariaDB auf der lokalen Instanz).
 *
 * Jede Methode liefert eine Liste von Unterabfragen `[sql, params]`, die je eine Spalte `userID` liefern. Die
 * Bedingungsklassen hängen jede als `user_table.userID IN (<sql>)` an die Benutzerliste; alle müssen gelten. So
 * funktioniert auch der Entzug des Core, der die Bedingungen als `NOT(...)` mit den festen Joins der Benutzerliste
 * auswertet (TrophyConditionHandler::getRevocableUserTrophyIDs(), 6.2.9): Joins der Bedingungen gingen dort verloren.
 *
 * Gemeinsame Regel: Es zählen nur Charaktere, die beim letzten Roster-Abruf in der Gilde waren
 * (`guildRank IS NOT NULL`) und einem Benutzer zugeordnet sind. Parameter werden immer einzeln als `?` gesetzt (auch
 * Listen), damit der Condition Builder des Core keine Arrays aufzulösen braucht.
 *
 * @license MIT
 */
final class TrophyConditionSql
{
    /**
     * Charaktere der Gilde mit Benutzer (Aliase c2u und c).
     */
    public const GUILD_CHARACTERS = 'wcf1_lootandorder_character_to_user c2u
            INNER JOIN wcf1_lootandorder_character c
            ON c.characterID = c2u.characterID
            AND c.guildRank IS NOT NULL';

    public const MAX_LEVEL_DAYS = 30;

    private function __construct()
    {
    }

    /**
     * Benutzer mit verknüpftem Battle.net-Konto.
     *
     * @return list<array{0: string, 1: list<int|string>}>
     */
    public static function battleNet(): array
    {
        return [['SELECT userID FROM wcf1_lootandorder_battlenet_account', []]];
    }

    /**
     * Benutzer mit mindestens $min Gildencharakteren.
     *
     * @return list<array{0: string, 1: list<int|string>}>
     */
    public static function guildCharacters(int $min): array
    {
        return [[
            'SELECT c2u.userID FROM ' . self::GUILD_CHARACTERS . '
            GROUP BY c2u.userID
            HAVING COUNT(*) >= ?',
            [\max(1, $min)],
        ]];
    }

    /**
     * Benutzer mit mindestens $minCount Gildencharakteren ab Stufe $minLevel, darunter mindestens $minClasses
     * verschiedene Klassen (0 = beliebig; Klasse 0 = unbekannt zählt nicht).
     *
     * @return list<array{0: string, 1: list<int|string>}>
     */
    public static function level(int $minLevel, int $minCount = 1, int $minClasses = 0): array
    {
        $sql = 'SELECT c2u.userID FROM ' . self::GUILD_CHARACTERS . '
            WHERE c.level >= ?
            GROUP BY c2u.userID
            HAVING COUNT(*) >= ?';
        $params = [\max(1, $minLevel), \max(1, $minCount)];
        if ($minClasses > 0) {
            $sql .= ' AND COUNT(DISTINCT NULLIF(c.classID, 0)) >= ?';
            $params[] = $minClasses;
        }

        return [[$sql, $params]];
    }

    /**
     * Benutzer, von denen ein Gildencharakter in den letzten $days Tagen aufgestiegen ist (gespeichert werden Aufstiege
     * höchstens 30 Tage, CharacterStore::LEVEL_UP_AGE).
     *
     * @return list<array{0: string, 1: list<int|string>}>
     */
    public static function levelUp(int $days, int $now): array
    {
        $days = \min(\max(1, $days), self::MAX_LEVEL_DAYS);

        return [[
            'SELECT c2u.userID FROM ' . self::GUILD_CHARACTERS . '
            INNER JOIN wcf1_lootandorder_character_level_up level_up
            ON level_up.characterID = c.characterID
            WHERE level_up.time >= ?',
            [$now - $days * 86400],
        ]];
    }

    /**
     * Benutzer, bei deren Gildencharakteren jede der Rollen $roles vorkommt (Rolle je Charakter, ab 0.9.0), und/oder
     * deren Hauptcharakter in der Gilde die Klasse $classID hat (0 = ohne Klassenprüfung).
     *
     * @param list<string> $roles
     * @return list<array{0: string, 1: list<int|string>}>
     */
    public static function roleClass(array $roles, int $classID): array
    {
        $queries = [];
        $roles = \array_values(\array_unique(\array_filter($roles, [GameData::class, 'isRole'])));
        if ($roles !== []) {
            $queries[] = [
                'SELECT c2u.userID FROM ' . self::GUILD_CHARACTERS . '
                WHERE c2u.role IN (' . self::placeholders(\count($roles)) . ')
                GROUP BY c2u.userID
                HAVING COUNT(DISTINCT c2u.role) = ?',
                [...$roles, \count($roles)],
            ];
        }
        if ($classID > 0) {
            $queries[] = [
                'SELECT c2u.userID FROM ' . self::GUILD_CHARACTERS . '
                WHERE c2u.isMain = 1
                AND c.classID = ?',
                [$classID],
            ];
        }

        return $queries;
    }

    /**
     * Benutzer mit einem Gildencharakter, der den Beruf $professionID (0 = beliebiger Hauptberuf) mit mindestens
     * $minSkill beherrscht.
     *
     * @return list<array{0: string, 1: list<int|string>}>
     */
    public static function profession(int $professionID, int $minSkill): array
    {
        $sql = 'SELECT c2u.userID FROM ' . self::GUILD_CHARACTERS . '
            INNER JOIN wcf1_lootandorder_character_profession profession
            ON profession.characterID = c.characterID
            WHERE profession.skill >= ?';
        $params = [\max(1, $minSkill)];
        if ($professionID > 0) {
            $sql .= ' AND profession.professionID = ?';
            $params[] = $professionID;
        } else {
            $sql .= ' AND profession.isPrimary = 1';
        }

        return [[$sql, $params]];
    }

    /**
     * Benutzer, deren Gildencharaktere zusammen mindestens $minRecipes verschiedene Rezepte kennen, und/oder (bei
     * $unique) ein Rezept, das kein Gildencharakter eines anderen Benutzers und kein Gildencharakter ohne Benutzer
     * kennt. Es zählen nur Rezepte, die das Verzeichnis „Rezepte“ zeigt (mit Reagenzien, `isCraftable`).
     *
     * @return list<array{0: string, 1: list<int|string>}>
     */
    public static function recipes(int $minRecipes, bool $unique): array
    {
        $known = self::GUILD_CHARACTERS . '
            INNER JOIN wcf1_lootandorder_character_recipe character_recipe
            ON character_recipe.characterID = c.characterID
            INNER JOIN wcf1_lootandorder_recipe recipe
            ON recipe.recipeID = character_recipe.recipeID
            AND recipe.isCraftable = 1';
        $queries = [];
        if ($minRecipes > 0) {
            $queries[] = [
                'SELECT c2u.userID FROM ' . $known . '
                GROUP BY c2u.userID
                HAVING COUNT(DISTINCT character_recipe.recipeID) >= ?',
                [$minRecipes],
            ];
        }
        if ($unique) {
            $queries[] = [
                'SELECT c2u.userID FROM ' . $known . '
                WHERE NOT EXISTS (
                    SELECT 1
                    FROM wcf1_lootandorder_character_recipe other_recipe
                    INNER JOIN wcf1_lootandorder_character other_character
                    ON other_character.characterID = other_recipe.characterID
                    AND other_character.guildRank IS NOT NULL
                    LEFT JOIN wcf1_lootandorder_character_to_user other_user
                    ON other_user.characterID = other_recipe.characterID
                    WHERE other_recipe.recipeID = character_recipe.recipeID
                    AND (other_user.userID IS NULL OR other_user.userID <> c2u.userID)
                )',
                [],
            ];
        }

        return $queries;
    }

    /**
     * Benutzer mit einem Gildencharakter in einem der Ränge $ranks (API-Nummern); leer = niemand.
     *
     * @param list<int> $ranks
     * @return list<array{0: string, 1: list<int|string>}>
     */
    public static function rank(array $ranks): array
    {
        $ranks = \array_values(\array_unique(\array_map('intval', $ranks)));
        if ($ranks === []) {
            return [['SELECT c2u.userID FROM ' . self::GUILD_CHARACTERS . ' WHERE 1 = 0', []]];
        }

        return [[
            'SELECT c2u.userID FROM ' . self::GUILD_CHARACTERS . '
            WHERE c.guildRank IN (' . self::placeholders(\count($ranks)) . ')',
            $ranks,
        ]];
    }

    /**
     * API-Rangnummern, die laut Option „Rangnamen“ das Abzeichen $badge tragen (GuildRankNames::badgeFor()).
     *
     * @param array<int, string> $badges aus GuildRankNames::parseBadges()
     * @return list<int>
     */
    public static function ranksWithBadge(array $badges, string $badge): array
    {
        $ranks = [];
        for ($rank = 0; $rank <= GuildRankNames::MAX_RANK; $rank++) {
            if (GuildRankNames::badgeFor($badges, $rank) === $badge) {
                $ranks[] = $rank;
            }
        }

        return $ranks;
    }

    private static function placeholders(int $count): string
    {
        return \implode(', ', \array_fill(0, $count, '?'));
    }
}
