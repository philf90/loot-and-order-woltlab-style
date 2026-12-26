<?php

namespace wcf\system\lootandorder\raid;

use wcf\data\lootandorder\character\Character;

/**
 * Ein Eintrag im Raid-Roster (für Templates; Werte aus RaidRoster::build()). `eligible`: berechtigter Charakter mit Rolle
 * (E20, ab 0.2.0). `specializationIconUrl` (ab 0.2.1): offizielles Symbol der Spezialisierung aus dem Roster-Paket
 * (ab Roster 0.20.0), null ohne Spezialisierung oder solange das Symbol nicht abgerufen ist. `isOverride` (ab 0.3.0):
 * von der Raidleitung eingetragen oder geändert (F6).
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
        public readonly ?string $specializationIconUrl = null,
        public readonly bool $isOverride = false,
    ) {
    }
}
