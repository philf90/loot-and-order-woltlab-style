<?php

namespace wcf\page;

use calendar\data\event\date\EventDate;
use calendar\data\event\date\participation\EventDateParticipationList;
use wcf\system\exception\IllegalLinkException;
use wcf\system\exception\PermissionDeniedException;
use wcf\system\WCF;

/**
 * TEST-STUB: Terminseite mit Template „event“ (index.php?stub-calendar-event/&id=<eventDateID>).
 */
class StubCalendarEventPage extends AbstractPage
{
    public $templateName = 'event';

    public EventDate $eventDate;

    public EventDateParticipationList $participantList;

    public function readParameters()
    {
        parent::readParameters();
        $this->eventDate = new EventDate((int)($_GET['id'] ?? 0));
        if (!$this->eventDate->eventDateID) {
            throw new IllegalLinkException();
        }
        if (!$this->eventDate->getEvent()->canRead()) {
            throw new PermissionDeniedException();
        }
    }

    public function readData()
    {
        parent::readData();
        $this->participantList = new EventDateParticipationList((int)$this->eventDate->eventDateID);
        $this->participantList->readObjects();
    }

    public function assignVariables()
    {
        parent::assignVariables();
        WCF::getTPL()->assign([
            'eventDate' => $this->eventDate,
            'event' => $this->eventDate->getEvent(),
            'participantList' => $this->participantList,
        ]);
    }
}
