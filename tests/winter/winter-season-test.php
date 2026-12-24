<?php

/**
 * Logiktest WinterSeason (ohne Core): php tests/winter/winter-season-test.php [lib-Verzeichnis]
 */

require ($argv[1] ?? __DIR__ . '/../../packages/winter/files/lib') . '/system/lootandorder/winter/WinterSeason.class.php';

use wcf\system\lootandorder\winter\WinterSeason;

$cases = [
    // Vorgabe 1. Dezember bis 6. Januar, beide Tage einschließlich, jedes Jahr
    ['2026-11-30 23:59:59', '01.12.', '06.01.', false],
    ['2026-12-01 00:00:00', '01.12.', '06.01.', true],
    ['2026-12-24 12:00:00', '01.12.', '06.01.', true],
    ['2026-12-31 23:59:59', '01.12.', '06.01.', true],
    ['2027-01-01 00:00:00', '01.12.', '06.01.', true],
    ['2027-01-06 23:59:59', '01.12.', '06.01.', true],
    ['2027-01-07 00:00:00', '01.12.', '06.01.', false],
    ['2027-02-10 12:00:00', '01.12.', '06.01.', false],
    ['2027-07-01 12:00:00', '01.12.', '06.01.', false],
    ['2031-12-01 00:00:00', '01.12.', '06.01.', true],
    // innerhalb eines Jahres
    ['2026-12-05 12:00:00', '06.12.', '26.12.', false],
    ['2026-12-06 12:00:00', '06.12.', '26.12.', true],
    ['2026-12-26 12:00:00', '06.12.', '26.12.', true],
    ['2026-12-27 12:00:00', '06.12.', '26.12.', false],
    // einzelner Tag; Monatsenden, die es nicht in jedem Jahr gibt
    ['2026-12-24 12:00:00', '24.12.', '24.12.', true],
    ['2026-12-25 12:00:00', '24.12.', '24.12.', false],
    ['2028-02-29 12:00:00', '01.12.', '29.02.', true],
    ['2027-03-01 12:00:00', '01.12.', '29.02.', false],
    // ungültige Angaben: kein Effekt
    ['2026-12-24 12:00:00', '', '06.01.', false],
    ['2026-12-24 12:00:00', '01.12.', '6.1.', false],
    ['2026-12-24 12:00:00', '32.12.', '06.01.', false],
    ['2026-12-24 12:00:00', '01.13.', '06.01.', false],
    ["2026-12-24 12:00:00", "01.12.\n", '06.01.', false],
];

$failed = 0;
foreach ($cases as [$date, $from, $to, $expected]) {
    if (WinterSeason::contains(new DateTimeImmutable($date), $from, $to) !== $expected) {
        $failed++;
        echo "FAILED: {$date} in " . json_encode([$from, $to]) . ' expected ' . json_encode($expected) . "\n";
    }
}
echo 'winter-season-test: ' . (count($cases) - $failed) . '/' . count($cases) . ($failed ? ' FAILED' : ' OK') . "\n";
exit($failed ? 1 : 0);
