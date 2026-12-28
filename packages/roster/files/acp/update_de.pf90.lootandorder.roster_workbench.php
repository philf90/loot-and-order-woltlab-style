<?php

/**
 * Plätze der Neuerungen aus Roster 0.30.0 (Werkbank, docs/roster-0.30.0-plan.md), einmalig bei Installation und Update:
 *
 * - Der Reiter „Werkbank“ übernimmt, was auf der Gildenhalle ausgeblendet ist; er nutzt die volle Breite wie Chronik und Ruhmeshalle.
 * - Boxen „Spielstatus“ und „Marktpreise“ stehen vor „Quest-Gefährten“.
 *
 * Der Core hängt neue Boxen immer hinten an (BoxPackageInstallationPlugin, 6.2.9). Danach steht eine Markierung in der Registry, damit
 * spätere Updates eine Anordnung des Administrators nicht überschreiben. Steht „Quest-Gefährten“ woanders, bleibt der Platz.
 *
 * @license MIT
 */

use wcf\system\registry\RegistryHandler;
use wcf\system\WCF;

$registry = RegistryHandler::getInstance();
if ($registry->get('de.pf90.lootandorder.roster', 'workbenchPlaced') !== null) {
    return;
}

$sql = "INSERT IGNORE INTO  wcf1_box_to_page
                            (boxID, pageID, visible)
        SELECT              box_to_page.boxID, tab.pageID, 0
        FROM                wcf1_box_to_page box_to_page
        INNER JOIN          wcf1_page hall
        ON                  hall.pageID = box_to_page.pageID
                        AND hall.identifier = 'de.pf90.lootandorder.roster.GuildHall'
        INNER JOIN          wcf1_page tab
        ON                  tab.identifier = 'de.pf90.lootandorder.roster.GuildHallWorkbench'
        WHERE               box_to_page.visible = 0";
WCF::getDB()->prepare($sql)->execute();

$new = ['de.pf90.lootandorder.roster.RulesetStatus', 'de.pf90.lootandorder.roster.MarketPrices'];
$sql = "SELECT  identifier, position, showOrder
        FROM    wcf1_box
        WHERE   identifier IN (?, ?, ?)";
$statement = WCF::getDB()->prepare($sql);
$statement->execute(['de.pf90.lootandorder.roster.Quests', ...$new]);
$boxes = [];
while ($row = $statement->fetchArray()) {
    $boxes[$row['identifier']] = $row;
}
$next = $boxes['de.pf90.lootandorder.roster.Quests'] ?? null;
if ($next !== null) {
    $new = \array_values(\array_filter($new, static fn (string $box) => ($boxes[$box]['position'] ?? null) === $next['position']));
    $sql = "UPDATE  wcf1_box
            SET     showOrder = showOrder + ?
            WHERE   position = ?
                AND showOrder >= ?";
    WCF::getDB()->prepare($sql)->execute([\count($new), $next['position'], $next['showOrder']]);
    $sql = "UPDATE  wcf1_box
            SET     showOrder = ?
            WHERE   identifier = ?";
    $statement = WCF::getDB()->prepare($sql);
    foreach ($new as $i => $box) {
        $statement->execute([$next['showOrder'] + $i, $box]);
    }
}

$registry->set('de.pf90.lootandorder.roster', 'workbenchPlaced', '1');
