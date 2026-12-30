<?php
// Prüft die Karte der Gefährten und die Punkte des BBCodes `karte` ohne Datenbank (Roster 0.37.0: QuestCompanionMap, PlaceMap):
//   php tests/roster/quest-companion-map-test.php <lib-ordner>
declare(strict_types=1);

use wcf\system\lootandorder\PlaceMap;
use wcf\system\lootandorder\QuestCompanionMap;

$lib = rtrim($argv[1] ?? '', '/') . '/system/lootandorder/';
require $lib . 'QuestMapImport.class.php';
require $lib . 'QuestCompanionMap.class.php';
require $lib . 'PlaceMap.class.php';

$checks = $failed = 0;
$check = static function (bool $ok, string $label, mixed $detail = null) use (&$checks, &$failed): void {
    $checks++;
    if (!$ok) {
        $failed++;
        echo "FAIL: {$label} " . json_encode($detail, JSON_UNESCAPED_UNICODE) . "\n";
    }
};
$urls = [1411 => 'a', 1412 => 'b', 1413 => 'c', 1454 => 'd'];
$spot = static fn (int $map, ?array $point, string $faction = ''): array => ['map' => $map, 'zone' => '', 'point' => $point, 'faction' => $faction];
$place = static fn (array ...$spots): array => ['name' => 'A', 'spots' => $spots];
$quest = static fn (int $id, array $places = [], array $goals = [], bool $isShared = true): array => ['questID' => $id, 'isShared' => $isShared, 'factions' => ['horde'], 'places' => $places, 'goals' => $goals];
$goal = static fn (int $map, array ...$points): array => ['map' => $map, 'points' => $points];
$kinds = static fn (array $zone): array => array_map(static fn (array $pin) => [$pin['kind'], $pin['numbers']], $zone['pins']);

// Zonen und Reihenfolge
$zones = QuestCompanionMap::build([
    $quest(1, ['start' => $place($spot(1411, [1.0, 1.0])), 'end' => $place($spot(1413, [50.0, 50.0]))], [], false),
    $quest(2, ['start' => $place($spot(1411, [1.0, 1.0])), 'end' => $place($spot(1412, [50.0, 50.0]))], [$goal(1413, [20.0, 20.0])]),
    $quest(3, ['end' => $place($spot(1413, [80.0, 80.0]))], [], false),
    $quest(4, ['end' => $place($spot(1412, null))]),
    $quest(5, ['start' => $place($spot(1454, [10.0, 10.0])), 'end' => $place($spot(0, null))]),
    $quest(6),
    $quest(7, ['end' => $place($spot(9999, [1.0, 1.0]))]),
], $urls);
$check(array_column($zones, 'map') === [1412, 1413, 1454], 'die meisten gemeinsamen Quests zuerst, dann die meisten Quests', array_column($zones, 'map'));
$check(array_column($zones, 'shared') === [2, 1, 1], 'gemeinsame Quests gezählt', $zones);
$check(array_column($zones[1]['quests'], 'questID') === [1, 2, 3] && array_column($zones[1]['quests'], 'number') === [1, 2, 3], 'je Zone von 1 an nummeriert', $zones[1]['quests']);
$check($kinds($zones[1]) === [['end', [1]], ['goal', [2]], ['end', [3]]], 'Ziel und Abgabe, kein Beginn', $zones[1]['pins']);
$check($kinds($zones[0]) === [['end', [1]]] && count($zones[0]['quests']) === 2, 'läuft umher: in der Zone, ohne Markierung', $zones[0]);
$check($kinds($zones[2]) === [['start', [1]]] && $zones[2]['quests'][0]['hasStart'] && !$zones[0]['quests'][0]['hasStart'], 'Beginn nur ohne Ziel und Abgabe auf einer Karte', $zones[2]);
$check(QuestCompanionMap::build([$quest(1, ['end' => $place($spot(1413, [1.0, 1.0]))])], []) === [], 'ohne Bilder keine Karte');

// Fraktion
$zones = QuestCompanionMap::build([$quest(1, ['end' => $place($spot(1412, [1.0, 1.0], 'alliance'), $spot(1413, [1.0, 1.0], 'horde'))])], $urls);
$check(array_column($zones, 'map') === [1413], 'Orte der anderen Fraktion zählen nicht', $zones);

// Punkte
$check(QuestCompanionMap::getCenter([[45.9, 33.8], [62.6, 37.5], [47.3, 33.5]]) === [47.3, 33.5], 'Mitte ist ein echter Punkt, Ausreißer zieht sie nicht weg');
$check(QuestCompanionMap::getCenter([[1.0, 2.0]]) === [1.0, 2.0], 'ein Punkt');
$zones = QuestCompanionMap::build([
    $quest(1, ['end' => $place($spot(1413, [45.9, 35.6]))], [$goal(1413, [47.0, 33.0], [47.0, 34.0])]),
    $quest(2, ['end' => $place($spot(1413, [46.0, 35.6]))], [$goal(1413, [47.0, 33.0])]),
], $urls);
$check($kinds($zones[0]) === [['goal', [1, 2]], ['end', [1, 2]]], 'gleichartige Orte teilen sich eine Markierung', $zones[0]['pins']);
$check(count($zones[0]['dots']) === 4, 'jeder Ort nur ein Punkt', $zones[0]['dots']);
$check(!array_filter($zones[0]['dots'], static fn (array $dot) => $dot['x'] === 46.5), 'Punkte stehen am genauen Ort');

// Anordnung: nichts verdeckt sich, alles in der Karte; feste Folge von Zufallszahlen
mt_srand(37);
$overlaps = static function (array $pins, int $width, string $x, string $y): int {
    $count = 0;
    $size = static fn (array $pin) => count($pin['numbers']) * 24 + ($pin['kind'] === 'goal' ? 4 : 14);
    foreach ($pins as $i => $a) {
        if ($a[$x] / 100 * $width < $size($a) / 2 || (100 - $a[$x]) / 100 * $width < $size($a) / 2 || $a[$y] / 100 * $width / 1.5 < 14 || (100 - $a[$y]) / 100 * $width / 1.5 < 14) {
            $count++;
        }
        foreach (array_slice($pins, $i + 1) as $b) {
            if (abs($a[$x] - $b[$x]) / 100 * $width < ($size($a) + $size($b)) / 2 && abs($a[$y] - $b[$y]) / 100 * $width / 1.5 < 28) {
                $count++;
            }
        }
    }

    return $count;
};
$bad = [0, 0];
for ($run = 0; $run < 300; $run++) {
    // bis zu acht Quests dicht beieinander, auch in den Ecken: mehr als auf der Testinstanz (sechs)
    [$cx, $cy] = [[50, 50], [0, 0], [100, 100], [99, 5]][$run % 4];
    $at = static fn (int $spread): array => [(float)max(0, min(100, $cx + mt_rand(-$spread, $spread))), (float)max(0, min(100, $cy + mt_rand(-$spread, $spread)))];
    $quests = [];
    for ($i = 1; $i <= 2 + $run % 7; $i++) {
        $quests[] = $quest($i, ['end' => $place($spot(1413, $at(12)))], [$goal(1413, $at(12))]);
    }
    $pins = QuestCompanionMap::build($quests, $urls)[0]['pins'];
    $bad[0] += $overlaps($pins, 500, 'x', 'y') > 0 ? 1 : 0;
    $bad[1] += $overlaps($pins, 270, 'narrowX', 'narrowY') > 0 ? 1 : 0;
}
$check($bad === [0, 0], '300 dichte Karten: keine Markierung verdeckt eine andere oder steht über den Rand', $bad);
$pin = QuestCompanionMap::build([$quest(1, ['end' => $place($spot(1413, [40.0, 30.0]))])], $urls)[0]['pins'][0];
$check([$pin['x'], $pin['y'], $pin['narrowX'], $pin['narrowY']] === [40.0, 30.0, 40.0, 30.0], 'allein steht sie genau am Ort', $pin);

// BBCode
$check(PlaceMap::parse('40.6/52.4 Lager; 50,9 / 52,3 Einstieg Bergpfad') === [
    ['x' => 40.6, 'y' => 52.4, 'name' => 'Lager', 'side' => 'left'], ['x' => 50.9, 'y' => 52.3, 'name' => 'Einstieg Bergpfad', 'side' => 'right'],
], 'zwei Punkte, Punkt oder Komma', PlaceMap::parse('40.6/52.4 Lager; 50,9 / 52,3 Einstieg Bergpfad'));
$check(PlaceMap::parse('100/0') === [['x' => 100.0, 'y' => 0.0, 'name' => '', 'side' => 'left']], 'ohne Namen, am Rand');
foreach (['', 'Lager', '40.6', '101/5', '5/101', '-1/5', '40/50 A;', '40/50' . str_repeat(';40/50', 10), '40/50 ' . str_repeat('x', 61), "40/50 \xC0"] as $text) {
    $check(PlaceMap::parse($text) === [], 'ungültige Angabe', $text);
}

echo "quest-companion-map-test: {$checks} checks, {$failed} failed\n";
exit($failed ? 1 : 0);
