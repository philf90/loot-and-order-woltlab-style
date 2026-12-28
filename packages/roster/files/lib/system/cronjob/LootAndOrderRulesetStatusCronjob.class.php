<?php

namespace wcf\system\cronjob;

use wcf\data\cronjob\Cronjob;
use wcf\system\lootandorder\RulesetStatus;

/**
 * Holt den Status des Regelwerks, alle 15 Minuten (ab 0.30.0, RulesetStatus). Fehler der API landen im
 * Status (ACP-Übersicht), nicht im Fehlerprotokoll.
 *
 * @license MIT
 */
final class LootAndOrderRulesetStatusCronjob extends AbstractCronjob
{
    #[\Override]
    public function execute(Cronjob $cronjob)
    {
        parent::execute($cronjob);

        RulesetStatus::run();
    }
}
