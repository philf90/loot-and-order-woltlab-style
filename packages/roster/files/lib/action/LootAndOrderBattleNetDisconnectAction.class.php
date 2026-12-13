<?php

namespace wcf\action;

use wcf\page\LootAndOrderCharacterListPage;
use wcf\system\exception\IllegalLinkException;
use wcf\system\lootandorder\CharacterStore;
use wcf\system\lootandorder\GuildMemberGroupSync;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;
use wcf\util\HeaderUtil;

/**
 * Trennt das Battle.net-Konto des angemeldeten Benutzers: entfernt Konto-ID und alle per Battle.net nachgewiesenen
 * Charakter-Zuordnungen; nicht mehr benötigte Charakterdaten werden gelöscht (CharacterStore::deleteOrphans()).
 * Nur per POST mit Sicherheitstoken (Formular auf „Meine Charaktere“).
 *
 * @license MIT
 */
final class LootAndOrderBattleNetDisconnectAction extends AbstractSecureAction
{
    public const SESSION_RESULT = 'de.pf90.lootandorder.roster.unlinkResult';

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

        CharacterStore::unlinkBattleNetAccount(WCF::getUser()->userID);
        // ab 0.15.0: Gruppe für Gildenmitglieder entziehen, falls kein Gildencharakter mehr zugeordnet ist
        GuildMemberGroupSync::runSafely();
        WCF::getSession()->register(self::SESSION_RESULT, true);

        $this->executed();

        HeaderUtil::redirect(LinkHandler::getInstance()->getControllerLink(LootAndOrderCharacterListPage::class));

        exit;
    }
}
