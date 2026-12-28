<?php
// Logiktest für QuestCompanions::evaluate() (Roster 0.28.0, ohne Datenbank):
//   php tests/roster/quest-companions-test.php packages/roster/files/lib
declare(strict_types=1);

use wcf\system\lootandorder\QuestCompanions;

$lib = rtrim($argv[1] ?? '', '/');
foreach (['ActivityData', 'QuestCompanions'] as $class) {
    require $lib . "/system/lootandorder/{$class}.class.php";
}
$checks = $failed = 0;
$check = static function (bool $ok, string $label) use (&$checks, &$failed): void {
    $checks++;
    if (!$ok) {
        $failed++;
        echo "FAIL: {$label}\n";
    }
};
// [Quest, Titel, Gebiet, Typ, Typname, Charakter, Benutzer]
$row = static fn (int $q, string $title, string $area, int $type, string $typeName, int $c, ?int $u): array => [
    'questID' => $q, 'title' => $title, 'areaName' => $area, 'typeID' => $type, 'typeName' => $typeName,
    'userID' => $u, 'character' => (object)['characterID' => $c],
];
$titles = static fn (array $areas): array => array_merge(...array_map(static fn (array $a) => array_column($a['quests'], 'title'), $areas));

$rows = [
    $row(90, 'Ohne Gebiet', '', 0, '', 1, 7),
    $row(90, 'Ohne Gebiet', '', 0, '', 2, null),
    $row(1, 'Teiche', 'Brachland', 0, '', 1, 7),
    $row(1, 'Teiche', 'Brachland', 0, '', 2, null),
    // gleicher Titel, verschiedene Quests
    $row(5726, 'Verborgene Feinde', 'Orgrimmar', 0, '', 1, 7),
    $row(5728, 'Verborgene Feinde', 'Ragefireabgrund', 81, 'Dungeon', 2, null),
    // zwei Charaktere desselben Kontos
    $row(3, 'Allein zu zweit', 'Mulgore', 0, '', 1, 7),
    $row(3, 'Allein zu zweit', 'Mulgore', 0, '', 4, 7),
    $row(4, 'Dungeon allein zu zweit', 'Kloster', 81, 'Dungeon', 1, 7),
    $row(4, 'Dungeon allein zu zweit', 'Kloster', 81, 'Dungeon', 4, 7),
    // drei Charaktere, zwei Spieler; Elite
    $row(5, 'Elite', 'Mulgore', 1, 'Elite', 2, null),
    $row(5, 'Elite', 'Mulgore', 1, 'Elite', 3, null),
    $row(6, 'Bestie', 'Ragefireabgrund', 81, 'Dungeon', 2, null),
    $row(6, 'Bestie', 'Ragefireabgrund', 81, 'Dungeon', 3, 8),
    $row(7, 'Nur einer', 'Mulgore', 0, '', 3, 8),
];
$r = QuestCompanions::evaluate($rows, 7, false);
$check($titles($r['shared']) === ['Teiche', 'Ohne Gebiet', 'Elite'], 'shared: two players, areas of the viewer first');
$check(array_column($r['shared'], 'name') === ['Brachland', '', 'Mulgore'], 'shared: areas');
$check($titles($r['dungeons']) === ['Bestie'] && $r['dungeons'][0]['characters'] === 2, 'dungeons: 1 quest, 2 characters');
$check(count($r['wanted']) === 2 && $titles($r['wanted']) === ['Dungeon allein zu zweit', 'Verborgene Feinde'], 'wanted: same title is another quest, one account is one player');
$check(count($r['wanted'][0]['quests'][0]['characters']) === 2, 'wanted: both characters of the account are named');
$check($r['sharedQuests'] === 4 && $r['hasOwn'], 'counts: 4 shared quests, own characters');
$check($r['shared'][2]['quests'][0]['typeName'] === 'Elite' && $r['dungeons'][0]['quests'][0]['typeName'] === '', 'type: named except for dungeons');
$check($r['shared'][0]['quests'][0]['mine'] && $r['shared'][0]['quests'][0]['characters'][0]['mine'] && !$r['shared'][0]['quests'][0]['characters'][1]['mine'], 'mine: quest and own character marked');
$check(!$r['shared'][2]['quests'][0]['mine'], 'mine: not for others');

// Reihenfolge (ab 0.28.1): Gebiete des Betrachters, dann nach Anzahl, dann nach Namen; ohne Gebiet zuletzt; eigene Charaktere vorn
$sorted = [];
foreach (['' => [40, 41, 42], 'Azshara' => [10], 'Durotar' => [20, 21], 'Mulgore' => [30], 'Zul' => [50, 51]] as $area => $questIDs) {
    foreach ($questIDs as $questID) {
        $sorted[] = $row($questID, "Q{$questID}", $area, 0, '', 1, null);
        $sorted[] = $row($questID, "Q{$questID}", $area, 0, '', 2, $questID === 30 ? 7 : 8);
    }
}
$s = QuestCompanions::evaluate($sorted, 7, false);
$check(array_column($s['shared'], 'name') === ['Mulgore', 'Durotar', 'Zul', 'Azshara', ''], 'order: own areas, number of quests, name, without area');
$check(array_column($s['shared'][0]['quests'][0]['characters'], 'mine') === [true, false], 'order: own characters first');
$check(array_is_list($s['shared'][0]['quests'][0]['characters']), 'order: characters are a list');

$mine = QuestCompanions::evaluate($rows, 7, true);
$check($titles($mine['shared']) === ['Teiche', 'Ohne Gebiet'] && $mine['dungeons'] === [] && $titles($mine['wanted']) === ['Dungeon allein zu zweit'] && $mine['sharedQuests'] === 2, 'only mine');
$guest = QuestCompanions::evaluate($rows, 0, false);
$check(!$guest['hasOwn'] && $guest['sharedQuests'] === 4 && !$guest['shared'][0]['quests'][0]['mine'], 'guest: nothing is mine');
$check(QuestCompanions::evaluate([], 7, false) === ['dungeons' => [], 'shared' => [], 'wanted' => [], 'sharedQuests' => 0, 'hasOwn' => false], 'no rows');
$one = QuestCompanions::evaluate([$row(7, 'Nur einer', 'Mulgore', 0, '', 3, 8)], 7, false);
$check($one['shared'] === [] && $one['sharedQuests'] === 0, 'one character: nothing shared');

echo "quest-companions-test: " . ($checks - $failed) . " of {$checks} checks passed\n";
exit($failed === 0 ? 0 : 1);
