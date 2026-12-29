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
        'start' => ['name' => 'Kriegsherr Goretooth', 'spots' => [['zone' => 'Ödland', 'point' => [5.8, 47.6], 'faction' => '']]],
        'end' => ['name' => 'Thrall', 'spots' => [['zone' => 'Orgrimmar', 'point' => [32.0, 37.8], 'faction' => '']]],
    ],
    'Beginn und Abgabe, deutsch'
);
$check(QuestPlaces::get(6568, 'en_US')['end']['name'] === 'Myranda the Hag' && QuestPlaces::get(6568, 'fr_FR')['end']['name'] === 'Myranda the Hag', 'sonst englisch');
$check(QuestPlaces::get(6567, 'de_DE')['end'] === ['name' => 'Rexxar', 'spots' => [['zone' => 'Desolace', 'point' => null, 'faction' => '']]], 'umherlaufend: ohne Koordinaten');
$check(
    QuestPlaces::get(79192, 'de_DE')['start'] === ['name' => 'Festgenagelte Planke', 'spots' => [
        ['zone' => 'Westfall', 'point' => [37.1, 50.1], 'faction' => 'horde'],
        ['zone' => 'Brachland', 'point' => [46.1, 74.3], 'faction' => 'alliance'],
    ]],
    'je Fraktion ein Ort'
);
$check(
    QuestPlaces::get(5722, 'de_DE')['end'] === ['name' => 'Maur Grimmtotem', 'spots' => [['zone' => 'Ragefireabgrund', 'point' => null, 'faction' => '', 'inside' => true]]],
    'Abgabe im Dungeon: ohne Koordinaten, gekennzeichnet'
);
$check(QuestPlaces::get(765, 'de_DE')['start'] === ['name' => 'Morin Cloudstalker', 'spots' => [['zone' => 'Mulgore', 'point' => null, 'faction' => '']]], 'Morin läuft umher');
$check(array_keys(QuestPlaces::get(98325, 'de_DE')) === ['end'], 'nur die Abgabe belegt');
$check(QuestPlaces::get(97252, 'de_DE') === [] && QuestPlaces::get(1, 'de_DE') === [], 'nicht belegt: leer');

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
                $valid = $valid && $spot['zone'] !== '' && ($spot['point'] === null || (min($spot['point']) > 0 && max($spot['point']) < 100));
            }
            $check($valid, "{$id} {$locale} {$kind}: Name, Zone, Koordinaten");
        }
    }
}

echo "quest-places: {$checks} checks, {$failed} failed\n";
exit($failed ? 1 : 0);
