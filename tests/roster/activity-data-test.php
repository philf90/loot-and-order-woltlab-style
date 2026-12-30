<?php
// Logiktest für ActivityData (Roster 0.28.0) mit echten, bereinigten Antworten (tests/fixtures/blizzard-forever/):
//   php tests/roster/activity-data-test.php packages/roster/files/lib
// Erwartete Werte unabhängig in Python aus den Antworten gezählt (2026-12-27, docs/roster-0.28.0-plan.md §3).
declare(strict_types=1);

use wcf\system\lootandorder\ActivityData;
use wcf\system\lootandorder\CharacterReputation;

require rtrim($argv[1] ?? '', '/') . '/system/lootandorder/ActivityData.class.php';
require rtrim($argv[1] ?? '', '/') . '/system/lootandorder/CharacterReputation.class.php';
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

// 7) Ruf (ab 0.38.0): Werte aus den Antworten, unabhängig in Python gezählt (2026-12-30)
foreach (['m01' => [900001, 17], 'm03' => [900003, 11], 'm07' => [900007, 5]] as $n => [$id, $count]) {
    $reputations = ActivityData::reputations($load("armory-reputations-{$n}.json"), $id);
    // m03: „Versorgung und Logistik Durotar“ steht auf Neutral mit 0 Punkten und entfällt
    $check($reputations !== null && count($reputations) === $count, "reputation {$n}: {$count} factions");
}
$reputation = $load('armory-reputations-m01.json');
$m01 = ActivityData::reputations($reputation, 900001);
$check($m01[76] === ['name' => 'Orgrimmar', 'tier' => 5, 'tierName' => 'Wohlwollend', 'value' => 8448, 'max' => 12000], 'reputation m01: Orgrimmar');
$check(ActivityData::reputations($reputation, 900003) === null && ActivityData::reputations(null, 900001) === null
    && ActivityData::reputations(['character' => ['id' => 1]], 1) === null, 'reputation: other character, 404 and missing list unusable');
$check(ActivityData::reputations(['character' => ['id' => 1], 'reputations' => []], 1) === [], 'reputation: empty list is a valid state');
$entry = static fn (mixed $id, mixed $name, mixed $tier, mixed $value, mixed $max, mixed $tierName = 'Stufe'): array
    => ['faction' => ['id' => $id, 'name' => $name], 'standing' => ['raw' => 0, 'value' => $value, 'max' => $max, 'tier' => $tier, 'name' => $tierName]];
$check(array_keys(ActivityData::reputations(['character' => ['id' => 1], 'reputations' => [
    // Blizzards Liste enthält eine Fraktion ohne Namen (2807)
    $entry(2807, null, 4, 10, 6000), $entry(1, 'ohne Punkte', 3, 0, 3000), $entry(2, 'Stufe unbekannt', 8, 1, 1), $entry(3, 'Stufe fehlt', null, 1, 1),
    $entry('4', 'x', 4, 1, 1), $entry(5, 'negativ', 4, -1, 1), $entry(6, 'zu groß', 4, 1, 4294967295), $entry(7, 'ohne Stufenname', 4, 1, 1, null), 'x', ['faction' => 'x'],
    $entry(8, 'Ende der Skala', 7, 0, 0), $entry(9, 'Beginn von Freundlich', 4, 0, 6000),
]], 1)) === [8, 9], 'reputation: unusable entries skipped, zero points only skipped at Neutral');

// Gruppen: Reihenfolge, Verfeindet unter Neutral, höchster Ruf zuerst
$rowsOf = static fn (array $list): array => array_map(static fn (int $id, array $r) => ['factionID' => $id] + $r, array_keys($list), $list);
$names = static fn (array $groups): array => array_map(static fn (array $g) => array_column($g['factions'], 'name'), array_column($groups, null, 'key'));
$check($names(CharacterReputation::group($rowsOf($m01))) === [
    'horde' => ['Undercity', 'Orgrimmar', 'Thunder Bluff', 'Darkspear'],
    'steamwheedle' => ['Booty Bay', 'Ratchet', 'Gadgetzan', 'Powderfuse', 'Everlook'],
    'other' => ['Gelkisklan', 'Argentumdämmerung', 'Der Irdene Ring', "Klan der Bolder'ok", 'Versorgung und Logistik Durotar', 'Zirkel des Cenarius'],
    'hostile' => ['Magramklan', 'Blutsegelbukaniere'],
], 'groups m01: like the draft');
$check(CharacterReputation::group([]) === [], 'groups: none without reputation');
$all = [];
foreach (['Hasserfüllt', 'Feindselig', 'Unfreundlich', 'Neutral', 'Freundlich', 'Wohlwollend', 'Respektvoll', 'Ehrfürchtig'] as $tier => $name) {
    $all[] = ['factionID' => $tier === 6 ? 889 : ($tier === 2 ? 76 : 1000 + $tier), 'name' => $name, 'tier' => $tier, 'tierName' => $name, 'value' => 500, 'max' => $tier === 7 ? 0 : 1000];
}
$groups = array_column(CharacterReputation::group($all), 'factions', 'key');
$check(array_map(static fn (array $f) => array_column($f, 'name'), $groups) === [
    'hordeForces' => ['Respektvoll'], 'other' => ['Ehrfürchtig', 'Wohlwollend', 'Freundlich', 'Neutral'], 'hostile' => ['Unfreundlich', 'Feindselig', 'Hasserfüllt'],
], 'groups: all eight tiers, a capital below Neutral is hostile, battleground group (' . json_encode(array_keys($groups)) . ')');
$check(array_column($groups['other'], 'standing') === ['friendly', 'friendly', 'friendly', 'neutral'] && array_unique(array_column($groups['hostile'], 'standing')) === ['hostile'], 'groups: standing for the colour');
$check(array_column($groups['other'], 'percent') === [100.0, 50.0, 50.0, 50.0], 'groups: full bar at the last tier, also without a maximum');
$check(CharacterReputation::group([['factionID' => 1, 'name' => 'x', 'tier' => '4', 'tierName' => 'x', 'value' => '7000', 'max' => '6000']])[0]['factions'][0]['percent'] === 100.0, 'groups: never more than 100 percent');

echo "activity-data-test: " . ($checks - $failed) . " of {$checks} checks passed\n";
exit($failed === 0 ? 0 : 1);
