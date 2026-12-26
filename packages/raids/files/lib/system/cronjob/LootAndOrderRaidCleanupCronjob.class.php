<?php

namespace wcf\system\cronjob;

use wcf\data\cronjob\Cronjob;
use wcf\system\lootandorder\raid\RaidCleanup;

/**
 * Täglich: Anmeldungen und Raidleiter zu nicht mehr vorhandenen und vor mehr als 90 Tagen beendeten Terminen löschen (E26, F7,
 * RaidCleanup).
 *
 * @license MIT
 */
final class LootAndOrderRaidCleanupCronjob extends AbstractCronjob
{
    #[\Override]
    public function execute(Cronjob $cronjob)
    {
        parent::execute($cronjob);

        RaidCleanup::run();
    }
}
