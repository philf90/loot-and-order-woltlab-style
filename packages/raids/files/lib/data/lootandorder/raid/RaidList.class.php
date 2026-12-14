<?php

namespace wcf\data\lootandorder\raid;

use wcf\data\DatabaseObjectList;

/**
 * Liste der Raid-Vorlagen, sortiert wie im ACP.
 *
 * @extends DatabaseObjectList<Raid>
 * @license MIT
 */
class RaidList extends DatabaseObjectList
{
    public $className = Raid::class;

    public $sqlOrderBy = 'lootandorder_raid.showOrder ASC, lootandorder_raid.raidID ASC';
}
