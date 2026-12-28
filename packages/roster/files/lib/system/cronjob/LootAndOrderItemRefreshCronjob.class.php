<?php

namespace wcf\system\cronjob;

use wcf\data\cronjob\Cronjob;
use wcf\system\lootandorder\ItemRefresh;

/**
 * Verzeichnis der Gegenstände und Werte der in Beiträgen verlinkten, alle 15 Minuten (ab 0.32.0, ItemRefresh). Fehler der API landen im
 * Status (ACP-Übersicht), nicht im Fehlerprotokoll.
 *
 * @license MIT
 */
final class LootAndOrderItemRefreshCronjob extends AbstractCronjob
{
    #[\Override]
    public function execute(Cronjob $cronjob)
    {
        parent::execute($cronjob);

        ItemRefresh::run();
    }
}
