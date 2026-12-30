<?php

namespace wcf\page;

use wcf\data\lootandorder\character\Character;
use wcf\data\lootandorder\recipe\CharacterRecipeList;
use wcf\data\user\UserProfile;
use wcf\system\cache\runtime\UserProfileRuntimeCache;
use wcf\system\exception\IllegalLinkException;
use wcf\system\exception\PermissionDeniedException;
use wcf\system\lootandorder\CharacterSelection;
use wcf\system\lootandorder\ArmoryImages;
use wcf\system\lootandorder\ArmoryView;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\CharacterArmory;
use wcf\system\lootandorder\CharacterReputation;
use wcf\system\lootandorder\GuildRosterSync;
use wcf\system\lootandorder\RaidReadiness;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;

/**
 * Armory eines Charakters (ab 0.8.0): Kopf mit Avatar und Kennzahlen, Ausrüstung um das Ganzkörperbild mit
 * Item-Tooltips, Werte, Talente und Berufe. Aufbau nach der Karte „WoW Arsenal“ der Home-Assistant-Integration
 * „WoW Charakter“ (HA-WOW 0.35.0), angepasst an WoW Forever und an das Forum. Seit 0.8.3 liegen Aufbereitung
 * (ArmoryView) und Markup (__lootAndOrderArmoryDoll, __lootAndOrderArmoryPanels) getrennt, damit das Bewerbungspaket
 * sie mitnutzt; Ausgabe dieser Seite unverändert. Seit 0.9.0 zeigt der Kopf Klassen- und Volks-Symbol sowie Rolle und
 * Spezialisierung, die der Besitzer gewählt hat.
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
        // Rolle und Spezialisierung des Besitzers (ab 0.9.0) stehen in der Zuordnung, nicht in der Charaktertabelle
        $selection = CharacterSelection::getRoleSelection($this->characterID);
        if ($selection !== null) {
            $this->character = new Character(null, [
                'specializationID' => $selection['specializationID'],
                'role' => $selection['role'],
            ] + $this->character->getData());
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
        $imageTimes = ArmoryImages::getTimes(\array_merge(
            ["character-{$id}-avatar", "character-{$id}-main"],
            ArmoryView::itemImageKeys($data['items'] ?? []),
            ArmoryImages::gameIconKeys([$this->character->classID], [$this->character->raceID])
        ));

        $view = ArmoryView::variables($data, $imageTimes);
        // ab 0.19.0: Verweise vom Berufe-Block auf „Rezepte von <Charakter>“, je Beruf mit vorgewähltem Filter „Beruf“.
        // Fertige Adressen statt $character im Template: __lootAndOrderArmoryPanels nutzt auch das Bewerbungspaket, das
        // keinen Charakter übergibt; ohne diese Werte bleibt der Block dort wie bisher.
        $recipeCounts = CharacterRecipeList::countByProfession($id);
        $recipeListParameters = ['object' => $this->character];
        foreach ($view['professions'] as &$profession) {
            $professionID = $profession['id'] ?? null;
            if (\is_int($professionID) && isset($recipeCounts[$professionID])) {
                $profession['recipeCount'] = $recipeCounts[$professionID];
                $profession['recipeUrl'] = LinkHandler::getInstance()->getControllerLink(
                    LootAndOrderCharacterRecipeListPage::class,
                    $recipeListParameters,
                    'filters[professionID]=' . $professionID
                );
            }
        }
        unset($profession);

        $isOwn = $this->ownerUserID !== null && $this->ownerUserID === (int)WCF::getUser()->userID;
        WCF::getTPL()->assign([
            'character' => $this->character,
            'owner' => $this->owner,
            'isOwnCharacter' => $isOwn,
            'guildSynced' => GuildRosterSync::hasSucceeded(),
            'armory' => $data,
            'armoryStatus' => $this->armory['status'],
            'armoryLastFetch' => $this->armory['lastFetch'],
            'avatarUrl' => ArmoryView::imageUrl("character-{$id}-avatar", $imageTimes),
            'figureUrl' => ArmoryView::imageUrl("character-{$id}-main", $imageTimes),
            'classIconUrl' => ArmoryView::imageUrl('class-' . $this->character->classID, $imageTimes),
            'raceIconUrl' => ArmoryView::imageUrl('race-' . $this->character->raceID, $imageTimes),
            // ab 0.38.0; ohne diesen Wert (Bewerbungspaket) fehlt der Block
            'reputationGroups' => CharacterReputation::canView($this->character) ? CharacterReputation::getGroups($id) : [],
            // ab 0.39.0, ebenso
            'raidReadiness' => RaidReadiness::getForCharacter($this->character, $isOwn, $data),
            'recipeCountTotal' => \array_sum($recipeCounts),
            'recipeListUrl' => LinkHandler::getInstance()->getControllerLink(
                LootAndOrderCharacterRecipeListPage::class,
                $recipeListParameters
            ),
        ] + $view);
    }
}
