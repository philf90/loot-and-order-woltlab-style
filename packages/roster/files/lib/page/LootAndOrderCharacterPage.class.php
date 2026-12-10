<?php

namespace wcf\page;

use wcf\data\lootandorder\character\Character;
use wcf\data\user\UserProfile;
use wcf\system\cache\runtime\UserProfileRuntimeCache;
use wcf\system\exception\IllegalLinkException;
use wcf\system\exception\PermissionDeniedException;
use wcf\system\lootandorder\ArmoryView;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\CharacterArmory;
use wcf\system\lootandorder\GuildRosterSync;
use wcf\system\WCF;

/**
 * Armory eines Charakters (ab 0.8.0): Kopf mit Avatar und Kennzahlen, Ausrüstung um das Ganzkörperbild mit
 * Item-Tooltips, Werte, Talente und Berufe. Aufbau nach der Karte „WoW Arsenal“ der Home-Assistant-Integration
 * „WoW Charakter“ (HA-WOW 0.35.0), angepasst an WoW Forever und an das Forum. Seit 0.8.3 liegen Aufbereitung
 * (ArmoryView) und Markup (__lootAndOrderArmoryDoll, __lootAndOrderArmoryPanels) getrennt, damit das Bewerbungspaket
 * sie mitnutzt; Ausgabe dieser Seite unverändert.
 *
 * Sichtbarkeit wie CharacterArmory::canView(): Gildenmitglieder mit dem Roster-Recht, Charaktere außerhalb der
 * Gilde nur für den verknüpften Benutzer. Unbekannte und fremde Charaktere außerhalb der Gilde ergeben 404, damit die
 * Seite nicht verrät, welche Charaktere ein Benutzer verknüpft hat.
 *
 * @license MIT
 */
class LootAndOrderCharacterPage extends AbstractPage
{
    public int $characterID = 0;

    public Character $character;

    public ?int $ownerUserID = null;

    public ?UserProfile $owner = null;

    /**
     * @var array{data: ?array, lastFetch: int, status: string, refreshed: bool}
     */
    public array $armory;

    #[\Override]
    public function readParameters()
    {
        parent::readParameters();

        if (isset($_REQUEST['id'])) {
            $this->characterID = (int)$_REQUEST['id'];
        }
    }

    #[\Override]
    public function readData()
    {
        parent::readData();

        $this->character = new Character($this->characterID);
        if (!$this->character->characterID || $this->character->region !== BlizzardApiClient::getRegion()) {
            throw new IllegalLinkException();
        }

        $this->ownerUserID = CharacterArmory::getOwnerUserID($this->character->characterID);
        if (!CharacterArmory::canViewCurrentUser($this->character, $this->ownerUserID)) {
            if ($this->character->isInGuild()) {
                throw new PermissionDeniedException();
            }

            throw new IllegalLinkException();
        }

        $this->armory = (new CharacterArmory())->get($this->character);
        if ($this->armory['refreshed']) {
            // der Abruf kann Stufe, Name usw. aktualisiert haben
            $this->character = new Character($this->characterID);
        }
        // {user object=…} im Template verlangt ein UserProfile
        $this->owner = $this->ownerUserID !== null
            ? UserProfileRuntimeCache::getInstance()->getObject($this->ownerUserID)
            : null;
        $this->canonicalURL = $this->character->getLink();
    }

    #[\Override]
    public function assignVariables()
    {
        parent::assignVariables();

        $data = $this->armory['data'];
        $id = $this->character->characterID;
        $imageTimes = CharacterArmory::getImageTimes(\array_merge(
            ["character-{$id}-avatar", "character-{$id}-main"],
            ArmoryView::itemImageKeys($data['items'] ?? [])
        ));

        WCF::getTPL()->assign([
            'character' => $this->character,
            'owner' => $this->owner,
            'isOwnCharacter' => $this->ownerUserID !== null && $this->ownerUserID === (int)WCF::getUser()->userID,
            'guildSynced' => GuildRosterSync::hasSucceeded(),
            'armory' => $data,
            'armoryStatus' => $this->armory['status'],
            'armoryLastFetch' => $this->armory['lastFetch'],
            'avatarUrl' => ArmoryView::imageUrl("character-{$id}-avatar", $imageTimes),
            'figureUrl' => ArmoryView::imageUrl("character-{$id}-main", $imageTimes),
        ] + ArmoryView::variables($data, $imageTimes));
    }
}
