<?php

namespace wcf\system\lootandorder;

/**
 * Bereitet das Ganzkörperbild eines Charakters für die Armory auf (Roster 0.8.0).
 *
 * Blizzard liefert `main-raw` als PNG mit 1600 × 1200 Pixeln und transparentem Grund; die Figur nimmt nur einen
 * Teil ein (gemessen am Gildenmeister, 2026-12-10: x 497–940, y 414–975, 333 954 B). HA-WOW vergrößert das Bild
 * deshalb im Browser auf 140 %. Hier wird stattdessen einmal beim Abruf auf die Figur zugeschnitten (sichtbare Pixel
 * plus Rand) und, falls GD es kann, als WebP gespeichert: kleinere Datei, gleiche Darstellung auf jeder Breite.
 *
 * Ohne GD oder bei einem unlesbaren Bild bleibt das Original unverändert. Ohne Abhängigkeit zum Core (Logiktest
 * tests/roster/armory-image-test.php).
 *
 * @license MIT
 */
final class ArmoryImageProcessor
{
    /**
     * Verkleinerung für die Suche nach sichtbaren Pixeln (1600 × 1200 → 200 × 150).
     */
    private const SCAN_FACTOR = 8;

    /**
     * Rand um die Figur, Anteil an ihrer Höhe.
     */
    private const MARGIN = 0.06;

    /**
     * Höchsthöhe des gespeicherten Bildes in Pixeln.
     */
    public const MAX_HEIGHT = 720;

    /**
     * @param array{data: string, mimeType: string, width: int, height: int} $image
     * @return array{data: string, mimeType: string, width: int, height: int}
     */
    public static function cropFigure(array $image): array
    {
        if (!\function_exists('imagecreatefromstring') || $image['mimeType'] !== 'image/png') {
            return $image;
        }
        $source = @\imagecreatefromstring($image['data']);
        if ($source === false) {
            return $image;
        }

        $width = \imagesx($source);
        $height = \imagesy($source);
        $box = self::findOpaqueBox($source, $width, $height);
        if ($box === null) {
            return $image;
        }

        [$left, $top, $right, $bottom] = $box;
        $margin = (int)\ceil(($bottom - $top) * self::MARGIN);
        $left = \max(0, $left - $margin);
        $top = \max(0, $top - $margin);
        $right = \min($width, $right + $margin);
        $bottom = \min($height, $bottom + $margin);
        $cropWidth = $right - $left;
        $cropHeight = $bottom - $top;
        $scale = \min(1, self::MAX_HEIGHT / $cropHeight);
        $targetWidth = \max(1, (int)\round($cropWidth * $scale));
        $targetHeight = \max(1, (int)\round($cropHeight * $scale));

        $target = self::transparentCanvas($targetWidth, $targetHeight);
        \imagecopyresampled($target, $source, 0, 0, $left, $top, $targetWidth, $targetHeight, $cropWidth, $cropHeight);

        \ob_start();
        if (\function_exists('imagewebp') && (\imagetypes() & \IMG_WEBP)) {
            $ok = \imagewebp($target, null, 85);
            $mimeType = 'image/webp';
        } else {
            $ok = \imagepng($target, null, 9);
            $mimeType = 'image/png';
        }
        $data = (string)\ob_get_clean();
        if (!$ok || $data === '') {
            return $image;
        }

        return ['data' => $data, 'mimeType' => $mimeType, 'width' => $targetWidth, 'height' => $targetHeight];
    }

    /**
     * Rechteck der sichtbaren Pixel (Alpha < 120 von 127) auf einer verkleinerten Kopie, zurückgerechnet auf das
     * Original: [links, oben, rechts, unten] (rechts/unten exklusiv) oder null bei völlig transparentem Bild.
     *
     * @return array{int, int, int, int}|null
     */
    private static function findOpaqueBox(\GdImage $source, int $width, int $height): ?array
    {
        $scanWidth = \max(1, (int)\ceil($width / self::SCAN_FACTOR));
        $scanHeight = \max(1, (int)\ceil($height / self::SCAN_FACTOR));
        $scan = self::transparentCanvas($scanWidth, $scanHeight);
        \imagecopyresampled($scan, $source, 0, 0, 0, 0, $scanWidth, $scanHeight, $width, $height);

        $minX = $scanWidth;
        $minY = $scanHeight;
        $maxX = -1;
        $maxY = -1;
        for ($y = 0; $y < $scanHeight; $y++) {
            for ($x = 0; $x < $scanWidth; $x++) {
                if (((\imagecolorat($scan, $x, $y) >> 24) & 0x7F) < 120) {
                    $minX = \min($minX, $x);
                    $maxX = \max($maxX, $x);
                    $minY = \min($minY, $y);
                    $maxY = \max($maxY, $y);
                }
            }
        }
        if ($maxX < 0) {
            return null;
        }

        $fx = $width / $scanWidth;
        $fy = $height / $scanHeight;

        return [
            (int)\floor($minX * $fx),
            (int)\floor($minY * $fy),
            (int)\min($width, \ceil(($maxX + 1) * $fx)),
            (int)\min($height, \ceil(($maxY + 1) * $fy)),
        ];
    }

    private static function transparentCanvas(int $width, int $height): \GdImage
    {
        $image = \imagecreatetruecolor($width, $height);
        \imagealphablending($image, false);
        \imagesavealpha($image, true);
        \imagefill($image, 0, 0, \imagecolorallocatealpha($image, 0, 0, 0, 127));

        return $image;
    }
}
