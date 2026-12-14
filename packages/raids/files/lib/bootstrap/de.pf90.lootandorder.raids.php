<?php

/**
 * Bootstrap des Raid-Pakets (vom Core als lib/bootstrap/<paket>.php geladen, WoltLab Suite 6.x).
 *
 * - ACP-Menü „Apps › Raids (Loot & Order)“ mit Liste und „Raid-Vorlage hinzufügen“ (ItemCollecting, 6.2).
 * - RPC-Endpunkte unter api/rpc/lootandorder/raids/… (ControllerCollecting, 6.1+): eigene Anmeldung speichern,
 *   Raidleiter und Tank-Kennzeichen setzen, Vorlage löschen.
 *
 * @license MIT
 */

use wcf\acp\form\LootAndOrderRaidAddForm;
use wcf\acp\page\LootAndOrderRaidListPage;
use wcf\data\lootandorder\raid\RaidAction;
use wcf\event\acp\menu\item\ItemCollecting;
use wcf\event\endpoint\ControllerCollecting;
use wcf\system\endpoint\controller\lootandorder\raids\DeleteRaid;
use wcf\system\endpoint\controller\lootandorder\raids\SaveRaidSignup;
use wcf\system\endpoint\controller\lootandorder\raids\SetRaidMark;
use wcf\system\event\EventHandler;
use wcf\system\menu\acp\AcpMenuItem;
use wcf\system\request\LinkHandler;
use wcf\system\style\FontAwesomeIcon;
use wcf\system\WCF;

return static function (): void {
    EventHandler::getInstance()->register(
        ItemCollecting::class,
        static function (ItemCollecting $event): void {
            if (!WCF::getSession()->getPermission(RaidAction::PERMISSION)) {
                return;
            }
            $event->register(new AcpMenuItem(
                'wcf.acp.menu.link.lootandorder.raid',
                parentMenuItem: 'wcf.acp.menu.link.application'
            ));
            $event->register(new AcpMenuItem(
                'wcf.acp.menu.link.lootandorder.raid.list',
                parentMenuItem: 'wcf.acp.menu.link.lootandorder.raid',
                link: LinkHandler::getInstance()->getControllerLink(LootAndOrderRaidListPage::class),
            ));
            $event->register(new AcpMenuItem(
                'wcf.acp.menu.link.lootandorder.raid.add',
                parentMenuItem: 'wcf.acp.menu.link.lootandorder.raid.list',
                link: LinkHandler::getInstance()->getControllerLink(LootAndOrderRaidAddForm::class),
                icon: FontAwesomeIcon::fromValues('plus')
            ));
        }
    );

    EventHandler::getInstance()->register(
        ControllerCollecting::class,
        static function (ControllerCollecting $event): void {
            $event->register(new SaveRaidSignup());
            $event->register(new SetRaidMark());
            $event->register(new DeleteRaid());
        }
    );
};
