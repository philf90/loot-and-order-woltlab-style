<?php

namespace wcf\action;

use wcf\data\lootandorder\character\UserCharacterList;
use wcf\page\LootAndOrderCharacterListPage;
use wcf\system\exception\IllegalLinkException;
use wcf\system\lootandorder\AvatarProfile;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;
use wcf\util\HeaderUtil;

/**
 * Übernimmt Volk und Klasse aus dem Vorschlag auf „Meine Charaktere“ ins Profil (O6, Roster 0.17.0, A3).
 *
 * Nur per POST mit Sicherheitstoken. Die Werte kommen nicht aus der Anfrage: Die Aktion berechnet den Vorschlag wie die
 * Seite neu (AvatarProfile::forUser()) und speichert ihn nur, wenn das Profil noch abweicht.
 *
 * @license MIT
 */
final class LootAndOrderAvatarSuggestionAction extends AbstractSecureAction
{
    public const SESSION_RESULT = 'de.pf90.lootandorder.roster.avatarSuggestionResult';

    /**
     * @inheritDoc
     */
    public $loginRequired = true;

    #[\Override]
    public function readParameters()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            throw new IllegalLinkException();
        }

        parent::readParameters();
    }

    #[\Override]
    public function execute()
    {
        parent::execute();

        $user = WCF::getUser();
        $characterList = new UserCharacterList($user->userID);
        $characterList->readObjects();
        $suggestion = AvatarProfile::forUser($user, $characterList);
        if ($suggestion !== null) {
            AvatarProfile::save($user, $suggestion);
            WCF::getSession()->register(self::SESSION_RESULT, true);
        }

        $this->executed();

        HeaderUtil::redirect(LinkHandler::getInstance()->getControllerLink(LootAndOrderCharacterListPage::class));

        exit;
    }
}
