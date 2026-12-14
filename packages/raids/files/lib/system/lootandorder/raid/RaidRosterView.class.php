<?php

namespace wcf\system\lootandorder\raid;

use wcf\data\article\Article;
use wcf\data\lootandorder\raid\Raid;

/**
 * Alles, was die Templates __lootAndOrderRaidRoster und __lootAndOrderRaidSummary für ein Termin-Datum brauchen.
 *
 * @license MIT
 */
final class RaidRosterView
{
    /**
     * @param list<RaidRosterGroup> $groups
     * @param list<RaidRosterEntry> $noRole
     * @param list<RaidRosterEntry> $maybe
     * @param list<object> $offTanks Benutzerprofile
     * @param list<object{key: string, role: string, count: int}> $warnings
     */
    public function __construct(
        public readonly Raid $raid,
        public readonly int $eventDateID,
        public readonly array $groups,
        public readonly array $noRole,
        public readonly array $maybe,
        public readonly int $confirmed,
        public readonly int $occupied,
        public readonly int $size,
        public readonly ?object $leader,
        public readonly bool $leaderConfirmed,
        public readonly ?object $mainTank,
        public readonly array $offTanks,
        public readonly array $warnings,
        public readonly bool $canManage,
        public readonly bool $canSetTankMarks,
        public readonly ?Article $article,
    ) {
    }

    public function getGroup(string $role): ?RaidRosterGroup
    {
        foreach ($this->groups as $group) {
            if ($group->role === $role) {
                return $group;
            }
        }

        return null;
    }

    /**
     * Ob am Eintrag Schaltflächen für Kennzeichen erscheinen (nur Zusagen „ja“ mit gespeicherter Rolle; der Endpunkt
     * prüft dasselbe noch einmal, RaidRoster::checkMark()).
     */
    public function hasMarkActions(RaidRosterEntry $entry): bool
    {
        if ($entry->decision !== 'yes' || $entry->role === null) {
            return false;
        }

        return $this->canManage || ($this->canSetTankMarks && $entry->role === 'tank');
    }
}
