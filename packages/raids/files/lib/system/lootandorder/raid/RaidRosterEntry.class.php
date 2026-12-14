<?php

namespace wcf\system\lootandorder\raid;

use wcf\data\lootandorder\character\Character;

/**
 * Ein Eintrag im Raid-Roster (für Templates; Werte aus RaidRoster::build()).
 *
 * @license MIT
 */
final class RaidRosterEntry
{
    public function __construct(
        public readonly int $userID,
        public readonly object $profile,
        public readonly string $decision,
        public readonly ?string $role,
        public readonly string $tankMark,
        public readonly bool $isLeader,
        public readonly int $companions,
        public readonly ?Character $character,
        public readonly string $specializationName,
    ) {
    }
}
