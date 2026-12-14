<?php

namespace wcf\system\gridView\admin;

use wcf\acp\form\LootAndOrderRaidEditForm;
use wcf\data\DatabaseObject;
use wcf\data\lootandorder\raid\Raid;
use wcf\data\lootandorder\raid\RaidAction;
use wcf\data\lootandorder\raid\RaidList;
use wcf\system\gridView\AbstractGridView;
use wcf\system\gridView\GridViewColumn;
use wcf\system\gridView\GridViewRowLink;
use wcf\system\gridView\renderer\DefaultColumnRenderer;
use wcf\system\gridView\renderer\NumberColumnRenderer;
use wcf\system\gridView\renderer\ObjectIdColumnRenderer;
use wcf\system\interaction\admin\LootAndOrderRaidInteractions;
use wcf\system\interaction\Divider;
use wcf\system\interaction\EditInteraction;
use wcf\system\lootandorder\raid\CalendarBridge;
use wcf\system\WCF;
use wcf\util\StringUtil;

/**
 * ACP-Liste der Raid-Vorlagen (E3): Name, Spielerzahl, Soll T/H/S, Kalender-Kategorien.
 *
 * @license MIT
 */
final class LootAndOrderRaidGridView extends AbstractGridView
{
    public function __construct()
    {
        $categories = CalendarBridge::getCategories();

        $this->addColumns([
            GridViewColumn::for('raidID')
                ->label('wcf.global.objectID')
                ->renderer(new ObjectIdColumnRenderer())
                ->sortable(),
            GridViewColumn::for('title')
                ->label('wcf.acp.lootandorder.raid.title')
                ->titleColumn()
                ->renderer(new class extends DefaultColumnRenderer {
                    #[\Override]
                    public function render(mixed $value, DatabaseObject $row): string
                    {
                        \assert($row instanceof Raid);

                        return StringUtil::encodeHTML($row->getTitle());
                    }
                }),
            GridViewColumn::for('raidSize')
                ->label('wcf.acp.lootandorder.raid.raidSize')
                ->renderer(new NumberColumnRenderer())
                ->sortable(),
            GridViewColumn::for('slots')
                ->label('wcf.acp.lootandorder.raid.slots')
                ->renderer(new class extends DefaultColumnRenderer {
                    #[\Override]
                    public function render(mixed $value, DatabaseObject $row): string
                    {
                        \assert($row instanceof Raid);

                        return \sprintf('%d / %d / %d', $row->tanks, $row->healers, $row->damage);
                    }
                }),
            GridViewColumn::for('minLevel')
                ->label('wcf.acp.lootandorder.raid.minLevel')
                ->renderer(new NumberColumnRenderer())
                ->sortable(),
            GridViewColumn::for('categories')
                ->label('wcf.acp.lootandorder.raid.categoryIDs')
                ->renderer(new class ($categories) extends DefaultColumnRenderer {
                    /**
                     * @param array<int, string> $categories
                     */
                    public function __construct(private readonly array $categories)
                    {
                    }

                    #[\Override]
                    public function render(mixed $value, DatabaseObject $row): string
                    {
                        \assert($row instanceof Raid);
                        $titles = [];
                        foreach ($row->getCategoryIDs() as $categoryID) {
                            $titles[] = $this->categories[$categoryID] ?? ('#' . $categoryID);
                        }

                        return $titles === [] ? '–' : StringUtil::encodeHTML(\implode(', ', $titles));
                    }
                }),
            GridViewColumn::for('showOrder')
                ->label('wcf.global.showOrder')
                ->renderer(new NumberColumnRenderer())
                ->sortable(),
        ]);

        $provider = new LootAndOrderRaidInteractions();
        $provider->addInteractions([
            new Divider(),
            new EditInteraction(LootAndOrderRaidEditForm::class),
        ]);
        $this->setInteractionProvider($provider);

        $this->setDefaultSortField('showOrder');
        $this->addRowLink(new GridViewRowLink(LootAndOrderRaidEditForm::class));
    }

    #[\Override]
    public function isAccessible(): bool
    {
        return (bool)WCF::getSession()->getPermission(RaidAction::PERMISSION);
    }

    #[\Override]
    protected function createObjectList(): RaidList
    {
        return new RaidList();
    }
}
