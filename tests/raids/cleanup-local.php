<?php
// Test des Cronjobs „verwaiste Einträge“ (E26, RaidCleanup) auf einer LOKALEN Testinstanz mit dem Kalender-Stub, nach
// tests/raids/seed-local.php. Legt Anmeldung und Raidleiter zu einem Termin-Datum an, das es nicht gibt, führt
// RaidCleanup::run() aus und prüft: verwaiste Zeilen gelöscht, Zeilen vorhandener Termin-Daten unverändert.
//   sudo -u www-data php tests/raids/cleanup-local.php /var/www/wsc <raidDate aus seed-local.php>
// Schreibt dauerhaft. Nie gegen eine Instanz mit echten Daten.
declare(strict_types=1);

use wcf\system\lootandorder\raid\CalendarBridge;
use wcf\system\lootandorder\raid\RaidCleanup;
use wcf\system\registry\RegistryHandler;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
$raidDate = (int)($argv[2] ?? 0);
if ($wscDir === '' || !is_file($wscDir . '/global.php') || $raidDate <= 0) {
    fwrite(STDERR, "usage: php tests/raids/cleanup-local.php <wsc-dir> <raidDate>\n");
    exit(2);
}
chdir($wscDir);
require $wscDir . '/global.php';

$db = WCF::getDB();
$checks = $failed = 0;
$check = static function (bool $ok, string $label) use (&$checks, &$failed): void {
    $checks++;
    echo ($ok ? 'ok   ' : 'FAIL ') . $label . "\n";
    if (!$ok) {
        $failed++;
    }
};
$count = static function (string $table, int $eventDateID) use ($db): int {
    $statement = $db->prepare("SELECT COUNT(*) FROM {$table} WHERE eventDateID = ?");
    $statement->execute([$eventDateID]);

    return (int)$statement->fetchSingleColumn();
};

$check(CalendarBridge::isAvailable(), 'calendar bridge available');
$check(CalendarBridge::getEventDate($raidDate) !== null, 'seeded raid date exists');

// höchste vorhandene ID + 1000: gibt es sicher nicht
$statement = $db->prepare("SELECT MAX(eventDateID) FROM wcf1_lootandorder_raid_signup");
$statement->execute();
$orphan = max($raidDate, (int)$statement->fetchSingleColumn()) + 1000;
$check(CalendarBridge::getEventDate($orphan) === null, 'orphan date unknown to the calendar');
$admin = (int)\wcf\data\user\User::getUserByUsername('TestAdmin')->userID;
$db->prepare("INSERT INTO wcf1_lootandorder_raid_signup (eventDateID, userID, characterID, specializationID, role, tankMark, decision, time)
              VALUES (?, ?, NULL, NULL, 'damage', '', 'yes', ?)")->execute([$orphan, $admin, TIME_NOW]);
$db->prepare("INSERT INTO wcf1_lootandorder_raid_date (eventDateID, leaderUserID, setByUserID, time) VALUES (?, ?, ?, ?)")
    ->execute([$orphan, $admin, $admin, TIME_NOW]);
$before = $count('wcf1_lootandorder_raid_signup', $raidDate);

// Cursor direkt in der Datenbank auf 0 setzen: RegistryHandler::set() schreibt erst am Ende der Anfrage und aktualisiert
// den Zwischenspeicher nur, wenn für das Paket schon ein Wert geladen ist (6.2.9)
$db->prepare("INSERT INTO wcf1_registry (packageID, field, fieldValue)
              SELECT packageID, 'orphanCursor', '0' FROM wcf1_package WHERE package = 'de.pf90.lootandorder.raids'
              ON DUPLICATE KEY UPDATE fieldValue = '0'")->execute();
$deleted = RaidCleanup::run();
$check($deleted === 1, "one orphan event date deleted ({$deleted})");
$check($count('wcf1_lootandorder_raid_signup', $orphan) === 0 && $count('wcf1_lootandorder_raid_date', $orphan) === 0, 'orphan rows gone');
$check($count('wcf1_lootandorder_raid_signup', $raidDate) === $before && $before > 0, "rows of existing date kept ({$before})");
$check(RegistryHandler::getInstance()->get('de.pf90.lootandorder.raids', 'orphanCursor') === '0', 'cursor reset after last batch');
$check(RaidCleanup::run() === 0, 'second run deletes nothing');

// F7: 90 Tage nach dem Ende. Der Termin selbst bleibt im Kalender.
$end = static function (int $endTime) use ($db, $raidDate): void {
    $db->prepare("UPDATE wcf1_stubcal_event_date SET startTime = ?, endTime = ? WHERE eventDateID = ?")
        ->execute([$endTime - 3600, $endTime, $raidDate]);
};
$db->prepare("REPLACE INTO wcf1_lootandorder_raid_date (eventDateID, leaderUserID, setByUserID, time) VALUES (?, ?, ?, ?)")
    ->execute([$raidDate, $admin, $admin, TIME_NOW]);
$end(TIME_NOW - 90 * 86400 + 600);
$check(RaidCleanup::run() === 0 && $count('wcf1_lootandorder_raid_signup', $raidDate) === $before, 'raid ended just under 90 days ago: sign-ups kept');
$end(TIME_NOW - 90 * 86400 - 600);
$check(RaidCleanup::run() === 1, 'raid ended just over 90 days ago: deleted');
$check($count('wcf1_lootandorder_raid_signup', $raidDate) === 0 && $count('wcf1_lootandorder_raid_date', $raidDate) === 0, 'sign-ups and raid leader gone');
$check(CalendarBridge::getEventDate($raidDate) !== null, 'event date itself kept');

echo "cleanup-local: {$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
