<?php

namespace calendar\data\event\date;

use calendar\data\event\Event;
use wcf\data\DatabaseObject;
use wcf\system\WCF;

/**
 * TEST-STUB: Termin-Datum mit der vom Raid-Paket genutzten Schnittstelle.
 */
class EventDate extends DatabaseObject
{
    protected static $databaseTableName = 'stubcal_event_date';

    protected static $databaseTableIndexName = 'eventDateID';

    public static function getDatabaseTableName()
    {
        return 'wcf1_stubcal_event_date';
    }

    public function getEvent(): Event
    {
        return new Event((int)$this->eventID);
    }

    public function getDecision(): string
    {
        $sql = "SELECT  decision
                FROM    wcf1_stubcal_participation
                WHERE   eventDateID = ?
                    AND userID = ?";
        $statement = WCF::getDB()->prepare($sql, 1);
        $statement->execute([$this->eventDateID, (int)WCF::getUser()->userID]);

        return (string)($statement->fetchSingleColumn() ?: '');
    }

    public function canViewParticipationList(): bool
    {
        return true;
    }

    public function canAddParticipant(): bool
    {
        return $this->getEvent()->canEdit();
    }
}
