<?php

namespace wcf\system\event\listener;

use wcf\acp\form\UserMergeForm;
use wcf\system\lootandorder\raid\RaidStore;

/**
 * Konten zusammenführen im ACP (Q1, ab 0.4.0): Raid-Anmeldungen und Raidleitung gehen auf das Zielkonto über. `save`
 * läuft, bevor der Core die alten Konten löscht. Die Teilnahmen im Kalender überträgt der Kalender selbst.
 *
 * @license MIT
 */
final class LootAndOrderRaidUserMergeListener implements IParameterizedEventListener
{
    #[\Override]
    public function execute($eventObj, $className, $eventName, array &$parameters)
    {
        \assert($eventObj instanceof UserMergeForm);

        RaidStore::mergeUsers(\array_map('intval', $eventObj->mergedUserIDs), (int)$eventObj->destinationUserID);
    }
}
