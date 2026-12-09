<?php

/**
 * Bootstrap des Roster-Pakets (vom Core als lib/bootstrap/<paket>.php geladen, WoltLab Suite 6.x).
 * Hängt die ACP-Übersicht „Charaktere (Loot & Order)“ unter „Benutzer › Benutzerverwaltung“ ein; das ACP-Menü
 * entsteht in 6.2 über das Ereignis ItemCollecting (nicht mehr über acpMenu.xml).
 *
 * @license MIT
 */

use wcf\acp\page\LootAndOrderCharacterOverviewPage;
use wcf\event\acp\menu\item\ItemCollecting;
use wcf\system\event\EventHandler;
use wcf\system\menu\acp\AcpMenuItem;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;

return static function (): void {
    EventHandler::getInstance()->register(
        ItemCollecting::class,
        static function (ItemCollecting $event): void {
            if (!WCF::getSession()->getPermission(LootAndOrderCharacterOverviewPage::PERMISSION)) {
                return;
            }

            $event->register(new AcpMenuItem(
                'wcf.acp.menu.link.lootandorder.characters',
                parentMenuItem: 'wcf.acp.menu.link.user.management',
                link: LinkHandler::getInstance()->getControllerLink(LootAndOrderCharacterOverviewPage::class),
            ));
        }
    );
};
