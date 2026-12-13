<?php

namespace wcf\system\condition;

use wcf\system\lootandorder\TrophyConditionSql;

/**
 * Trophäen-Bedingung „Rezepte“ (ab 0.13.0): Mindestanzahl verschiedener Rezepte über die eigenen Gildencharaktere
 * und/oder ein Rezept, das kein anderer Gildencharakter kennt. Es zählen die Rezepte des Verzeichnisses „Rezepte“.
 *
 * @license MIT
 */
final class LootAndOrderTrophyRecipeCondition extends AbstractLootAndOrderTrophyCondition
{
    protected string $key = 'recipes';

    protected function fields(): array
    {
        return [
            'minRecipes' => [
                'type' => 'int',
                'label' => 'wcf.lootandorder.trophyCondition.minRecipes',
                'min' => 1,
                'max' => 100000,
            ],
            'uniqueRecipe' => [
                'type' => 'bool',
                'label' => 'wcf.lootandorder.trophyCondition.uniqueRecipe',
                'description' => 'wcf.lootandorder.trophyCondition.uniqueRecipe.description',
            ],
        ];
    }

    protected function activeFields(): array
    {
        return ['minRecipes', 'uniqueRecipe'];
    }

    protected function subqueries(array $data): array
    {
        return TrophyConditionSql::recipes((int)($data['minRecipes'] ?? 0), !empty($data['uniqueRecipe']));
    }
}
