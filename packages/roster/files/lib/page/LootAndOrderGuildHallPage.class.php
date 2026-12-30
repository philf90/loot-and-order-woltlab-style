<?php

namespace wcf\page;

use wcf\data\lootandorder\recipe\Recipe;
use wcf\data\lootandorder\recipe\WorkbenchRecipeList;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\DungeonChronicle;
use wcf\system\lootandorder\HallOfFame;
use wcf\system\lootandorder\MarketRefresh;
use wcf\system\lootandorder\MarketView;
use wcf\system\lootandorder\QuestCompanions;
use wcf\system\lootandorder\RaidAttunement;
use wcf\system\lootandorder\RaidReadiness;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;
use wcf\util\HeaderUtil;

/**
 * „Gildenhalle“ (ab Roster 0.28.0): interne Seite der Gilde. Ab 0.29.0 der Überblick mit einer Kachel je Reiter
 * (docs/roster-0.29.0-plan.md); die Quest-Gefährten haben seitdem eine eigene Seite.
 *
 * @phpstan-import-type Area from QuestCompanions
 *
 * @license MIT
 */
class LootAndOrderGuildHallPage extends AbstractLootAndOrderGuildHallPage
{
    /** Dungeons mit Namen der Charaktere in der Kachel „Quest-Gefährten“ */
    private const MAX_DUNGEONS = 2;

    /** Werte in der Kachel „Ruhmeshalle“ */
    private const FAME_KEYS = ['creatures', 'quests', 'flights', 'dungeons'];

    /** Rezepte in der Kachel „Werkbank“ (ab 0.30.0) */
    private const MAX_RECIPES = 3;

    #[\Override]
    public function readParameters()
    {
        parent::readParameters();

        // bis 0.28.1 lag der Filter der Quest-Gefährten unter dieser Adresse
        if (!empty($_GET['onlyMine'])) {
            HeaderUtil::redirect(LinkHandler::getInstance()->getControllerLink(
                LootAndOrderGuildHallQuestsPage::class,
                ['onlyMine' => 1]
            ));

            exit;
        }
    }

    #[\Override]
    public function assignVariables()
    {
        parent::assignVariables();

        $companions = QuestCompanions::get((int)WCF::getUser()->userID);
        $chronicle = DungeonChronicle::get();
        $fame = HallOfFame::get();
        // ohne die Rechte der Raidleitung: Die Kachel zeigt nur Zahlen, für alle dieselben
        $raidEntries = RaidReadiness::getEntries(0, false);
        $marketState = MarketRefresh::getDataState(\TIME_NOW);
        $recipeList = new WorkbenchRecipeList(BlizzardApiClient::getRegion(), true);
        $recipeList->sqlOrderBy = 'value.difference DESC, value.recipeID';
        $recipeList->sqlLimit = self::MAX_RECIPES;
        if ($marketState !== null) {
            $recipeList->readObjects();
        }

        WCF::getTPL()->assign([
            'questDungeons' => \array_map(
                static fn (array $area) => self::summarize([$area]),
                \array_slice($companions['dungeons'], 0, self::MAX_DUNGEONS)
            ),
            'questShared' => self::summarize([
                ...\array_slice($companions['dungeons'], self::MAX_DUNGEONS),
                ...$companions['shared'],
            ]),
            'questWanted' => self::summarize($companions['wanted']),
            'bossCount' => \count($chronicle),
            'newestBoss' => $chronicle !== [] ? self::addDates($chronicle[0]) : null,
            'fameRows' => $fame['hasData']
                ? \array_values(\array_filter($fame['rows'], static fn (array $row) => \in_array($row['key'], self::FAME_KEYS, true)))
                : [],
            'raidCount' => RaidReadiness::count($raidEntries),
            'raidHasEntries' => $raidEntries !== [],
            'raidMinLevel' => RaidAttunement::MIN_LEVEL,
            'raidNearest' => $raidEntries === [] ? RaidReadiness::getNearest() : null,
            'marketState' => $marketState,
            'workbenchCount' => $marketState !== null ? $recipeList->countObjects() : 0,
            'workbenchMinOffers' => WorkbenchRecipeList::MIN_OFFERS,
            'workbenchRecipes' => \array_map(static fn (Recipe $recipe) => [
                'recipe' => $recipe,
                'materialCost' => MarketView::coins((int)$recipe->materialCost),
                'marketPrice' => MarketView::coins((int)$recipe->marketPrice),
                'difference' => MarketView::difference((int)$recipe->difference),
            ], \array_values($recipeList->getObjects())),
        ]);
    }

    /**
     * Fasst Gebiete zusammen: Namen, Anzahl der Quests und die verschiedenen Charaktere, eigene zuerst.
     *
     * @param list<Area> $areas
     * @return array{names: list<string>, quests: int, characters: list<object>}
     */
    private static function summarize(array $areas): array
    {
        $characters = $mine = [];
        foreach ($areas as $area) {
            foreach ($area['quests'] as $quest) {
                foreach ($quest['characters'] as $entry) {
                    if ($entry['mine']) {
                        $mine[$entry['character']->characterID] = $entry['character'];
                    } else {
                        $characters[$entry['character']->characterID] = $entry['character'];
                    }
                }
            }
        }

        return [
            'names' => \array_column($areas, 'name'),
            'quests' => \array_sum(\array_map(static fn (array $area) => \count($area['quests']), $areas)),
            'characters' => [...\array_values($mine), ...\array_values($characters)],
        ];
    }
}
