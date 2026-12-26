<?php

namespace wcf\action;

use wcf\page\LootAndOrderCharacterListPage;
use wcf\system\exception\IllegalLinkException;
use wcf\system\lootandorder\CharacterSelection;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;
use wcf\util\HeaderUtil;

/**
 * Legt den Main-Charakter des angemeldeten Benutzers fest (`characterID`) oder entfernt ihn (`characterID=0`).
 * Nur per POST mit Sicherheitstoken (Formular auf „Meine Charaktere“) und nur für eigene Charaktere.
 *
 * @license MIT
 */
final class LootAndOrderCharacterMainAction extends AbstractSecureAction
{
    public const SESSION_RESULT = 'de.pf90.lootandorder.roster.mainResult';

    /**
     * @inheritDoc
     */
    public $loginRequired = true;

    private int $characterID = 0;

    #[\Override]
    public function readParameters()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            throw new IllegalLinkException();
        }

        parent::readParameters();

        if (isset($_POST['characterID']) && \is_string($_POST['characterID'])) {
            $this->characterID = \intval($_POST['characterID']);
        }
        if ($this->characterID < 0) {
            throw new IllegalLinkException();
        }
    }

    #[\Override]
    public function execute()
    {
        parent::execute();

        if (!CharacterSelection::setMainCharacter(WCF::getUser()->userID, $this->characterID)) {
            throw new IllegalLinkException();
        }
        WCF::getSession()->register(self::SESSION_RESULT, $this->characterID !== 0 ? 'saved' : 'removed');

        $this->executed();

        HeaderUtil::redirect(LinkHandler::getInstance()->getControllerLink(LootAndOrderCharacterListPage::class));

        exit;
    }
}
