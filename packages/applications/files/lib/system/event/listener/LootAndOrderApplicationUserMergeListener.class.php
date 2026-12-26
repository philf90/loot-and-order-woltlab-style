<?php

namespace wcf\system\event\listener;

use wcf\acp\form\UserMergeForm;
use wcf\system\lootandorder\application\ApplicationService;

/**
 * Konten zusammenführen im ACP (Q1, ab 0.5.0): Bewerbungen, Nachrichten und Protokoll gehen auf das Zielkonto über.
 * `save` läuft, bevor der Core die alten Konten löscht; die internen Kommentare überträgt der Core selbst.
 *
 * @license MIT
 */
final class LootAndOrderApplicationUserMergeListener implements IParameterizedEventListener
{
    #[\Override]
    public function execute($eventObj, $className, $eventName, array &$parameters)
    {
        \assert($eventObj instanceof UserMergeForm);

        ApplicationService::mergeUsers(
            \array_map('intval', $eventObj->mergedUserIDs),
            (int)$eventObj->destinationUserID,
            $eventObj->users[$eventObj->destinationUserID]->username
        );
    }
}
