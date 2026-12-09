<?php

namespace wcf\data\lootandorder\character;

use wcf\data\DatabaseObjectList;

/**
 * @extends DatabaseObjectList<Character>
 * @license MIT
 */
class CharacterList extends DatabaseObjectList
{
    public $className = Character::class;
}
