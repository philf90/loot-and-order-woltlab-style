<?php

namespace wcf\data\lootandorder\market;

use wcf\data\DatabaseObjectList;

/**
 * Gegenstände mit Preis im Auktionshaus und dem Zeitpunkt ihres Symbols (ab Roster 0.30.0).
 *
 * @extends DatabaseObjectList<MarketItem>
 * @license MIT
 */
class MarketItemList extends DatabaseObjectList
{
    public $className = MarketItem::class;

    public function __construct()
    {
        parent::__construct();

        $alias = $this->getDatabaseTableAlias();
        $this->sqlSelects = "(
                SELECT  image.time
                FROM    wcf1_lootandorder_armory_image image
                WHERE   image.imageKey = CONCAT('item-', {$alias}.itemID)
            ) AS iconTime";
    }
}
