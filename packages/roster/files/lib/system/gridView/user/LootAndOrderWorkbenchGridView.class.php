<?php

namespace wcf\system\gridView\user;

use wcf\data\DatabaseObject;
use wcf\data\lootandorder\recipe\Recipe;
use wcf\data\lootandorder\recipe\WorkbenchRecipeList;
use wcf\page\AbstractLootAndOrderGuildHallPage;
use wcf\system\gridView\AbstractGridView;
use wcf\system\gridView\GridViewColumn;
use wcf\system\gridView\TLootAndOrderCardColumns;
use wcf\system\gridView\renderer\DefaultColumnRenderer;
use wcf\system\gridView\renderer\LootAndOrderCardColumnRenderer;
use wcf\system\gridView\renderer\LootAndOrderCoinColumnRenderer;
use wcf\system\gridView\renderer\NumberColumnRenderer;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\view\filter\SelectFilter;
use wcf\system\WCF;

/**
 * Werkbank der Gildenhalle (ab Roster 0.30.0, docs/roster-0.30.0-plan.md): je Rezept Materialkosten, günstigstes Angebot, Differenz,
 * angebotene Stücke und wer es herstellen kann. Suche und Filter wie im Rezept-Verzeichnis.
 *
 * Die Prüfung des Rechts steht in isAccessible(), weil der Core die Zeilen auch über eine eigene Schnittstelle nachlädt; `$onlyWorthwhile`
 * reicht getParameters() dorthin weiter.
 *
 * @license MIT
 * @extends AbstractGridView<Recipe, WorkbenchRecipeList>
 */
final class LootAndOrderWorkbenchGridView extends AbstractGridView
{
    use TLootAndOrderCardColumns;

    private const ROWS_PER_PAGE = 50;

    private readonly bool $onlyWorthwhile;

    /**
     * @param int|string $onlyWorthwhile 1 = Ansicht „Lohnt sich“, 0 = „Alle Rezepte“; als Zeichenkette, wenn der Core Zeilen nachlädt
     */
    public function __construct(int|string $onlyWorthwhile = 1)
    {
        $this->onlyWorthwhile = (bool)$onlyWorthwhile;

        $this->addColumns([
            GridViewColumn::for('craftedItemName')
                ->label('wcf.lootandorder.recipe.item')
                ->titleColumn()
                // Verzauberungen stellen keinen Gegenstand her und stehen unter ihrem Rezeptnamen
                ->sortable(sortByDatabaseColumn: "COALESCE(NULLIF(lootandorder_recipe.craftedItemName, ''), lootandorder_recipe.name)")
                ->filter(LootAndOrderRecipeGridView::getSearchFilter())
                ->renderer(new class extends DefaultColumnRenderer {
                    #[\Override]
                    public function render(mixed $value, DatabaseObject $row): string
                    {
                        \assert($row instanceof Recipe);

                        return WCF::getTPL()->render('wcf', '__lootAndOrderRecipeItem', ['recipe' => $row, 'recipeNameFallback' => true]);
                    }
                }),
            GridViewColumn::for('materialCost')
                ->label('wcf.lootandorder.workbench.material')
                ->sortable(sortByDatabaseColumn: 'value.materialCost')
                ->renderer(new LootAndOrderCoinColumnRenderer()),
            GridViewColumn::for('marketPrice')
                ->label('wcf.lootandorder.workbench.marketPrice')
                ->sortable(sortByDatabaseColumn: 'value.marketPrice')
                ->renderer(new LootAndOrderCoinColumnRenderer()),
            GridViewColumn::for('difference')
                ->label('wcf.lootandorder.workbench.difference')
                ->sortable(sortByDatabaseColumn: 'value.difference')
                ->renderer(new LootAndOrderCoinColumnRenderer(true)),
            GridViewColumn::for('offers')
                ->label('wcf.lootandorder.workbench.offers')
                ->sortable(sortByDatabaseColumn: 'COALESCE(value.offers, 0)')
                ->renderer(new NumberColumnRenderer()),
            GridViewColumn::for('knownBy')
                ->label('wcf.lootandorder.workbench.knownBy')
                ->renderer(new class extends DefaultColumnRenderer {
                    #[\Override]
                    public function render(mixed $value, DatabaseObject $row): string
                    {
                        \assert($row instanceof Recipe);

                        return LootAndOrderRecipeGridView::renderKnownBy($row, true);
                    }
                }),
        ]);
        $this->addAvailableFilter(new SelectFilter(
            LootAndOrderRecipeGridView::getProfessionOptions($this->createObjectList()),
            'professionID',
            'wcf.lootandorder.profession',
            '',
            false
        ));

        $this->setCardColumns([
            'materialCost' => LootAndOrderCardColumnRenderer::FIELD,
            'marketPrice' => LootAndOrderCardColumnRenderer::FIELD,
            'difference' => LootAndOrderCardColumnRenderer::FIELD,
            'offers' => LootAndOrderCardColumnRenderer::FIELD,
            'knownBy' => LootAndOrderCardColumnRenderer::FIELD,
        ]);
        $this->setRowsPerPage(self::ROWS_PER_PAGE);
        // ohne Differenz (kein Angebot oder Material) steht ein Rezept am Ende
        $this->setDefaultSortField('difference');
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
        return ['onlyWorthwhile' => $this->onlyWorthwhile ? '1' : '0'];
    }

    #[\Override]
    protected function createObjectList(): WorkbenchRecipeList
    {
        return new WorkbenchRecipeList(BlizzardApiClient::getRegion(), $this->onlyWorthwhile);
    }
}
