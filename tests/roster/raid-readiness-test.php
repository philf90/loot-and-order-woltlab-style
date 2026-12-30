<?php
// Logiktest für die Raid-Bereitschaft (Roster 0.39.0, ohne Datenbank): ActivityData::completedQuests(), RaidAttunement, die Felder der
// Ausrüstung in ArmoryData, GearCheck und RaidReadiness::getCompanions()/count():
//   php tests/roster/raid-readiness-test.php packages/roster/files/lib
declare(strict_types=1);

use wcf\system\lootandorder\ActivityData;
use wcf\system\lootandorder\ArmoryData;
use wcf\system\lootandorder\GearCheck;
use wcf\system\lootandorder\RaidAttunement;
use wcf\system\lootandorder\RaidReadiness;

$lib = rtrim($argv[1] ?? '', '/');
foreach (['ActivityData', 'ArmoryData', 'GearCheck', 'RaidAttunement', 'RaidReadiness'] as $class) {
    require $lib . "/system/lootandorder/{$class}.class.php";
}
// Ersatz ohne Datenbank; RaidReadiness liest davon nur characterID
$stub = new class (0) {
    public function __construct(public int $characterID)
    {
    }
};
class_alias($stub::class, 'wcf\data\lootandorder\character\Character');

$checks = $failed = 0;
$check = static function (bool $ok, string $label) use (&$checks, &$failed): void {
    $checks++;
    if (!$ok) {
        $failed++;
        echo "FAIL: {$label}\n";
    }
};
$load = static fn (string $f): array => json_decode(file_get_contents(__DIR__ . "/../fixtures/blizzard-forever/{$f}"), true, 512, JSON_THROW_ON_ERROR);

// 1) Antwort /quests/completed
$ids = RaidAttunement::getQuestIDs();
$check(count($ids) === 16 && count(array_unique($ids)) === 16 && count(RaidAttunement::getSteps()) === 15, 'quests: 15 steps, 16 numbers');
$answer = static fn (array $quests, int $id = 1): array => ['character' => ['id' => $id], 'quests' => array_map(static fn (int $q) => ['id' => $q, 'name' => 'x'], $quests)];
$check(ActivityData::completedQuests($answer([5, 4941, 7, 98325]), 1, $ids) === [98325, 4941], 'completed: only the quests of the attunement');
$check(ActivityData::completedQuests($answer([]), 1, $ids) === [], 'completed: empty list is a valid state');
foreach (['404' => null, 'no list' => ['character' => ['id' => 1]], 'other character' => $answer([4941], 2), 'no character' => ['quests' => []],
    'broken entry' => ['character' => ['id' => 1], 'quests' => [['id' => 4941], ['name' => 'x']]], 'text as id' => ['character' => ['id' => 1], 'quests' => [['id' => '4941']]]] as $label => $response) {
    $check(ActivityData::completedQuests($response, 1, $ids) === null, "completed: {$label} is unusable");
}

// 2) Fortschritt
$stages = static fn (array $p): array => array_map(static fn (array $s) => "{$s['done']}/{$s['total']}" . ($s['isCurrent'] ? '*' : ''), $p['stages']);
foreach ([
    'nothing' => [[], 0, [98325], ['0/4*', '0/4', '0/5', '0/2']],
    'first' => [[98325], 1, [4903], ['1/4*', '0/4', '0/5', '0/2']],
    'gap is closed' => [[4941], 3, [4974], ['3/4*', '0/4', '0/5', '0/2']],
    'end of a stage' => [[98325, 4903, 4941, 4974], 4, [6566], ['4/4', '0/4*', '0/5', '0/2']],
    'second number of „Für die Horde!“' => [[85883], 4, [6566], ['4/4', '0/4*', '0/5', '0/2']],
    'before the skulls' => [[6570], 9, [6582, 6583, 6584], ['4/4', '4/4', '1/5*', '0/2']],
    'one skull, the others stay open' => [[6583], 10, [6582, 6584], ['4/4', '4/4', '2/5*', '0/2']],
    'last skull of three' => [[6582, 6584], 11, [6583], ['4/4', '4/4', '3/5*', '0/2']],
    'all three skulls' => [[6584, 6582, 6583], 12, [6585], ['4/4', '4/4', '4/5*', '0/2']],
    'Axtroz includes the skulls' => [[6585], 13, [6601], ['4/4', '4/4', '5/5', '0/2*']],
    'last step' => [[6601], 14, [6602], ['4/4', '4/4', '5/5', '1/2*']],
    'complete' => [[6602], 15, [], ['4/4', '4/4', '5/5', '2/2']],
] as $label => [$completed, $count, $next, $want]) {
    $p = RaidAttunement::evaluate($completed);
    $check($p['count'] === $count && $p['total'] === 15 && $p['next'] === $next && $stages($p) === $want && $p['isComplete'] === ($next === []),
        "attunement, {$label}: " . json_encode([$p['count'], $p['next'], $stages($p)]));
}
$check(RaidAttunement::evaluate([], true)['isComplete'] && RaidAttunement::evaluate([4941], true)['count'] === 15, 'attunement: the amulet counts as complete');
$states = array_column(array_merge(...array_column(RaidAttunement::evaluate([6583])['stages'], 'quests')), 'state', 'questID');
$check($states[6570] === 'done' && $states[6582] === 'next' && $states[6583] === 'done' && $states[6584] === 'next' && $states[6585] === 'open', 'attunement: state per quest');
$check(array_column(RaidAttunement::evaluate([6583])['stages'], 'percent') === [100.0, 100.0, 40.0, 0.0], 'attunement: bar per stage');

// 3) Felder der Ausrüstung; Werte aus den Fixtures, von Hand gezählt (2026-12-30)
$gear = static fn (string $n, int $classID, array $stats = []): ?array => GearCheck::evaluate(ArmoryData::equipment($load("armory-equipment-{$n}.json")), $stats, $classID);
$m01 = ArmoryData::equipment($load('armory-equipment-m01.json'));
$check($m01['CHEST']['isEnchanted'] && !$m01['WRIST']['isEnchanted'] && $m01['CHEST']['durability'] === ['value' => 95, 'max' => 100]
    && $m01['BACK']['durability'] === null && $m01['MAIN_HAND']['inventoryType'] === 'TWOHWEAPON', 'equipment m01: new fields');
$g = $gear('m01', 2);
$check($g['enchanted'] === 3 && $g['enchantable'] === 7 && $g['missing'] === ['HANDS', 'WRIST', 'BACK', 'MAIN_HAND'], 'm01: 3 of 7 enchanted (' . json_encode($g) . ')');
$check($g['optional'] === ['HEAD', 'SHOULDER', 'NECK'] && $g['empty'] === ['RELIC'], 'm01, paladin: relic empty, off hand not with a two-handed weapon');
// Summe 576 von 600; am niedrigsten die Taille mit 37 / 40
$check($g['durability'] === 96 && $g['lowest'] === ['slot' => 'WAIST', 'percent' => 93] && !$g['needsRepair'], 'm01: durability');
$g = $gear('m03', 5);
$check($g['enchanted'] === 5 && $g['missing'] === ['LEGS', 'HANDS'] && $g['empty'] === ['TRINKET_2'] && !in_array('RANGED', $g['optional'], true), 'm03, priest: tabard ignored, no scope for wands (' . json_encode($g) . ')');
$g = $gear('m07', 11);
$check($g['enchanted'] === 3 && $g['durability'] === 100 && $g['optional'] === []
    && $g['empty'] === ['HEAD', 'NECK', 'SHOULDER', 'HANDS', 'FINGER_1', 'FINGER_2', 'TRINKET_1', 'TRINKET_2', 'RELIC'], 'm07: empty slots (' . json_encode($g) . ')');

// 4) Regeln an nachgebauten Gegenständen
$item = static fn (string $slot, string $type, array $enchantments = [], mixed $durability = null): array => [
    'slot' => ['type' => $slot, 'name' => $slot], 'item' => ['id' => 1], 'name' => $slot, 'quality' => ['type' => 'COMMON'],
    'inventory_type' => ['type' => $type], 'enchantments' => $enchantments, 'durability' => $durability,
];
$dur = static fn (mixed $value, mixed $text): array => ['value' => $value, 'display_string' => $text];
$eval = static fn (array $items, int $classID = 1, array $stats = []): ?array => GearCheck::evaluate(ArmoryData::equipment(['equipped_items' => $items]), $stats, $classID);
$permanent = [['enchantment_slot' => ['type' => 'PERMANENT']]];
$temporary = [['enchantment_slot' => ['type' => 'TEMPORARY']]];
$g = $eval([$item('MAIN_HAND', 'WEAPON', $temporary), $item('OFF_HAND', 'SHIELD'), $item('RANGED', 'RANGED')]);
$check($g['enchantable'] === 8 && in_array('MAIN_HAND', $g['missing'], true) && in_array('SHIELD', $g['missing'], true) && $g['optional'] === ['RANGED'], 'shield is the eighth slot, a temporary oil does not count');
$g = $eval([$item('MAIN_HAND', 'WEAPON', $permanent), $item('OFF_HAND', 'WEAPONOFFHAND')]);
$check($g['enchantable'] === 7 && $g['enchanted'] === 1 && $g['optional'] === ['OFF_HAND'], 'off-hand weapon only possible');
$check(in_array('OFF_HAND', $eval([$item('MAIN_HAND', 'WEAPON')])['empty'], true), 'one-handed weapon: empty off hand named');
$check(!in_array('OFF_HAND', $eval([$item('CHEST', 'CHEST')])['empty'], true) && in_array('MAIN_HAND', $eval([$item('CHEST', 'CHEST')])['empty'], true), 'no weapon: only the main hand is empty');
$check(array_intersect(['SHIRT', 'TABARD'], $eval([$item('CHEST', 'CHEST')])['empty']) === [], 'shirt and tabard never count as empty');
foreach ([[50, 100, 50, false], [49, 100, 49, true], [0, 100, 0, true]] as [$value, $max, $percent, $repair]) {
    $g = $eval([$item('CHEST', 'CHEST', [], $dur($value, "Haltbarkeit {$value} / {$max}"))]);
    $check($g['durability'] === $percent && $g['needsRepair'] === $repair, "durability {$percent} %: repair " . ($repair ? 'yes' : 'no'));
}
$g = $eval([$item('CHEST', 'CHEST', [], $dur(100, '100/100')), $item('LEGS', 'LEGS', [], $dur(0, 'Durability 0 / 10'))]);
$check($g['durability'] === 91 && $g['needsRepair'] && $g['lowest'] === ['slot' => 'LEGS', 'percent' => 0], 'one broken piece is enough');
foreach (['no maximum' => $dur(5, 'Haltbarkeit 5'), 'different value' => $dur(5, 'Haltbarkeit 6 / 10'), 'above maximum' => $dur(11, '11 / 10'), 'maximum 0' => $dur(0, '0 / 0'), 'text as value' => $dur('5', '5 / 10'), 'no object' => 'x'] as $label => $durability) {
    $check($eval([$item('CHEST', 'CHEST', [], $durability)])['durability'] === null, "durability unknown: {$label}");
}
$check($eval([]) === null, 'no equipment: not available');
$old = $m01;
unset($old['CHEST']['isEnchanted']);
$check(GearCheck::evaluate($old, [], 2) === null, 'state from before 0.39.0: not available');
$check($eval([$item('CHEST', 'CHEST')], 1, ['resistances' => [['key' => 'frost_resistance', 'value' => 3], ['key' => 'fire_resistance', 'value' => 15]]])['fireResistance'] === 15
    && $eval([$item('CHEST', 'CHEST')])['fireResistance'] === null, 'fire resistance from the statistics');
$check(array_column(ArmoryData::statistics($load('armory-statistics-m01.json'))['resistances'] ?? [], 'key') !== [] , 'statistics m01: resistances have keys');

// 5) Gemeinsam weiter
$entry = static fn (int $id, ?int $userID, ?array $completed): array => [
    'character' => new ($stub::class)($id), 'userID' => $userID, 'attunement' => $completed === null ? null : RaidAttunement::evaluate($completed),
];
$groups = static fn (array $entries): array => array_map(static fn (array $g) => [$g['questIDs'], array_column($g['characters'], 'characterID')], RaidReadiness::getCompanions($entries));
$check($groups([$entry(1, 7, [6570]), $entry(2, null, [6570])]) === [[[6582, 6583, 6584], [1, 2]]], 'companions: same skulls in one row');
$check($groups([$entry(1, 7, [6570]), $entry(2, null, [6583])]) === [[[6582, 6584], [1, 2]]], 'companions: only the skulls both still need');
$check($groups([$entry(1, 7, [6570]), $entry(2, null, [6570]), $entry(3, null, [6582])]) === [[[6583, 6584], [1, 2, 3]], [[6582], [1, 2]]], 'companions: rows by group of characters');
$check($groups([$entry(1, 7, [98325]), $entry(2, 7, [98325])]) === [] && count($groups([$entry(1, 7, [98325]), $entry(2, 8, [98325])])) === 1, 'companions: two characters of one user are one player');
$check($groups([$entry(1, 7, []), $entry(2, null, []), $entry(3, null, [6601]), $entry(4, null, [6601])]) === [[[6602], [3, 4]], [[98325], [1, 2]]], 'companions: the furthest step first');
$check($groups([$entry(1, 7, null), $entry(2, null, null), $entry(3, null, [6602]), $entry(4, null, [6602])]) === [], 'companions: neither unknown nor complete characters');
$check(RaidReadiness::count([$entry(1, 7, [6602]), $entry(2, 7, [6601]), $entry(3, null, null)]) === ['complete' => 1, 'known' => 2], 'count: only characters with information');

echo "raid-readiness-test: " . ($checks - $failed) . " of {$checks} checks passed\n";
exit($failed === 0 ? 0 : 1);
