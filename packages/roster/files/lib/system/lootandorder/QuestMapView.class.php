<?php

namespace wcf\system\lootandorder;

/**
 * Ordnet Beginn und Abgabe einer Quest auf den Karten an (ab Roster 0.36.0): Ausschnitte für den Tooltip und je Zone eine große Karte.
 * Ohne Datenbank und Sitzung. Koordinaten sind Prozent der Karte; Lage und Größe des Ausschnitts rechnet das Stylesheet
 * (`.lootAndOrderQuestMap`).
 *
 * - Liegen beide Orte auf derselben Karte nah beieinander, zeigt ein gemeinsamer Ausschnitt beide.
 * - Ohne Koordinaten („läuft umher“, „an mehreren Stellen“) zeigt er die ganze Zone ohne Markierung.
 * - Ohne Karte (Dungeon, mehrere Gebiete, nicht hochgeladen) gibt es keinen.
 *
 * @phpstan-import-type Place from QuestPlaces
 * @phpstan-type Marker array{kind: 'start'|'end', x: float, y: float, side: ''|'left'|'right'}
 * @phpstan-type Crop array{zone: string, url: string, size: 'normal'|'zone'|'shared'|'near', x: float, y: float, markers: list<Marker>, large: int}
 * @phpstan-type Large array{zone: string, url: string, kinds: 'start'|'end'|'both', markers: list<Marker>, places: list<array{kind: 'start'|'end', index: int}>}
 *
 * @license MIT
 */
final class QuestMapView
{
    /** Größter Abstand in Prozent der Breite und der Höhe für einen gemeinsamen Ausschnitt */
    private const SHARED_DISTANCE = [36, 22];

    /** Bis zu diesem Abstand in Prozent der Breite vergrößert der gemeinsame Ausschnitt stärker */
    private const NEAR_DISTANCE = 5.0;

    /** Darunter sind beide Markierungen am selben Ort, stärkeres Vergrößern trennt sie nicht */
    private const SAME_DISTANCE = 0.5;

    /** Unter diesem Abstand in Prozent der Breite verdecken sich die Markierungen je Darstellung und rücken auseinander */
    private const OVERLAP = ['shared' => 3.6, 'near' => 2.2, 'large' => 4.0];

    /**
     * @param array{start?: Place, end?: Place} $places
     * @param array<int, string> $urls Nummer der Karte => Adresse des Bilds
     * @param callable(string, ''|'horde'|'alliance'): string $getZoneLabel
     * @return ?array{shared: ?Crop, crops: array{start: list<Crop>, end: list<Crop>}, large: non-empty-list<Large>} null ohne Karte
     */
    public static function build(array $places, array $urls, callable $getZoneLabel): ?array
    {
        $spots = [];
        foreach ($places as $kind => $place) {
            foreach ($place['spots'] as $index => $spot) {
                if (isset($urls[$spot['map']])) {
                    $spots[] = ['kind' => $kind, 'index' => $index, 'label' => $getZoneLabel($spot['zone'], $spot['faction'])] + $spot;
                }
            }
        }
        if ($spots === []) {
            return null;
        }

        // je Karte eine große
        $groups = [];
        foreach ($spots as $spot) {
            $groups[$spot['map']][] = $spot;
        }
        $large = [];
        foreach ($groups as $mapID => $group) {
            $kinds = \array_unique(\array_column($group, 'kind'));
            $large[] = [
                'zone' => \count(\array_unique(\array_column($group, 'faction'))) === 1 ? $group[0]['label'] : $group[0]['zone'],
                'url' => $urls[$mapID],
                'kinds' => \count($kinds) > 1 ? 'both' : $kinds[0],
                'markers' => self::getMarkers($group, self::OVERLAP['large']),
                'places' => \array_map(static fn (array $spot) => ['kind' => $spot['kind'], 'index' => $spot['index']], $group),
            ];
        }
        $indexes = \array_flip(\array_keys($groups));

        $shared = self::getShared($spots, $places);
        $crops = ['start' => [], 'end' => []];
        if ($shared === null) {
            foreach ($spots as $spot) {
                $crops[$spot['kind']][] = [
                    'zone' => $spot['label'],
                    'url' => $urls[$spot['map']],
                    'size' => $spot['point'] === null ? 'zone' : 'normal',
                    'x' => $spot['point'][0] ?? 50.0,
                    'y' => $spot['point'][1] ?? 50.0,
                    'markers' => self::getMarkers([$spot], 0.0),
                    'large' => $indexes[$spot['map']],
                ];
            }
        } else {
            $shared = ['zone' => $spots[0]['label'], 'url' => $urls[$spots[0]['map']]] + $shared + ['large' => 0];
        }

        return ['shared' => $shared, 'crops' => $crops, 'large' => $large];
    }

    /**
     * Gemeinsamer Ausschnitt, wenn die Quest genau einen Beginn und eine Abgabe hat und beide auf derselben Karte nah beieinander liegen.
     *
     * @param non-empty-list<array{kind: 'start'|'end', map: int, point: ?array{float, float}, faction: string}> $spots
     * @param array{start?: Place, end?: Place} $places
     * @return ?array{size: 'shared'|'near', x: float, y: float, markers: list<Marker>}
     */
    private static function getShared(array $spots, array $places): ?array
    {
        if (
            \count($spots) !== 2
            || \count($places['start']['spots'] ?? []) !== 1
            || \count($places['end']['spots'] ?? []) !== 1
            || $spots[0]['map'] !== $spots[1]['map']
            || $spots[0]['point'] === null
            || $spots[1]['point'] === null
        ) {
            return null;
        }
        [$x1, $y1] = $spots[0]['point'];
        [$x2, $y2] = $spots[1]['point'];
        if (\abs($x1 - $x2) > self::SHARED_DISTANCE[0] || \abs($y1 - $y2) > self::SHARED_DISTANCE[1]) {
            return null;
        }
        $distance = self::getDistance($spots[0]['point'], $spots[1]['point']);
        $size = $distance > self::SAME_DISTANCE && $distance <= self::NEAR_DISTANCE ? 'near' : 'shared';

        return [
            'size' => $size,
            'x' => \round(($x1 + $x2) / 2, 2),
            'y' => \round(($y1 + $y2) / 2, 2),
            'markers' => self::getMarkers($spots, self::OVERLAP[$size]),
        ];
    }

    /**
     * @param list<array{kind: 'start'|'end', point: ?array{float, float}}> $spots
     * @return list<Marker>
     */
    private static function getMarkers(array $spots, float $overlap): array
    {
        $markers = [];
        foreach ($spots as $spot) {
            if ($spot['point'] !== null) {
                $markers[] = ['kind' => $spot['kind'], 'x' => $spot['point'][0], 'y' => $spot['point'][1], 'side' => ''];
            }
        }
        if (\count($markers) === 2 && self::getDistance([$markers[0]['x'], $markers[0]['y']], [$markers[1]['x'], $markers[1]['y']]) < $overlap) {
            $isFirstLeft = $markers[0]['x'] <= $markers[1]['x'];
            $markers[0]['side'] = $isFirstLeft ? 'left' : 'right';
            $markers[1]['side'] = $isFirstLeft ? 'right' : 'left';
        }

        return $markers;
    }

    /**
     * Abstand in Prozent der Breite.
     *
     * @param array{float, float} $a
     * @param array{float, float} $b
     */
    private static function getDistance(array $a, array $b): float
    {
        return \hypot($a[0] - $b[0], ($a[1] - $b[1]) / QuestMapImport::RATIO);
    }
}
