<?php

namespace wcf\acp\action;

use wcf\acp\page\LootAndOrderCharacterOverviewPage;
use wcf\action\AbstractSecureAction;
use wcf\system\exception\IllegalLinkException;
use wcf\system\lootandorder\GuildMemberGroupSync;
use wcf\system\lootandorder\GuildRosterSync;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;
use wcf\util\HeaderUtil;

/**
 * Knopf „Gilde jetzt abgleichen“ in der ACP-Übersicht: ein Roster-Abruf, Ergebnis als Hinweis auf der Übersicht.
 * Nur POST mit CSRF-Token. Mit `confirmShrink` bestätigt der Administrator einen Schwund um mehr als die Hälfte. Seit 0.15.0 danach Abgleich der Gruppe für Gildenmitglieder (GuildMemberGroupSync).
 *
 * @license MIT
 */
final class LootAndOrderGuildSyncAction extends AbstractSecureAction
{
    public const SESSION_RESULT = 'de.pf90.lootandorder.roster.guildSyncResult';

    public $neededPermissions = [LootAndOrderCharacterOverviewPage::PERMISSION];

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

        // ab 0.21.0: zweiter Knopf, wenn mehr als die Hälfte der Gilde fehlt (GuildRosterSync::RESULT_SHRUNK)
        $status = GuildRosterSync::run(confirmShrink: !empty($_POST['confirmShrink']));
        WCF::getSession()->register(self::SESSION_RESULT, $status['result']);
        GuildMemberGroupSync::runSafely();
        $this->executed();

        HeaderUtil::redirect(
            LinkHandler::getInstance()->getControllerLink(LootAndOrderCharacterOverviewPage::class)
        );

        exit;
    }
}
