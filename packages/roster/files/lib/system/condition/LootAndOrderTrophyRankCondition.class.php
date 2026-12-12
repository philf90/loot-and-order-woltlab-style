<?php

namespace wcf\system\condition;

use wcf\system\lootandorder\GuildRankNames;
use wcf\system\lootandorder\TrophyConditionSql;

/**
 * Trophäen-Bedingung „Gildenrang“ (ab 0.13.0): ein Gildencharakter in einem Rang mit dem Abzeichen „GL“ bzw. „Offi“
 * laut ACP-Option „Rangnamen“ (ab 0.12.0). Die Ränge werden beim Cronjob-Lauf aus der Option gelesen; ohne Rang mit
 * dem Abzeichen erfüllt niemand die Bedingung.
 *
 * @license MIT
 */
final class LootAndOrderTrophyRankCondition extends AbstractLootAndOrderTrophyCondition
{
    protected string $key = 'rank';

    protected function fields(): array
    {
        return [
            'rankBadge' => [
                'type' => 'select',
                'label' => 'wcf.lootandorder.trophyCondition.rankBadge',
                'description' => 'wcf.lootandorder.trophyCondition.rankBadge.description',
                'options' => [
                    GuildRankNames::BADGE_LEADERSHIP => 'wcf.lootandorder.rankBadge.leadership.title',
                    GuildRankNames::BADGE_OFFICER => 'wcf.lootandorder.rankBadge.officer.title',
                ],
            ],
        ];
    }

    protected function activeFields(): array
    {
        return ['rankBadge'];
    }

    protected function subqueries(array $data): array
    {
        if (!isset($data['rankBadge'])) {
            return [];
        }

        return TrophyConditionSql::rank(
            TrophyConditionSql::ranksWithBadge(GuildRankNames::getConfiguredBadges(), (string)$data['rankBadge'])
        );
    }
}
