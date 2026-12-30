<?php

/**
 * Bootstrap des Roster-Pakets (vom Core als lib/bootstrap/<paket>.php geladen, WoltLab Suite 6.x).
 * Hängt die ACP-Übersicht „Charaktere (Loot & Order)“ und das Formular „Charaktere zuordnen (Loot & Order)“ unter
 * „Benutzer › Benutzerverwaltung“ ein, jeweils nur mit dem passenden Recht; das ACP-Menü entsteht in 6.2 über das
 * Ereignis ItemCollecting (nicht mehr über acpMenu.xml). Ab 0.13.0: Vor der Deinstallation des Pakets werden
 * automatische Trophäen mit Roster-Bedingungen auf manuelle Vergabe umgestellt (TrophyUninstallGuard), ab 0.21.0 auch
 * die Anmeldedaten der Battle.net-Konten geleert (LoginUninstallGuard), ab 0.32.0 die Gegenstände in Beiträgen abgemeldet
 * (ItemUninstallGuard, ab 0.33.0 auch die Quests). Ab 0.32.0: RPC-Endpunkte unter api/rpc/lootandorder/roster/items für den Knopf
 * „Gegenstand einfügen“ im Editor, ab 0.33.0 unter …/quests für „Quest einfügen“. Ab 0.36.0 auch das Formular „Questkarten (Loot & Order)“.
 *
 * @license MIT
 */

use wcf\acp\form\LootAndOrderCharacterAssignForm;
use wcf\acp\form\LootAndOrderQuestMapForm;
use wcf\acp\page\LootAndOrderCharacterOverviewPage;
use wcf\event\acp\menu\item\ItemCollecting;
use wcf\event\endpoint\ControllerCollecting;
use wcf\event\package\PackageUninstallationStarted;
use wcf\system\endpoint\controller\lootandorder\roster\LoadItemIcons;
use wcf\system\endpoint\controller\lootandorder\roster\LoadQuestDetails;
use wcf\system\endpoint\controller\lootandorder\roster\PrepareItem;
use wcf\system\endpoint\controller\lootandorder\roster\PrepareQuest;
use wcf\system\endpoint\controller\lootandorder\roster\SearchItems;
use wcf\system\endpoint\controller\lootandorder\roster\SearchQuests;
use wcf\system\event\EventHandler;
use wcf\system\lootandorder\ItemUninstallGuard;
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
                $event->register(new AcpMenuItem(
                    'wcf.acp.menu.link.lootandorder.questMaps',
                    parentMenuItem: 'wcf.acp.menu.link.user.management',
                    link: LinkHandler::getInstance()->getControllerLink(LootAndOrderQuestMapForm::class),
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
        ControllerCollecting::class,
        static function (ControllerCollecting $event): void {
            $event->register(new SearchItems());
            $event->register(new LoadItemIcons());
            $event->register(new PrepareItem());
            $event->register(new SearchQuests());
            $event->register(new LoadQuestDetails());
            $event->register(new PrepareQuest());
        }
    );

    EventHandler::getInstance()->register(
        PackageUninstallationStarted::class,
        static function (PackageUninstallationStarted $event): void {
            TrophyUninstallGuard::onUninstallationStarted($event);
            LoginUninstallGuard::onUninstallationStarted($event);
            ItemUninstallGuard::onUninstallationStarted($event);
        }
    );
};
