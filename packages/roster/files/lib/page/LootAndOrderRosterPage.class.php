<?php

namespace wcf\page;

use wcf\system\gridView\user\LootAndOrderRosterGridView;
use wcf\system\lootandorder\GuildRosterSync;
use wcf\system\WCF;

/**
 * Gilden-Roster (Grid View): alle Mitglieder der eingestellten Gilde laut letztem Gildenabgleich.
 *
 * @license MIT
 * @extends AbstractGridViewPage<LootAndOrderRosterGridView>
 */
class LootAndOrderRosterPage extends AbstractGridViewPage
{
    /**
     * @inheritDoc
     */
    public $neededPermissions = [LootAndOrderRosterGridView::PERMISSION];

    #[\Override]
    protected function createGridView(): LootAndOrderRosterGridView
    {
        return new LootAndOrderRosterGridView();
    }

    #[\Override]
    public function assignVariables()
    {
        parent::assignVariables();

        // letzter erfolgreicher Abgleich = Stand der angezeigten Daten (0: noch nie)
        WCF::getTPL()->assign([
            'lastSuccess' => (int)(GuildRosterSync::getStatus()['lastSuccess'] ?? 0),
        ]);
    }
}
