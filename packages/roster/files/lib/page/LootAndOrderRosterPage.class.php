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

        // letzter erfolgreicher Abgleich (0: noch nie) und Stand der Daten bei Blizzard (0: unbekannt), ab 0.29.2
        $status = GuildRosterSync::getStatus();
        WCF::getTPL()->assign([
            'lastSuccess' => (int)($status['lastSuccess'] ?? 0),
            'dataTime' => (int)($status['dataTime'] ?? 0),
        ]);
    }
}
