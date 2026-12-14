<?php

namespace wcf\system\cronjob;

use wcf\data\cronjob\Cronjob;
use wcf\system\lootandorder\raid\RaidCleanup;

/**
 * Täglich: Anmeldungen und Raidleiter zu nicht mehr vorhandenen Termin-Daten löschen (E26, RaidCleanup).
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
