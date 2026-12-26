<?php

namespace wcf\system\event\listener;

use wcf\acp\action\UserExportGdprAction;
use wcf\system\lootandorder\CharacterExport;

/**
 * Export persönlicher Daten im ACP (Q1, ab 0.23.0): ergänzt Charaktere und Battle.net-Verknüpfung.
 *
 * @license MIT
 */
final class LootAndOrderUserExportListener implements IParameterizedEventListener
{
    #[\Override]
    public function execute($eventObj, $className, $eventName, array &$parameters)
    {
        \assert($eventObj instanceof UserExportGdprAction);

        $eventObj->data['de.pf90.lootandorder.roster'] = CharacterExport::export((int)$eventObj->user->userID);
    }
}
