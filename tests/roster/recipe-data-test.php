<?php
// Logiktest für RecipeData und ArmoryData::knownRecipes() (Roster 0.11.0) gegen 197 echte Antworten
// /data/wow/recipe/{id} (de_DE) vom 2026-12-11 (tests/fixtures/blizzard-forever/recipes-de.json) und die Berufe-Antworten
// der Fixture-Charaktere m01/m03/m07. Erwartete Werte unabhängig aus den JSON-Dateien ermittelt (Python, 2026-12-11).
// Ab 0.18.0 zusätzlich RecipeData::parseItem() gegen item-2679/2849/3577.json (/data/wow/item/{id}, 2026-12-14).
// Aufruf: php tests/roster/recipe-data-test.php [<lib-Verzeichnis>]   (Exit-Code 0 = alle Prüfungen bestanden)
declare(strict_types=1);

$lib = $argv[1] ?? __DIR__ . '/../../packages/roster/files/lib';
require $lib . '/system/lootandorder/ArmoryData.class.php';
require $lib . '/system/lootandorder/RecipeData.class.php';

use wcf\system\lootandorder\ArmoryData;
use wcf\system\lootandorder\RecipeData;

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

$responses = [];
foreach ($load('recipes-de.json')['recipes'] as $response) {
    $responses[$response['id']] = $response;
}
$check(count($responses) === 197, 'fixture: 197 recipes');

// --- ArmoryData::knownRecipes() ---
$m01 = ArmoryData::knownRecipes($load('armory-professions-m01.json'));
$check(count($m01) === 87, 'm01: 87 known recipes');
$check($m01[1846] === ['professionID' => 186, 'name' => 'Smelt Gold'], 'm01: 1846 Mining, English name');
$check($m01[1984] === ['professionID' => 164, 'name' => 'Big Bronze Knife'], 'm01: 1984 Blacksmithing');
$check($m01[4344]['professionID'] === 356, 'm01: Fishing spell listed under Fishing');
$check(count(ArmoryData::knownRecipes($load('armory-professions-m03.json'))) === 121, 'm03: 121 known recipes');
$check(count(ArmoryData::knownRecipes($load('armory-professions-m07.json'))) === 25, 'm07: 25 known recipes');
$all = [];
foreach (['m01', 'm03', 'm07'] as $n) {
    $all += ArmoryData::knownRecipes($load("armory-professions-{$n}.json"));
}
$ids = array_keys($all);
sort($ids);
$fixtureIDs = array_keys($responses);
sort($fixtureIDs);
$check($ids === $fixtureIDs, 'm01+m03+m07: exactly the 197 fixture recipes');
$check(ArmoryData::knownRecipes(null) === [], 'null (404): no recipes');
$check(ArmoryData::knownRecipes(['primaries' => [
    ['profession' => ['name' => 'Mining'], 'tiers' => [['known_recipes' => [['id' => 1, 'name' => 'x']]]]],
    ['profession' => ['id' => 186], 'tiers' => [['known_recipes' => [['id' => 0], ['id' => '5'], 'x', ['id' => 7]]]]],
    ['profession' => ['id' => 164], 'tiers' => [['known_recipes' => [['id' => 7, 'name' => 'dup']]]]],
]]) === [7 => ['professionID' => 186, 'name' => '']], 'invalid ids skipped, first profession wins, missing name empty');

// --- RecipeData::parse() ---
$parsed = [];
foreach ($responses as $id => $response) {
    $parsed[$id] = RecipeData::parse($response, $id);
}
$check(count(array_filter($parsed, static fn ($r) => $r !== null)) === 197, 'all 197 parse');
$craftable = array_filter($parsed, static fn ($r) => $r['isCraftable']);
$check(count($craftable) === 192, '192 craftable (with reagents)');
$check(count(array_filter($parsed, static fn ($r) => $r['craftedItemID'] > 0)) === 171, '171 with crafted item');
$enchantments = array_filter($craftable, static fn ($r) => $r['craftedItemID'] === 0);
$check(count($enchantments) === 21, '21 craftable without item (enchantments)');
$check(count(array_filter($enchantments, static fn ($r) => $r['description'] !== '')) === 21, 'all 21 enchantments have a description');
$notCraftable = array_keys(array_filter($parsed, static fn ($r) => !$r['isCraftable']));
sort($notCraftable);
$check($notCraftable === [1570, 2036, 4344, 4346, 7316], 'not craftable: the 5 profession spells');
$check(array_sum(array_map(static fn ($r) => count($r['reagents']), $parsed)) === 427, '427 reagent entries in total');
$check(end($parsed[55455]['reagents']) === ['id' => 11082, 'name' => 'Große Astralessenz', 'quantity' => 0]
    && count($parsed[55455]['reagents']) === 6, '55455: reagent with quantity 0 kept as delivered');

$check($parsed[1846] === [
    'name' => 'Gold verhütten',
    'description' => 'Ermöglicht dem Minenarbeiter, einen Brocken Golderz zu einem Goldbarren zu verhütten. Das Verhütten von Gold erfordert eine Schmiede.',
    'craftedItemID' => 3577,
    'craftedItemName' => 'Goldbarren',
    'craftedQuantity' => 1,
    'reagents' => [['id' => 2776, 'name' => 'Golderz', 'quantity' => 1]],
    'isCraftable' => true,
], '1846: complete record');
$check($parsed[1853]['reagents'] === [
    ['id' => 2841, 'name' => 'Bronzebarren', 'quantity' => 8],
    ['id' => 3466, 'name' => 'Starker Fluxus', 'quantity' => 1],
    ['id' => 1206, 'name' => 'Moosachat', 'quantity' => 1],
    ['id' => 1210, 'name' => 'Schattenedelstein', 'quantity' => 1],
    ['id' => 3478, 'name' => 'Grober Schleifstein', 'quantity' => 2],
    ['id' => 2319, 'name' => 'Mittleres Leder', 'quantity' => 2],
], '1853: 6 reagents in API order');
$check($parsed[4289]['craftedItemID'] === 0 && $parsed[4289]['craftedItemName'] === ''
    && $parsed[4289]['name'] === 'Armschiene - Minderwertige Ausdauer'
    && $parsed[4289]['reagents'] === [['id' => 247786, 'name' => 'Magiepartikel', 'quantity' => 1]], '4289: enchantment');
$check($parsed[4417]['craftedQuantity'] === 3 && $parsed[54213]['craftedQuantity'] === 3, 'quantity 3');
$check($parsed[1600]['craftedQuantity'] === 2, 'quantity 2');
$check($parsed[4344]['craftedQuantity'] === 0 && $parsed[4344]['reagents'] === [], '4344 Fishing: no quantity, no reagents');
$quantities = array_count_values(array_map(static fn ($r) => $r['craftedQuantity'], $parsed));
ksort($quantities);
$check($quantities === [0 => 5, 1 => 183, 2 => 7, 3 => 2], 'quantity distribution 0/1/2/3 = 5/183/7/2');

// Rückfall und Fehlerfälle
$base = ['id' => 9, 'name' => 'X', 'reagents' => [['reagent' => ['id' => 1, 'name' => 'R'], 'quantity' => 1]]];
$check(RecipeData::parse($base + ['horde_crafted_item' => ['id' => 5, 'name' => 'H'], 'alliance_crafted_item' => ['id' => 6, 'name' => 'A']], 9)['craftedItemID'] === 5,
    'faction variants: horde before alliance');
$check(RecipeData::parse($base + ['alliance_crafted_item' => ['id' => 6, 'name' => 'A']], 9)['craftedItemName'] === 'A', 'alliance fallback');
$check(RecipeData::parse($base + ['crafted_item' => ['id' => 4, 'name' => 'C'], 'horde_crafted_item' => ['id' => 5]], 9)['craftedItemID'] === 4,
    'crafted_item preferred');
$check(RecipeData::parse($base, 10) === null, 'id mismatch: null');
$check(RecipeData::parse(null, 9) === null, '404: null');
$check(RecipeData::parse(['id' => 9, 'name' => '  '], 9) === null, 'empty name: null');
$check(RecipeData::parse(['id' => 9, 'name' => 'X', 'reagents' => [
    ['reagent' => ['id' => 1], 'quantity' => -1], ['reagent' => ['id' => -1], 'quantity' => 1], 'x', ['quantity' => 2],
    ['reagent' => ['id' => 2], 'quantity' => '1'],
]], 9)['isCraftable'] === false, 'invalid reagents skipped: not craftable');
$check(count(RecipeData::parse(['id' => 9, 'name' => 'X', 'reagents' => array_fill(0, 30, ['reagent' => ['id' => 1, 'name' => 'R'], 'quantity' => 1])], 9)['reagents'])
    === RecipeData::MAX_REAGENTS, 'reagents capped');
$long = RecipeData::parse(['id' => 9, 'name' => str_repeat('ä', 300), 'description' => str_repeat('b', 2000)], 9);
$check(mb_strlen($long['name']) === RecipeData::NAME_LENGTH && mb_strlen($long['description']) === RecipeData::DESCRIPTION_LENGTH, 'lengths capped');
$check(RecipeData::parse(['id' => 9, 'name' => 'X', 'crafted_quantity' => ['value' => 0.0]], 9)['craftedQuantity'] === 0, 'quantity 0 ignored');

// --- RecipeData::parseItem() (ab 0.18.0) gegen echte Antworten /data/wow/item/{id} (de_DE, 2026-12-14). Erwartete
// Werte aus den JSON-Dateien abgelesen (Python, 2026-12-14). ---
$axe = RecipeData::parseItem($load('item-2849.json'), 2849);
$check($axe !== null && $axe['name'] === 'Bronzene Axt' && $axe['quality'] === 'UNCOMMON' && $axe['qualityName'] === 'Selten',
    'item 2849: name and quality');
$check(($axe['binding'] ?? null) === 'Wird beim Anlegen gebunden' && ($axe['slot'] ?? null) === 'Einhändig'
    && ($axe['subclass'] ?? null) === 'Axt', 'item 2849: binding, slot, subclass');
$check(($axe['damage'] ?? null) === '20 - 38 Schaden' && ($axe['speed'] ?? null) === 'Tempo 2,50'
    && ($axe['dps'] ?? null) === '(11,6 Schaden pro Sekunde)', 'item 2849: weapon');
$check(($axe['stats'] ?? null) === [['text' => '+3 Stärke', 'bonus' => false, 'negated' => false]], 'item 2849: stats');
$check(($axe['durability'] ?? null) === 'Haltbarkeit 65 / 65' && ($axe['requirements'] ?? null) === ['Benötigt Stufe 18'],
    'item 2849: durability and level requirement');
$check(($axe['sellPrice'] ?? null) === ['header' => 'Verkaufspreis:', 'gold' => '0', 'silver' => '9', 'copper' => '17'],
    'item 2849: sell price');
$meat = RecipeData::parseItem($load('item-2679.json'), 2679);
$check($meat !== null && $meat['quality'] === 'COMMON' && count($meat['spells'] ?? []) === 1
    && str_starts_with($meat['spells'][0], 'Benutzen: Stellt im Verlauf von 18 Sek. 72 Punkt(e) Gesundheit wieder her.'),
    'item 2679: use effect');
$check(!isset($meat['subclass']) && !isset($meat['binding']), 'item 2679: hidden subclass and no binding omitted');
$bar = RecipeData::parseItem($load('item-3577.json'), 3577);
$check($bar !== null && $bar['name'] === 'Goldbarren' && $bar['quality'] === 'UNCOMMON' && !isset($bar['stats']),
    'item 3577: trade good without stats');
$check(RecipeData::parseItem($load('item-2849.json'), 2850) === null, 'item: id mismatch null');
$check(RecipeData::parseItem(null, 2849) === null, 'item: 404 null');
$check(RecipeData::parseItem(['id' => 1, 'name' => 'X'], 1) === null, 'item: without preview_item null');
$check(RecipeData::parseItem(['id' => 1, 'preview_item' => ['name' => '  ']], 1) === null, 'item: empty name null');

echo $failed === 0 ? "OK: {$checks} checks\n" : "FAILED: {$failed} of {$checks} checks\n";
exit($failed === 0 ? 0 : 1);
