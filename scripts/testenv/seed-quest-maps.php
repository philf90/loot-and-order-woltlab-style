<?php
// Erfundene Karten (Gitter alle 10 %, Nummer der Zone) für die Tests der Questkarten (Roster 0.36.0). Kein Kartenbild aus dem Spiel.
//   sudo -u www-data php scripts/testenv/seed-quest-maps.php /var/www/wsc <Ordner>
// Schreibt karten.zip mit jeder Zone aus QuestPlaces (WebP, 1002 × 668) und je eine Datei für jeden Ablehnungsgrund in den Ordner.
// Ändert die Instanz nicht.
declare(strict_types=1);

use wcf\system\lootandorder\QuestPlaces;

$wscDir = rtrim($argv[1] ?? '', '/');
$target = rtrim($argv[2] ?? '', '/');
if (!is_file($wscDir . '/global.php') || !is_dir($target) || !class_exists(ZipArchive::class)) {
    fwrite(STDERR, "usage: php scripts/testenv/seed-quest-maps.php <wsc-dir> <directory> (needs ext-zip)\n");
    exit(2);
}
$target = realpath($target);
chdir($wscDir);
require $wscDir . '/global.php';

$image = static function (string $label, int $width = 1002, int $height = 668, string $type = 'webp'): string {
    $gd = imagecreatetruecolor($width, $height);
    imagefilledrectangle($gd, 0, 0, $width, $height, imagecolorallocate($gd, 176, 140, 84));
    $line = imagecolorallocate($gd, 120, 88, 48);
    for ($i = 1; $i < 10; $i++) {
        imageline($gd, intdiv($i * $width, 10), 0, intdiv($i * $width, 10), $height, $line);
        imageline($gd, 0, intdiv($i * $height, 10), $width, intdiv($i * $height, 10), $line);
        imagestring($gd, 5, intdiv($i * $width, 10) + 3, 3, (string)($i * 10), $line);
        imagestring($gd, 5, 3, intdiv($i * $height, 10) + 3, (string)($i * 10), $line);
    }
    imagestring($gd, 5, intdiv($width, 2) - 20, intdiv($height, 2) - 20, $label, imagecolorallocate($gd, 40, 24, 8));
    ob_start();
    match ($type) {
        'webp' => imagewebp($gd, null, 80),
        'png' => imagepng($gd),
        'jpg' => imagejpeg($gd, null, 80),
        'gif' => imagegif($gd),
    };

    return (string)ob_get_clean();
};
$zip = static function (string $file, array $entries) use ($target): void {
    $archive = new ZipArchive();
    if ($archive->open("{$target}/{$file}", ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException("cannot write {$file}");
    }
    foreach ($entries as $name => $data) {
        $archive->addFromString($name, $data);
    }
    $archive->close();
};

$maps = [];
foreach (QuestPlaces::getMapIDs() as $mapID) {
    $maps["{$mapID}.webp"] = $image((string)$mapID);
}
$zip('karten.zip', $maps);
$webp = $image('1454');
$zip('gemischt.zip', [
    'karten/1454-Orgrimmar.png' => $image('neu', type: 'png'),
    'karten/1412 Mulgore.jpg' => $image('neu', type: 'jpg'),
    '__MACOSX/karten/._1454-Orgrimmar.png' => 'x',
    'karten/.DS_Store' => 'x',
    'liesmich.txt' => 'Text',
    '9999.webp' => $webp,
    '14545.webp' => $webp,
    '1413.webp' => 'kein Bild',
    '1414.webp' => $webp,
    '1416.gif' => $image('gif', type: 'gif'),
    '1417.webp' => substr($webp, 0, 200),
    '1418.webp' => $image('klein', 599, 399),
    '1419.webp' => $image('quadratisch', 800, 800),
    // nur die Kopfdaten eines PNG mit 30 000 × 20 000 Pixeln: gelesen wären das 2,4 GB
    '1421.png' => "\x89PNG\r\n\x1a\n" . pack('N', 13) . 'IHDR' . pack('NNC5', 30000, 20000, 8, 2, 0, 0, 0) . pack('N', crc32('IHDR' . pack('NNC5', 30000, 20000, 8, 2, 0, 0, 0))),
    '1420.webp' => str_pad($webp, 3 * 1024 * 1024 + 1, "\0"),
]);
file_put_contents("{$target}/kaputt.zip", substr((string)file_get_contents("{$target}/karten.zip"), 0, 5000));
file_put_contents("{$target}/1455.webp", $image('einzeln'));
file_put_contents("{$target}/1456 <b>x<b>.webp", 'kein Bild');
$zip('viele.zip', array_combine(array_map(static fn (int $i) => "{$i}.txt", range(1, 201)), array_fill(0, 201, 'x')));
echo json_encode(['files' => array_map(basename(...), glob("{$target}/*"))], JSON_UNESCAPED_UNICODE), "\n";
