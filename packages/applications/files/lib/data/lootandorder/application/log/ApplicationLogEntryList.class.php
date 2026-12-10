<?php

namespace wcf\data\lootandorder\application\log;

use wcf\data\DatabaseObjectList;

/**
 * @extends DatabaseObjectList<ApplicationLogEntry>
 * @license MIT
 */
class ApplicationLogEntryList extends DatabaseObjectList
{
    public $className = ApplicationLogEntry::class;

    public function __construct(int $applicationID)
    {
        parent::__construct();

        $this->getConditionBuilder()->add('applicationID = ?', [$applicationID]);
        $this->sqlOrderBy = 'time ASC, logID ASC';
        $this->sqlLimit = 0;
    }
}
