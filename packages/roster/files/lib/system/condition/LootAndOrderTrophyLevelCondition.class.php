<?php

namespace wcf\system\condition;

use wcf\system\lootandorder\GameData;
use wcf\system\lootandorder\TrophyConditionSql;

/**
 * Trophäen-Bedingung „Stufe der Gildencharaktere“ (ab 0.13.0): Mindeststufe oder Höchststufe laut ACP-Option
 * `lootandorder_max_level` (beim Cronjob-Lauf gelesen, folgt also einer späteren Änderung der Option), Mindestanzahl
 * solcher Charaktere und Mindestanzahl verschiedener Klassen darunter.
 *
 * @license MIT
 */
final class LootAndOrderTrophyLevelCondition extends AbstractLootAndOrderTrophyCondition
{
    protected string $key = 'level';

    protected function fields(): array
    {
        return [
            'minLevel' => [
                'type' => 'int',
                'label' => 'wcf.lootandorder.trophyCondition.minLevel',
                'min' => 1,
                'max' => 255,
            ],
            'maxLevel' => [
                'type' => 'bool',
                'label' => 'wcf.lootandorder.trophyCondition.maxLevel',
                'description' => 'wcf.lootandorder.trophyCondition.maxLevel.description',
            ],
            'minCount' => [
                'type' => 'int',
                'label' => 'wcf.lootandorder.trophyCondition.minCount',
                'min' => 1,
                'max' => 100,
                'default' => 1,
            ],
            'minClasses' => [
                'type' => 'int',
                'label' => 'wcf.lootandorder.trophyCondition.minClasses',
                'description' => 'wcf.lootandorder.trophyCondition.minClasses.description',
                'min' => 1,
                'max' => 20,
            ],
        ];
    }

    protected function activeFields(): array
    {
        return ['minLevel', 'maxLevel'];
    }

    protected function validateCombination(): void
    {
        if (($this->values['minLevel'] ?? null) !== null && !empty($this->values['maxLevel'])) {
            $this->fail('minLevel', 'levelOrMaxLevel');
        }
    }

    protected function subqueries(array $data): array
    {
        if (!empty($data['maxLevel'])) {
            $level = \defined('LOOTANDORDER_MAX_LEVEL') ? (int)\LOOTANDORDER_MAX_LEVEL : GameData::DEFAULT_MAX_LEVEL;
            if ($level < 1) {
                $level = GameData::DEFAULT_MAX_LEVEL;
            }
        } elseif (isset($data['minLevel'])) {
            $level = (int)$data['minLevel'];
        } else {
            return [];
        }

        return TrophyConditionSql::level($level, (int)($data['minCount'] ?? 1), (int)($data['minClasses'] ?? 0));
    }
}
