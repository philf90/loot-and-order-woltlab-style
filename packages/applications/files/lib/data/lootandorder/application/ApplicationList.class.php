<?php

namespace wcf\data\lootandorder\application;

use wcf\data\DatabaseObjectList;

/**
 * @extends DatabaseObjectList<Application>
 * @license MIT
 */
class ApplicationList extends DatabaseObjectList
{
    public $className = Application::class;
}
