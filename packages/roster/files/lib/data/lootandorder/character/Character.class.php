<?php

namespace wcf\data\lootandorder\character;

use wcf\data\DatabaseObject;
use wcf\data\ITitledLinkObject;
use wcf\page\LootAndOrderCharacterPage;
use wcf\system\request\IRouteController;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;
use wcf\system\lootandorder\ArmoryView;
use wcf\system\lootandorder\GameData;
use wcf\system\lootandorder\GuildRankNames;
use wcf\util\StringUtil;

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
 * @property-read int|null $lastLogin ab 0.14.0: „zuletzt online“ aus dem Profil (Sekunden), null ohne Profilabruf
 * @property-read string|null $verification nur in UserCharacterList
 * @property-read int|null $isMain nur in UserCharacterList und RosterCharacterList
 * @property-read int|null $userID nur in RosterCharacterList (null ohne Besitzer)
 * @property-read string|null $username nur in RosterCharacterList
 * @property-read int|null $specializationID ab 0.9.0, nur in UserCharacterList und RosterCharacterList
 * @property-read string|null $role ab 0.9.0, nur in UserCharacterList und RosterCharacterList
 * @property-read int|null $hideQuests ab 0.28.0, nur in UserCharacterList: offene Quests und (ab 0.39.0) Einstimmung ausgeblendet
 * @property-read int|null $hideStatistics ab 0.29.0, nur in UserCharacterList: nicht in den Bestwerten der Ruhmeshalle genannt
 * @property-read int|null $hideReputation ab 0.38.0, nur in UserCharacterList: Ruf nicht auf der Armory-Seite
 *
 * Ab 0.19.0 ITitledLinkObject statt ILinkableObject (gleiche Methoden), damit die Armory als Brotkrume der Seite
 * „Rezepte von <Charakter>“ dienen kann (PageLocationManager::addParentLocation()).
 *
 * @license MIT
 */
class Character extends DatabaseObject implements IRouteController, ITitledLinkObject
{
    protected static $databaseTableName = 'lootandorder_character';

    protected static $databaseTableIndexName = 'characterID';

    /**
     * Vor- und Nachname wie im Spiel.
     */
    #[\Override]
    public function getTitle(): string
    {
        return $this->surname !== '' ? $this->name . ' ' . $this->surname : $this->name;
    }

    /**
     * Armory-Seite des Charakters (ab 0.8.0), z. B. `index.php?loot-and-order-character/12-vorname-nachname/`.
     * Ob der Betrachter sie sehen darf, entscheidet CharacterArmory::canView().
     */
    #[\Override]
    public function getLink(): string
    {
        return LinkHandler::getInstance()->getControllerLink(LootAndOrderCharacterPage::class, ['object' => $this]);
    }

    /**
     * Wie getLink(), immer zum Frontend (für Links aus dem ACP).
     */
    public function getFrontendLink(): string
    {
        return LinkHandler::getInstance()->getControllerLink(
            LootAndOrderCharacterPage::class,
            ['object' => $this, 'forceFrontend' => true]
        );
    }

    #[\Override]
    public function getObjectID()
    {
        return $this->characterID;
    }

    /**
     * Ob der Charakter die eingestellte Höchststufe erreicht hat (GameData::maxLevel(); ab 0.25.0).
     */
    public function isMaxLevel(): bool
    {
        return $this->level >= GameData::maxLevel();
    }

    public function getClassName(): string
    {
        return $this->getLabel('class', $this->classID);
    }

    public function getRaceName(): string
    {
        return $this->getLabel('race', $this->raceID);
    }

    /**
     * Gewählte Spezialisierung (ab 0.9.0), nur wenn sie zur Klasse gehört; sonst null.
     */
    public function getSpecializationID(): ?int
    {
        $id = $this->specializationID ?? null;
        if ($id === null || !\in_array((int)$id, GameData::specializationIDs($this->classID), true)) {
            return null;
        }

        return (int)$id;
    }

    /**
     * Name der gewählten Spezialisierung (Sprachvariable wcf.lootandorder.specialization.<id>); leer ohne Auswahl.
     */
    public function getSpecializationName(): string
    {
        $id = $this->getSpecializationID();

        return $id !== null ? $this->getLabel('specialization', $id) : '';
    }

    /**
     * Adresse des Symbols der gewählten Spezialisierung (ab 0.20.0, vom Gildenabgleich gespeichert); null ohne Auswahl
     * oder solange das Symbol noch nicht abgerufen wurde.
     */
    public function getSpecializationIconUrl(): ?string
    {
        return ArmoryView::specializationIconUrl($this->getSpecializationID());
    }

    /**
     * Gewählte Rolle (GameData::ROLES, ab 0.9.0), nur wenn sie zur Klasse bzw. Spezialisierung passt; sonst null.
     */
    public function getRole(): ?string
    {
        $role = $this->role ?? null;
        if ($role === null || !\in_array($role, GameData::roles($this->classID, $this->getSpecializationID()), true)) {
            return null;
        }

        return $role;
    }

    /**
     * Name der Rolle (Sprachvariable wcf.lootandorder.role.<rolle>); leer ohne Rolle. Nicht HTML-kodiert.
     */
    public function getRoleLabel(): string
    {
        $role = $this->getRole();

        return $role !== null ? WCF::getLanguage()->get('wcf.lootandorder.role.' . $role) : '';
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
     * Rang-Badge laut Option „Rangnamen“ (ab 0.12.0): leadership („GL“), officer („Offi“) oder null; ohne Rang (nicht
     * in der Gilde) nie ein Badge.
     */
    public function getRankBadge(): ?string
    {
        return $this->guildRank !== null ? GuildRankNames::getBadge((int)$this->guildRank) : null;
    }

    /**
     * HTML des Rang-Badges (ab 0.12.0), an allen Stellen gleich: Kürzel sichtbar, voller Begriff als Tooltip und als
     * Text für Screenreader; leer ohne Badge. Steht hinter dem Charakternamen, mit führendem Leerzeichen.
     */
    public function getRankBadgeHtml(): string
    {
        $badge = $this->getRankBadge();
        if ($badge === null) {
            return '';
        }
        $language = WCF::getLanguage();
        $title = StringUtil::encodeHTML($language->get('wcf.lootandorder.rankBadge.' . $badge . '.title'));

        return ' <span class="badge lootAndOrderRankBadge lootAndOrderRankBadge--' . $badge . '" title="' . $title . '">'
            . StringUtil::encodeHTML($language->get('wcf.lootandorder.rankBadge.' . $badge))
            . '<span class="lootAndOrderRankBadge__text"> (' . $title . ')</span></span>';
    }

    /**
     * Sprachvariable wcf.lootandorder.class.<id> / wcf.lootandorder.race.<id> / wcf.lootandorder.specialization.<id>
     * (IDs aus dem statischen Index, docs/blizzard-api-forever.md); unbekannte IDs als Zahl.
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
