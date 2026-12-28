<?php

namespace wcf\system\box;

use wcf\page\LootAndOrderGuildHallWorkbenchPage;
use wcf\system\lootandorder\MarketRefresh;
use wcf\system\lootandorder\MarketView;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;

/**
 * Box „Marktpreise“ (ab Roster 0.30.0, docs/roster-0.30.0-plan.md): günstigstes Angebot für die im ACP gewählten Waren, sichtbar mit dem
 * Recht der Gildenhalle. Ohne Preise erscheint sie nicht.
 *
 * @license MIT
 */
class LootAndOrderMarketPriceBoxController extends AbstractBoxController
{
    /**
     * @inheritDoc
     */
    protected static $supportedPositions = ['sidebarLeft', 'sidebarRight', 'contentTop', 'contentBottom'];

    #[\Override]
    public function getLink(): string
    {
        return LinkHandler::getInstance()->getControllerLink(LootAndOrderGuildHallWorkbenchPage::class);
    }

    #[\Override]
    public function hasLink()
    {
        return true;
    }

    #[\Override]
    protected function loadContent()
    {
        if (!WCF::getSession()->getPermission(LootAndOrderGuildHallWorkbenchPage::PERMISSION)) {
            return;
        }
        $state = MarketRefresh::getDataState(\TIME_NOW);
        $items = $state !== null ? MarketView::getBoxItems() : [];
        if ($items === []) {
            return;
        }

        $this->content = WCF::getTPL()->render('wcf', 'boxLootAndOrderMarketPrices', [
            'marketItems' => \array_map(static fn ($item) => [
                'item' => $item,
                'price' => $item->price !== null ? MarketView::coins($item->price) : '–',
            ], $items),
            'marketState' => $state,
            'workbenchLink' => $this->getLink(),
        ]);
    }
}
