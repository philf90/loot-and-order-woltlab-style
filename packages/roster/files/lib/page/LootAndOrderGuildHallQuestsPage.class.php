<?php

namespace wcf\page;

use wcf\system\lootandorder\QuestCompanions;
use wcf\system\WCF;

/**
 * Reiter „Quest-Gefährten“ der Gildenhalle (QuestCompanions; in Roster 0.28.x die ganze Gildenhalle, docs/roster-0.28.0-plan.md).
 * Mit `onlyMine=1` nur Quests, die ein eigener Charakter offen hat.
 *
 * @license MIT
 */
class LootAndOrderGuildHallQuestsPage extends AbstractLootAndOrderGuildHallPage
{
    /** Sichtbare Gebiete je Abschnitt und Charaktere je Quest, der Rest hinter „Mehr anzeigen“ (ab 0.28.1) */
    private const MAX_AREAS = 5;

    private const MAX_CHARACTERS = 6;

    public bool $onlyMine = false;

    private array $companions;

    #[\Override]
    public function readParameters()
    {
        parent::readParameters();

        $this->onlyMine = !empty($_GET['onlyMine']) && WCF::getUser()->userID;
    }

    #[\Override]
    public function readData()
    {
        parent::readData();

        $this->companions = QuestCompanions::get((int)WCF::getUser()->userID, $this->onlyMine);
    }

    #[\Override]
    public function assignVariables()
    {
        parent::assignVariables();

        WCF::getTPL()->assign([
            'companions' => $this->companions,
            'lastQuestUpdate' => QuestCompanions::getLastUpdate(),
            'maxAreas' => self::MAX_AREAS,
            'maxCharacters' => self::MAX_CHARACTERS,
            'maxLoginDays' => \intdiv(QuestCompanions::MAX_LOGIN_AGE, 86400),
            'onlyMine' => $this->onlyMine,
        ]);
    }
}
