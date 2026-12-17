<?php

namespace wcf\data\lootandorder\recipe;

use wcf\data\DatabaseObjectList;
use wcf\system\WCF;

/**
 * Rezepte, die ein einzelner Charakter laut letztem Armory-Abruf kennt (ab Roster 0.19.0), für die Seite „Rezepte von
 * <Charakter>“, die von der Armory aus verlinkt ist. Gleiche Auswahl wie GuildRecipeList (Rezepte mit Reagenzien und
 * noch nicht abgerufene, ohne Berufszauber wie „Angeln“ selbst), aber ohne Bezug zur Gilde: Die Armory darf auch eigene
 * Charaktere außerhalb der Gilde zeigen (CharacterArmory::canView()), deren Rezepte gehören dann ebenso dazu. Ob der
 * Betrachter den Charakter sehen darf, prüft die Grid View bzw. Seite, nicht diese Liste.
 *
 * @extends DatabaseObjectList<Recipe>
 * @license MIT
 */
class CharacterRecipeList extends DatabaseObjectList
{
    public $className = Recipe::class;

    public function __construct(private readonly int $characterID)
    {
        parent::__construct();

        $alias = $this->getDatabaseTableAlias();
        // Berufsname aus der API (englisch) als Rückfall für Berufe ohne Sprachvariable, wie GuildRecipeList
        $this->sqlSelects = "(
                SELECT  MIN(p.name)
                FROM    wcf1_lootandorder_character_profession p
                WHERE   p.professionID = {$alias}.professionID
            ) AS professionApiName";
        // Join auch für Zählen und Filter; (characterID, recipeID) ist der Primärschlüssel, also eine Zeile je Rezept
        $this->sqlJoins = $this->sqlConditionJoins = "
            INNER JOIN  wcf1_lootandorder_character_recipe character_recipe
            ON          character_recipe.recipeID = {$alias}.recipeID";
        $this->getConditionBuilder()->add('character_recipe.characterID = ?', [$this->characterID]);
        $this->getConditionBuilder()->add("({$alias}.isCraftable = ? OR {$alias}.status = ?)", [1, 'pending']);
    }

    public function getCharacterID(): int
    {
        return $this->characterID;
    }

    #[\Override]
    public function readObjects()
    {
        parent::readObjects();

        Recipe::loadIconTimes($this->objects);
    }

    /**
     * Anzahl der Rezepte dieser Liste je Beruf (Berufs-ID des Katalogs, wie der Filter „Beruf“ der Seite), für die
     * Verweise in der Armory. Berufe ohne gezeigtes Rezept fehlen.
     *
     * @return array<int, int>
     */
    public static function countByProfession(int $characterID): array
    {
        $list = new self($characterID);
        $alias = $list->getDatabaseTableAlias();
        $sql = "SELECT      {$alias}.professionID, COUNT(*) AS recipes
                FROM        {$list->getDatabaseTableName()} {$alias}
                {$list->sqlConditionJoins}
                {$list->getConditionBuilder()}
                GROUP BY    {$alias}.professionID";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute($list->getConditionBuilder()->getParameters());

        return \array_map('intval', $statement->fetchMap('professionID', 'recipes'));
    }
}
