<?php

namespace wcf\data\lootandorder\item;

use wcf\data\DatabaseObjectList;

/**
 * Gegenstände aus dem Verzeichnis mit dem Zeitpunkt ihres Symbols (ab Roster 0.32.0).
 *
 * @extends DatabaseObjectList<Item>
 * @license MIT
 */
class ItemList extends DatabaseObjectList
{
    public $className = Item::class;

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
