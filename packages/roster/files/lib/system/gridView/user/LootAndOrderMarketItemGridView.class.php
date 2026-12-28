<?php

namespace wcf\system\gridView\user;

use wcf\data\DatabaseObject;
use wcf\data\lootandorder\market\MarketItem;
use wcf\data\lootandorder\market\MarketItemList;
use wcf\page\AbstractLootAndOrderGuildHallPage;
use wcf\system\gridView\AbstractGridView;
use wcf\system\gridView\GridViewColumn;
use wcf\system\gridView\TLootAndOrderCardColumns;
use wcf\system\gridView\renderer\DefaultColumnRenderer;
use wcf\system\gridView\renderer\LootAndOrderCardColumnRenderer;
use wcf\system\gridView\renderer\LootAndOrderCoinColumnRenderer;
use wcf\system\gridView\renderer\NumberColumnRenderer;
use wcf\system\view\filter\TextFilter;
use wcf\system\WCF;

/**
 * Ansicht „Material“ der Werkbank (ab Roster 0.30.0): was die Rezepte der Gilde brauchen und was es im Auktionshaus kostet.
 *
 * @license MIT
 * @extends AbstractGridView<MarketItem, MarketItemList>
 */
final class LootAndOrderMarketItemGridView extends AbstractGridView
{
    use TLootAndOrderCardColumns;

    private const ROWS_PER_PAGE = 50;

    public function __construct()
    {
        $this->addColumns([
            GridViewColumn::for('name')
                ->label('wcf.lootandorder.workbench.material')
                ->titleColumn()
                ->sortable()
                ->filter(new TextFilter('name', 'wcf.lootandorder.workbench.material'))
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
                ->sortable()
                ->renderer(new LootAndOrderCoinColumnRenderer()),
            GridViewColumn::for('quantity')
                ->label('wcf.lootandorder.workbench.quantity')
                ->sortable()
                ->renderer(new NumberColumnRenderer()),
            GridViewColumn::for('recipeCount')
                ->label('wcf.lootandorder.workbench.recipeCount')
                ->sortable()
                ->renderer(new class extends DefaultColumnRenderer {
                    #[\Override]
                    public function render(mixed $value, DatabaseObject $row): string
                    {
                        return WCF::getLanguage()->getDynamicVariable('wcf.lootandorder.workbench.recipeCount.value', ['count' => (int)$value]);
                    }
                }),
        ]);
        $this->setCardColumns([
            'price' => LootAndOrderCardColumnRenderer::FIELD,
            'quantity' => LootAndOrderCardColumnRenderer::FIELD,
            'recipeCount' => LootAndOrderCardColumnRenderer::FIELD,
        ]);
        $this->setRowsPerPage(self::ROWS_PER_PAGE);
        $this->setDefaultSortField('recipeCount');
        $this->setDefaultSortOrder('DESC');
    }

    #[\Override]
    public function isAccessible(): bool
    {
        return (bool)WCF::getSession()->getPermission(AbstractLootAndOrderGuildHallPage::PERMISSION);
    }

    #[\Override]
    protected function createObjectList(): MarketItemList
    {
        $list = new MarketItemList();
        // Waren, die nur in der Box stehen, sind kein Material
        $list->getConditionBuilder()->add('recipeCount > ?', [0]);

        return $list;
    }
}
