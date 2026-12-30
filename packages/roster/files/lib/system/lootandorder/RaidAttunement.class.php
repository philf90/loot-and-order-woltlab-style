<?php

namespace wcf\system\lootandorder;

use wcf\system\WCF;

/**
 * Einstimmung der Horde für Onyxias Hort (ab Roster 0.39.0, docs/raid-readiness-plan.md). CharacterActivity holt nach einem neuen Login die
 * erledigten Quests, gespeichert werden davon nur die Nummern dieser Reihe.
 *
 * Nur für Charaktere der Gilde ab MIN_LEVEL. Verbirgt der Besitzer die Quests des Charakters (`hideQuests`), wird der Fortschritt gelöscht und
 * nicht mehr abgerufen.
 *
 * @phpstan-type Stage array{key: string, done: int, total: int, percent: float, isCurrent: bool, quests: non-empty-list<array{questID: int, state: 'done'|'next'|'open'}>}
 * @phpstan-type Progress array{count: int, total: int, isComplete: bool, next: list<int>, stages: non-empty-list<Stage>}
 *
 * @license MIT
 */
final class RaidAttunement
{
    /** Mindeststufe aller Quests der Reihe (ForeverDB.net, geprüft 2026-12-30); Blizzard nennt sie nicht */
    public const MIN_LEVEL = 55;

    /** Drachenfeueramulett, Belohnung der letzten Quest */
    public const AMULET_ITEM_ID = 16309;

    public const FINAL_QUEST_ID = 6602;

    /** Schlüssel der Sprachvariablen => Quests in ihrer Reihenfolge */
    private const STAGES = [
        'blackrock' => [98325, 4903, 4941, 4974],
        'rexxar' => [6566, 6567, 6568, 6569],
        'dragons' => [6570, 6582, 6583, 6584, 6585],
        'amulet' => [6601, self::FINAL_QUEST_ID],
    ];

    /** „Für die Horde!“ gibt es unter zwei Nummern */
    private const ALIASES = [85883 => 4974];

    /** Scryer, Somnus und Chronalis gehen in beliebiger Reihenfolge */
    private const PARALLEL = [6582, 6583, 6584];

    private function __construct()
    {
    }

    /**
     * Quests der Anzeige in ihrer Reihenfolge, ohne die doppelte Nummer.
     *
     * @return non-empty-list<int>
     */
    public static function getSteps(): array
    {
        return \array_merge(...\array_values(self::STAGES));
    }

    /**
     * Alle Nummern, die gespeichert werden.
     *
     * @return non-empty-list<int>
     */
    public static function getQuestIDs(): array
    {
        return [...self::getSteps(), ...\array_keys(self::ALIASES)];
    }

    /**
     * Fortschritt aus den erledigten Quests. Ist ein späterer Schritt erledigt, gelten alle früheren als erledigt: Ohne sie gäbe es ihn nicht.
     *
     * @param list<int> $completed
     * @return Progress
     */
    public static function evaluate(array $completed, bool $hasAmulet = false): array
    {
        $completed = \array_map(static fn (int $questID) => self::ALIASES[$questID] ?? $questID, $completed);
        $steps = self::getSteps();
        $reached = \array_intersect($steps, $completed);
        $last = $hasAmulet ? \array_key_last($steps) : (\array_key_last($reached) ?? -1);
        $done = [];
        foreach ($steps as $i => $questID) {
            $isInferred = $i < $last && !(\in_array($questID, self::PARALLEL, true) && \in_array($steps[$last], self::PARALLEL, true));
            $done[$questID] = $isInferred || $i === $last || isset($reached[$i]);
        }

        $open = \array_keys($done, false, true);
        $next = \array_slice($open, 0, 1);
        if ($next !== [] && \in_array($next[0], self::PARALLEL, true)) {
            $next = \array_values(\array_intersect($open, self::PARALLEL));
        }

        $stages = [];
        foreach (self::STAGES as $key => $questIDs) {
            $count = \count(\array_filter($questIDs, static fn (int $questID) => $done[$questID]));
            $stages[] = [
                'key' => $key,
                'done' => $count,
                'total' => \count($questIDs),
                'percent' => \round($count / \count($questIDs) * 100, 1),
                'isCurrent' => \array_intersect($questIDs, $next) !== [],
                'quests' => \array_map(static fn (int $questID) => [
                    'questID' => $questID,
                    'state' => $done[$questID] ? 'done' : (\in_array($questID, $next, true) ? 'next' : 'open'),
                ], $questIDs),
            ];
        }

        return [
            'count' => \count($steps) - \count($open),
            'total' => \count($steps),
            'isComplete' => $open === [],
            'next' => $next,
            'stages' => $stages,
        ];
    }

    /**
     * Ersetzt den gespeicherten Stand. Innerhalb einer Transaktion aufrufen.
     *
     * @param list<int> $questIDs ActivityData::completedQuests()
     * @return bool false, wenn der Besitzer die Quests inzwischen verborgen hat (dann ist nichts gespeichert)
     */
    public static function store(int $characterID, array $questIDs): bool
    {
        // gesperrt gelesen: Der Schalter kann während des Abrufs umgelegt worden sein (CharacterSelection::setQuestVisibility())
        $sql = "SELECT  hideQuests
                FROM    wcf1_lootandorder_character_to_user
                WHERE   characterID = ?
                FOR UPDATE";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$characterID]);
        if ($statement->fetchSingleColumn()) {
            return false;
        }

        self::delete($characterID);
        $sql = "INSERT INTO wcf1_lootandorder_character_attunement
                            (characterID, questID)
                VALUES      (?, ?)";
        $statement = WCF::getDB()->prepare($sql);
        foreach ($questIDs as $questID) {
            $statement->execute([$characterID, $questID]);
        }

        return true;
    }

    public static function delete(int $characterID): void
    {
        WCF::getDB()->prepare("DELETE FROM wcf1_lootandorder_character_attunement WHERE characterID = ?")->execute([$characterID]);
    }
}
