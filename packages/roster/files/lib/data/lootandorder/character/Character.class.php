<?php

namespace wcf\data\lootandorder\character;

use wcf\data\DatabaseObject;
use wcf\system\WCF;
use wcf\system\lootandorder\GuildRankNames;

/**
 * Ein Charakter aus der Blizzard-API (Tabelle wcf1_lootandorder_character).
 *
 * @property-read int $characterID
 * @property-read string $region
 * @property-read int $blizzardCharacterID
 * @property-read string $slug
 * @property-read string $name
 * @property-read string $surname
 * @property-read int $level
 * @property-read int $classID
 * @property-read int $raceID
 * @property-read string $faction
 * @property-read int|null $guildRank
 * @property-read int $lastRosterSeen
 * @property-read int $rosterMissingCount
 * @property-read int $lastUpdate
 * @property-read int $time
 * @property-read string|null $verification nur in UserCharacterList
 * @property-read int|null $isMain nur in UserCharacterList und RosterCharacterList
 * @property-read int|null $userID nur in RosterCharacterList (null ohne Besitzer)
 * @property-read string|null $username nur in RosterCharacterList
 *
 * @license MIT
 */
class Character extends DatabaseObject
{
    protected static $databaseTableName = 'lootandorder_character';

    protected static $databaseTableIndexName = 'characterID';

    /**
     * Vor- und Nachname wie im Spiel.
     */
    public function getTitle(): string
    {
        return $this->surname !== '' ? $this->name . ' ' . $this->surname : $this->name;
    }

    public function getClassName(): string
    {
        return $this->getLabel('class', $this->classID);
    }

    public function getRaceName(): string
    {
        return $this->getLabel('race', $this->raceID);
    }

    public function isInGuild(): bool
    {
        return $this->guildRank !== null;
    }

    /**
     * Rang als Text: Name aus der Option „Rangnamen“ (ab 0.7.0), sonst 0 = Gildenmeister bzw. „Rang n“ (die API
     * liefert keine Rangnamen); leer ohne Rang. Nicht HTML-kodiert.
     */
    public function getGuildRankLabel(): string
    {
        if ($this->guildRank === null) {
            return '';
        }

        return GuildRankNames::getLabel((int)$this->guildRank);
    }

    /**
     * Sprachvariable wcf.lootandorder.class.<id> / wcf.lootandorder.race.<id> (IDs aus dem statischen Index,
     * docs/blizzard-api-forever.md); unbekannte IDs als Zahl.
     */
    private function getLabel(string $type, int $id): string
    {
        if ($id <= 0) {
            return '';
        }

        $item = "wcf.lootandorder.{$type}.{$id}";
        $value = WCF::getLanguage()->get($item, true);

        return $value !== '' ? $value : (string)$id;
    }
}
