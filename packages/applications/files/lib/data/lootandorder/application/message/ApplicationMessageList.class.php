<?php

namespace wcf\data\lootandorder\application\message;

use wcf\data\DatabaseObjectList;

/**
 * @extends DatabaseObjectList<ApplicationMessage>
 * @license MIT
 */
class ApplicationMessageList extends DatabaseObjectList
{
    public $className = ApplicationMessage::class;

    public function __construct(int $applicationID)
    {
        parent::__construct();

        $this->getConditionBuilder()->add('applicationID = ?', [$applicationID]);
        $this->sqlOrderBy = 'time ASC, messageID ASC';
        $this->sqlLimit = 0;
    }
}
