<?php

namespace wcf\system\box;

use wcf\page\LootAndOrderGuildHallQuestsPage;
use wcf\system\lootandorder\QuestCompanions;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;

/**
 * Box „Quest-Gefährten“ (ab Roster 0.28.0, docs/roster-0.28.0-plan.md §5): die Gebiete mit den meisten gemeinsamen Quests und
 * der Weg zu ihrem Reiter in der Gildenhalle, Dungeons zuerst. Ohne das Recht der Gildenhalle steht nur die Anzahl da, ohne Namen, Titel und
 * Gebiete (Entscheidung des Inhabers 2026-12-27, E5). Ohne gemeinsame Quests erscheint die Box nicht.
 *
 * @license MIT
 */
class LootAndOrderQuestBoxController extends AbstractBoxController
{
    private const MAX_AREAS = 3;

    /**
     * @inheritDoc
     */
    protected static $supportedPositions = ['sidebarLeft', 'sidebarRight', 'contentTop', 'contentBottom'];

    #[\Override]
    public function getLink(): string
    {
        return WCF::getSession()->getPermission(LootAndOrderGuildHallQuestsPage::PERMISSION)
            ? LinkHandler::getInstance()->getControllerLink(LootAndOrderGuildHallQuestsPage::class)
            : '';
    }

    #[\Override]
    public function hasLink()
    {
        return $this->getLink() !== '';
    }

    #[\Override]
    protected function loadContent()
    {
        $companions = QuestCompanions::get((int)WCF::getUser()->userID);
        if ($companions['sharedQuests'] === 0) {
            return;
        }

        $areas = [];
        // Gebiete und Namen gelangen nur mit dem Recht der Gildenhalle ins Template
        if ($this->hasLink()) {
            foreach (['dungeons' => true, 'shared' => false] as $list => $isDungeon) {
                $listAreas = $companions[$list];
                \usort($listAreas, static fn (array $a, array $b) => \count($b['quests']) <=> \count($a['quests']));
                foreach ($listAreas as $area) {
                    $areas[] = [
                        'name' => $area['name'],
                        'isDungeon' => $isDungeon,
                        'quests' => \count($area['quests']),
                        'mine' => \count(\array_filter(\array_column($area['quests'], 'mine'))),
                    ];
                }
            }
        }

        $this->content = WCF::getTPL()->render('wcf', 'boxLootAndOrderQuests', [
            'box' => $this->box,
            'questAreas' => \array_slice($areas, 0, self::MAX_AREAS),
            'questCount' => $companions['sharedQuests'],
            'guildHallLink' => $this->getLink(),
        ]);
    }
}
