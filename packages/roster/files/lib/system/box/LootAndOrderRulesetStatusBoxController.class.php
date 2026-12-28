<?php

namespace wcf\system\box;

use wcf\system\lootandorder\RulesetStatus;
use wcf\system\WCF;

/**
 * Box „Spielstatus“ (ab Roster 0.30.0, docs/roster-0.30.0-plan.md): Status des Regelwerks der Gilde laut Blizzard, sichtbar für alle.
 * Vor dem ersten Abruf erscheint sie nicht.
 *
 * @license MIT
 */
class LootAndOrderRulesetStatusBoxController extends AbstractBoxController
{
    /**
     * @inheritDoc
     */
    protected static $supportedPositions = ['sidebarLeft', 'sidebarRight', 'contentTop', 'contentBottom'];

    #[\Override]
    protected function loadContent()
    {
        $status = RulesetStatus::getCurrent(\TIME_NOW);
        if ($status['time'] === 0) {
            return;
        }

        $this->content = WCF::getTPL()->render('wcf', 'boxLootAndOrderRulesetStatus', ['rulesetStatus' => $status]);
    }
}
