<?php

namespace wcf\system\lootandorder;

use wcf\data\lootandorder\character\Character;
use wcf\system\WCF;

/**
 * Ruhmeshalle (ab Roster 0.29.0, docs/roster-0.29.0-plan.md): Summen der Gilde mit Zuwachs im Monat und die besten Einzelwerte.
 * Nur Auswertung von CharacterStatistics, die Ausgabe liegt bei LootAndOrderGuildHallFamePage und LootAndOrderGuildHallPage.
 *
 * Gezählt werden Charaktere der eingestellten Region, die in der Gilde sind. Wer die Nennung abgeschaltet hat (`hideStatistics`),
 * zählt nur in den Summen. Tode erscheinen nie mit Namen (Entscheidungen des Inhabers 2026-12-28, E6 und E8).
 *
 * @phpstan-type Best array{value: int, characters: list<object>}
 * @phpstan-type Row array{key: string, sum: int, gain: int, monthBest: ?Best, totalBest: ?Best}
 *
 * @license MIT
 */
final class HallOfFame
{
    /** Werte aus ActivityData::STATISTICS, die nur als Summe erscheinen */
    public const SUM_ONLY = ['deaths'];

    private function __construct()
    {
    }

    /**
     * Gezeigt wird der laufende Monat, auf Wunsch der vorige; ebenso der vorige, solange der laufende noch keinen Zuwachs hat.
     * `otherMonth`: Der jeweils andere Monat hat Werte und lässt sich ansehen.
     *
     * @return array{rows: list<Row>, hasData: bool, month: int, isPrevious: bool, otherMonth: ?int}
     */
    public static function get(bool $previous = false, int $time = \TIME_NOW): array
    {
        $current = CharacterStatistics::month($time);
        $last = CharacterStatistics::previousMonth($current);
        $gains = self::readGains([$current, $last]);
        $hasCurrent = ($gains[$current] ?? []) !== [];
        $hasLast = ($gains[$last] ?? []) !== [];
        $isPrevious = $hasLast && ($previous || !$hasCurrent);
        $month = $isPrevious ? $last : $current;
        $values = self::readValues();

        return [
            'rows' => self::evaluate($values, $gains[$month] ?? []),
            'hasData' => $values !== [],
            'month' => $month,
            'isPrevious' => $isPrevious,
            'otherMonth' => $hasLast && $hasCurrent ? ($isPrevious ? $current : $last) : null,
        ];
    }

    /**
     * Zeitpunkt, zu dem Blizzard die Werte zuletzt bestätigt hat; 0 ohne Werte eines Gildenmitglieds.
     */
    public static function getLastUpdate(): int
    {
        $sql = "SELECT      MAX(a.statisticTime)
                FROM        wcf1_lootandorder_character_activity a
                INNER JOIN  wcf1_lootandorder_character c
                ON          c.characterID = a.characterID
                WHERE       c.region = ?
                        AND c.guildRank IS NOT NULL";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([BlizzardApiClient::getRegion()]);

        return (int)$statement->fetchSingleColumn();
    }

    /**
     * @param list<array{character: object, hidden: bool, values: array<int, int>}> $characters nach Namen sortiert
     * @param array<int, array<int, int>> $gains Charakter-ID => Statistik-ID => Zuwachs im gezeigten Monat
     * @return list<Row>
     */
    public static function evaluate(array $characters, array $gains): array
    {
        $rows = [];
        foreach (ActivityData::STATISTICS as $key => $statisticID) {
            $sum = $gain = 0;
            $best = ['month' => null, 'total' => null];
            foreach ($characters as $entry) {
                $amounts = [
                    'month' => $gains[$entry['character']->characterID][$statisticID] ?? 0,
                    'total' => $entry['values'][$statisticID] ?? 0,
                ];
                $sum += $amounts['total'];
                $gain += $amounts['month'];
                if ($entry['hidden'] || \in_array($key, self::SUM_ONLY, true)) {
                    continue;
                }
                foreach ($amounts as $list => $amount) {
                    if ($amount > 0 && $amount > ($best[$list]['value'] ?? 0)) {
                        $best[$list] = ['value' => $amount, 'characters' => [$entry['character']]];
                    } elseif ($amount > 0 && $amount === $best[$list]['value']) {
                        $best[$list]['characters'][] = $entry['character'];
                    }
                }
            }
            $rows[] = ['key' => $key, 'sum' => $sum, 'gain' => $gain, 'monthBest' => $best['month'], 'totalBest' => $best['total']];
        }

        return $rows;
    }

    /**
     * @return list<array{character: Character, hidden: bool, values: array<int, int>}>
     */
    private static function readValues(): array
    {
        $sql = "SELECT      c.*, ctu.hideStatistics, s.statisticID, s.value
                FROM        wcf1_lootandorder_character_statistic s
                INNER JOIN  wcf1_lootandorder_character c
                ON          c.characterID = s.characterID
                LEFT JOIN   wcf1_lootandorder_character_to_user ctu
                ON          ctu.characterID = c.characterID
                WHERE       c.region = ?
                        AND c.guildRank IS NOT NULL
                ORDER BY    c.name, c.surname, c.characterID";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([BlizzardApiClient::getRegion()]);

        $characters = [];
        while ($row = $statement->fetchArray()) {
            $characterID = (int)$row['characterID'];
            $characters[$characterID] ??= [
                'character' => new Character(null, $row),
                'hidden' => (bool)$row['hideStatistics'],
                'values' => [],
            ];
            $characters[$characterID]['values'][(int)$row['statisticID']] = (int)$row['value'];
        }

        return \array_values($characters);
    }

    /**
     * @param array{int, int} $months
     * @return array<int, array<int, array<int, int>>> Monat => Charakter-ID => Statistik-ID => Zuwachs
     */
    private static function readGains(array $months): array
    {
        $sql = "SELECT      g.characterID, g.month, g.statisticID, g.gain
                FROM        wcf1_lootandorder_character_statistic_gain g
                INNER JOIN  wcf1_lootandorder_character c
                ON          c.characterID = g.characterID
                WHERE       c.region = ?
                        AND c.guildRank IS NOT NULL
                        AND g.month IN (?, ?)";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([BlizzardApiClient::getRegion(), ...$months]);

        $gains = [];
        while ($row = $statement->fetchArray()) {
            $gains[(int)$row['month']][(int)$row['characterID']][(int)$row['statisticID']] = (int)$row['gain'];
        }

        return $gains;
    }
}
