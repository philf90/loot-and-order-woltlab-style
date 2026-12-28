<?php

namespace wcf\data\lootandorder\recipe;

/**
 * Rezepte der Gilde mit ihren Werten im Auktionshaus (lootandorder_recipe_value, MarketRefresh), für die Werkbank der Gildenhalle
 * (ab Roster 0.30.0). Rezepte ohne Preise stehen mit leeren Werten in der Liste.
 *
 * @license MIT
 */
class WorkbenchRecipeList extends GuildRecipeList
{
    /** So viele Stücke müssen für „Lohnt sich“ angeboten sein (Entscheidung des Inhabers 2026-12-28, E3 in docs/roster-0.30.0-plan.md) */
    public const MIN_OFFERS = 10;

    /**
     * @param bool $onlyWorthwhile nur Rezepte, deren Angebot über dem Material liegt
     */
    public function __construct(string $region, bool $onlyWorthwhile = false)
    {
        parent::__construct($region);

        $join = "
            LEFT JOIN   wcf1_lootandorder_recipe_value value
            ON          value.recipeID = {$this->getDatabaseTableAlias()}.recipeID";
        $this->sqlSelects .= ', value.materialCost, value.marketPrice, value.difference, COALESCE(value.offers, 0) AS offers';
        $this->sqlJoins .= $join;
        $this->sqlConditionJoins .= $join;
        if ($onlyWorthwhile) {
            $this->getConditionBuilder()->add('value.difference > ?', [0]);
            $this->getConditionBuilder()->add('value.offers >= ?', [self::MIN_OFFERS]);
        }
    }
}
