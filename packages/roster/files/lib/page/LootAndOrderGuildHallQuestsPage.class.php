<?php

namespace wcf\page;

use wcf\data\lootandorder\quest\Quest;
use wcf\data\lootandorder\quest\QuestList;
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
            'questLinks' => $this->getQuestLinks(),
        ]);
    }

    /**
     * Quests dieser Seite aus dem Verzeichnis, für die Tooltips (ab 0.33.0).
     *
     * @return array<int, Quest>
     */
    private function getQuestLinks(): array
    {
        $questIDs = [];
        foreach (['dungeons', 'shared', 'wanted'] as $list) {
            foreach ($this->companions[$list] as $area) {
                \array_push($questIDs, ...\array_column($area['quests'], 'questID'));
            }
        }
        if ($questIDs === []) {
            return [];
        }
        $quests = new QuestList();
        $quests->setObjectIDs($questIDs);
        $quests->readObjects();

        return $quests->getObjects();
    }
}
