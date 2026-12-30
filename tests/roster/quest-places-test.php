<?php
// Logiktest für QuestPlaces (ab Roster 0.34.0, ohne Datenbank): Angaben vollständig und plausibel, Sprache, Fraktionen, unbekannte Quest;
// jede im Repo verlinkte Quest der Guides ist enthalten oder hier als unbelegt genannt, dazu die 23 der Quest-Gefährten (0.34.1).
//   php tests/roster/quest-places-test.php packages/roster/files/lib
declare(strict_types=1);

use wcf\system\lootandorder\QuestPlaces;

require rtrim($argv[1] ?? '', '/') . '/system/lootandorder/QuestPlaces.class.php';
$checks = $failed = 0;
$check = static function (bool $ok, string $label) use (&$checks, &$failed): void {
    $checks++;
    if (!$ok) {
        $failed++;
        echo "FAIL: {$label}\n";
    }
};

$check(
    QuestPlaces::get(4941, 'de_DE') === [
        'start' => ['name' => 'Kriegsherr Goretooth', 'spots' => [['map' => 1418, 'zone' => 'Ödland', 'point' => [5.8, 47.6], 'faction' => '']], 'manual' => true],
        'end' => ['name' => 'Thrall', 'spots' => [['map' => 1454, 'zone' => 'Orgrimmar', 'point' => [32.0, 37.8], 'faction' => '']], 'manual' => true],
    ],
    'Beginn und Abgabe, deutsch'
);
$check(QuestPlaces::get(6568, 'en_US')['end']['name'] === 'Myranda the Hag' && QuestPlaces::get(6568, 'fr_FR')['end']['name'] === 'Myranda the Hag', 'sonst englisch');
$check(QuestPlaces::get(6567, 'de_DE')['end'] === ['name' => 'Rexxar', 'spots' => [['map' => 1443, 'zone' => 'Desolace', 'point' => null, 'faction' => '']], 'manual' => true], 'umherlaufend: ohne Koordinaten');
$check(
    QuestPlaces::get(79192, 'de_DE')['start'] === ['name' => 'Festgenagelte Planke', 'spots' => [
        ['map' => 1436, 'zone' => 'Westfall', 'point' => [37.1, 50.1], 'faction' => 'horde'],
        ['map' => 1413, 'zone' => 'Brachland', 'point' => [46.1, 74.3], 'faction' => 'alliance'],
    ], 'manual' => true],
    'je Fraktion ein Ort'
);
$check(
    QuestPlaces::get(5722, 'de_DE')['end'] === ['name' => 'Maur Grimmtotem', 'spots' => [['map' => 0, 'zone' => 'Ragefireabgrund', 'point' => null, 'faction' => '', 'inside' => true]], 'manual' => true],
    'Abgabe im Dungeon: ohne Koordinaten, gekennzeichnet'
);
$check(QuestPlaces::get(765, 'de_DE')['start'] === ['name' => 'Morin Cloudstalker', 'spots' => [['map' => 1412, 'zone' => 'Mulgore', 'point' => null, 'faction' => '']], 'manual' => true], 'Morin läuft umher');
$check(array_keys(QuestPlaces::get(98325, 'de_DE')) === ['end'], 'nur die Abgabe belegt');
$check(QuestPlaces::get(97252, 'de_DE') === [] && QuestPlaces::get(1, 'de_DE') === [], 'nicht belegt: leer');

// ab 0.35.1: Geladenes hat Vorrang; die Liste ergänzt Namen, „läuft umher“, den Dungeon, Lücken und die Orte je Fraktion
$npc = static fn (string $name, ?int $map = null, array $point = [10.0, 20.0]): array => ['kind' => 'npc', 'id' => 1, 'name' => $name] + ($map !== null ? ['map' => $map, 'point' => $point] : []);
$places = QuestPlaces::get(4941, 'de_DE', ['start' => $npc('Warlord Goretooth', 1418), 'end' => $npc('Somebody Else', 1411)]);
$check($places['start']['name'] === 'Kriegsherr Goretooth' && $places['start']['spots'][0]['point'] === [10.0, 20.0] && !isset($places['start']['manual']), 'geladene Koordinaten, deutscher Name');
$check($places['end']['name'] === 'Somebody Else' && $places['end']['spots'][0]['zone'] === 'Durotar' && isset($places['end']['loaded']), 'andere Person: Geladenes gilt');
$places = QuestPlaces::get(4941, 'de_DE', ['end' => $npc('Thrall', 1454)]);
$check(isset($places['start']['manual']) && !isset($places['start']['loaded']) && $places['start']['spots'][0]['point'] === [5.8, 47.6], 'fehlende Seite aus der Liste');
$places = QuestPlaces::get(1, 'de_DE', ['start' => $npc('Rexxar', 1443), 'end' => $npc('Rexxar', 1411)]);
$check($places['start']['spots'][0]['point'] === null && isset($places['start']['manual'], $places['start']['loaded']), 'läuft umher: ohne Punkt, beide Quellen');
$check($places['end']['spots'][0]['point'] === [10.0, 20.0] && !isset($places['end']['manual']), 'auf anderer Karte: mit Punkt');
$places = QuestPlaces::get(3446, 'de_DE', ['end' => ['classic' => true] + $npc('Altar of Hakkar')]);
$check($places['end']['name'] === 'Altar von Hakkar' && $places['end']['spots'][0]['inside'] === true && !isset($places['end']['classic']), 'Dungeon aus der Liste');
$check(QuestPlaces::get(1, 'de_DE', ['end' => $npc('Altar of Hakkar', 1435)])['end']['spots'][0]['zone'] === 'Sümpfe des Elends', 'Dungeon nur ohne geladenen Ort');
$places = QuestPlaces::get(79192, 'de_DE', ['start' => $npc('Nailed Plank', 1413), 'end' => $npc('Pocket Litter', 1442)]);
$check(count($places['start']['spots']) === 2 && !isset($places['start']['loaded']) && isset($places['end']['loaded']), 'je Fraktion verschieden: Liste');
$places = QuestPlaces::get(79976, 'de_DE', ['start' => $npc('Messenger Bag', 1417), 'end' => $npc('Hastily Rolled-Up Satchel', 1417)]);
$check($places === QuestPlaces::get(79976, 'de_DE') && $places['end']['spots'][0]['zone'] === 'Vorgebirge von Hillsbrad', 'Kuriertasche: Karte wie im Guide');
$check(QuestPlaces::get(1, 'de_DE', ['start' => $npc('Messenger Bag', 1417)])['start']['name'] === 'Kuriertasche', 'andere Quest: geladen, deutscher Name');

// Kette: Die Abgabe einer Quest ist der Beginn der nächsten
foreach ([[79007, 79192], [79192, 79980], [79980, 79974], [79974, 79975], [79975, 79976], [98325, 4903], [4903, 4941], [4941, 4974], [4974, 6566], [6566, 6567], [6567, 6568], [6568, 6569], [6569, 6570], [6570, 6582], [6582, 6583], [6583, 6584], [6584, 6585], [6585, 6601], [6601, 6602]] as [$quest, $next]) {
    $end = QuestPlaces::get($quest, 'de_DE')['end'];
    $start = QuestPlaces::get($next, 'de_DE')['start'];
    $check($end['name'] === $start['name'] && $end['spots'][0]['point'] === $start['spots'][0]['point'], "Abgabe {$quest} = Beginn {$next}");
}

// Guides: jede verlinkte Quest
$linked = [];
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/../../content/articles', FilesystemIterator::SKIP_DOTS)) as $file) {
    if ($file->getExtension() === 'js') {
        preg_match_all('~\[quest=(\d+)\]~', file_get_contents($file->getPathname()), $matches);
        $linked += array_flip($matches[1]);
    }
}
$check(count($linked) === 25, '25 Quests in den Guides, gefunden: ' . count($linked));
$check(array_values(array_filter(array_keys($linked), static fn (int $id) => QuestPlaces::get($id, 'de_DE') === [])) === [97252], 'nur 97252 ohne Ort');
// Quest-Gefährten der Testinstanz (Stand 2026-12-29): jede mit Beginn und Abgabe
$companions = [765, 773, 846, 870, 914, 962, 1131, 1446, 1486, 1487, 1491, 2936, 3446, 3447, 5722, 5723, 5761, 6563, 95697, 96986, 96988, 99080, 99187];
$check(count($companions) === 23 && array_intersect($companions, array_keys($linked)) === [], '23 weitere Quests');
foreach ($companions as $id) {
    $check(array_keys(QuestPlaces::get($id, 'de_DE')) === ['start', 'end'], "{$id}: Beginn und Abgabe");
}
$ids = array_keys((new ReflectionClassConstant(QuestPlaces::class, 'QUESTS'))->getValue());
$check(array_diff($ids, array_keys($linked), $companions) === [], 'keine weiteren Quests eingetragen');
$places = (new ReflectionClassConstant(QuestPlaces::class, 'PLACES'))->getValue();
$used = [];
$quests = (new ReflectionClassConstant(QuestPlaces::class, 'QUESTS'))->getValue();
array_walk_recursive($quests, static function ($key) use (&$used): void {
    $used[$key ?? ''] = true;
});
$check(array_diff_key($places, $used) === [], 'kein Ort ohne Quest');
foreach ($ids as $id) {
    foreach (['de_DE', 'en_US'] as $locale) {
        foreach (QuestPlaces::get($id, $locale) as $kind => $place) {
            $valid = $place['name'] !== '' && $place['spots'] !== [];
            foreach ($place['spots'] as $spot) {
                $valid = $valid && $spot['zone'] !== '' && ($spot['map'] !== 0) === (($spot['inside'] ?? false) === false) && ($spot['point'] === null || (min($spot['point']) > 0 && max($spot['point']) < 100));
            }
            $check($valid, "{$id} {$locale} {$kind}: Name, Zone, Koordinaten");
        }
    }
}

// ab 0.36.0: Namen aller Karten
$names = QuestPlaces::getMapNames('de_DE');
$check(count($names) === 54 && array_keys($names) === QuestPlaces::getMapIDs() && $names[1454] === 'Orgrimmar' && $names[2548] === 'Flusslande', '54 Karten mit Namen');
$check(QuestPlaces::getMapNames('en_US')[1418] === 'Badlands', 'Namen englisch');

echo "quest-places: {$checks} checks, {$failed} failed\n";
exit($failed ? 1 : 0);
