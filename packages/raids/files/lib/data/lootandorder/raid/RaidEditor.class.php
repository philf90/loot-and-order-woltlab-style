<?php

namespace wcf\data\lootandorder\raid;

use wcf\data\DatabaseObjectEditor;

/**
 * @method static Raid create(array $parameters = [])
 * @method Raid getDecoratedObject()
 * @mixin Raid
 * @license MIT
 */
class RaidEditor extends DatabaseObjectEditor
{
    protected static $baseClass = Raid::class;
}
