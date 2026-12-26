<?php

namespace wcf\system\event\listener;

use wcf\acp\form\UserMergeForm;
use wcf\system\lootandorder\CharacterStore;
use wcf\system\lootandorder\GuildMemberGroupSync;
use wcf\system\WCF;

/**
 * Konten zusammenführen im ACP (Q1, ab 0.23.0): Charaktere und Battle.net-Verknüpfung gehen auf das Zielkonto über.
 *
 * `save` läuft, bevor der Core etwas ändert oder die alten Konten löscht: Scheitert die Übernahme, bricht das
 * Zusammenführen ab und nichts geht verloren. `saved` läuft nach dem Löschen und gleicht die Gildengruppe ab.
 *
 * @license MIT
 */
final class LootAndOrderUserMergeListener implements IParameterizedEventListener
{
    #[\Override]
    public function execute($eventObj, $className, $eventName, array &$parameters)
    {
        \assert($eventObj instanceof UserMergeForm);

        if ($eventName === 'saved') {
            GuildMemberGroupSync::runSafely();

            return;
        }

        CharacterStore::mergeUsers(
            \array_map('intval', $eventObj->mergedUserIDs),
            (int)$eventObj->destinationUserID,
            (int)WCF::getUser()->userID
        );
    }
}
