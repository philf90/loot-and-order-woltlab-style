<?php
// Logiktest für ArmoryImageProcessor (Roster 0.8.0). Die Testbilder entstehen hier mit GD (keine Bilddatei im
// Repository): PNG 1600 × 1200 mit transparentem Grund wie Blizzards `main-raw`, darin ein deckendes Rechteck an der
// Stelle der Figur (gemessen am echten Bild vom 2026-12-10: x 497–940, y 414–975).
// Aufruf: php tests/roster/armory-image-test.php [<lib-Verzeichnis>]   (Exit-Code 0 = alle Prüfungen bestanden)
declare(strict_types=1);

$lib = $argv[1] ?? __DIR__ . '/../../packages/roster/files/lib';
require $lib . '/system/lootandorder/ArmoryImageProcessor.class.php';

use wcf\system\lootandorder\ArmoryImageProcessor;

if (!\function_exists('imagecreatetruecolor')) {
    echo "armory-image: GD fehlt – FAILED\n";
    exit(1);
}

$checks = 0;
$failed = 0;
$check = static function (bool $ok, string $label) use (&$checks, &$failed): void {
    $checks++;
    if (!$ok) {
        $failed++;
        echo "FAIL: {$label}\n";
    }
};

/**
 * PNG mit transparentem Grund; $box = [links, oben, rechts, unten] (rechts/unten exklusiv) wird deckend rot gefüllt.
 *
 * @param array{int, int, int, int}|null $box
 * @return array{data: string, mimeType: string, width: int, height: int}
 */
$png = static function (int $width, int $height, ?array $box): array {
    $image = \imagecreatetruecolor($width, $height);
    \imagealphablending($image, false);
    \imagesavealpha($image, true);
    \imagefill($image, 0, 0, \imagecolorallocatealpha($image, 0, 0, 0, 127));
    if ($box !== null) {
        \imagefilledrectangle($image, $box[0], $box[1], $box[2] - 1, $box[3] - 1, \imagecolorallocatealpha($image, 200, 0, 0, 0));
    }
    \ob_start();
    \imagepng($image);

    return ['data' => (string)\ob_get_clean(), 'mimeType' => 'image/png', 'width' => $width, 'height' => $height];
};
$alphaAt = static function (string $data, int $x, int $y): int {
    $image = \imagecreatefromstring($data);

    return (\imagecolorat($image, $x, $y) >> 24) & 0x7F;
};
$expectedMime = (\function_exists('imagewebp') && (\imagetypes() & \IMG_WEBP)) ? 'image/webp' : 'image/png';

// 1) Figur auf dem 8er-Raster der Suche: Rechteck 496–944 × 416–976 (Höhe 560), Rand ceil(560 × 0,06) = 34 →
//    Ausschnitt 462–978 × 382–1010 = 516 × 628, unter MAX_HEIGHT, also ohne Verkleinerung
$source = $png(1600, 1200, [496, 416, 944, 976]);
$result = ArmoryImageProcessor::cropFigure($source);
$check($result['mimeType'] === $expectedMime, "Figur: Format {$expectedMime} ({$result['mimeType']})");
$check($result['width'] === 516 && $result['height'] === 628, "Figur: 516 × 628 ({$result['width']} × {$result['height']})");
$size = \getimagesizefromstring($result['data']);
$check($size !== false && $size[0] === 516 && $size[1] === 628, 'Figur: Bilddaten passen zu Breite und Höhe');
$check($alphaAt($result['data'], 0, 0) === 127, 'Figur: Ecke bleibt transparent');
$check($alphaAt($result['data'], 258, 314) === 0, 'Figur: Mitte bleibt deckend');
$check($alphaAt($result['data'], 34, 34) < 127 && $alphaAt($result['data'], 33, 33) === 127,
    'Figur: Rand von 34 Pixeln links und oben');
$check(\strlen($result['data']) < \strlen($source['data']), 'Figur: Ergebnis kleiner als das Original');

// 2) Figur über die ganze Höhe: Ausschnitt 1200 Pixel hoch → auf MAX_HEIGHT verkleinert, Seitenverhältnis bleibt
$result = ArmoryImageProcessor::cropFigure($png(1600, 1200, [600, 0, 1000, 1200]));
$check($result['height'] === ArmoryImageProcessor::MAX_HEIGHT, "hoch: auf 720 Pixel verkleinert ({$result['height']})");
// Rand ceil(1200 × 0,06) = 72 → Breite 400 + 2 × 72 = 544, Höhe auf 1200 begrenzt; × 0,6 = 326,4 → 326
$check($result['width'] === 326, "hoch: Breite 326 ({$result['width']})");

// 3) unverändert: völlig transparent, kein PNG, unlesbare Daten
$empty = $png(160, 120, null);
$check(ArmoryImageProcessor::cropFigure($empty) === $empty, 'transparent: unverändert');
\ob_start();
\imagejpeg(\imagecreatetruecolor(16, 16));
$jpeg = ['data' => (string)\ob_get_clean(), 'mimeType' => 'image/jpeg', 'width' => 16, 'height' => 16];
$check(ArmoryImageProcessor::cropFigure($jpeg) === $jpeg, 'JPEG: unverändert');
$broken = ['data' => 'kein Bild', 'mimeType' => 'image/png', 'width' => 1, 'height' => 1];
$check(ArmoryImageProcessor::cropFigure($broken) === $broken, 'unlesbar: unverändert');

echo "armory-image: {$checks} checks, {$failed} failed – " . ($failed === 0 ? 'OK' : 'FAILED') . "\n";
exit($failed === 0 ? 0 : 1);
