<?php

namespace wcf\system\condition;

use wcf\system\lootandorder\TrophyConditionSql;

/**
 * Trophäen-Bedingung „Mindestanzahl Charaktere im Gildenroster“ (ab 0.13.0).
 *
 * @license MIT
 */
final class LootAndOrderTrophyGuildCharactersCondition extends AbstractLootAndOrderTrophyCondition
{
    protected string $key = 'guildCharacters';

    protected function fields(): array
    {
        return [
            'minCharacters' => [
                'type' => 'int',
                'label' => 'wcf.lootandorder.trophyCondition.minCharacters',
                'description' => 'wcf.lootandorder.trophyCondition.minCharacters.description',
                'min' => 1,
                'max' => 100,
            ],
        ];
    }

    protected function activeFields(): array
    {
        return ['minCharacters'];
    }

    protected function subqueries(array $data): array
    {
        return isset($data['minCharacters']) ? TrophyConditionSql::guildCharacters((int)$data['minCharacters']) : [];
    }
}
