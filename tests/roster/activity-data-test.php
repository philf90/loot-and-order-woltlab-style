<?php
// Logiktest für ActivityData (Roster 0.28.0) mit echten, bereinigten Antworten (tests/fixtures/blizzard-forever/):
//   php tests/roster/activity-data-test.php packages/roster/files/lib
// Erwartete Werte unabhängig in Python aus den Antworten gezählt (2026-12-27, docs/roster-0.28.0-plan.md §3).
declare(strict_types=1);

use wcf\system\lootandorder\ActivityData;

require rtrim($argv[1] ?? '', '/') . '/system/lootandorder/ActivityData.class.php';
$fixtures = __DIR__ . '/../fixtures/blizzard-forever/';
$load = static fn (string $f): array => json_decode(file_get_contents($fixtures . $f), true, 512, JSON_THROW_ON_ERROR);
$checks = $failed = 0;
$check = static function (bool $ok, string $label) use (&$checks, &$failed): void {
    $checks++;
    if (!$ok) {
        $failed++;
        echo "FAIL: {$label}\n";
    }
};

// 1) Questlog
foreach (['m01' => [900001, 24], 'm03' => [900003, 8], 'm07' => [900007, 11]] as $n => [$id, $count]) {
    $quests = ActivityData::openQuests($load("armory-quests-{$n}.json"), $id);
    $check($quests !== null && count($quests) === $count && !in_array('', $quests, true), "quests {$n}: {$count} with title");
}
$log = $load('armory-quests-m03.json');
// Blizzard liefert die Namen im Questlog immer englisch, auch mit locale=de_DE (geprüft 2026-12-27)
$check((ActivityData::openQuests($log, 900003)[5726] ?? null) === 'Hidden Enemies', 'quests m03: title by ID');
$check(ActivityData::openQuests($log, 900001) === null, 'quests: other character ID is unusable');
$check(ActivityData::openQuests(null, 900003) === null, 'quests: 404 is unusable');
$check(ActivityData::openQuests(['in_progress' => []] + $log, 900003) === [], 'quests: empty list is a valid empty log');
$missing = $log;
unset($missing['in_progress']);
$check(ActivityData::openQuests($missing, 900003) === null, 'quests: missing list is unusable');
$check(ActivityData::openQuests(['in_progress' => [['name' => 'x']]] + $log, 900003) === null, 'quests: entry without ID is unusable');
$check(ActivityData::openQuests(['in_progress' => ['x']] + $log, 900003) === null, 'quests: entry of another type is unusable');

// 2) Quests
$quests = [];
foreach ($load('quests-de.json')['quests'] as $response) {
    $quests[$response['id']] = ActivityData::quest($response, $response['id']);
}
$check(count($quests) === 99 && !in_array(null, $quests, true), 'quest: 99 of 99 usable');
$check(count(array_filter($quests, static fn (array $q) => $q['typeID'] === ActivityData::TYPE_DUNGEON)) === 15, 'quest: 15 dungeon quests');
$check($quests[5726] === ['title' => 'Verborgene Feinde', 'areaName' => 'Orgrimmar', 'typeID' => 0, 'typeName' => ''], 'quest 5726');
$check($quests[5728] === ['title' => 'Verborgene Feinde', 'areaName' => 'Ragefireabgrund', 'typeID' => 81, 'typeName' => 'Dungeon'], 'quest 5728: same title, dungeon');
$check($quests[5922]['areaName'] === 'Druide', 'quest without area: category');
$check($quests[99187]['areaName'] === '' && $quests[99187]['typeID'] === 81, 'dungeon quest without area: category is no dungeon name');
$check(ActivityData::quest(null, 1) === null && ActivityData::quest(['id' => 2, 'title' => 'x'], 1) === null
    && ActivityData::quest(['id' => 1, 'title' => ' '], 1) === null, 'quest: 404, other ID and empty title unusable');
$check(ActivityData::quest(['id' => 1, 'title' => 'x', 'area' => 'y', 'type' => 5], 1) === ['title' => 'x', 'areaName' => '', 'typeID' => 0, 'typeName' => ''], 'quest: fields of another type are ignored');
$check(mb_strlen(ActivityData::quest(['id' => 1, 'title' => str_repeat('ä', 300)], 1)['title']) === 191, 'quest: title shortened to the column');

// 3) Siege
$kills = ActivityData::bossKills($load('armory-achievements_statistics-m01.json'), 900001);
$check(count($kills) === 13 && array_sum(array_column($kills, 'quantity')) === 16, 'kills m01: 13 bosses, 16 kills');
$check($kills[1094]['quantity'] === 4 && is_int($kills[1094]['quantity']) && $kills[1094]['time'] < 2000000000 && $kills[1094]['time'] > 1700000000, 'kills m01: quantity as integer, time in seconds');
$check(count(ActivityData::bossKills($load('armory-achievements_statistics-m03.json'), 900003)) === 1, 'kills m03: 1');
$stats = $load('armory-achievements_statistics-m07.json');
$check(ActivityData::bossKills($stats, 900007) === [], 'kills m07: no dungeon category means no kills');
$check(ActivityData::bossKills($stats, 900001) === null && ActivityData::bossKills(null, 900007) === null, 'kills: other character and 404 unusable');
unset($stats['categories']);
$check(ActivityData::bossKills($stats, 900007) === null, 'kills: missing categories unusable');
$make = static fn (array $statistic): ?array => ActivityData::bossKills(['character' => ['id' => 1], 'categories' => [
    ['id' => 14807, 'sub_categories' => [['id' => 14821, 'statistics' => [$statistic]]]],
]], 1);
$check($make(['id' => 5, 'name' => 'x', 'quantity' => 0]) === [] && $make(['id' => 5, 'quantity' => 1]) === [] && $make(['name' => 'x', 'quantity' => 1]) === [], 'kills: entries without kill, name or ID are skipped');
$check($make(['id' => 5, 'name' => 'x', 'quantity' => 2]) === [5 => ['name' => 'x', 'quantity' => 2, 'time' => 0]], 'kills: without time');

// 4) Namen zerlegen
foreach ($kills as $kill) {
    $parts = ActivityData::splitBossKillName($kill['name']);
    $check($parts !== null && "Siege über {$parts['boss']} ({$parts['dungeon']})" === $kill['name'], "name: {$kill['name']}");
}
$check(ActivityData::splitBossKillName('Edwin VanCleef Kills (Deadmines)') === ['boss' => 'Edwin VanCleef', 'dungeon' => 'Deadmines'], 'name: English');
$check(ActivityData::splitBossKillName('Etwas anderes') === null, 'name: unknown pattern');

// 5) Namen als Überschrift (ab 0.29.0): Blizzard nennt den Endgegner im Akkusativ
foreach ([
    'den Schemen des Erzmagiers' => 'Schemen des Erzmagiers',
    'Mutanus den Verschlinger' => 'Mutanus der Verschlinger',
    'Amnennar den Kältebringer' => 'Amnennar der Kältebringer',
    'Häuptling Ukorz Sandskalp' => 'Häuptling Ukorz Sandskalp',
    'Edwin van Cleef' => 'Edwin van Cleef',
    "Rath'mael" => "Rath'mael",
    'Test den Großen' => 'Test den Großen',
    'Denathrius' => 'Denathrius',
] as $boss => $title) {
    $check(ActivityData::bossTitle($boss) === $title, "title: {$boss} (" . ActivityData::bossTitle($boss) . ')');
}

// 6) Statistikwerte (ab 0.29.0): alle Ebenen, nur ausgewählte IDs, fehlende bleiben weg
$check(ActivityData::statistics($load('armory-achievements_statistics-m01.json'), 900001) === [932 => 19], 'statistics m01: dungeons entered');
$check(ActivityData::statistics($load('armory-achievements_statistics-m07.json'), 900007) === [], 'statistics m07: none of the values is a valid state');
$check(ActivityData::statistics($stats, 900007) === null && ActivityData::statistics(null, 1) === null
    && ActivityData::statistics(['character' => ['id' => 2], 'categories' => []], 1) === null, 'statistics: missing categories, 404 and other character unusable');
$check(ActivityData::statistics(['character' => ['id' => 1], 'categories' => [
    ['id' => 1, 'statistics' => [['id' => 60, 'quantity' => 3.0], ['id' => 61, 'quantity' => 9]], 'sub_categories' => [
        ['id' => 2, 'statistics' => [['id' => 107, 'quantity' => 12], ['id' => 98, 'quantity' => 'x'], ['id' => 349, 'quantity' => -1], ['id' => 346, 'quantity' => 4294967295], ['id' => 345, 'quantity' => 2147483647], 'x']],
        ['id' => 3, 'sub_categories' => [['id' => 4, 'statistics' => [['id' => 1518, 'quantity' => 0]]]]],
    ]],
    'x',
]], 1) === [60 => 3, 107 => 12, 345 => 2147483647, 1518 => 0], 'statistics: nested, unusable values skipped');

echo "activity-data-test: " . ($checks - $failed) . " of {$checks} checks passed\n";
exit($failed === 0 ? 0 : 1);
