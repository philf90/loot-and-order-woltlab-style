<?php

namespace calendar\data\event\date\participation;

use wcf\data\DatabaseObjectList;

/**
 * TEST-STUB: Teilnehmerliste eines Termin-Datums.
 */
class EventDateParticipationList extends DatabaseObjectList
{
    public $className = EventDateParticipation::class;

    public function __construct(int $eventDateID)
    {
        parent::__construct();
        $this->getConditionBuilder()->add('stubcal_participation.eventDateID = ?', [$eventDateID]);
        $this->sqlOrderBy = 'stubcal_participation.participationID';
    }
}
