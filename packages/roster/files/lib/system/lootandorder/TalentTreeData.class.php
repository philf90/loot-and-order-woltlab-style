<?php

namespace wcf\system\lootandorder;

/**
 * Talentbaum einer Spezialisierung (ab Roster 0.27.0, docs/roster-0.27.0-plan.md): kürzt die Antwort von
 * `/data/wow/talent-tree/{Baum}/playable-specialization/{Spezialisierung}` auf die benötigten Felder und ordnet die
 * Ränge eines Charakters (ArmoryData::talents(), `ranks`) zu.
 *
 * Geprüft 2026-12-27 an allen 27 Bäumen (467 Talente, 1 292 Ränge): 4 Spalten und 7 Reihen, jede Talent-ID und jeder
 * Platz je Baum genau einmal, jeder Rang mit Beschreibung. `display_col` beginnt je Baum bei 1, 7 oder 14 (die drei Bäume
 * einer Klasse liegen nebeneinander) und wird hier auf 1 umgerechnet.
 *
 * Die API ist nicht dokumentiert: Fehlt ein Feld oder passt der Aufbau nicht, ist der ganze Baum unbrauchbar (null) und
 * die Seite zeigt nur die Punkte. Ohne Abhängigkeit zum Core (Logiktest tests/roster/talent-tree-data-test.php).
 *
 * @license MIT
 */
final class TalentTreeData
{
    public const MAX_COLUMNS = 4;

    public const MAX_ROWS = 10;

    private const MAX_RANKS = 10;

    private const NAME_LENGTH = 100;

    private function __construct()
    {
    }

    /**
     * Baum-IDs je Spezialisierung aus `/data/wow/talent-tree/` (nur die Adressen nennen sie).
     *
     * @return array<int, int> Spezialisierungs-ID => Baum-ID
     */
    public static function parseIndex(?array $response): array
    {
        $result = [];
        foreach (\is_array($response['spec_talent_trees'] ?? null) ? $response['spec_talent_trees'] : [] as $tree) {
            $href = $tree['key']['href'] ?? null;
            if (\is_string($href) && \preg_match('~/talent-tree/([1-9]\d{0,8})/playable-specialization/([1-9]\d{0,8})(?:\?|$)~', $href, $m)) {
                $result[(int)$m[2]] = (int)$m[1];
            }
        }

        return $result;
    }

    /**
     * Name und Talente eines Baums, nach Reihe und Spalte sortiert, oder null bei unbrauchbarer Antwort.
     *
     * `requires` nennt die Talent-IDs der Voraussetzungen (`locked_by`). Voraussetzungen aus einer tieferen Reihe
     * entfallen: Bei zwei Paaren (Tierherrschaft „Einschüchterung“/„Zorn des Wildtiers“, Gleichgewicht „Erhabenheit der
     * Natur“/„Pracht der Natur“) nennt die API die Verbindung in beiden Richtungen.
     *
     * @return ?array{name: string, talents: list<array{id: int, spell: int, name: string, row: int, col: int, ranks: list<string>, requires: list<int>}>}
     */
    public static function parse(?array $response, int $specializationID): ?array
    {
        $name = $response['name'] ?? null;
        $nodes = $response['spec_talent_nodes'] ?? null;
        if (
            !\is_string($name) || $name === '' || !\is_array($nodes) || $nodes === []
            || ($response['playable_specialization']['id'] ?? null) !== $specializationID
        ) {
            return null;
        }

        $talents = $byNode = $places = [];
        foreach ($nodes as $node) {
            $talent = \is_array($node) ? self::parseNode($node) : null;
            if ($talent === null || isset($talents[$talent['id']]) || isset($byNode[$node['id']])) {
                return null;
            }
            $place = $talent['row'] . '-' . $talent['col'];
            if (isset($places[$place])) {
                return null;
            }
            $places[$place] = true;
            $byNode[$node['id']] = $talent['id'];
            $talents[$talent['id']] = $talent;
        }

        $firstColumn = \min(\array_column($talents, 'col'));
        foreach ($nodes as $node) {
            $talent = &$talents[$byNode[$node['id']]];
            $talent['col'] -= $firstColumn - 1;
            if ($talent['col'] > self::MAX_COLUMNS) {
                return null;
            }
            foreach (\is_array($node['locked_by'] ?? null) ? $node['locked_by'] : [] as $nodeID) {
                $required = \is_int($nodeID) ? ($byNode[$nodeID] ?? null) : null;
                if ($required !== null && $required !== $talent['id'] && $talents[$required]['row'] <= $talent['row']) {
                    $talent['requires'][] = $required;
                }
            }
            unset($talent);
        }
        \usort($talents, static fn (array $a, array $b) => [$a['row'], $a['col']] <=> [$b['row'], $b['col']]);

        return ['name' => \mb_substr($name, 0, self::NAME_LENGTH), 'talents' => $talents];
    }

    /**
     * @return ?array{id: int, spell: int, name: string, row: int, col: int, ranks: list<string>, requires: list<int>}
     */
    private static function parseNode(array $node): ?array
    {
        $ranks = \is_array($node['ranks'] ?? null) ? \array_values($node['ranks']) : [];
        $tooltip = $ranks[0]['tooltip'] ?? null;
        $talentID = $tooltip['talent']['id'] ?? null;
        $spellID = $tooltip['spell_tooltip']['spell']['id'] ?? null;
        $name = $tooltip['talent']['name'] ?? null;
        $row = $node['display_row'] ?? null;
        $col = $node['display_col'] ?? null;
        if (
            !\is_int($node['id'] ?? null) || !\is_int($talentID) || $talentID <= 0 || !\is_int($spellID) || $spellID <= 0
            || !\is_string($name) || $name === '' || !\is_int($row) || $row < 1 || $row > self::MAX_ROWS
            || !\is_int($col) || $col < 1 || \count($ranks) > self::MAX_RANKS
        ) {
            return null;
        }

        $descriptions = [];
        foreach ($ranks as $index => $rank) {
            $description = $rank['tooltip']['spell_tooltip']['description'] ?? null;
            if (
                ($rank['rank'] ?? null) !== $index + 1 || !\is_string($description)
                || ($rank['tooltip']['talent']['id'] ?? null) !== $talentID
            ) {
                return null;
            }
            $descriptions[] = \trim(\str_replace("\r", '', $description));
        }

        return [
            'id' => $talentID,
            'spell' => $spellID,
            'name' => \mb_substr($name, 0, self::NAME_LENGTH),
            'row' => $row,
            'col' => $col,
            'ranks' => $descriptions,
            'requires' => [],
        ];
    }

    /**
     * Passen die Ränge eines Charakters zu diesem Baum? Nein, wenn ein Talent fehlt, ein Rang den Höchstrang übersteigt
     * oder die Summe von den Punkten abweicht (z. B. Baum von vor einem Patch).
     *
     * @param list<array{id: int, ranks: list<string>}> $talents
     * @param array<int, int> $ranks Talent-ID => Rang
     */
    public static function matches(array $talents, array $ranks, int $points): bool
    {
        $max = [];
        foreach ($talents as $talent) {
            $max[$talent['id']] = \count($talent['ranks']);
        }
        foreach ($ranks as $talentID => $rank) {
            if ($rank < 1 || $rank > ($max[$talentID] ?? 0)) {
                return false;
            }
        }

        return \array_sum($ranks) === $points;
    }
}
