<?php

namespace wcf\system\cronjob;

use wcf\data\cronjob\Cronjob;
use wcf\system\lootandorder\QuestRefresh;

/**
 * Lädt Titel, Gebiet und Typ der offenen Quests nach, alle 15 Minuten (ab 0.28.0, QuestRefresh). Fehler der API landen im
 * Status (ACP-Übersicht), nicht im Fehlerprotokoll.
 *
 * @license MIT
 */
final class LootAndOrderQuestRefreshCronjob extends AbstractCronjob
{
    #[\Override]
    public function execute(Cronjob $cronjob)
    {
        parent::execute($cronjob);

        QuestRefresh::run();
    }
}
