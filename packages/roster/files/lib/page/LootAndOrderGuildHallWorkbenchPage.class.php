<?php

namespace wcf\page;

use wcf\data\lootandorder\recipe\WorkbenchRecipeList;
use wcf\system\exception\PermissionDeniedException;
use wcf\system\gridView\user\LootAndOrderAuctionGridView;
use wcf\system\gridView\user\LootAndOrderMarketItemGridView;
use wcf\system\gridView\user\LootAndOrderWorkbenchGridView;
use wcf\system\lootandorder\MarketItemNames;
use wcf\system\lootandorder\MarketRefresh;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;
use wcf\util\HeaderUtil;
use wcf\util\StringUtil;

/**
 * Reiter „Werkbank“ der Gildenhalle (ab Roster 0.30.0, docs/roster-0.30.0-plan.md): Rezepte der Gilde mit Preisen aus dem
 * Auktionshaus. `view` wählt die Ansicht: ohne Angabe „Lohnt sich“, `all` alle Rezepte, `material` das Material, `auctions` (ab 0.31.0)
 * alles, was gerade angeboten wird. Das Suchfeld führt aus jeder Ansicht dorthin (`search`).
 *
 * Seitenzahl, Sortierung und Filter liest die Seite wie AbstractGridViewPage des Core (6.2.9); erben kann sie davon nicht, weil sie
 * schon von der Gildenhalle erbt.
 *
 * @license MIT
 */
class LootAndOrderGuildHallWorkbenchPage extends AbstractLootAndOrderGuildHallPage
{
    private const VIEWS = ['worthwhile', 'all', 'material', 'auctions'];

    /** so lang wie der Name eines Gegenstands */
    private const SEARCH_LENGTH = 191;

    public string $view = 'worthwhile';

    public string $search = '';

    private LootAndOrderWorkbenchGridView|LootAndOrderMarketItemGridView|LootAndOrderAuctionGridView $gridView;

    #[\Override]
    public function readParameters()
    {
        parent::readParameters();

        if (\in_array($_GET['view'] ?? null, self::VIEWS, true)) {
            $this->view = $_GET['view'];
        }
        // Das Formular sendet per POST, weil die Adresse ohne lesbare Links selbst Angaben hinter dem Fragezeichen hat
        if (\is_string($_POST['itemSearch'] ?? null)) {
            HeaderUtil::redirect($this->getViewLink('auctions', self::cleanSearch($_POST['itemSearch'])));

            exit;
        }
        if ($this->view === 'auctions' && \is_string($_GET['search'] ?? null)) {
            $this->search = self::cleanSearch($_GET['search']);
        }
        $this->canonicalURL = $this->getViewLink($this->view, $this->search);
    }

    #[\Override]
    public function readData()
    {
        parent::readData();

        $this->gridView = match ($this->view) {
            'material' => new LootAndOrderMarketItemGridView(),
            'auctions' => new LootAndOrderAuctionGridView($this->search),
            default => new LootAndOrderWorkbenchGridView($this->view === 'worthwhile' ? 1 : 0),
        };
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
        $this->gridView->setBaseUrl($this->getViewLink($this->view, $this->search));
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
            'itemCounts' => $this->view === 'auctions' ? MarketItemNames::getCounts() : null,
            'itemSearch' => $this->search,
            'marketState' => MarketRefresh::getDataState(\TIME_NOW),
            'minOffers' => WorkbenchRecipeList::MIN_OFFERS,
            'workbenchView' => $this->view,
            'workbenchViews' => $views,
        ]);
    }

    private function getViewLink(string $view, string $search = ''): string
    {
        return LinkHandler::getInstance()->getControllerLink(static::class, \array_filter([
            'view' => $view !== self::VIEWS[0] ? $view : '',
            'search' => $search,
        ], static fn (string $value) => $value !== ''));
    }

    private static function cleanSearch(string $search): string
    {
        return \mb_substr(StringUtil::trim($search), 0, self::SEARCH_LENGTH);
    }
}
