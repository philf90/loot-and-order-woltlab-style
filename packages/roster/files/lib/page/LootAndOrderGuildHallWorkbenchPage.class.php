<?php

namespace wcf\page;

use wcf\data\lootandorder\recipe\WorkbenchRecipeList;
use wcf\system\exception\PermissionDeniedException;
use wcf\system\gridView\user\LootAndOrderMarketItemGridView;
use wcf\system\gridView\user\LootAndOrderWorkbenchGridView;
use wcf\system\lootandorder\MarketRefresh;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;

/**
 * Reiter „Werkbank“ der Gildenhalle (ab Roster 0.30.0, docs/roster-0.30.0-plan.md): Rezepte der Gilde mit Preisen aus dem
 * Auktionshaus. `view` wählt die Ansicht: ohne Angabe „Lohnt sich“, `all` alle Rezepte, `material` das Material.
 *
 * Seitenzahl, Sortierung und Filter liest die Seite wie AbstractGridViewPage des Core (6.2.9); erben kann sie davon nicht, weil sie
 * schon von der Gildenhalle erbt.
 *
 * @license MIT
 */
class LootAndOrderGuildHallWorkbenchPage extends AbstractLootAndOrderGuildHallPage
{
    private const VIEWS = ['worthwhile', 'all', 'material'];

    public string $view = 'worthwhile';

    private LootAndOrderWorkbenchGridView|LootAndOrderMarketItemGridView $gridView;

    #[\Override]
    public function readParameters()
    {
        parent::readParameters();

        if (\in_array($_GET['view'] ?? null, self::VIEWS, true)) {
            $this->view = $_GET['view'];
        }
        $this->canonicalURL = $this->getViewLink($this->view);
    }

    #[\Override]
    public function readData()
    {
        parent::readData();

        $this->gridView = $this->view === 'material'
            ? new LootAndOrderMarketItemGridView()
            : new LootAndOrderWorkbenchGridView($this->view === 'worthwhile' ? 1 : 0);
        if (!$this->gridView->isAccessible()) {
            throw new PermissionDeniedException();
        }

        if (\is_string($_GET['sortField'] ?? null) && $_GET['sortField'] !== '') {
            $this->gridView->setSortField($_GET['sortField']);
        }
        if (\in_array($_GET['sortOrder'] ?? null, ['ASC', 'DESC'], true)) {
            $this->gridView->setSortOrder($_GET['sortOrder']);
        }
        if (\is_array($_GET['filters'] ?? null) && $_GET['filters'] !== []) {
            $this->gridView->setActiveFilters($_GET['filters']);
        }
        $pageNo = (int)($_GET['pageNo'] ?? 1);
        if ($pageNo > 1) {
            $this->gridView->setPageNo($pageNo);
        }
        $this->gridView->setBaseUrl($this->getViewLink($this->view));
    }

    #[\Override]
    public function assignVariables()
    {
        parent::assignVariables();

        $views = [];
        foreach (self::VIEWS as $view) {
            $views[$view] = $this->getViewLink($view);
        }

        WCF::getTPL()->assign([
            'gridView' => $this->gridView,
            'marketState' => MarketRefresh::getDataState(\TIME_NOW),
            'minOffers' => WorkbenchRecipeList::MIN_OFFERS,
            'workbenchView' => $this->view,
            'workbenchViews' => $views,
        ]);
    }

    private function getViewLink(string $view): string
    {
        return LinkHandler::getInstance()->getControllerLink(static::class, $view !== self::VIEWS[0] ? ['view' => $view] : []);
    }
}
