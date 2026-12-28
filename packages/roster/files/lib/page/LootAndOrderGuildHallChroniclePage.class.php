<?php

namespace wcf\page;

use wcf\system\lootandorder\DungeonChronicle;
use wcf\system\WCF;

/**
 * Reiter „Dungeon-Chronik“ der Gildenhalle (ab Roster 0.29.0, DungeonChronicle): erster Sieg über jeden Endgegner nach Monat.
 *
 * @license MIT
 */
class LootAndOrderGuildHallChroniclePage extends AbstractLootAndOrderGuildHallPage
{
    /** Sichtbare Charaktere je Endgegner, der Rest hinter „Mehr anzeigen“ */
    private const MAX_CHARACTERS = 6;

    /** @var list<array<string, mixed>> */
    private array $entries;

    #[\Override]
    public function readData()
    {
        parent::readData();

        $this->entries = \array_map(self::addDates(...), DungeonChronicle::get());
    }

    #[\Override]
    public function assignVariables()
    {
        parent::assignVariables();

        $months = [];
        foreach ($this->entries as $entry) {
            $months[$entry['monthName']][] = $entry;
        }

        WCF::getTPL()->assign([
            'chronicleMonths' => $months,
            'newestBoss' => $this->entries[0] ?? null,
            'bossCount' => \count($this->entries),
            'killCount' => \array_sum(\array_column($this->entries, 'kills')),
            'hasInexact' => \in_array(false, \array_column($this->entries, 'exact'), true),
            'maxCharacters' => self::MAX_CHARACTERS,
        ]);
    }
}
