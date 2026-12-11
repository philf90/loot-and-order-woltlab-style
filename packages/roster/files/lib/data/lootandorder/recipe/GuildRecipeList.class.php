<?php

namespace wcf\data\lootandorder\recipe;

use wcf\data\DatabaseObjectList;
use wcf\data\lootandorder\character\Character;
use wcf\system\cache\runtime\UserProfileRuntimeCache;
use wcf\system\lootandorder\CharacterArmory;
use wcf\system\WCF;

/**
 * Rezepte, die mindestens ein Gildenmitglied laut letztem Gildenabgleich (`guildRank` gesetzt) in einer Region kennt,
 * mit der Anzahl dieser Charaktere (`knownCount`). Gezeigt werden herstellbare Rezepte (mit Reagenzien) und noch nicht
 * abgerufene (`pending`, deren Reagenzien noch unbekannt sind); Berufszauber wie Angeln oder Bergbau entfallen nach dem
 * Abruf (docs/roster-0.11.0-plan.md §4, Nachtrag). Grundlage der Seite „Rezepte“ (ab Roster 0.11.0).
 *
 * Nach readObjects() trägt jedes Rezept die Charaktere der Gilde, die es kennen, mit Besitzer, und den Zeitpunkt des
 * gespeicherten Symbols (je ein Abruf für die sichtbaren Zeilen).
 *
 * @extends DatabaseObjectList<Recipe>
 * @license MIT
 */
class GuildRecipeList extends DatabaseObjectList
{
    public $className = Recipe::class;

    public function __construct(private readonly string $region)
    {
        parent::__construct();

        // die Region stammt aus BlizzardApiClient::getRegion() (eu, us, kr, tw); geprüft, weil sie im Join steht
        if (!\preg_match('~^[a-z]{2}$~', $region)) {
            throw new \InvalidArgumentException("Invalid region '{$region}'");
        }

        $alias = $this->getDatabaseTableAlias();
        // Berufsname aus der API (englisch) als Rückfall für Berufe ohne Sprachvariable (ArmoryView::professionName())
        $this->sqlSelects = "known.knownCount, (
                SELECT  MIN(p.name)
                FROM    wcf1_lootandorder_character_profession p
                WHERE   p.professionID = {$alias}.professionID
            ) AS professionApiName";
        // Join auch für Zählen und Filter: begrenzt auf Rezepte der Gilde
        $this->sqlJoins = $this->sqlConditionJoins = "
            INNER JOIN  (
                            SELECT      cr.recipeID, COUNT(*) AS knownCount
                            FROM        wcf1_lootandorder_character_recipe cr
                            INNER JOIN  wcf1_lootandorder_character c
                            ON          c.characterID = cr.characterID
                            WHERE       c.region = '{$region}'
                                    AND c.guildRank IS NOT NULL
                            GROUP BY    cr.recipeID
                        ) known
            ON          known.recipeID = {$alias}.recipeID";
        $this->getConditionBuilder()->add("({$alias}.isCraftable = ? OR {$alias}.status = ?)", [1, 'pending']);
    }

    #[\Override]
    public function readObjects()
    {
        parent::readObjects();

        if ($this->objects === []) {
            return;
        }

        $recipeIDs = \array_keys($this->objects);
        $sql = "SELECT      cr.recipeID, c.characterID, c.name, c.surname, c.slug, c.classID, c.level,
                            character_to_user.userID, character_to_user.isMain, user_table.username
                FROM        wcf1_lootandorder_character_recipe cr
                INNER JOIN  wcf1_lootandorder_character c
                ON          c.characterID = cr.characterID
                LEFT JOIN   wcf1_lootandorder_character_to_user character_to_user
                ON          character_to_user.characterID = c.characterID
                LEFT JOIN   wcf1_user user_table
                ON          user_table.userID = character_to_user.userID
                WHERE       cr.recipeID IN (?" . \str_repeat(',?', \count($recipeIDs) - 1) . ")
                        AND c.region = ?
                        AND c.guildRank IS NOT NULL
                ORDER BY    c.name, c.characterID";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([...$recipeIDs, $this->region]);

        $knownBy = [];
        while ($row = $statement->fetchArray()) {
            $knownBy[(int)$row['recipeID']][] = [
                'character' => new Character(null, [
                    'characterID' => $row['characterID'],
                    'name' => $row['name'],
                    'surname' => $row['surname'],
                    'slug' => $row['slug'],
                    'classID' => $row['classID'],
                    'level' => $row['level'],
                ]),
                'userID' => $row['userID'] !== null ? (int)$row['userID'] : null,
                'username' => $row['username'],
                'isMain' => (bool)$row['isMain'],
            ];
        }
        $iconTimes = CharacterArmory::getImageTimes(\array_values(\array_filter(\array_map(
            static fn (Recipe $recipe) => $recipe->getIconKey(),
            $this->objects
        ))));
        UserProfileRuntimeCache::getInstance()->cacheObjectIDs(\array_values(\array_unique(\array_filter(\array_map(
            static fn (array $entry) => $entry['userID'],
            \array_merge([], ...\array_values($knownBy))
        )))));
        foreach ($this->objects as $recipeID => $recipe) {
            $recipe->setKnownBy($knownBy[$recipeID] ?? []);
            $key = $recipe->getIconKey();
            $recipe->setIconTime($key !== null ? ($iconTimes[$key] ?? null) : null);
        }
    }
}
