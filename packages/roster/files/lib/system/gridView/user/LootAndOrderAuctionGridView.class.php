<?php

namespace wcf\system\gridView\user;

use wcf\data\DatabaseObject;
use wcf\data\lootandorder\market\AuctionItemList;
use wcf\data\lootandorder\market\MarketItem;
use wcf\page\AbstractLootAndOrderGuildHallPage;
use wcf\system\gridView\AbstractGridView;
use wcf\system\gridView\GridViewColumn;
use wcf\system\gridView\renderer\DefaultColumnRenderer;
use wcf\system\gridView\renderer\LootAndOrderCardColumnRenderer;
use wcf\system\gridView\renderer\NumberColumnRenderer;
use wcf\system\gridView\TLootAndOrderCardColumns;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\MarketView;
use wcf\system\WCF;

/**
 * Ansicht „Auktionshaus“ der Werkbank (ab Roster 0.31.0, docs/roster-0.31.0-plan.md): alle gerade angebotenen Gegenstände, auch solche, die
 * niemand in der Gilde herstellen kann. Rechte wie LootAndOrderWorkbenchGridView; den Suchbegriff setzt das Suchfeld der Seite, nicht der
 * Filter des Core.
 *
 * @license MIT
 * @extends AbstractGridView<MarketItem, AuctionItemList>
 */
final class LootAndOrderAuctionGridView extends AbstractGridView
{
    use TLootAndOrderCardColumns;

    private const ROWS_PER_PAGE = 50;

    public function __construct(private readonly string $search = '')
    {
        $this->addColumns([
            GridViewColumn::for('name')
                ->label('wcf.lootandorder.recipe.item')
                ->titleColumn()
                ->sortable()
                ->renderer(new class extends DefaultColumnRenderer {
                    #[\Override]
                    public function render(mixed $value, DatabaseObject $row): string
                    {
                        \assert($row instanceof MarketItem);

                        return WCF::getTPL()->render('wcf', '__lootAndOrderMarketItem', ['marketItem' => $row]);
                    }
                }),
            GridViewColumn::for('price')
                ->label('wcf.lootandorder.workbench.price')
                ->sortable(sortByDatabaseColumn: 'COALESCE(lootandorder_market_item.price, lootandorder_market_item.variantPrice)')
                ->renderer(new class extends DefaultColumnRenderer {
                    #[\Override]
                    public function render(mixed $value, DatabaseObject $row): string
                    {
                        \assert($row instanceof MarketItem);

                        return MarketView::auctionPrice($row);
                    }
                }),
            GridViewColumn::for('quantity')
                ->label('wcf.lootandorder.workbench.quantity')
                ->sortable(sortByDatabaseColumn: 'IF(lootandorder_market_item.price IS NULL, lootandorder_market_item.variantQuantity, lootandorder_market_item.quantity)')
                ->renderer(new class extends NumberColumnRenderer {
                    #[\Override]
                    public function render(mixed $value, DatabaseObject $row): string
                    {
                        \assert($row instanceof MarketItem);

                        return parent::render($row->price !== null ? $row->quantity : $row->variantQuantity, $row);
                    }
                }),
            GridViewColumn::for('guild')
                ->label('wcf.lootandorder.workbench.guild')
                ->renderer(new class extends DefaultColumnRenderer {
                    #[\Override]
                    public function render(mixed $value, DatabaseObject $row): string
                    {
                        \assert($row instanceof MarketItem);

                        return MarketView::guildUse($row);
                    }
                }),
        ]);
        $this->setCardColumns([
            'price' => LootAndOrderCardColumnRenderer::FIELD,
            'quantity' => LootAndOrderCardColumnRenderer::FIELD,
            'guild' => LootAndOrderCardColumnRenderer::FIELD,
        ]);
        $this->setRowsPerPage(self::ROWS_PER_PAGE);
        $this->setDefaultSortField('quantity');
        $this->setDefaultSortOrder('DESC');
    }

    #[\Override]
    public function isAccessible(): bool
    {
        return (bool)WCF::getSession()->getPermission(AbstractLootAndOrderGuildHallPage::PERMISSION);
    }

    #[\Override]
    public function getParameters(): array
    {
        return ['search' => $this->search];
    }

    #[\Override]
    protected function createObjectList(): AuctionItemList
    {
        return new AuctionItemList(BlizzardApiClient::getRegion(), $this->search);
    }
}
