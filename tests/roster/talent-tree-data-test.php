<?php
// Logiktest für TalentTreeData (Roster 0.27.0) mit echten Antworten (tests/fixtures/blizzard-forever/talent-tree-*.json):
//   php tests/roster/talent-tree-data-test.php packages/roster/files/lib
// Erwartete Werte unabhängig in Python aus den Antworten gezählt (2026-12-27, docs/roster-0.27.0-plan.md §3.2). Mit einem
// zweiten Argument prüft er zusätzlich jede Datei *.json eines Verzeichnisses (einmalig für alle 27 Bäume genutzt).
declare(strict_types=1);

use wcf\system\lootandorder\ArmoryData;
use wcf\system\lootandorder\GameData;
use wcf\system\lootandorder\TalentTreeData;

$lib = rtrim($argv[1] ?? '', '/');
foreach (['TalentTreeData', 'ArmoryData', 'GameData'] as $class) {
    require $lib . "/system/lootandorder/{$class}.class.php";
}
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

// Übersicht: genau die 27 bekannten Spezialisierungen, drei je Baum-ID
$index = TalentTreeData::parseIndex($load('talent-tree-index.json'));
$known = GameData::allSpecializationIDs();
$got = array_keys($index);
sort($known);
sort($got);
$check($got === $known, 'index: exactly the 27 known specializations');
$check($index[184] === 1100 && $index[574] === 1089, 'index: tree IDs');
$check(array_unique(array_count_values($index)) === [1089 => 3], 'index: three specializations per tree');
$check(TalentTreeData::parseIndex(null) === [] && TalentTreeData::parseIndex(['spec_talent_trees' => ['x', ['key' => ['href' => 'https://eu.api.blizzard.com/data/wow/talent-tree/1/']]]]) === [], 'index: unusable');

// Bäume: [Talente, Punkte insgesamt, Voraussetzungen ohne die Gegenrichtungen]
$expected = [594 => [17, 46, 3], 267 => [17, 49, 3], 184 => [17, 44, 2], 613 => [18, 51, 3], 574 => [16, 43, 2], 50 => [16, 44, 3]];
$trees = [];
foreach ($expected as $id => [$count, $points, $links]) {
    $tree = TalentTreeData::parse($load("talent-tree-{$id}.json"), $id);
    $check($tree !== null, "{$id}: usable");
    $trees[$id] = $tree;
    $check(count($tree['talents']) === $count, "{$id}: {$count} talents");
    $check(array_sum(array_map(static fn (array $t) => count($t['ranks']), $tree['talents'])) === $points, "{$id}: {$points} ranks");
    $got = array_sum(array_map(static fn (array $t) => count($t['requires']), $tree['talents']));
    $check($got === $links, "{$id}: {$links} requirements ({$got})");
    $cols = array_column($tree['talents'], 'col');
    $rows = array_column($tree['talents'], 'row');
    $check(min($cols) === 1 && max($cols) === 4 && min($rows) === 1 && max($rows) === 7, "{$id}: 4 columns, 7 rows");
    $byID = array_column($tree['talents'], null, 'id');
    foreach ($tree['talents'] as $t) {
        foreach ($t['requires'] as $required) {
            $check(isset($byID[$required]) && $byID[$required]['row'] <= $t['row'], "{$id}: requirement of {$t['name']} is not below it");
        }
    }
    $sorted = $tree['talents'];
    usort($sorted, static fn (array $a, array $b) => [$a['row'], $a['col']] <=> [$b['row'], $b['col']]);
    $check($sorted === $tree['talents'] && array_is_list($tree['talents']), "{$id}: sorted by row and column");
}
$check($trees[184]['name'] === 'Vergeltung', '184: name');
$check($trees[184]['talents'][0] === [
    'id' => 135237, 'spell' => 20060, 'name' => 'Abwehr', 'row' => 1, 'col' => 2,
    'ranks' => array_map(static fn (int $n) => "Erhöht Eure Parierchance um {$n}%.", range(1, 5)), 'requires' => [],
], '184: first talent complete, column 15 becomes 2');
$names = static fn (int $id): array => array_column($trees[$id]['talents'], 'name', 'id');
$requires = static function (int $id, string $name) use ($trees, $names): array {
    $t = array_values(array_filter($trees[$id]['talents'], static fn (array $t) => $t['name'] === $name))[0];

    return array_map(static fn (int $r) => $names($id)[$r], $t['requires']);
};
$check($requires(50, 'Zorn des Wildtiers') === ['Einschüchterung'] && !in_array('Zorn des Wildtiers', $requires(50, 'Einschüchterung'), true), '50: mutual requirement only downwards');
$check($requires(574, 'Pracht der Natur') === ['Erhabenheit der Natur'] && $requires(574, 'Erhabenheit der Natur') === [], '574: mutual requirement only downwards');
$check($requires(594, 'Grenzenloses Licht') === ['Heiliger Schock'], '594: requirement in the same row');

// Ränge der Charaktere passen
foreach (['m01', 'm03', 'm07'] as $m) {
    foreach (ArmoryData::talents($load("armory-specializations-{$m}.json")) as $t) {
        $check(TalentTreeData::matches($trees[$t['id']]['talents'], $t['ranks'], $t['points']), "{$m}: ranks match tree {$t['id']}");
    }
}
$talents = $trees[574]['talents'];
$check(!TalentTreeData::matches($talents, [134384 => 5], 6), 'matches: wrong sum');
$check(!TalentTreeData::matches($talents, [134384 => 6], 6), 'matches: rank above maximum');
$check(!TalentTreeData::matches($talents, [1 => 5], 5), 'matches: unknown talent');
$check(!TalentTreeData::matches($talents, [134384 => 0], 0), 'matches: rank 0');
$check(TalentTreeData::matches($talents, [], 0), 'matches: no points');

// unbrauchbare Antworten: immer der ganze Baum
$raw = $load('talent-tree-574.json');
$check(TalentTreeData::parse(null, 574) === null && TalentTreeData::parse([], 574) === null, 'parse: no response');
$check(TalentTreeData::parse($raw, 134) === null, 'parse: other specialization');
$broken = static function (callable $change) use ($raw): ?array {
    $copy = $raw;
    $change($copy);

    return TalentTreeData::parse($copy, 574);
};
foreach ([
    'no nodes' => static function (array &$r): void { $r['spec_talent_nodes'] = []; },
    'nodes not a list' => static function (array &$r): void { $r['spec_talent_nodes'] = 'x'; },
    'node not an object' => static function (array &$r): void { $r['spec_talent_nodes'][3] = 7; },
    'no name' => static function (array &$r): void { unset($r['name']); },
    'node without position' => static function (array &$r): void { unset($r['spec_talent_nodes'][2]['display_row']); },
    'no ranks' => static function (array &$r): void { $r['spec_talent_nodes'][2]['ranks'] = []; },
    'rank gap' => static function (array &$r): void { $r['spec_talent_nodes'][0]['ranks'][0]['rank'] = 2; },
    'no description' => static function (array &$r): void { unset($r['spec_talent_nodes'][0]['ranks'][0]['tooltip']['spell_tooltip']['description']); },
    'talent twice' => static function (array &$r): void { $r['spec_talent_nodes'][] = ['id' => 1, 'display_row' => 9] + $r['spec_talent_nodes'][0]; },
    'node ID twice' => static function (array &$r): void { $r['spec_talent_nodes'][1]['id'] = $r['spec_talent_nodes'][0]['id']; },
    'place twice' => static function (array &$r): void {
        $r['spec_talent_nodes'][1] = ['display_row' => $r['spec_talent_nodes'][0]['display_row'], 'display_col' => $r['spec_talent_nodes'][0]['display_col']] + $r['spec_talent_nodes'][1];
    },
    'five columns' => static function (array &$r): void { $r['spec_talent_nodes'][0]['display_col'] = 5; $r['spec_talent_nodes'][0]['display_row'] = 8; },
    'eleven rows' => static function (array &$r): void { $r['spec_talent_nodes'][0]['display_row'] = 11; },
] as $label => $change) {
    $check($broken($change) === null, "parse: {$label}");
}
$check($broken(static function (array &$r): void { $r['spec_talent_nodes'][0]['locked_by'] = [999999, 'x']; }) !== null, 'parse: unknown requirement is ignored');

if (isset($argv[2])) {
    $talentCount = $links = $files = 0;
    foreach (glob($argv[2] . '/*.json') as $file) {
        $response = json_decode(file_get_contents($file), true);
        $tree = TalentTreeData::parse($response, $response['playable_specialization']['id']);
        $check($tree !== null, basename($file));
        $files++;
        $talentCount += count($tree['talents'] ?? []);
        $links += array_sum(array_map(static fn (array $t) => count($t['requires']), $tree['talents'] ?? []));
    }
    echo "{$files} trees, {$talentCount} talents, {$links} requirements\n";
}

echo "talent-tree-data-test: {$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
