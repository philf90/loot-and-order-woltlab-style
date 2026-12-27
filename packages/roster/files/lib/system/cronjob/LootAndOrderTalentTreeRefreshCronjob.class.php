<?php

namespace wcf\system\cronjob;

use wcf\data\cronjob\Cronjob;
use wcf\system\lootandorder\TalentTreeRefresh;

/**
 * Lädt Talentbäume und Talentsymbole nach, alle 15 Minuten (ab 0.27.0, TalentTreeRefresh). Fehler der API landen im
 * Status (ACP-Übersicht), nicht im Fehlerprotokoll.
 *
 * @license MIT
 */
final class LootAndOrderTalentTreeRefreshCronjob extends AbstractCronjob
{
    #[\Override]
    public function execute(Cronjob $cronjob)
    {
        parent::execute($cronjob);

        TalentTreeRefresh::run();
    }
}
