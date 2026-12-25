<?php

/**
 * Bootstrap des Roster-Pakets (vom Core als lib/bootstrap/<paket>.php geladen, WoltLab Suite 6.x).
 * Hängt die ACP-Übersicht „Charaktere (Loot & Order)“ und das Formular „Charaktere zuordnen (Loot & Order)“ unter
 * „Benutzer › Benutzerverwaltung“ ein, jeweils nur mit dem passenden Recht; das ACP-Menü entsteht in 6.2 über das
 * Ereignis ItemCollecting (nicht mehr über acpMenu.xml). Ab 0.13.0: Vor der Deinstallation des Pakets werden
 * automatische Trophäen mit Roster-Bedingungen auf manuelle Vergabe umgestellt (TrophyUninstallGuard), ab 0.21.0 auch
 * die Anmeldedaten der Battle.net-Konten geleert (LoginUninstallGuard).
 *
 * @license MIT
 */

use wcf\acp\form\LootAndOrderCharacterAssignForm;
use wcf\acp\page\LootAndOrderCharacterOverviewPage;
use wcf\event\acp\menu\item\ItemCollecting;
use wcf\event\package\PackageUninstallationStarted;
use wcf\system\event\EventHandler;
use wcf\system\lootandorder\login\LoginUninstallGuard;
use wcf\system\lootandorder\TrophyUninstallGuard;
use wcf\system\menu\acp\AcpMenuItem;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;

return static function (): void {
    EventHandler::getInstance()->register(
        ItemCollecting::class,
        static function (ItemCollecting $event): void {
            if (WCF::getSession()->getPermission(LootAndOrderCharacterOverviewPage::PERMISSION)) {
                $event->register(new AcpMenuItem(
                    'wcf.acp.menu.link.lootandorder.characters',
                    parentMenuItem: 'wcf.acp.menu.link.user.management',
                    link: LinkHandler::getInstance()->getControllerLink(LootAndOrderCharacterOverviewPage::class),
                ));
            }

            if (WCF::getSession()->getPermission(LootAndOrderCharacterAssignForm::PERMISSION)) {
                $event->register(new AcpMenuItem(
                    'wcf.acp.menu.link.lootandorder.assign',
                    parentMenuItem: 'wcf.acp.menu.link.user.management',
                    link: LinkHandler::getInstance()->getControllerLink(LootAndOrderCharacterAssignForm::class),
                ));
            }
        }
    );

    EventHandler::getInstance()->register(
        PackageUninstallationStarted::class,
        static function (PackageUninstallationStarted $event): void {
            TrophyUninstallGuard::onUninstallationStarted($event);
            LoginUninstallGuard::onUninstallationStarted($event);
        }
    );
};
