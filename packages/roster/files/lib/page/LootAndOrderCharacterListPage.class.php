<?php

namespace wcf\page;

use wcf\action\LootAndOrderAvatarSuggestionAction;
use wcf\action\LootAndOrderBattleNetAction;
use wcf\action\LootAndOrderBattleNetDisconnectAction;
use wcf\action\LootAndOrderCharacterMainAction;
use wcf\data\lootandorder\character\Character;
use wcf\data\lootandorder\character\UserCharacterList;
use wcf\form\LootAndOrderCharacterEditForm;
use wcf\system\lootandorder\AvatarProfile;
use wcf\system\lootandorder\AvatarSuggestion;
use wcf\system\lootandorder\login\BattleNetLogin;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\CharacterStore;
use wcf\system\lootandorder\GuildRosterSync;
use wcf\system\lootandorder\ProfileRefresh;
use wcf\system\menu\user\UserMenu;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;

/**
 * „Meine Charaktere“: verknüpfte Charaktere des angemeldeten Benutzers, Battle.net verknüpfen/aktualisieren/trennen.
 *
 * @license MIT
 */
class LootAndOrderCharacterListPage extends AbstractPage
{
    /**
     * @inheritDoc
     */
    public $loginRequired = true;

    public UserCharacterList $characterList;

    public bool $hasAccount = false;

    /**
     * @var array{characters: int, wowAccounts: int}|null
     */
    public ?array $linkResult = null;

    public bool $unlinked = false;

    /**
     * Ergebnis der Main-Auswahl: 'saved', 'removed' oder null.
     */
    public ?string $mainResult = null;

    /**
     * Charakter, dessen Spezialisierung und Rolle gerade gespeichert wurden (ab 0.9.0).
     */
    public ?Character $editedCharacter = null;

    /**
     * Vorschlag für Volk und Klasse im Profil (ab 0.17.0, O6): Charakter und Zielwerte, null ohne Abweichung.
     *
     * @var array{character: Character, race: string, class: string}|null
     */
    public ?array $avatarSuggestion = null;

    /**
     * Volk und Klasse wurden gerade aus dem Vorschlag übernommen (ab 0.17.0).
     */
    public bool $avatarSuggestionSaved = false;

    #[\Override]
    public function readData()
    {
        parent::readData();

        $userID = WCF::getUser()->userID;
        $this->characterList = new UserCharacterList($userID);
        $this->characterList->readObjects();
        $this->hasAccount = CharacterStore::hasAccount($userID);

        $result = WCF::getSession()->getVar(LootAndOrderBattleNetAction::SESSION_RESULT);
        if (\is_array($result)) {
            $this->linkResult = $result + ['kept' => 0];
            WCF::getSession()->unregister(LootAndOrderBattleNetAction::SESSION_RESULT);
        }
        if (WCF::getSession()->getVar(LootAndOrderBattleNetDisconnectAction::SESSION_RESULT)) {
            $this->unlinked = true;
            WCF::getSession()->unregister(LootAndOrderBattleNetDisconnectAction::SESSION_RESULT);
        }
        $mainResult = WCF::getSession()->getVar(LootAndOrderCharacterMainAction::SESSION_RESULT);
        if ($mainResult === 'saved' || $mainResult === 'removed') {
            $this->mainResult = $mainResult;
            WCF::getSession()->unregister(LootAndOrderCharacterMainAction::SESSION_RESULT);
        }
        $editedID = WCF::getSession()->getVar(LootAndOrderCharacterEditForm::SESSION_RESULT);
        if ($editedID !== null) {
            WCF::getSession()->unregister(LootAndOrderCharacterEditForm::SESSION_RESULT);
            $this->editedCharacter = $this->characterList->search((int)$editedID);
        }
        if (WCF::getSession()->getVar(LootAndOrderAvatarSuggestionAction::SESSION_RESULT)) {
            $this->avatarSuggestionSaved = true;
            WCF::getSession()->unregister(LootAndOrderAvatarSuggestionAction::SESSION_RESULT);
        }
        $this->avatarSuggestion = AvatarProfile::forUser(WCF::getUser(), $this->characterList);
    }

    #[\Override]
    public function assignVariables()
    {
        parent::assignVariables();

        WCF::getTPL()->assign([
            'characterList' => $this->characterList,
            'hasAccount' => $this->hasAccount,
            // ab 0.16.0: Konto meldet sich mit Battle.net an (Modell A); Hinweis zum Aufheben der Verknüpfung
            'hasBattleNetLogin' => BattleNetLogin::isOwnAuthData((string)WCF::getUser()->authData),
            'isConfigured' => BlizzardApiClient::isConfigured(),
            // ohne erfolgreichen Gildenabgleich ist „nicht in der Gilde“ unbekannt (Anzeige „noch nicht abgeglichen“)
            'guildSynced' => GuildRosterSync::hasSucceeded(),
            'expireDays' => intdiv(ProfileRefresh::EXPIRE_AGE, 86400),
            'linkResult' => $this->linkResult,
            'unlinked' => $this->unlinked,
            'mainResult' => $this->mainResult,
            'editedCharacter' => $this->editedCharacter,
            'avatarSuggestion' => $this->avatarSuggestion,
            'avatarSuggestionSaved' => $this->avatarSuggestionSaved,
            'avatarSuggestionRace' => $this->avatarSuggestion !== null
                ? AvatarProfile::getLabel(AvatarSuggestion::RACE_OPTION, $this->avatarSuggestion['race'])
                : '',
            'avatarSuggestionClass' => $this->avatarSuggestion !== null
                ? AvatarProfile::getLabel(AvatarSuggestion::CLASS_OPTION, $this->avatarSuggestion['class'])
                : '',
            'avatarSuggestionLink' => LinkHandler::getInstance()->getControllerLink(
                LootAndOrderAvatarSuggestionAction::class
            ),
            'mainLink' => LinkHandler::getInstance()->getControllerLink(LootAndOrderCharacterMainAction::class),
            'connectLink' => LinkHandler::getInstance()->getControllerLink(LootAndOrderBattleNetAction::class),
            'disconnectLink' => LinkHandler::getInstance()->getControllerLink(
                LootAndOrderBattleNetDisconnectAction::class
            ),
        ]);
    }

    #[\Override]
    public function show()
    {
        UserMenu::getInstance()->setActiveMenuItem('wcf.user.menu.profile.lootAndOrderCharacters');

        parent::show();
    }
}
