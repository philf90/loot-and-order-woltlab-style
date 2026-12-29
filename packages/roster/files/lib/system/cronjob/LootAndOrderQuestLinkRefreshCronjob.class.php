<?php

namespace wcf\system\cronjob;

use wcf\data\cronjob\Cronjob;
use wcf\system\lootandorder\QuestLinkRefresh;

/**
 * Verzeichnis der Quests und Angaben der verlinkten und offenen, alle 15 Minuten (ab 0.33.0, QuestLinkRefresh). Fehler der API landen im
 * Status (ACP-Übersicht), nicht im Fehlerprotokoll.
 *
 * @license MIT
 */
final class LootAndOrderQuestLinkRefreshCronjob extends AbstractCronjob
{
    #[\Override]
    public function execute(Cronjob $cronjob)
    {
        parent::execute($cronjob);

        QuestLinkRefresh::run();
    }
}
