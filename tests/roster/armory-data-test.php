<?php
// Logiktest für ArmoryData (Roster 0.8.0) gegen die bereinigten Armory-Antworten vom 2026-12-10
// (tests/fixtures/blizzard-forever/armory-*.json, item-media-274654.json; Erzeugung scripts/sanitize-blizzard-armory.py).
// Aufruf: php tests/roster/armory-data-test.php [<lib-Verzeichnis>]   (Exit-Code 0 = alle Prüfungen bestanden)
declare(strict_types=1);

$lib = $argv[1] ?? __DIR__ . '/../../packages/roster/files/lib';
require $lib . '/system/lootandorder/ArmoryData.class.php';

use wcf\system\lootandorder\ArmoryData;

$fixtures = __DIR__ . '/../fixtures/blizzard-forever/';
$load = static fn (string $f): array => json_decode(file_get_contents($fixtures . $f), true, 512, JSON_THROW_ON_ERROR);
$checks = 0;
$failed = 0;
$check = static function (bool $ok, string $label) use (&$checks, &$failed): void {
    $checks++;
    if (!$ok) {
        $failed++;
        echo "FAIL: {$label}\n";
    }
};
$responses = static fn (string $n): array => [
    'profile' => $load("armory-profile-{$n}.json"),
    'equipment' => $load("armory-equipment-{$n}.json"),
    'media' => $load("armory-character-media-{$n}.json"),
    'statistics' => $load("armory-statistics-{$n}.json"),
    'pvp' => $load("armory-pvp-summary-{$n}.json"),
    'specializations' => $load("armory-specializations-{$n}.json"),
    'professions' => $load("armory-professions-{$n}.json"),
    'mounts' => $load("armory-collections_mounts-{$n}.json"),
];

// m01: Stufe 50, Paladin, 16 angelegte Items
$a = ArmoryData::fromResponses($responses('m01'));
$check($a['version'] === ArmoryData::VERSION, 'm01: version');
$check($a['profile'] === [
    'factionType' => 'HORDE', 'factionName' => 'Horde', 'genderName' => $a['profile']['genderName'],
    'guildName' => 'Loot and Order', 'rulesetName' => 'Normal', 'achievementPoints' => 0,
], 'm01: profile');
$check(is_string($a['profile']['genderName']), 'm01: gender name present');
$check($a['media']['avatar'] === 'https://render.worldofwarcraft.com/forever-eu/character/0000/000/900001-avatar.jpg', 'm01: avatar');
$check($a['media']['main'] === 'https://render.worldofwarcraft.com/forever-eu/character/0000/000/900001-main-raw.png', 'm01: main-raw preferred');
$check(array_keys($a['items']) === ['HEAD', 'NECK', 'SHOULDER', 'SHIRT', 'CHEST', 'WAIST', 'LEGS', 'FEET', 'WRIST',
    'HANDS', 'FINGER_1', 'FINGER_2', 'TRINKET_1', 'TRINKET_2', 'BACK', 'MAIN_HAND'], 'm01: 16 slots in API order');
$main = $a['items']['MAIN_HAND'];
$check($main['name'] === 'Guillotine der Sandfury' && $main['itemID'] === 274654 && $main['mediaID'] === 274654
    && $main['quality'] === 'RARE' && $main['slotName'] === 'Waffenhand' && $main['hasIcon'] === false, 'm01: main hand item');
$t = $main['tooltip'];
$check($t['damage'] === '112 - 168 Schaden' && $t['speed'] === 'Tempo 3,40' && $t['dps'] === '(41,2 Schaden pro Sekunde)', 'm01: weapon lines');
$check($t['slot'] === 'Zweihändig' && $t['subclass'] === 'Axt' && $t['binding'] === 'Wird beim Aufheben gebunden', 'm01: base lines');
$check($t['stats'] === [
    ['text' => '+14 Kritischer Trefferwert', 'bonus' => true, 'negated' => false],
    ['text' => '+16 Zauberschaden', 'bonus' => true, 'negated' => false],
    ['text' => '+47 Zauberheilung', 'bonus' => true, 'negated' => false],
], 'm01: stats');
$check($t['requirements'] === ['Benötigt Stufe 43'] && $t['durability'] === 'Haltbarkeit 100 / 100', 'm01: requirements, durability');
$check($t['sellPrice'] === ['header' => 'Verkaufspreis:', 'gold' => '2', 'silver' => '69', 'copper' => '62'], 'm01: sell price');
$check(!isset($t['level']), 'm01: Forever items have no item level');
$check(!isset($t['emptySockets']) && !isset($t['set']) && !isset($t['sockets']), 'm01: no sockets or set → keys dropped');
$check(isset($a['items']['NECK']['tooltip']) && !isset($a['items']['NECK']['tooltip']['subclass']), 'm01: hidden subclass dropped');
$check(($a['items']['CHEST']['tooltip']['enchantments'] ?? null) === ['Verzaubert: Zaubermacht +4 und Rüstung +24'], 'm01: enchantment text');
$check(str_starts_with($a['items']['TRINKET_1']['tooltip']['spells'][0] ?? '', 'Benutzen:'), 'm01: trinket spell');
$withoutRanks = static fn (array $talents): array => array_map(static fn (array $tree) => array_diff_key($tree, ['ranks' => 1]), $talents);
$check($withoutRanks($a['talents']) === [['name' => 'Heilig', 'points' => 10, 'id' => 594], ['name' => 'Vergeltung', 'points' => 31, 'id' => 184]], 'm01: talents');
// ab 0.27.0: Ränge je Talent
$check($a['talents'][0]['ranks'] === [145961 => 5, 142623 => 2, 134829 => 3] && count($a['talents'][1]['ranks']) === 13
    && array_sum($a['talents'][1]['ranks']) === 31, 'm01: talent ranks (0.27.0)');
$check(json_decode(json_encode($a['talents']), true) === $a['talents'], 'talent ranks survive JSON storage');
$check(ArmoryData::talents(['specialization_groups' => [['is_active' => true, 'specializations' => [
    ['specialization' => ['id' => 184, 'name' => 'Vergeltung'], 'spent_points' => 3, 'talents' => [['talent' => ['id' => 'x'], 'talent_rank' => 1], 'y', ['talent' => ['id' => 5]]]],
]]]]) === [['name' => 'Vergeltung', 'points' => 3, 'id' => 184]], 'talents: unusable entries give no ranks');
$check(array_map(static fn ($p) => [$p['name'], $p['skill'], $p['max'], $p['primary']], $a['professions']) === [
    ['Mining', 192, 225, true], ['Blacksmithing', 150, 225, true],
    ['Cooking', 30, 75, false], ['Fishing', 20, 75, false], ['First Aid', 50, 150, false],
], 'm01: professions');
$check(array_column($a['professions'], 'id') === [186, 164, 185, 356, 129], 'm01: profession ids (0.10.0)');
$check(ArmoryData::professions(['primaries' => [['profession' => ['name' => 'Mining'], 'skill_points' => 1, 'max_skill_points' => 75]]])
    === [['id' => null, 'name' => 'Mining', 'skill' => 1, 'max' => 75, 'primary' => true]], 'profession without id: id null');
$check($a['honorableKills'] === 1 && $a['mounts'] === 4, 'm01: honorable kills, mounts');
$check(array_keys($a['stats']) === ['general', 'attributes', 'melee', 'ranged', 'spell', 'defense', 'resistances'], 'm01: stat groups');
$byKey = [];
foreach ($a['stats'] as $rows) {
    foreach ($rows as $row) {
        $byKey[$row['key']] = $row;
    }
}
$check($byKey['strength'] === ['key' => 'strength', 'value' => 159.0, 'format' => 'int', 'base' => 85.0], 'm01: strength effective/base');
$check($byKey['health']['value'] === 2906.0 && ($byKey['power']['label'] ?? null) === 'Mana', 'm01: health, power label');
$check(abs($byKey['melee_crit']['value'] - 9.5954) < 1e-6 && $byKey['melee_crit']['format'] === 'percent', 'm01: crit percent');
$check($byKey['armor']['value'] === 2173.0 && $byKey['armor']['base'] === 88.0, 'm01: armor');
$check(count($byKey) === 28, 'm01: 28 stat rows (' . count($byKey) . ')');

// m03: Distanzwaffe, ein Talentbaum
$b = ArmoryData::fromResponses($responses('m03'));
$check(isset($b['items']['RANGED']) && !isset($b['items']['TRINKET_2']), 'm03: ranged slot, no second trinket');
$check(ArmoryData::layout($b['items'])['bottom'] === ['MAIN_HAND', 'OFF_HAND', 'RANGED'], 'm03: ranged in weapon row');
$check($withoutRanks($b['talents']) === [['name' => 'Disziplin', 'points' => 27, 'id' => 613]] && array_sum($b['talents'][0]['ranks']) === 27, 'm03: talents');
$check($b['honorableKills'] === 0 && $b['mounts'] === 2, 'm03: pvp 0, mounts 2');

// m07: Stufe 10, 7 Items, keine Nebenberufe
$c = ArmoryData::fromResponses($responses('m07'));
$check(count($c['items']) === 7 && count($c['professions']) === 2, 'm07: 7 items, 2 professions');
$check($c['talents'] === [['name' => 'Gleichgewicht', 'points' => 5, 'id' => 574, 'ranks' => [134384 => 5]]], 'm07: talents');

// Layout: unbekannter Platz hängt an der Waffenreihe, sortiert
$check(ArmoryData::layout(['HEAD' => [], 'ZZZ' => [], 'AMMO' => []])['bottom'] === ['MAIN_HAND', 'OFF_HAND', 'RANGED', 'AMMO', 'ZZZ'], 'layout: extra slots');

// fehlende Unterseiten (404 → null): leerer, gültiger Datensatz
$empty = ArmoryData::fromResponses(['profile' => $load('armory-profile-m01.json')]);
$check($empty['items'] === [] && $empty['stats'] === [] && $empty['talents'] === [] && $empty['professions'] === []
    && $empty['honorableKills'] === null && $empty['mounts'] === null && $empty['media'] === ['avatar' => null, 'main' => null], 'missing sub-resources');
$check(ArmoryData::fromResponses([])['profile']['guildName'] === null, 'no profile at all');

// Item-Symbol
$check(ArmoryData::itemIcon($load('item-media-274654.json')) === ['url' => 'https://render.worldofwarcraft.com/forever-eu/icons/56/132407.jpg', 'fileDataID' => 132407], 'item icon');
$check(ArmoryData::itemIcon(['assets' => [['key' => 'icon', 'value' => 'https://example.com/x/1.jpg', 'file_data_id' => 1]]]) === null, 'icon: foreign host rejected');
$check(ArmoryData::itemIcon(['assets' => [['key' => 'other', 'value' => 'https://render.worldofwarcraft.com/a/icons/56/77.jpg']]]) === ['url' => 'https://render.worldofwarcraft.com/a/icons/56/77.jpg', 'fileDataID' => 77], 'icon: first asset, id from file name');
$check(ArmoryData::itemIcon(null) === null, 'icon: no media');

// Klassensymbol (Roster 0.8.4): dieselbe Struktur wie Item-Medien; Volkssymbol im selben Verzeichnis
$classIcon = ArmoryData::itemIcon($load('playable-class-media-1.json'));
$check($classIcon === ['url' => 'https://render.worldofwarcraft.com/forever-eu/icons/56/626008.jpg', 'fileDataID' => 626008], 'class icon');
$check(ArmoryData::siblingIconUrl($classIcon['url'], 'race_orc_male.jpg') === 'https://render.worldofwarcraft.com/forever-eu/icons/56/race_orc_male.jpg', 'race icon: same directory');
foreach (['../x.jpg', 'race_orc_male.png', 'Race_Orc.jpg', 'a/b.jpg', '.jpg', ''] as $bad) {
    $check(ArmoryData::siblingIconUrl($classIcon['url'], $bad) === null, "race icon: bad file name rejected: {$bad}");
}
$check(ArmoryData::siblingIconUrl('https://example.com/icons/56/1.jpg', 'race_orc_male.jpg') === null, 'race icon: foreign base rejected');

// Bildadressen nur von render.worldofwarcraft.com
$check(ArmoryData::isRenderUrl('https://render.worldofwarcraft.com/forever-eu/character/1/2/3-avatar.jpg'), 'render url ok');
foreach (['http://render.worldofwarcraft.com/a.jpg', 'https://render.worldofwarcraft.com.evil.example/a.jpg',
    'https://render.worldofwarcraft.com/a.jpg?x=1', 'https://render.worldofwarcraft.com/../a.svg', 'javascript:alert(1)'] as $bad) {
    $check(!ArmoryData::isRenderUrl($bad), "render url rejected: {$bad}");
}
$check(ArmoryData::mediaUrl(['assets' => [['key' => 'main-raw', 'value' => 'https://evil.example/x.png'],
    ['key' => 'avatar', 'value' => 'https://render.worldofwarcraft.com/x/a.jpg']]], 'main') === 'https://render.worldofwarcraft.com/x/a.jpg', 'media: fallback skips foreign host');

// Steuerzeichen des Spiels
$check(ArmoryData::cleanText("|cffffffff+5 Ausdauer|r  \n x") === '+5 Ausdauer x', 'cleanText: color codes, whitespace');
$check(ArmoryData::cleanText('|A:icon:16:16|a') === null && ArmoryData::cleanText(5) === null, 'cleanText: empty after cleaning, non-string');

// Tooltip: Set, leere Sockel, Preis mit unsinnigen Werten
$tip = ArmoryData::tooltip([
    'name' => 'X', 'sockets' => [['socket_type' => ['name' => 'Roter Sockel']], ['item' => ['name' => 'Rubin'], 'display_string' => '+4 Stärke']],
    'set' => ['display_string' => 'Set (1/2)', 'items' => [['item' => ['name' => 'A'], 'is_equipped' => true], ['item' => ['name' => 'B']]],
        'effects' => [['display_string' => '(2) Bonus', 'is_active' => false]]],
    'sell_price' => ['display_strings' => ['header' => 'Preis', 'gold' => '<b>', 'silver' => '0', 'copper' => '5']],
]);
$check($tip['sockets'] === ['Roter Sockel', '+4 Stärke'] && $tip['emptySockets'] === 1, 'tooltip: sockets');
$check($tip['set'] === ['name' => 'Set (1/2)', 'items' => [['name' => 'A', 'equipped' => true], ['name' => 'B', 'equipped' => false]],
    'effects' => [['text' => '(2) Bonus', 'active' => false]]], 'tooltip: set');
$check($tip['sellPrice'] === ['header' => 'Preis', 'gold' => null, 'silver' => '0', 'copper' => '5'], 'tooltip: price digits only');

// Datensatz bleibt als JSON speicherbar (MEDIUMTEXT) und klein
$json = json_encode($a, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
$check(strlen($json) < 64 * 1024, 'm01: stored data < 64 KiB (' . strlen($json) . ' B)');
$check(json_decode($json, true) == $a, 'm01: JSON round trip');

echo "armory-data-test: {$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
