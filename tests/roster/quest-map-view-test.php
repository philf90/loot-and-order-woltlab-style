<?php
// Logiktest für QuestMapView (ab Roster 0.36.0, ohne Datenbank): gemeinsamer Ausschnitt, getrennte, ganze Zone, je Fraktion, ohne Karte,
// Markierungen am selben Ort, große Karten je Zone.
//   php tests/roster/quest-map-view-test.php packages/roster/files/lib
declare(strict_types=1);

use wcf\system\lootandorder\QuestMapView;
use wcf\system\lootandorder\QuestPlaces;

$lib = rtrim($argv[1] ?? '', '/') . '/system/lootandorder/';
require $lib . 'QuestPlaces.class.php';
require $lib . 'QuestMapImport.class.php';
require $lib . 'QuestMapView.class.php';
$checks = $failed = 0;
$check = static function (bool $ok, string $label, mixed $detail = null) use (&$checks, &$failed): void {
    $checks++;
    if (!$ok) {
        $failed++;
        echo "FAIL: {$label} " . json_encode($detail, JSON_UNESCAPED_UNICODE) . "\n";
    }
};
$urls = [];
foreach (QuestPlaces::getMapIDs() as $mapID) {
    $urls[$mapID] = "/map/{$mapID}";
}
$label = static fn (string $zone, string $faction): string => $zone . ($faction !== '' ? " ({$faction})" : '');
$view = static fn (int $id, array $loaded = [], ?array $only = null): ?array => QuestMapView::build(QuestPlaces::get($id, 'de_DE', $loaded), $only ?? $urls, $label);
$npc = static fn (int $map, float $x, float $y, string $name = 'A'): array => ['kind' => 'npc', 'id' => 1, 'name' => $name, 'map' => $map, 'point' => [$x, $y]];
$sides = static fn (array $markers): array => array_map(static fn (array $m) => [$m['kind'], $m['side']], $markers);

// zwei Zonen
$v = $view(4941);
$check($v['shared'] === null && count($v['crops']['start']) === 1 && count($v['crops']['end']) === 1, 'zwei Zonen: zwei Ausschnitte', $v);
$check($v['crops']['start'][0] === ['zone' => 'Ödland', 'url' => '/map/1418', 'size' => 'normal', 'x' => 5.8, 'y' => 47.6, 'markers' => [['kind' => 'start', 'x' => 5.8, 'y' => 47.6, 'side' => '']], 'large' => 0], 'Ausschnitt', $v['crops']['start']);
$check($v['crops']['end'][0]['large'] === 1 && array_column($v['large'], 'zone') === ['Ödland', 'Orgrimmar'] && array_column($v['large'], 'kinds') === ['start', 'end'], 'je Zone eine große Karte', $v['large']);
$check($v['large'][1]['places'] === [['kind' => 'end', 'index' => 0]], 'große Karte nennt ihren Ort');

// gleiche Zone
$v = $view(1, ['start' => $npc(1413, 52.2, 31.9), 'end' => $npc(1413, 52.2, 31.9)]);
$check($v['shared']['size'] === 'shared' && $sides($v['shared']['markers']) === [['start', 'left'], ['end', 'right']], 'selber Ort: Markierungen nebeneinander', $v['shared']);
$check($v['crops'] === ['start' => [], 'end' => []] && count($v['large']) === 1 && $v['large'][0]['kinds'] === 'both' && count($v['large'][0]['places']) === 2, 'selber Ort: eine große Karte', $v);
$v = $view(1, ['start' => $npc(1442, 40.8, 52.6), 'end' => $npc(1442, 39.6, 49.9)]);
$check($v['shared']['size'] === 'near' && [$v['shared']['x'], $v['shared']['y']] === [40.2, 51.25], 'dicht beieinander: stärker vergrößert, Mitte dazwischen', $v['shared']);
$check($sides($v['shared']['markers']) === [['start', 'right'], ['end', 'left']], 'Abgabe westlich des Beginns: links', $v['shared']);
$v = $view(1, ['start' => $npc(1413, 40.0, 30.0), 'end' => $npc(1413, 70.0, 50.0)]);
$check($v['shared']['size'] === 'shared' && $sides($v['shared']['markers']) === [['start', ''], ['end', '']], 'beide passen in einen Ausschnitt', $v['shared']);
foreach ([[77.0, 30.0], [40.0, 53.0]] as [$x, $y]) {
    $v = $view(1, ['start' => $npc(1413, 40.0, 30.0), 'end' => $npc(1413, $x, $y)]);
    $check($v['shared'] === null && count($v['large']) === 1 && $v['large'][0]['kinds'] === 'both' && $v['crops']['end'][0]['large'] === 0, 'weit auseinander: getrennt, eine große Karte', $v);
}

// ohne Koordinaten
$v = $view(6567);
$check($v['crops']['end'][0]['size'] === 'zone' && $v['crops']['end'][0]['markers'] === [] && $v['large'][1]['markers'] === [], 'läuft umher: ganze Zone ohne Markierung', $v);
$v = $view(6602);
$check($v['shared'] === null && $v['large'][0]['markers'] === [], 'beide laufen umher: kein gemeinsamer Ausschnitt', $v);
$v = $view(1, ['start' => ['kind' => 'npc', 'id' => 1, 'name' => 'A', 'map' => 1413, 'several' => true], 'end' => $npc(1413, 50.0, 50.0)]);
$check($v['shared'] === null && $v['crops']['start'][0]['size'] === 'zone' && count($v['large'][0]['markers']) === 1, 'an mehreren Stellen: ganze Zone', $v);
$check($view(1, ['start' => ['kind' => 'npc', 'id' => 1, 'name' => 'A', 'several' => true]]) === null, 'in mehreren Gebieten: keine Karte');

// je Fraktion, Dungeon, Gegenstand
$v = $view(79192);
$check(array_column($v['crops']['start'], 'zone') === ['Westfall (horde)', 'Brachland (alliance)'] && array_column($v['crops']['start'], 'large') === [0, 1], 'je Fraktion eine Karte', $v['crops']);
$check(array_column($v['large'], 'zone') === ['Westfall (horde)', 'Brachland (alliance)', 'Steinkrallengebirge'], 'drei große Karten', $v['large']);
$v = $view(5722);
$check($v['crops']['end'] === [] && count($v['crops']['start']) === 1 && count($v['large']) === 1, 'im Dungeon keine Karte', $v);
$v = $view(1, ['start' => ['kind' => 'item', 'id' => 5, 'name' => 'Brief'], 'end' => $npc(1413, 50.0, 50.0)]);
$check($v['shared'] === null && $v['crops']['start'] === [] && count($v['crops']['end']) === 1, 'Gegenstand startet: nur die Abgabe', $v);

// fehlende Karten
$v = $view(4941, [], [1454 => '/map/1454']);
$check($v['crops']['start'] === [] && $v['crops']['end'][0]['large'] === 0 && count($v['large']) === 1, 'nur eine Karte hochgeladen', $v);
$check($view(4941, [], []) === null && $view(97252) === null, 'ohne Karte oder Ort: nichts');

// jede Quest der Liste
foreach (QuestPlaces::getIDs() as $id) {
    $v = $view($id);
    $ok = true;
    foreach ([...($v['shared'] ?? null) !== null ? [$v['shared']] : [], ...$v['crops']['start'] ?? [], ...$v['crops']['end'] ?? []] as $crop) {
        $ok = $ok && isset($v['large'][$crop['large']]) && $v['large'][$crop['large']]['url'] === $crop['url'];
    }
    $check($ok, "{$id}: Ausschnitt und große Karte gehören zusammen", $v);
}

echo "quest-map-view: {$checks} checks, {$failed} failed\n";
exit($failed ? 1 : 0);
