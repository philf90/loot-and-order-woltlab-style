<?php
// Logiktest für DungeonChronicle::evaluate() (Roster 0.29.0, ohne Datenbank):
//   php tests/roster/dungeon-chronicle-test.php packages/roster/files/lib
declare(strict_types=1);

use wcf\system\lootandorder\DungeonChronicle;

$lib = rtrim($argv[1] ?? '', '/');
foreach (['ActivityData', 'DungeonChronicle'] as $class) {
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
$berlin = new DateTimeZone('Europe/Berlin');
$time = static fn (string $t): int => (new DateTimeImmutable($t, $berlin))->getTimestamp();
$row = static fn (int $id, string $boss, int $c, int $quantity, string $t): array => [
    'statisticID' => $id, 'name' => "Siege über {$boss} (Dungeon {$id})", 'quantity' => $quantity, 'time' => $time($t), 'character' => (object)['characterID' => $c],
];
$ids = static fn (array $characters): array => array_column($characters, 'characterID');
$run = static fn (array $rows, ?DateTimeZone $zone = null): array => array_column(DungeonChronicle::evaluate($rows, $zone ?? $berlin), null, 'statisticID');

$r = DungeonChronicle::evaluate([
    // ein Sieg, ein Charakter
    $row(1, 'Bazzalan', 1, 1, '2026-12-22 20:00'),
    // zwei Charaktere, verschiedene Tage; der erste siegt später noch einmal
    $row(2, 'Mutanus den Verschlinger', 1, 1, '2026-11-14 22:00'),
    $row(2, 'Mutanus den Verschlinger', 1, 3, '2026-12-24 22:00'),
    $row(2, 'Mutanus den Verschlinger', 4, 1, '2026-12-06 21:00'),
    // nur der letzte von vier Siegen bekannt
    $row(3, 'Häuptling Ukorz Sandskalp', 1, 4, '2026-12-11 23:00'),
    // derselbe Tag, verschiedene Uhrzeit: gemeinsam; der dritte später
    $row(4, 'Zwei Freunde', 1, 1, '2026-12-01 00:10'),
    $row(4, 'Zwei Freunde', 4, 1, '2026-12-01 23:50'),
    $row(4, 'Zwei Freunde', 5, 1, '2026-12-02 00:05'),
], $berlin);
$check(array_column($r, 'statisticID') === [1, 3, 4, 2], 'order: newest first kill first');
$by = array_column($r, null, 'statisticID');
$check($by[1] == ['statisticID' => 1, 'name' => 'Bazzalan', 'dungeon' => 'Dungeon 1', 'time' => $time('2026-12-22 20:00'), 'exact' => true, 'kills' => 1, 'first' => [(object)['characterID' => 1]], 'others' => []], 'one kill');
$check($by[2]['name'] === 'Mutanus der Verschlinger' && $by[2]['time'] === $time('2026-11-14 22:00') && $by[2]['exact'], 'first kill: the oldest entry counts, a later one does not move the day');
$check($by[2]['kills'] === 4 && $ids($by[2]['first']) === [1] && $ids($by[2]['others']) === [4], 'kills: highest number per character added up');
$check(!$by[3]['exact'] && $by[3]['kills'] === 4, 'several kills in the oldest entry: day of the first one unknown');
$check($ids($by[4]['first']) === [1, 4] && $ids($by[4]['others']) === [5], 'same day: together, whatever the time of day');

// Der zweite Charakter hat mehrere Siege im ältesten Eintrag: Er könnte vor dem ersten gesiegt haben
$r = $run([$row(5, 'X', 1, 1, '2026-12-01 20:00'), $row(5, 'X', 2, 3, '2026-12-20 20:00')]);
$check(!$r[5]['exact'] && $r[5]['time'] === $time('2026-12-01 20:00'), 'unknown first day of another character makes the day a limit');
// Reihenfolge der Zeilen ist egal
$r = $run([$row(6, 'X', 1, 5, '2026-12-20 20:00'), $row(6, 'X', 1, 1, '2026-12-01 20:00'), $row(6, 'X', 1, 3, '2026-12-05 20:00')]);
$check($r[6]['exact'] && $r[6]['time'] === $time('2026-12-01 20:00') && $r[6]['kills'] === 5, 'rows in any order');
// Zeitzone des Betrachters
$midnight = [$row(7, 'X', 1, 1, '2026-12-01 23:30'), $row(7, 'X', 2, 1, '2026-12-02 00:30')];
$check(count($run($midnight)[7]['first']) === 1 && count($run($midnight, new DateTimeZone('UTC'))[7]['first']) === 2, 'days in the time zone of the viewer');
// gleicher Tag: nach Namen
$r = DungeonChronicle::evaluate([$row(8, 'Zul', 1, 1, '2026-12-02 23:00'), $row(9, 'Archaedas', 1, 1, '2026-12-02 01:00')], $berlin);
$check(array_column($r, 'name') === ['Archaedas', 'Zul'], 'same day: by name');
$r = $run([['name' => 'Ein anderer Name'] + $row(10, '', 1, 1, '2026-12-02 01:00')]);
$check($r[10]['name'] === 'Ein anderer Name' && $r[10]['dungeon'] === '', 'other pattern: name unchanged');
$check(DungeonChronicle::evaluate([], $berlin) === [], 'no kills');

echo "dungeon-chronicle-test: " . ($checks - $failed) . " of {$checks} checks passed\n";
exit($failed === 0 ? 0 : 1);
