<?php

namespace wcf\system\lootandorder;

use wcf\system\exception\SystemException;
use wcf\system\io\Zip;

/**
 * Liest hochgeladene Karten (ab Roster 0.36.0): Bilder oder ZIP-Dateien mit Bildern. Der Dateiname beginnt mit der Nummer der Karte im
 * Spiel, z. B. „1454.webp“ oder „1454-Orgrimmar.png“. Was nicht passt, wird mit Grund abgelehnt und hält die übrigen nicht auf.
 *
 * @license MIT
 */
final class QuestMapImport
{
    /** Bilder je ZIP-Datei; es gibt 54 Zonen */
    public const MAX_ENTRIES = 200;

    public const MAX_IMAGE_SIZE = 3 * 1024 * 1024;

    public const MIN_WIDTH = 600;

    public const MAX_WIDTH = 4096;

    /** Breite zu Höhe; das Spiel zeigt 1002 × 668 */
    public const RATIO = 1.5;

    private const RATIO_TOLERANCE = 0.03;

    private const TYPES = [
        'image/webp' => \IMG_WEBP,
        'image/png' => \IMG_PNG,
        'image/jpeg' => \IMG_JPG,
    ];

    /**
     * @var array<int, array{mimeType: string, data: string, width: int, height: int}>
     */
    private array $images = [];

    /**
     * Reason: `archive`, `tooMany`, `name`, `size`, `type`, `width`, `ratio`.
     *
     * @var list<array{file: string, reason: string}>
     */
    private array $rejected = [];

    /**
     * @param string $name Dateiname, wie ihn der Browser nennt
     */
    public function addFile(string $path, string $name): void
    {
        $start = (string)\file_get_contents($path, false, null, 0, 4);
        if ($start === Zip::LOCAL_FILE_SIGNATURE) {
            $this->addArchive($path, $name);
        } elseif (\filesize($path) > self::MAX_IMAGE_SIZE) {
            $this->reject($name, 'size');
        } else {
            $this->addImage($name, (string)\file_get_contents($path));
        }
    }

    /**
     * @return array<int, array{mimeType: string, data: string, width: int, height: int}> Nummer der Karte => Bild
     */
    public function getImages(): array
    {
        return $this->images;
    }

    /**
     * @return list<array{file: string, reason: string}>
     */
    public function getRejected(): array
    {
        return $this->rejected;
    }

    private function addArchive(string $path, string $name): void
    {
        if (!self::hasDirectory($path)) {
            $this->reject($name, 'archive');

            return;
        }
        try {
            $zip = new Zip($path);
            $entries = \array_filter(
                $zip->getContentList(),
                static fn (array $entry) => $entry['type'] === 'file' && !\preg_match('~(?:^|/)(?:__MACOSX/|\.)~', $entry['filename'])
            );
            if (\count($entries) > self::MAX_ENTRIES) {
                $this->reject($name, 'tooMany');

                return;
            }
            foreach ($entries as $entry) {
                if (\max($entry['size'], $entry['compressedSize']) > self::MAX_IMAGE_SIZE) {
                    $this->reject($entry['filename'], 'size');
                    continue;
                }
                $data = $zip->extractToString($entry['offset']);
                if (!\is_string($data) || \strlen($data) !== $entry['size']) {
                    $this->reject($entry['filename'], 'archive');
                    continue;
                }
                $this->addImage($entry['filename'], $data);
            }
        } catch (SystemException) {
            $this->reject($name, 'archive');
        }
    }

    /**
     * Ob am Ende ein gültiges Verzeichnis steht. Ohne läuft die Suche danach in wcf\system\io\Zip (6.2.9) endlos.
     */
    private static function hasDirectory(string $path): bool
    {
        $size = (int)\filesize($path);
        $length = \min($size, 22 + 65535);
        $end = (string)\file_get_contents($path, false, null, $size - $length);
        $position = \strrpos($end, Zip::EOF_SIGNATURE);
        if ($position === false || $length - $position < 22) {
            return false;
        }
        $directory = \unpack('Voffset/vcomment', $end, $position + 16);

        return $directory !== false && $position + 22 + $directory['comment'] === $length && $directory['offset'] < $size;
    }

    private function addImage(string $file, string $data): void
    {
        $mapID = \preg_match('~^(\d{4})(?!\d)~', \basename($file), $match) ? (int)$match[1] : 0;
        if (!\in_array($mapID, QuestPlaces::getMapIDs(), true)) {
            $this->reject($file, 'name');

            return;
        }
        $info = @\getimagesizefromstring($data);
        if ($info === false || !isset(self::TYPES[$info['mime']])) {
            $this->reject($file, 'type');

            return;
        }
        [$width, $height] = $info;
        if ($width < self::MIN_WIDTH || $width > self::MAX_WIDTH) {
            $this->reject($file, 'width');

            return;
        }
        if (\abs($width / \max(1, $height) / self::RATIO - 1) > self::RATIO_TOLERANCE) {
            $this->reject($file, 'ratio');

            return;
        }
        // erst nach den Maßen: Ein kleines Bild mit riesigen Maßen braucht beim Lesen sonst allen Speicher
        if (!self::isReadable($data, self::TYPES[$info['mime']])) {
            $this->reject($file, 'type');

            return;
        }

        $this->images[$mapID] = ['mimeType' => $info['mime'], 'data' => $data, 'width' => $width, 'height' => $height];
    }

    /**
     * Ob sich das Bild wirklich lesen lässt, soweit die Bildbibliothek des Servers das Format kennt.
     */
    private static function isReadable(string $data, int $type): bool
    {
        return !\function_exists('imagecreatefromstring')
            || (\imagetypes() & $type) === 0
            || @\imagecreatefromstring($data) !== false;
    }

    private function reject(string $file, string $reason): void
    {
        $this->rejected[] = ['file' => \mb_scrub($file, 'UTF-8'), 'reason' => $reason];
    }
}
