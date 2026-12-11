<?php

namespace wcf\data\lootandorder\profession;

use wcf\data\DatabaseObjectList;

/**
 * Berufe der Gildenmitglieder laut letztem Gildenabgleich (`guildRank` gesetzt) in einer Region, mit Name, Klasse und
 * Stufe des Charakters und dem Besitzer, falls ein Benutzer den Charakter verknüpft hat. Grundlage der Seite „Berufe“
 * (ab Roster 0.10.0).
 *
 * @extends DatabaseObjectList<CharacterProfession>
 * @license MIT
 */
class GuildProfessionList extends DatabaseObjectList
{
    public $className = CharacterProfession::class;

    public function __construct(string $region)
    {
        parent::__construct();

        $alias = $this->getDatabaseTableAlias();
        $this->sqlSelects = 'lootandorder_character.name AS characterName, lootandorder_character.surname AS characterSurname, '
            . 'lootandorder_character.slug, lootandorder_character.classID, lootandorder_character.level, '
            . 'lootandorder_character.guildRank, '
            . 'character_to_user.userID, character_to_user.isMain, user_table.username';
        // Join auch für Zählen und Filter (Gildenzugehörigkeit, Spieler, Sortierung nach Name)
        $this->sqlJoins = $this->sqlConditionJoins = "
            INNER JOIN  wcf1_lootandorder_character lootandorder_character
            ON          lootandorder_character.characterID = {$alias}.characterID
            LEFT JOIN   wcf1_lootandorder_character_to_user character_to_user
            ON          character_to_user.characterID = {$alias}.characterID
            LEFT JOIN   wcf1_user user_table
            ON          user_table.userID = character_to_user.userID";
        $this->getConditionBuilder()->add('lootandorder_character.region = ?', [$region]);
        $this->getConditionBuilder()->add('lootandorder_character.guildRank IS NOT NULL');
    }
}
