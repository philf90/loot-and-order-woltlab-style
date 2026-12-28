<?php

namespace wcf\page;

use wcf\system\lootandorder\CharacterStatistics;
use wcf\system\lootandorder\HallOfFame;
use wcf\system\WCF;

/**
 * Reiter „Ruhmeshalle“ der Gildenhalle (ab Roster 0.29.0, HallOfFame): Summen der Gilde und Bestwerte. Mit `previousMonth=1` der
 * vorige statt des laufenden Monats.
 *
 * @license MIT
 */
class LootAndOrderGuildHallFamePage extends AbstractLootAndOrderGuildHallPage
{
    /** Namen bei Gleichstand, der Rest als Anzahl */
    private const MAX_CHARACTERS = 3;

    public bool $previousMonth = false;

    private array $fame;

    #[\Override]
    public function readParameters()
    {
        parent::readParameters();

        $this->previousMonth = !empty($_GET['previousMonth']);
    }

    #[\Override]
    public function readData()
    {
        parent::readData();

        $this->fame = HallOfFame::get($this->previousMonth);
    }

    #[\Override]
    public function assignVariables()
    {
        parent::assignVariables();

        // Monate gelten in der Zeitzone des Forums (CharacterStatistics)
        $timeZone = new \DateTimeZone(\TIMEZONE);
        $monthStart = CharacterStatistics::monthStart($this->fame['month']);
        $since = CharacterStatistics::getSince();
        $otherMonth = $this->fame['otherMonth'];

        WCF::getTPL()->assign([
            'fame' => $this->fame,
            'fameBestColumns' => ['monthBest', 'totalBest'],
            'fameMonth' => self::formatDate($monthStart, 'LLLL', $timeZone),
            // Beginn der Zählung, wenn sie erst im gezeigten Monat begann
            'fameSince' => $since > $monthStart && CharacterStatistics::month($since) === $this->fame['month']
                ? self::formatDate($since, 'dMMMM', $timeZone)
                : '',
            'otherMonthName' => $otherMonth !== null
                ? self::formatDate(CharacterStatistics::monthStart($otherMonth), 'yMMMM', $timeZone)
                : '',
            'lastStatisticUpdate' => HallOfFame::getLastUpdate(),
            'maxCharacters' => self::MAX_CHARACTERS,
        ]);
    }
}
