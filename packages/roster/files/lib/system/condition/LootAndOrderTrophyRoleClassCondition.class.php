<?php

namespace wcf\system\condition;

use wcf\system\lootandorder\GameData;
use wcf\system\lootandorder\TrophyConditionSql;

/**
 * Trophäen-Bedingung „Rolle und Klasse“ (ab 0.13.0): Jede gewählte Rolle kommt bei den eigenen Gildencharakteren vor
 * (Rolle je Charakter aus „Meine Charaktere“, ab 0.9.0), und/oder der Hauptcharakter in der Gilde hat die gewählte
 * Klasse.
 *
 * @license MIT
 */
final class LootAndOrderTrophyRoleClassCondition extends AbstractLootAndOrderTrophyCondition
{
    protected string $key = 'roleClass';

    protected function fields(): array
    {
        $roles = [];
        foreach (GameData::ROLES as $role) {
            $roles[$role] = 'wcf.lootandorder.role.' . $role;
        }
        $classes = [];
        foreach (\array_keys(GameData::SPECIALIZATIONS) as $classID) {
            $classes[$classID] = 'wcf.lootandorder.class.' . $classID;
        }

        return [
            'roles' => [
                'type' => 'multi',
                'label' => 'wcf.lootandorder.trophyCondition.roles',
                'description' => 'wcf.lootandorder.trophyCondition.roles.description',
                'options' => $roles,
            ],
            'classID' => [
                'type' => 'select',
                'label' => 'wcf.lootandorder.trophyCondition.mainClass',
                'description' => 'wcf.lootandorder.trophyCondition.mainClass.description',
                'options' => $classes,
            ],
        ];
    }

    protected function activeFields(): array
    {
        return ['roles', 'classID'];
    }

    protected function subqueries(array $data): array
    {
        return TrophyConditionSql::roleClass(
            \array_map('strval', (array)($data['roles'] ?? [])),
            (int)($data['classID'] ?? 0)
        );
    }
}
