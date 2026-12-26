<?php

namespace wcf\system\event\listener;

use wcf\acp\action\UserExportGdprAction;
use wcf\system\lootandorder\application\ApplicationExport;

/**
 * Export persönlicher Daten im ACP (Q1, ab 0.5.0): ergänzt die Bewerbungen.
 *
 * @license MIT
 */
final class LootAndOrderApplicationUserExportListener implements IParameterizedEventListener
{
    #[\Override]
    public function execute($eventObj, $className, $eventName, array &$parameters)
    {
        \assert($eventObj instanceof UserExportGdprAction);

        $eventObj->data['de.pf90.lootandorder.applications'] = ApplicationExport::export((int)$eventObj->user->userID);
    }
}
