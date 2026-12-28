<?php
// Logiktest für HallOfFame::evaluate() und die Monate aus CharacterStatistics (Roster 0.29.0, ohne Datenbank):
//   php tests/roster/hall-of-fame-test.php packages/roster/files/lib
declare(strict_types=1);

use wcf\system\lootandorder\ActivityData;
use wcf\system\lootandorder\CharacterStatistics;
use wcf\system\lootandorder\HallOfFame;

const TIMEZONE = 'Europe/Berlin';
$lib = rtrim($argv[1] ?? '', '/');
foreach (['ActivityData', 'CharacterStatistics', 'HallOfFame'] as $class) {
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

// 1) Monate in der Zeitzone des Forums
$utc = static fn (string $t): int => (new DateTimeImmutable($t, new DateTimeZone('UTC')))->getTimestamp();
$check(CharacterStatistics::month($utc('2026-12-31 22:59:59')) === 202612 && CharacterStatistics::month($utc('2026-12-31 23:00:00')) === 202701, 'month: turn of the year in Berlin');
$check(CharacterStatistics::month($utc('2027-06-30 21:59:59')) === 202706 && CharacterStatistics::month($utc('2027-06-30 22:00:00')) === 202707, 'month: summer time');
$check(CharacterStatistics::previousMonth(202701) === 202612 && CharacterStatistics::previousMonth(202702) === 202701 && CharacterStatistics::previousMonth(202612) === 202611, 'previous month');
$check(CharacterStatistics::monthStart(202701) === $utc('2026-12-31 23:00:00') && CharacterStatistics::monthStart(202707) === $utc('2027-06-30 22:00:00'), 'month start');
foreach ([202601, 202602, 202612, 202703, 202710] as $month) {
    $check(CharacterStatistics::month(CharacterStatistics::monthStart($month)) === $month && CharacterStatistics::month(CharacterStatistics::monthStart($month) - 1) === CharacterStatistics::previousMonth($month), "month {$month}: start and the second before");
}

// 2) Summen und Bestwerte
$s = ActivityData::STATISTICS;
$character = static fn (int $id, array $values, bool $hidden = false): array => ['character' => (object)['characterID' => $id], 'hidden' => $hidden, 'values' => $values];
$characters = [
    $character(1, [$s['creatures'] => 9008, $s['fish'] => 19, $s['potions'] => 35, $s['deaths'] => 16]),
    $character(2, [$s['creatures'] => 804, $s['fish'] => 55, $s['potions'] => 35, $s['deaths'] => 47]),
    $character(3, [$s['creatures'] => 20000, $s['fish'] => 0], true),
];
$rows = array_column(HallOfFame::evaluate($characters, [1 => [$s['creatures'] => 10], 2 => [$s['creatures'] => 30, $s['deaths'] => 2], 3 => [$s['creatures'] => 500], 4 => [$s['creatures'] => 99]]), null, 'key');
$ids = static fn (?array $best): ?array => $best === null ? null : [$best['value'], array_column($best['characters'], 'characterID')];
$check(array_keys($rows) === array_keys($s), 'one row per value, same order');
$check($rows['creatures']['sum'] === 29812 && $rows['creatures']['gain'] === 540, 'sum and gain include characters that do not want to be named, not those without values');
$check($ids($rows['creatures']['totalBest']) === [9008, [1]] && $ids($rows['creatures']['monthBest']) === [30, [2]], 'best values without them');
$check($ids($rows['potions']['totalBest']) === [35, [1, 2]] && $rows['potions']['monthBest'] === null, 'tie: both; no gain: nobody');
$check($ids($rows['fish']['totalBest']) === [55, [2]], 'best value of a later character');
$check($rows['deaths'] === ['key' => 'deaths', 'sum' => 63, 'gain' => 2, 'monthBest' => null, 'totalBest' => null], 'deaths: only as a sum, never with a name');
$check($rows['drinks'] === ['key' => 'drinks', 'sum' => 0, 'gain' => 0, 'monthBest' => null, 'totalBest' => null], 'value nobody has');
$check(count(HallOfFame::evaluate([], [])) === count($s), 'no characters');

echo "hall-of-fame-test: " . ($checks - $failed) . " of {$checks} checks passed\n";
exit($failed === 0 ? 0 : 1);
