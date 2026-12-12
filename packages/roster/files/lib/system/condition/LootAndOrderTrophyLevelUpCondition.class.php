<?php

namespace wcf\system\condition;

use wcf\system\lootandorder\TrophyConditionSql;

/**
 * Trophäen-Bedingung „Aufstieg eines Gildencharakters in den letzten N Tagen“ (ab 0.13.0). Aufstiege werden höchstens
 * 30 Tage gespeichert; mit „automatisch entziehen“ wandert die Trophäe weiter.
 *
 * @license MIT
 */
final class LootAndOrderTrophyLevelUpCondition extends AbstractLootAndOrderTrophyCondition
{
    protected string $key = 'levelUp';

    protected function fields(): array
    {
        return [
            'days' => [
                'type' => 'int',
                'label' => 'wcf.lootandorder.trophyCondition.levelUpDays',
                'description' => 'wcf.lootandorder.trophyCondition.levelUpDays.description',
                'min' => 1,
                'max' => TrophyConditionSql::MAX_LEVEL_DAYS,
            ],
        ];
    }

    protected function activeFields(): array
    {
        return ['days'];
    }

    protected function subqueries(array $data): array
    {
        return isset($data['days']) ? TrophyConditionSql::levelUp((int)$data['days'], \TIME_NOW) : [];
    }
}
