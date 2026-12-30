<?php

namespace wcf\system\lootandorder;

/**
 * Punkte des BBCodes `karte` (ab Roster 0.37.0, LootAndOrderMapBBCode): „40.6/52.4 Lager; 50.9/52.3 Einstieg Bergpfad“, der erste ist der
 * wichtigste. Ohne Datenbank und Sitzung.
 *
 * @phpstan-type Spot array{x: float, y: float, name: string, side: 'left'|'right'}
 *
 * @license MIT
 */
final class PlaceMap
{
    private const MAX_POINTS = 10;

    private const MAX_NAME_LENGTH = 60;

    /**
     * @return list<Spot> leer, wenn eine Angabe nicht passt
     */
    public static function parse(string $text): array
    {
        $spots = [];
        foreach (\explode(';', $text) as $part) {
            if (\preg_match('~^\s*(\d{1,3}(?:[.,]\d{1,2})?)\s*/\s*(\d{1,3}(?:[.,]\d{1,2})?)(?:\s+(.*?))?\s*$~u', $part, $match) !== 1) {
                return [];
            }
            [$x, $y] = \array_map(static fn (string $number) => (float)\str_replace(',', '.', $number), [$match[1], $match[2]]);
            $name = $match[3] ?? '';
            if ($x > 100 || $y > 100 || \mb_strlen($name) > self::MAX_NAME_LENGTH) {
                return [];
            }
            $spots[] = ['x' => $x, 'y' => $y, 'name' => $name, 'side' => 'right'];
        }
        if (\count($spots) > self::MAX_POINTS) {
            return [];
        }
        foreach ($spots as &$spot) {
            $spot['side'] = self::getSide($spot, $spots);
        }
        unset($spot);

        return $spots;
    }

    /**
     * Name rechts vom Punkt; links am rechten Rand und wenn dort auf gleicher Höhe ein anderer Punkt liegt.
     *
     * @param Spot $spot
     * @param list<Spot> $spots
     * @return 'left'|'right'
     */
    private static function getSide(array $spot, array $spots): string
    {
        if ($spot['x'] > 60) {
            return 'left';
        }
        foreach ($spots as $other) {
            $distance = $other['x'] - $spot['x'];
            if ($distance > 0 && $distance < 35 && \abs($other['y'] - $spot['y']) < 9 && $spot['x'] > 25) {
                return 'left';
            }
        }

        return 'right';
    }
}
