<?php

namespace wcf\page;

use wcf\system\lootandorder\RaidAttunement;
use wcf\system\lootandorder\RaidReadiness;
use wcf\system\WCF;

/**
 * Reiter „Raid“ der Gildenhalle (ab Roster 0.39.0, RaidReadiness): Einstimmung für Onyxias Hort, wer am selben Schritt steht und, nur für die
 * Raidleitung, Hinweise zur Ausrüstung.
 *
 * @license MIT
 */
class LootAndOrderGuildHallRaidPage extends AbstractLootAndOrderGuildHallPage
{
    private array $entries;

    private bool $isLead;

    #[\Override]
    public function readData()
    {
        parent::readData();

        $this->isLead = RaidReadiness::isLead();
        $this->entries = RaidReadiness::getEntries((int)WCF::getUser()->userID, $this->isLead);
    }

    #[\Override]
    public function assignVariables()
    {
        parent::assignVariables();

        $next = \array_merge(...\array_map(static fn (array $entry) => $entry['attunement']['next'] ?? [], $this->entries));

        WCF::getTPL()->assign([
            'raidCompanions' => RaidReadiness::getCompanions($this->entries),
            'raidCount' => RaidReadiness::count($this->entries),
            'raidEntries' => $this->entries,
            'raidIsLead' => $this->isLead,
            'raidMinLevel' => RaidAttunement::MIN_LEVEL,
            'raidNearest' => $this->entries === [] ? RaidReadiness::getNearest() : null,
            'raidQuests' => RaidReadiness::getQuests($next),
            'raidStaleDays' => \intdiv(RaidReadiness::STALE_AGE, 86400),
        ]);
    }
}
