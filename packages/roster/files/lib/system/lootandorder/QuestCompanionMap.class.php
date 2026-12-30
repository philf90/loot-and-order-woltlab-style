<?php

namespace wcf\system\lootandorder;

/**
 * Ordnet die offenen Quests der Gildenhalle je Zone auf einer Karte an (ab Roster 0.37.0, docs/roster-0.37.0-plan.md). Ohne Datenbank und
 * Sitzung.
 *
 * - Eine Quest steht in jeder Zone, in der ihr Ziel oder ihre Abgabe liegt; der Beginn zählt nur, wenn beides nicht auf eine Karte kommt.
 * - Zuerst kommt die Zone mit den meisten gemeinsamen Quests. Ihre Quests sind von 1 an nummeriert, die Nummern stehen auf der Karte.
 * - Die Nummern haben eine feste Größe in Pixeln, die Karte nicht. Damit sie sich nicht verdecken, rücken sie auseinander, für breite und
 *   schmale Karten getrennt gerechnet; den genauen Ort zeigen kleine Punkte.
 *
 * @phpstan-import-type Goal from QuestPlaceData
 * @phpstan-import-type Place from QuestPlaces
 * @phpstan-type Kind 'goal'|'end'|'start'
 * @phpstan-type Input array{questID: int, isShared: bool, factions: list<string>, places: array{start?: Place, end?: Place}, goals: list<Goal>}
 * @phpstan-type Pin array{kind: Kind, numbers: non-empty-list<int>, x: float, y: float, narrowX: float, narrowY: float}
 * @phpstan-type Zone array{map: int, shared: int, quests: non-empty-list<array{questID: int, number: int, hasStart: bool}>, pins: list<Pin>, dots: list<array{kind: Kind, x: float, y: float}>}
 *
 * @license MIT
 */
final class QuestCompanionMap
{
    /** Näher beieinander (Prozent der Breite) teilen sich gleichartige Orte eine Markierung */
    private const SAME_PLACE = 2.6;

    /** Kleinste Breite der Karte in Pixeln, für die eine Anordnung gilt; schmal = bis 544 px Fensterbreite, siehe lootAndOrderArmory.scss */
    private const WIDTHS = ['' => 500, 'narrow' => 270];

    /** Größe der Markierungen in Pixeln: je Nummer, Zusatz für „?“ und „!“, Höhe, Abstand */
    private const NUMBER = 24;

    private const SIGN = 14;

    private const HEIGHT = 28;

    private const GAP = 3;

    /**
     * @param list<Input> $quests
     * @param array<int, string> $urls Nummer der Karte => Adresse des Bilds
     * @return list<Zone>
     */
    public static function build(array $quests, array $urls): array
    {
        $zones = [];
        foreach ($quests as $quest) {
            $spots = [];
            foreach ($quest['goals'] as $goal) {
                if (isset($urls[$goal['map']])) {
                    $spots[$goal['map']][] = ['goal', self::getCenter($goal['points']), $goal['points']];
                }
            }
            $spots = self::addPlace($spots, 'end', $quest, $urls);
            $hasStart = $spots === [];
            if ($hasStart) {
                $spots = self::addPlace($spots, 'start', $quest, $urls);
            }
            foreach ($spots as $map => $entries) {
                $zones[$map] ??= ['map' => $map, 'shared' => 0, 'quests' => [], 'spots' => []];
                $number = \count($zones[$map]['quests']) + 1;
                $zones[$map]['shared'] += $quest['isShared'] ? 1 : 0;
                $zones[$map]['quests'][] = ['questID' => $quest['questID'], 'number' => $number, 'hasStart' => $hasStart];
                foreach ($entries as [$kind, $point, $points]) {
                    $zones[$map]['spots'][] = [$kind, $point, $points, $number];
                }
            }
        }
        // stabil: bei Gleichstand bleibt die Reihenfolge der Liste
        \usort($zones, static fn (array $a, array $b) => [$b['shared'], \count($b['quests'])] <=> [$a['shared'], \count($a['quests'])]);

        return \array_map(static function (array $zone): array {
            $dots = [];
            foreach ($zone['spots'] as [$kind, , $points]) {
                foreach ($points as [$x, $y]) {
                    $dots["{$kind}/{$x}/{$y}"] = ['kind' => $kind, 'x' => $x, 'y' => $y];
                }
            }

            return [
                'map' => $zone['map'],
                'shared' => $zone['shared'],
                'quests' => $zone['quests'],
                'pins' => self::getPins($zone['spots']),
                'dots' => \array_values($dots),
            ];
        }, $zones);
    }

    /**
     * Der Punkt mit der kleinsten Summe der Abstände zu allen anderen. Der Mittelwert läge bei zwei Zielgebieten zwischen beiden.
     *
     * @param non-empty-list<array{float, float}> $points
     * @return array{float, float}
     */
    public static function getCenter(array $points): array
    {
        $center = $points[0];
        $smallest = \INF;
        foreach ($points as $point) {
            $sum = \array_sum(\array_map(static fn (array $other) => self::getDistance($point, $other), $points));
            if ($sum < $smallest) {
                [$center, $smallest] = [$point, $sum];
            }
        }

        return $center;
    }

    /**
     * Orte ohne Koordinaten („läuft umher“) ordnen die Quest nur der Zone zu. Orte der anderen Fraktion zählen nicht.
     *
     * @param array<int, list<array{Kind, ?array{float, float}, list<array{float, float}>}>> $spots
     * @param 'start'|'end' $kind
     * @param Input $quest
     * @param array<int, string> $urls
     * @return array<int, list<array{Kind, ?array{float, float}, list<array{float, float}>}>>
     */
    private static function addPlace(array $spots, string $kind, array $quest, array $urls): array
    {
        foreach ($quest['places'][$kind]['spots'] ?? [] as $spot) {
            if (isset($urls[$spot['map']]) && ($spot['faction'] === '' || \in_array($spot['faction'], $quest['factions'], true))) {
                $spots[$spot['map']][] = [$kind, $spot['point'], $spot['point'] !== null ? [$spot['point']] : []];
            }
        }

        return $spots;
    }

    /**
     * @param list<array{Kind, ?array{float, float}, list<array{float, float}>, int}> $spots
     * @return list<Pin>
     */
    private static function getPins(array $spots): array
    {
        $pins = [];
        foreach ($spots as [$kind, $point, , $number]) {
            if ($point === null) {
                continue;
            }
            foreach ($pins as &$pin) {
                if ($pin['kind'] === $kind && self::getDistance($pin['point'], $point) < self::SAME_PLACE) {
                    if (!\in_array($number, $pin['numbers'], true)) {
                        $pin['numbers'][] = $number;
                    }
                    continue 2;
                }
            }
            unset($pin);
            $pins[] = ['kind' => $kind, 'numbers' => [$number], 'point' => $point];
        }

        $wide = self::spread($pins, self::WIDTHS['']);
        $narrow = self::spread($pins, self::WIDTHS['narrow']);

        return \array_map(static fn (array $pin, array $a, array $b) => [
            'kind' => $pin['kind'],
            'numbers' => $pin['numbers'],
            'x' => $a[0],
            'y' => $a[1],
            'narrowX' => $b[0],
            'narrowY' => $b[1],
        ], $pins, $wide, $narrow);
    }

    /**
     * Sucht je Markierung den nächsten Platz, an dem sie auf einer Karte dieser Breite keine frühere verdeckt: erst ihr Ort, dann Kreise darum.
     *
     * @param list<array{kind: Kind, numbers: non-empty-list<int>, point: array{float, float}}> $pins
     * @return list<array{float, float}> Mitte je Markierung in Prozent
     */
    private static function spread(array $pins, int $width): array
    {
        $height = $width / QuestMapImport::RATIO;
        $boxes = [];
        foreach ($pins as $pin) {
            $size = \count($pin['numbers']) * self::NUMBER + ($pin['kind'] === 'goal' ? 4 : self::SIGN);
            $place = null;
            for ($radius = 0; $radius < $width; $radius += self::GAP) {
                for ($step = 0; $step < ($radius === 0 ? 1 : 24); $step++) {
                    $candidate = [
                        \max($size / 2 + 1, \min($width - $size / 2 - 1, $pin['point'][0] / 100 * $width + $radius * \cos($step * \M_PI / 12))),
                        \max(self::HEIGHT / 2 + 1, \min($height - self::HEIGHT / 2 - 1, $pin['point'][1] / 100 * $height + $radius * \sin($step * \M_PI / 12))),
                        $size,
                    ];
                    $place ??= $candidate;
                    foreach ($boxes as [$x, $y, $other]) {
                        if (\abs($x - $candidate[0]) < ($other + $size) / 2 + self::GAP && \abs($y - $candidate[1]) < self::HEIGHT + self::GAP) {
                            continue 2;
                        }
                    }
                    $place = $candidate;
                    break 2;
                }
            }
            $boxes[] = $place;
        }

        return \array_map(static fn (array $box) => [\round($box[0] / $width * 100, 2), \round($box[1] / $height * 100, 2)], $boxes);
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
