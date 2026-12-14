<?php

namespace wcf\system\lootandorder\raid;

use wcf\data\lootandorder\character\Character;

/**
 * Ein Eintrag im Raid-Roster (für Templates; Werte aus RaidRoster::build()). `eligible`: berechtigter Charakter mit Rolle
 * (E20, ab 0.2.0).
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
        public readonly bool $eligible,
        public readonly string $tankMark,
        public readonly bool $isLeader,
        public readonly int $companions,
        public readonly ?Character $character,
        public readonly string $specializationName,
    ) {
    }
}
