<?php

namespace wcf\data\lootandorder\profession;

use wcf\data\DatabaseObject;
use wcf\data\lootandorder\character\Character;
use wcf\system\lootandorder\ArmoryView;

/**
 * Ein Beruf eines Roster-Charakters (Tabelle wcf1_lootandorder_character_profession, ab Roster 0.10.0), geschrieben
 * beim Armory-Abruf (CharacterArmory::storeProfessions()). In GuildProfessionList mit den Angaben des Charakters und
 * seines Besitzers.
 *
 * @property-read int $characterProfessionID
 * @property-read int $characterID
 * @property-read int $professionID
 * @property-read string $name Name aus der API (englisch), nur für Berufe ohne Sprachvariable
 * @property-read int $skill
 * @property-read int $maxSkill
 * @property-read int $isPrimary
 * @property-read int $time
 * @property-read string|null $characterName nur in GuildProfessionList
 * @property-read string|null $characterSurname nur in GuildProfessionList
 * @property-read string|null $slug nur in GuildProfessionList
 * @property-read int|null $classID nur in GuildProfessionList
 * @property-read int|null $level nur in GuildProfessionList
 * @property-read int|null $guildRank nur in GuildProfessionList (ab 0.12.0)
 * @property-read int|null $userID nur in GuildProfessionList (null ohne Besitzer)
 * @property-read string|null $username nur in GuildProfessionList
 * @property-read int|null $isMain nur in GuildProfessionList
 *
 * @license MIT
 */
class CharacterProfession extends DatabaseObject
{
    protected static $databaseTableName = 'lootandorder_character_profession';

    protected static $databaseTableIndexName = 'characterProfessionID';

    /**
     * Name des Berufs in der Sprache des Betrachters (Sprachvariable), sonst der Name aus der API. Nicht HTML-kodiert.
     */
    public function getProfessionName(): string
    {
        return ArmoryView::professionName($this->professionID, $this->name);
    }

    /**
     * Anteil der Fertigkeit am Höchstwert der aktuellen Stufe in Prozent (0–100).
     */
    public function getSkillPercent(): int
    {
        return $this->maxSkill > 0 ? \min(100, (int)\round(100 * $this->skill / $this->maxSkill)) : 0;
    }

    /**
     * Der Charakter mit den Feldern aus der Liste (für Titel und Verweis auf die Armory).
     */
    public function getCharacter(): Character
    {
        return new Character(null, [
            'characterID' => $this->characterID,
            'name' => $this->characterName ?? '',
            'surname' => $this->characterSurname ?? '',
            'slug' => $this->slug ?? '',
            'classID' => $this->classID ?? 0,
            'level' => $this->level ?? 0,
            // ab 0.12.0 für das Rang-Badge
            'guildRank' => $this->guildRank,
        ]);
    }
}
