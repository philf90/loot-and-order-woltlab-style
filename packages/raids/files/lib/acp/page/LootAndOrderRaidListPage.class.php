<?php

namespace wcf\acp\page;

use wcf\data\lootandorder\raid\RaidAction;
use wcf\page\AbstractGridViewPage;
use wcf\system\gridView\admin\LootAndOrderRaidGridView;
use wcf\system\lootandorder\raid\CalendarBridge;
use wcf\system\WCF;

/**
 * ACP-Liste der Raid-Vorlagen (E3). Zeigt einen Hinweis, wenn die Selbstprüfung des Kalenders fehlschlägt.
 *
 * @extends AbstractGridViewPage<LootAndOrderRaidGridView>
 * @license MIT
 */
final class LootAndOrderRaidListPage extends AbstractGridViewPage
{
    public $activeMenuItem = 'wcf.acp.menu.link.lootandorder.raid.list';

    public $neededPermissions = [RaidAction::PERMISSION];

    #[\Override]
    protected function createGridView(): LootAndOrderRaidGridView
    {
        return new LootAndOrderRaidGridView();
    }

    #[\Override]
    public function assignVariables()
    {
        parent::assignVariables();

        WCF::getTPL()->assign([
            'calendarAvailable' => CalendarBridge::isAvailable(),
        ]);
    }
}
