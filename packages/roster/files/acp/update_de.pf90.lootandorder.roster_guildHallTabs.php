<?php

/**
 * Boxen auf den Reitern der Gildenhalle (Roster 0.29.0, docs/roster-0.29.0-plan.md E2), einmalig bei Installation und Update:
 *
 * - „Quest-Gefährten“ (bis 0.28.1 der Inhalt der Gildenhalle) übernimmt alle Zuordnungen von Boxen zur Gildenhalle, auch eigene
 *   des Administrators.
 * - Chronik und Ruhmeshalle übernehmen nur, was dort ausgeblendet ist; sie nutzen die volle Breite.
 *
 * Der Core ändert die Sichtbarkeit vorhandener Systemboxen bei einem Update nicht (BoxPackageInstallationPlugin, 6.2.9). Danach
 * steht eine Markierung in der Registry, damit spätere Updates eine Anordnung des Administrators nicht überschreiben.
 *
 * @license MIT
 */

use wcf\system\registry\RegistryHandler;
use wcf\system\WCF;

$registry = RegistryHandler::getInstance();
if ($registry->get('de.pf90.lootandorder.roster', 'guildHallTabsPlaced') !== null) {
    return;
}

$sql = "INSERT IGNORE INTO  wcf1_box_to_page
                            (boxID, pageID, visible)
        SELECT              box_to_page.boxID, tab.pageID, box_to_page.visible
        FROM                wcf1_box_to_page box_to_page
        INNER JOIN          wcf1_page hall
        ON                  hall.pageID = box_to_page.pageID
                        AND hall.identifier = 'de.pf90.lootandorder.roster.GuildHall'
        INNER JOIN          wcf1_page tab
        ON                  tab.identifier = ?
        WHERE               box_to_page.visible <= ?";
$statement = WCF::getDB()->prepare($sql);
foreach (['GuildHallQuests' => 1, 'GuildHallChronicle' => 0, 'GuildHallFame' => 0] as $tab => $visible) {
    $statement->execute(["de.pf90.lootandorder.roster.{$tab}", $visible]);
}

$registry->set('de.pf90.lootandorder.roster', 'guildHallTabsPlaced', '1');
