<?php
// Datenbanktest der Raid-Anmeldungen (Raid-Paket 0.3.0) auf einer LOKALEN Testinstanz mit dem Kalender-Stub, nach
// tests/raids/seed-local.php: Tank-Kennzeichen beim Speichern (E16), höchstens ein Main Tank bei gleichzeitigen Anfragen
// (K15), Besitzerwechsel eines Charakters (K14), Einträge der Raidleitung im Roster (F6), Fehler beim Rendern (K18).
//   sudo -u www-data php tests/raids/signup-store-test.php /var/www/wsc '<JSON-Ausgabe von seed-local.php>'
// Schreibt dauerhaft. Nie gegen eine Instanz mit echten Daten.
declare(strict_types=1);

use calendar\data\event\date\participation\EventDateParticipationList;
use wcf\data\user\User;
use wcf\system\lootandorder\raid\CalendarBridge;
use wcf\system\lootandorder\raid\LootAndOrderRaidHandler;
use wcf\system\lootandorder\raid\RaidRosterView;
use wcf\system\lootandorder\raid\RaidStore;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
$seed = json_decode($argv[2] ?? '', true);
if ($wscDir === '' || !is_file($wscDir . '/global.php') || !is_array($seed)) {
    fwrite(STDERR, "usage: php tests/raids/signup-store-test.php <wsc-dir> '<seed json>'\n");
    exit(2);
}
chdir($wscDir);
// Fehler beim Laden von WoltLab beenden das Skript mit Exit-Code 0: ohne Zusammenfassung als Fehlschlag werten
$completed = false;
register_shutdown_function(static function () use (&$completed): void {
    if (!$completed) {
        fwrite(STDERR, "signup-store-test: aborted before the summary\n");
        exit(1);
    }
});
require $wscDir . '/global.php';

$db = WCF::getDB();
$date = (int)$seed['raidDate'];
[$a, $b] = [(int)$seed['admin'], (int)$seed['healer']];

// Hilfsprozess für K18: Terminseite in einem frischen Prozess rendern, in dem noch keine Klasse des Pakets geladen ist
if (($argv[3] ?? '') === 'roster') {
    $list = new EventDateParticipationList($date);
    $list->readObjects();
    try {
        $html = LootAndOrderRaidHandler::getInstance()->renderRoster(CalendarBridge::getEventDate($date), $list);
        echo match (true) {
            $html === '' => 'empty',
            str_contains($html, '<woltlab-core-notice') && !str_contains($html, 'data-lootandorder-raid-part') => 'expired',
            default => 'roster',
        };
    } catch (Throwable $e) {
        echo 'error page: ' . $e->getMessage();
    }
    $completed = true;
    exit(0);
}

// Kategorie der Vorlage zuordnen (im Browsertest geschieht das im ACP)
$db->prepare("INSERT IGNORE INTO wcf1_lootandorder_raid_category (categoryID, raidID) VALUES (?, 1)")->execute([(int)$seed['raidCategory']]);

// Hilfsprozesse für den Test gleichzeitiger Anfragen
if (isset($argv[3])) {
    $until = microtime(true) + 4;
    while (microtime(true) < $until) {
        match ($argv[3]) {
            'markA' => RaidStore::setTankMark($date, $a, 'main'),
            'markB' => RaidStore::setTankMark($date, $b, 'main'),
            'saveA' => RaidStore::saveSignup($date, $a, null, null, 'tank', 'yes'),
            'saveB' => RaidStore::saveSignup($date, $b, null, null, 'tank', 'yes'),
            'switchA' => RaidStore::saveSignup($date, $a, null, null, ($switch = !($switch ?? false)) ? 'healer' : 'tank', 'yes'),
        };
    }
    $completed = true;
    exit(0);
}

$checks = $failed = 0;
$check = static function (bool $ok, string $label, string $detail = '') use (&$checks, &$failed): void {
    $checks++;
    echo ($ok ? 'ok   ' : 'FAIL ') . $label . ($detail !== '' ? " ({$detail})" : '') . "\n";
    if (!$ok) {
        $failed++;
    }
};
$mark = static fn (int $userID): string => RaidStore::getSignup($date, $userID)['tankMark'];

// 1) Kennzeichen beim Speichern (E16)
RaidStore::saveSignup($date, $a, null, null, 'tank', 'yes');
RaidStore::saveSignup($date, $b, null, null, 'tank', 'yes');
$check(RaidStore::setTankMark($date, $a, 'main') && $mark($a) === 'main', 'main tank set');
RaidStore::saveSignup($date, $a, null, 257, 'tank', 'yes');
$check($mark($a) === 'main', 'kept when saving again as tank');
$check(RaidStore::setTankMark($date, $b, 'main') && $mark($a) === '' && $mark($b) === 'main', 'new main tank replaces the old one');
RaidStore::saveSignup($date, $b, null, null, 'healer', 'yes');
$check($mark($b) === '', 'dropped on role change');
$check(!RaidStore::setTankMark($date, $b, 'main') && $mark($b) === '', 'refused for a healer');
RaidStore::setTankMark($date, $a, 'off');
RaidStore::saveSignup($date, $a, null, null, 'tank', 'maybe');
$check($mark($a) === '', 'dropped for maybe');
$check(!RaidStore::setTankMark($date, $a, 'off'), 'refused for maybe');
$check(!RaidStore::setTankMark($date, 999999, 'main'), 'refused without sign-up');

// 2) Gleichzeitige Anfragen (K15): nie zwei Main Tanks, nie ein Kennzeichen ohne Tank-Rolle. Jede Zählung ist ein
// bestätigter Stand der Datenbank.
RaidStore::saveSignup($date, $a, null, null, 'tank', 'yes');
RaidStore::saveSignup($date, $b, null, null, 'tank', 'yes');
$processes = [];
foreach (['markA', 'markB', 'saveA', 'saveB', 'switchA'] as $task) {
    $processes[$task] = proc_open([PHP_BINARY, __FILE__, $wscDir, $argv[2], $task], [1 => ['pipe', 'w'], 2 => ['redirect', 1]], $pipes[$task]);
}
$count = $db->prepare("SELECT COALESCE(SUM(tankMark = 'main'), 0) AS main, COALESCE(SUM(tankMark <> '' AND role <> 'tank'), 0) AS wrong
    FROM wcf1_lootandorder_raid_signup WHERE eventDateID = ?");
$samples = $most = $wrong = 0;
$until = microtime(true) + 4;
while (microtime(true) < $until) {
    $count->execute([$date]);
    $row = $count->fetchArray();
    $most = max($most, (int)$row['main']);
    $wrong += (int)$row['wrong'];
    $samples++;
}
$output = '';
$exitCodes = [];
foreach ($processes as $task => $process) {
    $output .= stream_get_contents($pipes[$task][1]);
    $exitCodes[] = proc_close($process);
}
$check($most === 1, 'concurrent requests: at most one main tank', "{$samples} samples, highest count {$most}");
$check($wrong === 0, 'concurrent requests: no mark without the tank role', "{$wrong} of {$samples} samples");
$check($exitCodes === [0, 0, 0, 0, 0] && trim($output) === '', 'concurrent requests: no deadlock, no error', substr(trim($output), 0, 200));

// 3) Roster als TestAdmin
WCF::getSession()->changeUser(new User($a), true);
$instance = new ReflectionProperty(LootAndOrderRaidHandler::class, 'rosters');
$roster = static function () use ($date, $instance): RaidRosterView {
    $handler = LootAndOrderRaidHandler::getInstance();
    $instance->setValue($handler, []);
    $list = new EventDateParticipationList($date);
    $list->readObjects();

    return $handler->getRoster(CalendarBridge::getEventDate($date), $list);
};
$users = static fn (array $entries): array => array_map(static fn ($entry) => $entry->userID, $entries);
$count = static fn (RaidRosterView $view): int => array_sum(array_map(static fn ($group) => $group->count, $view->groups));
$db->prepare("DELETE FROM wcf1_lootandorder_raid_signup WHERE eventDateID = ?")->execute([$date]);
$db->prepare("DELETE FROM wcf1_stubcal_participation WHERE eventDateID = ?")->execute([$date]);
$participate = static function (int $userID, string $decision, int $time) use ($db, $date): void {
    $db->prepare("REPLACE INTO wcf1_stubcal_participation (eventDateID, userID, decision, participants, decisionTime) VALUES (?, ?, ?, 1, ?)")
        ->execute([$date, $userID, $decision, $time]);
};

// K14: Der Heiler-Charakter wechselt zum Rekruten; beide haben mit ihm zugesagt
$druid = (int)$seed['characters']['healerDruid'];
[$old, $new] = [(int)$seed['healer'], (int)$seed['recruit']];
foreach ([$old, $new] as $userID) {
    $participate($userID, 'yes', TIME_NOW - 10);
    RaidStore::saveSignup($date, $userID, $druid, 573, 'healer', 'yes');
}
$view = $roster();
$check($users($view->getGroup('healer')->entries) === [$old] && $users($view->ineligible) === [$new], 'before: counts for the owner');
$db->prepare("UPDATE wcf1_lootandorder_character_to_user SET userID = ?, isMain = 0 WHERE characterID = ?")->execute([$new, $druid]);
$view = $roster();
$check($users($view->getGroup('healer')->entries) === [$new], 'after the change of owner: counts once, for the new owner', json_encode($users($view->getGroup('healer')->entries)));
$check($users($view->ineligible) === [$old] && $view->ineligible[0]->character === null, 'former owner: not eligible, character not shown');
$covered = array_values(array_filter($view->effects, static fn ($effect) => $effect->key === 'markOfTheWild'));
$check($covered[0]->count === 1, 'buffs count the character once', (string)$covered[0]->count);
$check(LootAndOrderRaidHandler::getInstance()->isEligibleSignup($new, RaidStore::getSignup($date, $new), $view->raid)
    && !LootAndOrderRaidHandler::getInstance()->isEligibleSignup($old, RaidStore::getSignup($date, $old), $view->raid), 'marks only for the new owner');

// F6: Einträge der Raidleitung
$warrior = (int)$seed['characters']['adminWarrior'];
RaidStore::saveSignup($date, $a, $warrior, 257, 'tank', 'yes', true);
$view = $roster();
$check($users($view->getGroup('tank')->entries) === [$a] && $view->getGroup('tank')->entries[0]->isOverride, 'member added without calendar entry');
RaidStore::saveSignup($date, $new, $druid, 573, 'healer', 'no', true);
$check($users($roster()->getGroup('healer')->entries) === [], 'member taken out, calendar still says yes');
$participate($new, 'yes', TIME_NOW + 5);
$view = $roster();
$check($users($view->getGroup('healer')->entries) === [$new] && !$view->getGroup('healer')->entries[0]->isOverride, 'newer decision in the calendar wins');
RaidStore::saveSignup($date, $new, $druid, 573, 'healer', 'yes');
$check(RaidStore::getSignup($date, $new)['isOverride'] === false, 'own sign-up clears the override');

// K18: fehlt ein Teil des Pakets, bleibt die Seite stehen, nichts wird ausgegeben
$template = $wscDir . '/templates/__lootAndOrderRaidSummary.tpl';
$list = new EventDateParticipationList($date);
$list->readObjects();
$handler = LootAndOrderRaidHandler::getInstance();
$check(str_contains($handler->renderSummary(CalendarBridge::getEventDate($date), $list), 'lootAndOrderRaidSummary'), 'summary rendered');
rename($template, $template . '.away');
array_map('unlink', glob($wscDir . '/templates/compiled/*__lootAndOrderRaidSummary*') ?: []);
$level = ob_get_level();
$html = $handler->renderSummary(CalendarBridge::getEventDate($date), $list);
rename($template . '.away', $template);
$check($html === '' && ob_get_level() === $level, 'missing template: empty output instead of an error page');

// ab 0.4.1: auch die Prüfung auf abgelaufene Raids (F7). Prüflauf 52161482124 (2026-12-27): 1 von 540 Abrufen während der
// Deinstallation endete mit HTTP 500, weil RaidRoster schon gelöscht war
$roster = static fn (): string => (string)shell_exec(implode(' ', array_map('escapeshellarg', [PHP_BINARY, __FILE__, $wscDir, $argv[2], 'roster'])));
$away = static function (string $file) use ($roster): string {
    rename($file, $file . '.away');
    try {
        return $roster();
    } finally {
        rename($file . '.away', $file);
    }
};
$result = $roster();
$check($result === 'roster', 'roster rendered in a separate process', $result);
$result = $away($wscDir . '/lib/system/lootandorder/raid/RaidRoster.class.php');
$check($result === 'empty', 'missing class: empty output instead of an error page', $result);

// abgelaufener Raid (F7): Hinweis statt Roster, ohne Fehlerseite, wenn die Tabelle der Zuordnung schon fehlt
$statement = $db->prepare("SELECT startTime, endTime, participationEndTime FROM wcf1_stubcal_event_date WHERE eventDateID = ?");
$statement->execute([$date]);
$times = array_values($statement->fetchArray());
$setTimes = $db->prepare("UPDATE wcf1_stubcal_event_date SET startTime = ?, endTime = ?, participationEndTime = ? WHERE eventDateID = ?");
$setTimes->execute([TIME_NOW - 91 * 86400, TIME_NOW - 90 * 86400 - 60, 0, $date]);
$result = $roster();
$check($result === 'expired', 'expired raid: note instead of the roster', $result);
$db->prepare("RENAME TABLE wcf1_lootandorder_raid_category TO wcf1_lootandorder_raid_category_away")->execute();
$result = $roster();
$db->prepare("RENAME TABLE wcf1_lootandorder_raid_category_away TO wcf1_lootandorder_raid_category")->execute();
$check($result === 'empty', 'expired raid, missing table: empty output instead of an error page', $result);
$setTimes->execute([...$times, $date]);

$completed = true;
echo "signup-store-test: {$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
