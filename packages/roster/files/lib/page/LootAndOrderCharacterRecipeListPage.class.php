<?php

namespace wcf\page;

use wcf\data\lootandorder\character\Character;
use wcf\system\exception\IllegalLinkException;
use wcf\system\exception\PermissionDeniedException;
use wcf\system\gridView\user\LootAndOrderRecipeGridView;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\CharacterArmory;
use wcf\system\page\PageLocationManager;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;

/**
 * Rezepte eines Charakters (ab Roster 0.19.0), verlinkt aus dem Berufe-Block seiner Armory: dieselbe Tabelle wie die
 * Seite „Rezepte“ (LootAndOrderRecipeGridView), fest auf den Charakter beschränkt. Sichtbarkeit und Fehler wie
 * LootAndOrderCharacterPage: unbekannter Charakter oder fremde Region → 404; Gildenmitglied ohne Recht → 403; fremder
 * Charakter außerhalb der Gilde → 404 (verrät nicht, dass es ihn gibt).
 *
 * @license MIT
 * @extends AbstractGridViewPage<LootAndOrderRecipeGridView>
 */
class LootAndOrderCharacterRecipeListPage extends AbstractGridViewPage
{
    public int $characterID = 0;

    public Character $character;

    #[\Override]
    public function readParameters()
    {
        parent::readParameters();

        if (isset($_REQUEST['id'])) {
            $this->characterID = (int)$_REQUEST['id'];
        }

        $this->character = new Character($this->characterID);
        if (!$this->character->characterID || $this->character->region !== BlizzardApiClient::getRegion()) {
            throw new IllegalLinkException();
        }
        if (!CharacterArmory::canViewCurrentUser(
            $this->character,
            CharacterArmory::getOwnerUserID($this->character->characterID)
        )) {
            if ($this->character->isInGuild()) {
                throw new PermissionDeniedException();
            }

            throw new IllegalLinkException();
        }

        $this->canonicalURL = LinkHandler::getInstance()->getControllerLink(static::class, ['object' => $this->character]);
    }

    #[\Override]
    protected function createGridView(): LootAndOrderRecipeGridView
    {
        return new LootAndOrderRecipeGridView($this->character->characterID);
    }

    #[\Override]
    protected function getBaseUrlParameters(): array
    {
        return ['object' => $this->character];
    }

    #[\Override]
    public function assignVariables()
    {
        parent::assignVariables();

        // Brotkrumen: Roster (Elternseite laut page.xml, wie bei der Armory) → Armory des Charakters
        PageLocationManager::getInstance()->addParentLocation(
            'de.pf90.lootandorder.roster.Character',
            $this->character->characterID,
            $this->character
        );

        WCF::getTPL()->assign([
            'character' => $this->character,
        ]);
    }
}
