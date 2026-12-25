<?php

namespace wcf\page;

use wcf\action\LootAndOrderApplicationAuthAction;
use wcf\data\lootandorder\application\Application;
use wcf\system\gridView\user\LootAndOrderApplicationGridView;
use wcf\system\lootandorder\application\ApplicationMaintenance;
use wcf\system\lootandorder\application\ApplicationService;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;

/**
 * Liste der Bewerbungen (Grid View). Zeigt außerdem die Redirect-URL für den Blizzard-API-Client und das Ergebnis des
 * letzten Cronjob-Laufs.
 *
 * @license MIT
 * @extends AbstractGridViewPage<LootAndOrderApplicationGridView>
 */
class LootAndOrderApplicationListPage extends AbstractGridViewPage
{
    /**
     * @inheritDoc
     */
    public $neededPermissions = [Application::PERMISSION_VIEW];

    #[\Override]
    protected function createGridView(): LootAndOrderApplicationGridView
    {
        return new LootAndOrderApplicationGridView();
    }

    #[\Override]
    public function assignVariables()
    {
        parent::assignVariables();

        WCF::getTPL()->assign([
            'callbackUrl' => LinkHandler::getInstance()->getControllerLink(LootAndOrderApplicationAuthAction::class),
            // Löschungen durch die Gilde (K11, ab 0.4.0)
            'deletions' => ApplicationService::getDeletions(),
            'maintenance' => ApplicationMaintenance::getStatus(),
        ]);
    }
}
