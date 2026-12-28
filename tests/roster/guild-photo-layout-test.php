<?php
// Logiktest für GuildPhotoLayout (Roster 0.27.0): php tests/roster/guild-photo-layout-test.php packages/roster/files/lib
declare(strict_types=1);

use wcf\system\lootandorder\GuildPhotoLayout;

require rtrim($argv[1] ?? '', '/') . '/system/lootandorder/GuildPhotoLayout.class.php';
$checks = $failed = 0;
$check = static function (bool $ok, string $label) use (&$checks, &$failed): void {
    $checks++;
    if (!$ok) {
        $failed++;
        echo "FAIL: {$label}\n";
    }
};
// Maße der sieben echten Figuren vom 2026-12-27 (nach dem Zuschnitt, ohne Namen)
$real = array_map(static fn (array $s) => ['width' => $s[0], 'height' => $s[1]], [[606, 638], [404, 700], [572, 720], [348, 628], [357, 720], [430, 720], [529, 720]]);
$figures = static fn (int $n): array => array_map(static fn (int $i) => $real[$i % 7], range(0, $n - 1));

$check(GuildPhotoLayout::place([]) === [], 'no figures');
foreach ([1, 2, 3, 7, 8, 9, 14, 15] as $n) {
    $places = GuildPhotoLayout::place($figures($n));
    $check(count($places) === $n && array_is_list($places), "{$n}: one place per figure");
    $check($places === GuildPhotoLayout::place($figures($n)), "{$n}: same input, same places");
    foreach ($places as $i => $p) {
        $check($p['left'] >= 1.99 && $p['left'] + $p['width'] <= 98.01, "{$n}/{$i}: inside horizontally");
        $check($p['bottom'] >= 0 && $p['bottom'] + $p['height'] <= 100, "{$n}/{$i}: inside vertically");
        // Seitenverhältnis bleibt: Breite in Prozent der Bühne
        $f = $figures($n)[$i];
        $check(abs($p['width'] * GuildPhotoLayout::ASPECT_RATIO / $p['height'] - $f['width'] / $f['height']) < 0.001, "{$n}/{$i}: aspect ratio kept");
    }
    $check(count(array_unique(array_column($places, 'layer'))) === $n, "{$n}: distinct layers");
    $check(array_keys(array_column($places, 'layer'), max(array_column($places, 'layer')), true) === [0], "{$n}: most important figure in front");
    // die Mitten liegen in jeder Reihe auseinander
    foreach (array_unique(array_column($places, 'bottom')) as $bottom) {
        $row = array_values(array_filter($places, static fn (array $p) => $p['bottom'] === $bottom));
        usort($row, static fn (array $a, array $b) => $a['left'] + $a['width'] / 2 <=> $b['left'] + $b['width'] / 2);
        for ($i = 1; $i < count($row); $i++) {
            $distance = $row[$i]['left'] + $row[$i]['width'] / 2 - $row[$i - 1]['left'] - $row[$i - 1]['width'] / 2;
            $check($distance >= 0.519 * ($row[$i]['width'] + $row[$i - 1]['width']) / 2, "{$n}: no figure hides its neighbour");
        }
    }
}
$rows = static fn (int $n): int => count(array_unique(array_column(GuildPhotoLayout::place($figures($n)), 'bottom')));
$check($rows(8) === 1 && $rows(9) === 2 && $rows(15) === 2, 'second row from 9 figures');
$p = GuildPhotoLayout::place($figures(1))[0];
$check(abs($p['left'] + $p['width'] / 2 - 50) < 0.001, 'single figure centred');
$p = GuildPhotoLayout::place($figures(3));
$check($p[1]['left'] < $p[0]['left'] && $p[2]['left'] > $p[0]['left'], 'second figure left, third right');
$wide = GuildPhotoLayout::place(array_fill(0, 8, ['width' => 1000, 'height' => 700]));
$check(max(array_map(static fn (array $p) => $p['left'] + $p['width'], $wide)) <= 98.01 && $wide[0]['height'] < 90, 'eight wide figures shrink');
$check(count(GuildPhotoLayout::place([['width' => 0, 'height' => 0], ['width' => 5, 'height' => 5]])) === 2, 'zero size does not divide by zero');

echo "guild-photo-layout-test: {$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
