<?php

/**
 * Plätze der Neuerungen aus Roster 0.28.0 (Gildenhalle, docs/roster-0.28.0-plan.md §5), einmalig bei Installation und Update:
 *
 * - Menüpunkt „Gildenhalle“ vor „Gilden-Roster“,
 * - Box „Quest-Gefährten“ vor „Statistiken“, Box „Dungeon-Siege“ vor „Aufstiege“,
 * - Box „Aufstiege“ auch auf der Gildenhalle.
 *
 * Der Core hängt neue Menüpunkte und Boxen immer hinten an und ändert die Sichtbarkeit vorhandener Systemboxen bei einem
 * Update nicht (MenuItem-/BoxPackageInstallationPlugin, 6.2.9). Danach steht eine Markierung in der Registry, damit spätere
 * Updates eine Anordnung des Administrators nicht überschreiben. Fehlt ein Nachbar oder steht er woanders, bleibt der Platz.
 *
 * @license MIT
 */

use wcf\system\registry\RegistryHandler;
use wcf\system\WCF;

$registry = RegistryHandler::getInstance();
if ($registry->get('de.pf90.lootandorder.roster', 'guildHallPlaced') !== null) {
    return;
}

$moveBefore = static function (string $table, string $group, string $identifier, string $nextIdentifier): void {
    $sql = "SELECT  identifier, {$group} AS place, showOrder
            FROM    {$table}
            WHERE   identifier IN (?, ?)";
    $statement = WCF::getDB()->prepare($sql);
    $statement->execute([$identifier, $nextIdentifier]);
    $rows = [];
    while ($row = $statement->fetchArray()) {
        $rows[$row['identifier']] = $row;
    }
    $next = $rows[$nextIdentifier] ?? null;
    if ($next === null || $next['place'] === null || ($rows[$identifier]['place'] ?? null) !== $next['place']) {
        return;
    }

    $sql = "UPDATE  {$table}
            SET     showOrder = showOrder + 1
            WHERE   {$group} = ?
                AND showOrder >= ?";
    WCF::getDB()->prepare($sql)->execute([$next['place'], $next['showOrder']]);
    $sql = "UPDATE  {$table}
            SET     showOrder = ?
            WHERE   identifier = ?";
    WCF::getDB()->prepare($sql)->execute([$next['showOrder'], $identifier]);
};
$moveBefore(
    'wcf1_menu_item',
    'parentItemID',
    'de.pf90.lootandorder.roster.GuildHall',
    'de.pf90.lootandorder.roster.Roster'
);
$moveBefore('wcf1_box', 'position', 'de.pf90.lootandorder.roster.Quests', 'com.woltlab.wcf.Statistics');
$moveBefore('wcf1_box', 'position', 'de.pf90.lootandorder.roster.BossKills', 'de.pf90.lootandorder.roster.LevelUps');

$sql = "INSERT IGNORE INTO  wcf1_box_to_page
                            (boxID, pageID, visible)
        SELECT              box.boxID, page.pageID, 1
        FROM                wcf1_box box, wcf1_page page
        WHERE               box.identifier = ?
                        AND box.visibleEverywhere = 0
                        AND page.identifier = ?";
WCF::getDB()->prepare($sql)->execute([
    'de.pf90.lootandorder.roster.LevelUps',
    'de.pf90.lootandorder.roster.GuildHall',
]);

$registry->set('de.pf90.lootandorder.roster', 'guildHallPlaced', '1');
