<?php

namespace wcf\system\cronjob;

use wcf\data\cronjob\Cronjob;
use wcf\system\lootandorder\ArmoryRefresh;

/**
 * Hintergrundabruf der Armory-Daten alle 15 Minuten (ArmoryRefresh): höchstens ArmoryRefresh::BATCH_SIZE Charaktere
 * bzw. ArmoryRefresh::TIME_BUDGET Sekunden je Lauf. Fehler der API landen im Status (ACP-Übersicht), nicht im
 * Fehlerprotokoll.
 *
 * @license MIT
 */
final class LootAndOrderArmoryRefreshCronjob extends AbstractCronjob
{
    #[\Override]
    public function execute(Cronjob $cronjob)
    {
        parent::execute($cronjob);

        ArmoryRefresh::run();
    }
}
