<?php

namespace wcf\system\cronjob;

use wcf\data\cronjob\Cronjob;
use wcf\system\lootandorder\ProfileRefresh;

/**
 * Stündliche 30-Tage-Aktualisierung der Charakterdaten (ProfileRefresh): höchstens ProfileRefresh::BATCH_SIZE
 * Profilabrufe je Lauf, danach Löschen der Daten ohne erfolgreiche Aktualisierung seit 30 Tagen. Fehler der API landen
 * im Status (ACP-Übersicht), nicht im Fehlerprotokoll.
 *
 * @license MIT
 */
final class LootAndOrderProfileRefreshCronjob extends AbstractCronjob
{
    #[\Override]
    public function execute(Cronjob $cronjob)
    {
        parent::execute($cronjob);

        ProfileRefresh::run();
    }
}
