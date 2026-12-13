<?php

namespace wcf\system\condition;

use wcf\system\lootandorder\GameData;
use wcf\system\lootandorder\TrophyConditionSql;

/**
 * Trophäen-Bedingung „Berufsfertigkeit“ (ab 0.13.0): beliebiger Hauptberuf oder ein bestimmter Beruf mit
 * Mindestfertigkeit, bei einem Gildencharakter. Berufe liest der Armory-Abruf (ab Stufe 10); Zeilen ohne Abruf seit
 * 30 Tagen werden gelöscht, deshalb Erfolgs-Trophäen ohne „automatisch entziehen“ anlegen.
 *
 * @license MIT
 */
final class LootAndOrderTrophyProfessionCondition extends AbstractLootAndOrderTrophyCondition
{
    protected string $key = 'profession';

    public const ANY_PRIMARY = 'primary';

    protected function fields(): array
    {
        $professions = [self::ANY_PRIMARY => 'wcf.lootandorder.trophyCondition.profession.anyPrimary'];
        foreach (GameData::PROFESSIONS as $professionID) {
            $professions[$professionID] = 'wcf.lootandorder.profession.' . $professionID;
        }

        return [
            'profession' => [
                'type' => 'select',
                'label' => 'wcf.lootandorder.trophyCondition.profession',
                'options' => $professions,
            ],
            'minSkill' => [
                'type' => 'int',
                'label' => 'wcf.lootandorder.trophyCondition.minSkill',
                'min' => 1,
                'max' => 1000,
            ],
        ];
    }

    protected function activeFields(): array
    {
        return ['profession', 'minSkill'];
    }

    protected function validateCombination(): void
    {
        if (($this->values['profession'] ?? '') === '') {
            $this->fail('profession', 'required');
        }
        if (($this->values['minSkill'] ?? null) === null) {
            $this->fail('minSkill', 'required');
        }
    }

    protected function subqueries(array $data): array
    {
        if (!isset($data['profession'], $data['minSkill'])) {
            return [];
        }
        $professionID = $data['profession'] === self::ANY_PRIMARY ? 0 : (int)$data['profession'];

        return TrophyConditionSql::profession($professionID, (int)$data['minSkill']);
    }
}
