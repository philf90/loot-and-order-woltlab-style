<?php

/**
 * Einmalige Anpassung ab Roster 0.11.0 (Wunsch des Inhabers 2026-12-11): Auf dem Gilden-Roster stehen Boxen unter der
 * Mitgliederliste. Die Box „Aufstiege“ (de.pf90.lootandorder.roster.LevelUps) bleibt in der rechten Seitenleiste des
 * Dashboards; auf dem Roster zeigt sie ab 0.11.0 die zweite Box de.pf90.lootandorder.roster.LevelUpsRoster (Position
 * contentBottom, box.xml).
 *
 * Der Core ändert bei einem Update die Sichtbarkeit vorhandener Systemboxen nicht (BoxPackageInstallationPlugin::import(),
 * 6.2.9). Deshalb nimmt dieses Skript die erste Box einmalig vom Roster: bei Sichtbarkeit „nur ausgewählte Seiten“ wird
 * die Freigabe für das Roster entfernt, bei „überall“ eine Ausnahme für das Roster eingetragen (Bedeutung der Zeilen in
 * wcf1_box_to_page wie im Core: visible = 1 Freigabe, visible = 0 Ausnahme). Danach steht eine Markierung in der Registry,
 * damit spätere Updates eine Zuordnung, die ein Administrator wieder einrichtet, nicht erneut entfernen. Bei einer
 * Neuinstallation (Box ohne Roster) setzt es nur die Markierung.
 *
 * @license MIT
 */

use wcf\system\registry\RegistryHandler;
use wcf\system\WCF;

$registry = RegistryHandler::getInstance();
if ($registry->get('de.pf90.lootandorder.roster', 'levelUpBoxMoved') !== null) {
    return;
}

$sql = "SELECT  boxID, visibleEverywhere
        FROM    wcf1_box
        WHERE   identifier = ?";
$statement = WCF::getDB()->prepare($sql);
$statement->execute(['de.pf90.lootandorder.roster.LevelUps']);
$box = $statement->fetchArray();

$sql = "SELECT  pageID
        FROM    wcf1_page
        WHERE   identifier = ?";
$statement = WCF::getDB()->prepare($sql);
$statement->execute(['de.pf90.lootandorder.roster.Roster']);
$pageID = $statement->fetchSingleColumn();

if ($box !== false && $pageID) {
    if ($box['visibleEverywhere']) {
        $sql = "INSERT IGNORE INTO  wcf1_box_to_page
                                    (boxID, pageID, visible)
                VALUES              (?, ?, 0)";
    } else {
        $sql = "DELETE FROM wcf1_box_to_page
                WHERE       boxID = ?
                        AND pageID = ?";
    }
    WCF::getDB()->prepare($sql)->execute([$box['boxID'], $pageID]);
}

$registry->set('de.pf90.lootandorder.roster', 'levelUpBoxMoved', '1');
