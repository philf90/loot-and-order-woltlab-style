<?php

namespace wcf\system\lootandorder\raid;

use wcf\system\WCF;

/**
 * Eine Rolle im Raid-Roster: Soll, belegte und offene Plätze (E7: über Soll wird angezeigt, nicht gesperrt).
 *
 * @license MIT
 */
final class RaidRosterGroup
{
    /**
     * @param list<RaidRosterEntry> $entries
     */
    public function __construct(
        public readonly string $role,
        public readonly int $target,
        public readonly int $count,
        public readonly int $open,
        public readonly int $over,
        public readonly array $entries,
    ) {
    }

    /**
     * Name der Rolle (Sprachvariable des Roster-Pakets), nicht HTML-kodiert.
     */
    public function getRoleLabel(): string
    {
        return WCF::getLanguage()->get('wcf.lootandorder.role.' . $this->role);
    }

    /**
     * Platzhalter für offene Plätze (für {foreach} im Template).
     *
     * @return list<int>
     */
    public function getOpenSlots(): array
    {
        return $this->open > 0 ? \range(1, $this->open) : [];
    }
}
