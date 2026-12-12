<?php

namespace wcf\system\condition;

use wcf\system\lootandorder\TrophyConditionSql;

/**
 * Trophäen-Bedingung „Battle.net-Konto verknüpft“ (ab 0.13.0).
 *
 * @license MIT
 */
final class LootAndOrderTrophyBattleNetCondition extends AbstractLootAndOrderTrophyCondition
{
    protected string $key = 'battleNet';

    protected function fields(): array
    {
        return [
            'battleNet' => ['type' => 'bool', 'label' => 'wcf.lootandorder.trophyCondition.battleNet'],
        ];
    }

    protected function activeFields(): array
    {
        return ['battleNet'];
    }

    protected function subqueries(array $data): array
    {
        return empty($data['battleNet']) ? [] : TrophyConditionSql::battleNet();
    }
}
