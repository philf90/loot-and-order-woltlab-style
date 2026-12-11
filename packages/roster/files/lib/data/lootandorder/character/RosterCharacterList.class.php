<?php

namespace wcf\data\lootandorder\character;

/**
 * Gildenmitglieder laut letztem Gildenabgleich (`guildRank` gesetzt) in einer Region, mit Besitzer, falls ein Benutzer
 * den Charakter verknüpft hat (`userID`, `username`, `isMain`). Grundlage der Roster-Seite.
 *
 * @license MIT
 */
class RosterCharacterList extends CharacterList
{
    public function __construct(string $region)
    {
        parent::__construct();

        $alias = $this->getDatabaseTableAlias();
        $this->sqlSelects = 'character_to_user.userID, character_to_user.isMain, character_to_user.specializationID, character_to_user.role, user_table.username';
        // ein Besitzer je Charakter (Primärschlüssel characterID); Join auch für Zählen und Filter (Spieler, Sortierung)
        $this->sqlJoins = $this->sqlConditionJoins = "
            LEFT JOIN   wcf1_lootandorder_character_to_user character_to_user
            ON          character_to_user.characterID = {$alias}.characterID
            LEFT JOIN   wcf1_user user_table
            ON          user_table.userID = character_to_user.userID";
        $this->getConditionBuilder()->add("{$alias}.region = ?", [$region]);
        $this->getConditionBuilder()->add("{$alias}.guildRank IS NOT NULL");
    }
}
