<?php

namespace wcf\data\lootandorder\market;

use wcf\data\lootandorder\recipe\GuildRecipeList;
use wcf\system\lootandorder\MarketItemNames;
use wcf\system\WCF;

/**
 * Alle Gegenstände, die gerade im Auktionshaus angeboten werden und deren Name bekannt ist (ab Roster 0.31.0). Nach readObjects() mit den
 * Charakteren der Gilde, die sie herstellen können.
 *
 * @license MIT
 */
class AuctionItemList extends MarketItemList
{
    /** Mehr Wörter braucht kein Name; begrenzt die Bedingungen der Abfrage */
    private const MAX_WORDS = 8;

    /**
     * @param string $search Wörter, die alle im Namen vorkommen müssen; '' = alle Gegenstände
     */
    public function __construct(private readonly string $region, string $search = '')
    {
        parent::__construct();

        $this->getConditionBuilder()->add(MarketItemNames::IS_LISTED);
        $this->getConditionBuilder()->add('name <> ?', ['']);
        $words = \preg_split('~\s+~u', $search, -1, \PREG_SPLIT_NO_EMPTY) ?: [];
        foreach (\array_slice($words, 0, self::MAX_WORDS) as $word) {
            $this->getConditionBuilder()->add('name LIKE ?', ['%' . WCF::getDB()->escapeLikeValue($word) . '%']);
        }
    }

    #[\Override]
    public function readObjects()
    {
        parent::readObjects();

        if ($this->objects === []) {
            return;
        }

        $recipes = new GuildRecipeList($this->region);
        $recipes->getConditionBuilder()->add('craftedItemID IN (?)', [\array_keys($this->objects)]);
        $recipes->readObjects();
        $characters = [];
        foreach ($recipes->getObjects() as $recipe) {
            foreach ($recipe->getKnownBy() as $character) {
                // mehrere Rezepte können denselben Gegenstand herstellen
                $characters[$recipe->craftedItemID][$character->characterID] = $character;
            }
        }
        foreach ($characters as $itemID => $craftableBy) {
            $this->objects[$itemID]->setCraftableBy(\array_values($craftableBy));
        }
    }
}
