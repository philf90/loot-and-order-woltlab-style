<?php

namespace wcf\system\lootandorder;

/**
 * Wertet die Questdateien von ForeverDB.net aus (ab Roster 0.35.0, QuestPlaceSource). Es sind Lua-Tabellen mit einer Zeile je Eintrag,
 * `[Nummer]="Feld|Feld|…"`; der Aufbau steht in den Kommentaren der Dateien und ist am 2026-12-29 an allen Zeilen geprüft. Passt er nicht
 * mehr, gibt es einen Fehler statt geratener Orte.
 *
 * Rangfolge der Quellen wie dort: von Spielern in Forever gesehen, Karte des Forever-Clients, QuestieDB, Classic (CMaNGOS), All The
 * Things. Was nur für Classic belegt ist, trägt `classic`.
 *
 * Personen, Gegenstände in der Welt und startende Gegenstände heißen n, o und i. Orte sind Zahlen zur Basis 36: Karte × 1 000 000 +
 * x × 10 × 1 000 + y × 10.
 *
 * Ab 0.37.0 dazu die Zielorte: wo Spieler in Forever ein Questziel erfüllt haben oder wohin die Karte des Clients zeigt.
 *
 * @phpstan-type LoadedPlace array{kind: 'npc'|'object'|'item', id: int, name: string, map?: int, point?: array{float, float}, several?: true, also?: string, classic?: true}
 * @phpstan-type Point array{int, float, float}
 * @phpstan-type Goal array{map: int, points: non-empty-list<array{float, float}>}
 *
 * @license MIT
 */
final class QuestPlaceData
{
    public const FILES = ['QuestAtt', 'QuestClassic', 'QuestForever', 'QuestQuestie'];

    /** Tabelle => Datei und Mindestzahl der Felder, leere am Ende fehlen; qfSeen und qfPoi haben `{s="…",e="…",o={[1]="…"}}` statt Feldern */
    private const TABLES = [
        'qfQuests' => ['QuestForever', 6],
        'qfSeen' => ['QuestForever', 0],
        'qfPoi' => ['QuestForever', 0],
        'qfNpcNames' => ['QuestForever', 1],
        'qfNpcSpots' => ['QuestForever', 1],
        'qfItems' => ['QuestForever', 1],
        'qqQuests' => ['QuestQuestie', 3],
        'qqNpc' => ['QuestQuestie', 2],
        'qqObj' => ['QuestQuestie', 2],
        'qcQuests' => ['QuestClassic', 11],
        'qcNpc' => ['QuestClassic', 2],
        'qcObj' => ['QuestClassic', 2],
        'qaQuests' => ['QuestAtt', 3],
        'qaNpc' => ['QuestAtt', 2],
    ];

    private const KINDS = ['n' => 'npc', 'o' => 'object', 'i' => 'item'];

    /** Anteil unlesbarer Zeilen je Tabelle, ab dem der Aufbau als geändert gilt */
    private const MAX_INVALID = 0.01;

    /** So weit dürfen mehrere Punkte auseinanderliegen und trotzdem als ein Ort gelten (Prozent der Karte) */
    private const SAME_PLACE = 3.0;

    /** Zielpunkte näher an Beginn oder Abgabe zeigen nur, dass dort jemand die Quest abgegeben hat (Prozent der Karte) */
    private const GIVER_DISTANCE = 1.0;

    private const MAX_GOAL_POINTS = 20;

    private const MAX_ALSO = 3;

    private const NAME_LENGTH = 191;

    /** @var array<string, array<int, string>> Tabelle => Nummer => Text oder `{…}` */
    private array $tables = [];

    /** @var array<int, true> Karten, deren Namen QuestPlaces kennt; Karten ganzer Kontinente fehlen dort */
    private readonly array $maps;

    /**
     * @param array<string, string> $files Name aus FILES => Inhalt
     * @throws QuestPlaceException
     */
    public function __construct(array $files)
    {
        $this->maps = \array_fill_keys(QuestPlaces::getMapIDs(), true);
        foreach (self::TABLES as $table => [$file, $fields]) {
            $this->tables[$table] = self::readTable($files[$file] ?? '', $table, $fields);
        }
        foreach (['qfQuests' => 4, 'qqQuests' => 4, 'qcQuests' => 9, 'qaQuests' => 4] as $table => $column) {
            $invalid = 0;
            foreach ($this->tables[$table] as $questID => $row) {
                $references = \implode(' ', \array_filter(\array_slice(\explode('|', $row), $column, 2)));
                if (\preg_match('~^(?:[noi][1-9]\d{0,8}(?: |$))*$~D', $references) !== 1) {
                    $invalid++;
                    unset($this->tables[$table][$questID]);
                }
            }
            self::assertValid($table, $invalid, \count($this->tables[$table]) + $invalid);
        }
    }

    /**
     * @return array<int, string>
     */
    private static function readTable(string $content, string $table, int $minFields): array
    {
        $begin = \strpos($content, "\nns.{$table} = {\n");
        $end = $begin !== false ? \strpos($content, "\n}\n", $begin) : false;
        if ($end === false || !\mb_check_encoding($content, 'UTF-8')) {
            throw new QuestPlaceException("Table {$table} not found");
        }
        // $end kann bei einer leeren Tabelle direkt hinter dem Kopf liegen
        $lines = \array_slice(\explode("\n", \substr($content, $begin + 1, $end - $begin - 1)), 1);
        $rows = [];
        $invalid = 0;
        foreach ($lines as $line) {
            if (
                \preg_match('~^\[(\d{1,9})\]=(?:"((?:[^"\\\\]++|\\\\.)*+)"|(\{.*\})),?$~D', $line, $match) !== 1
                || ($minFields > 0) !== !isset($match[3])
                || ($minFields > 0 && \substr_count($match[2], '|') < $minFields - 1)
            ) {
                $invalid++;
                continue;
            }
            $rows[(int)$match[1]] = $match[3] ?? self::unescape($match[2]);
        }
        self::assertValid($table, $invalid, \count($lines));

        return $rows;
    }

    private static function assertValid(string $table, int $invalid, int $total): void
    {
        if ($invalid > $total * self::MAX_INVALID) {
            throw new QuestPlaceException("Unexpected format of {$table}: {$invalid} of {$total} rows");
        }
    }

    private static function unescape(string $value): string
    {
        return \preg_replace_callback('~\\\\(\d{1,3}|.)~', static fn (array $match) => match (true) {
            \ctype_digit($match[1]) => \chr((int)$match[1] % 256),
            $match[1] === 'n' => ' ',
            default => $match[1],
        }, $value) ?? '';
    }

    /**
     * @return array{start?: LoadedPlace, end?: LoadedPlace, goals?: non-empty-list<Goal>} ohne Angaben, die dort fehlen; Zielorte nur mit Beginn oder Abgabe
     */
    public function get(int $questID): array
    {
        $places = \array_filter([
            'start' => $this->getPlace($questID, 0),
            'end' => $this->getPlace($questID, 1),
        ]);
        $goals = $places !== [] ? $this->getGoals($questID, \array_values($places)) : [];

        return $places + ($goals !== [] ? ['goals' => $goals] : []);
    }

    /**
     * Je Karte die Punkte aller Ziele, die dort liegen. Dieselbe Stelle steht in den Dateien oft auf mehreren überlappenden Karten; es gilt die
     * mit den meisten Punkten. Haben mehrere gleich viele, ist die Zone nicht eindeutig, und das Ziel fehlt.
     *
     * @param list<LoadedPlace> $places Beginn und Abgabe
     * @return list<Goal>
     */
    private function getGoals(int $questID, array $places): array
    {
        $objectives = [];
        $givers = [];
        foreach (['qfSeen', 'qfPoi'] as $table) {
            $row = $this->tables[$table][$questID] ?? '';
            \array_push($givers, ...$this->getQuestPoints($table, $questID, 0), ...$this->getQuestPoints($table, $questID, 1));
            if ($objectives === [] && \preg_match('~[{,]o=\{([^{}]*)\}~', $row, $match) === 1) {
                \preg_match_all('~\[\d+\]="([^"]*)"~', $match[1], $matches);
                $objectives = \array_map($this->decode(...), $matches[1]);
            }
        }
        foreach ($places as $place) {
            if (isset($place['map'], $place['point'])) {
                $givers[] = [$place['map'], ...$place['point']];
            }
        }

        $goals = [];
        foreach ($objectives as $points) {
            $byMap = [];
            foreach ($points as [$map, $x, $y]) {
                foreach ($givers as [$giverMap, $giverX, $giverY]) {
                    if ($giverMap === $map && \hypot($giverX - $x, $giverY - $y) <= self::GIVER_DISTANCE) {
                        continue 2;
                    }
                }
                $byMap[$map]["{$x}/{$y}"] = [(float)$x, (float)$y];
            }
            \uasort($byMap, static fn (array $a, array $b) => \count($b) <=> \count($a));
            $counts = \array_map('count', \array_values($byMap));
            if ($counts !== [] && $counts[0] > ($counts[1] ?? 0)) {
                $map = \array_key_first($byMap);
                $goals[$map] = ($goals[$map] ?? []) + $byMap[$map];
            }
        }

        return \array_map(
            static fn (int $map, array $points) => ['map' => $map, 'points' => \array_slice(\array_values($points), 0, self::MAX_GOAL_POINTS)],
            \array_keys($goals),
            $goals
        );
    }

    /**
     * Punkte aus qfSeen oder qfPoi.
     *
     * @param 0|1 $side
     * @return list<Point>
     */
    private function getQuestPoints(string $table, int $questID, int $side): array
    {
        return \preg_match('~[{,]' . ['s', 'e'][$side] . '="([^"]*)"~', $this->tables[$table][$questID] ?? '', $match) === 1
            ? $this->decode($match[1])
            : [];
    }

    /**
     * @param 0|1 $side Beginn oder Abgabe
     * @return ?LoadedPlace
     */
    private function getPlace(int $questID, int $side): ?array
    {
        [$references, $isClassic] = $this->getReferences($questID, $side);
        if ($references === []) {
            return null;
        }
        [$kind, $id] = $references[0];
        $place = ['kind' => self::KINDS[$kind], 'id' => $id, 'name' => $this->getName($kind, $id)];
        // Bei einem startenden Gegenstand nennen die Dateien nur, wo Spieler ihn gerade in der Tasche hatten
        if ($kind !== 'i') {
            [$points, $isClassicPoint] = $this->getPoints($questID, $side, $kind, $id);
            $place += self::summarize($points);
            $isClassic = $isClassic || $isClassicPoint;
        }
        if ($place['name'] === '' && $kind !== 'i' && !isset($place['map'])) {
            return null;
        }

        $others = \array_map(fn (array $reference) => $this->getName(...$reference), \array_slice($references, 1));
        $others = \array_values(\array_diff(\array_unique($others), ['', $place['name']]));
        if ($others !== []) {
            $place['also'] = \implode(', ', \array_slice($others, 0, self::MAX_ALSO)) . (\count($others) > self::MAX_ALSO ? ', …' : '');
        }

        return $place + ($isClassic ? ['classic' => true] : []);
    }

    /**
     * @param 0|1 $side
     * @return array{list<array{'n'|'o'|'i', int}>, bool} dazu, ob die Angabe nur für Classic belegt ist
     */
    private function getReferences(int $questID, int $side): array
    {
        $read = function (string $table, int $column) use ($questID, $side): array {
            $value = $this->getField($table, $questID, $column + $side);

            return \array_map(
                static fn (string $reference) => [$reference[0], (int)\substr($reference, 1)],
                $value !== '' ? \explode(' ', $value) : []
            );
        };
        $forever = $read('qfQuests', 4);
        if ($forever !== []) {
            return [$forever, false];
        }
        // QuestieDB ersetzt Classic nur bei den Feldern, die es dafür nennt
        $questie = $read('qqQuests', 4);
        $classic = $read('qcQuests', 9);
        if ($questie !== [] && ($classic === [] || \str_contains($this->getField('qqQuests', $questID, 9), ['s', 'e'][$side]))) {
            return [$questie, false];
        }

        return $classic !== [] ? [$classic, true] : [$read('qaQuests', 4), false];
    }

    /**
     * @param 0|1 $side
     * @return array{list<Point>, bool} dazu, ob der Ort nur für Classic belegt ist
     */
    private function getPoints(int $questID, int $side, string $kind, int $id): array
    {
        foreach (['qfSeen', 'qfPoi'] as $table) {
            $points = $this->getQuestPoints($table, $questID, $side);
            if ($points !== []) {
                return [$points, false];
            }
        }
        foreach ($kind === 'n' ? ['qfNpcSpots', 'qqNpc', 'qcNpc', 'qaNpc'] : ['qqObj', 'qcObj'] as $table) {
            $points = $this->decode($this->getField($table, $id, $table === 'qfNpcSpots' ? 0 : 1));
            if ($points !== []) {
                return [$points, \in_array($table, ['qcNpc', 'qcObj'], true)];
            }
        }

        return [[], false];
    }

    /**
     * @return list<Point> nur auf bekannten Karten
     */
    private function decode(string $spots): array
    {
        $points = [];
        foreach (\explode(' ', $spots) as $spot) {
            if (\preg_match('~^([0-9a-z]{5,7})(?::|$)~', $spot, $match) !== 1) {
                continue;
            }
            $value = (int)\base_convert($match[1], 36, 10);
            $map = \intdiv($value, 1_000_000);
            if (isset($this->maps[$map])) {
                $points[] = [$map, \intdiv($value, 1000) % 1000 / 10, $value % 1000 / 10];
            }
        }

        return $points;
    }

    /**
     * @param list<Point> $points
     * @return array{map?: int, point?: array{float, float}, several?: true}
     */
    private static function summarize(array $points): array
    {
        if ($points === []) {
            return [];
        }
        [$map, $x, $y] = $points[0];
        if (\count(\array_unique(\array_column($points, 0))) > 1) {
            return ['several' => true];
        }
        foreach ($points as [, $otherX, $otherY]) {
            if (\hypot($otherX - $x, $otherY - $y) > self::SAME_PLACE) {
                return ['map' => $map, 'several' => true];
            }
        }

        return ['map' => $map, 'point' => [(float)$x, (float)$y]];
    }

    private function getField(string $table, int $id, int $column): string
    {
        return \explode('|', $this->tables[$table][$id] ?? '')[$column] ?? '';
    }

    private function getName(string $kind, int $id): string
    {
        foreach (['n' => ['qfNpcNames', 'qcNpc', 'qqNpc', 'qaNpc'], 'o' => ['qcObj', 'qqObj'], 'i' => ['qfItems']][$kind] ?? [] as $table) {
            $name = \trim($this->getField($table, $id, 0));
            if ($name !== '') {
                return \mb_substr($name, 0, self::NAME_LENGTH);
            }
        }

        return '';
    }
}
