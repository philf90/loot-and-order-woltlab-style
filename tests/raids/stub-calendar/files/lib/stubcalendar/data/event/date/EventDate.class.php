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

    /**
     * Ohne eigene Angabe gilt der Beginn (Testinstanz 2026-12-26, Termine 6 und 7).
     */
    public function getParticipationEndTime(): int
    {
        return (int)$this->participationEndTime ?: (int)$this->startTime;
    }

    /**
     * Nach dem Anmeldeschluss für niemanden mehr, auch nicht für Administratoren (Testinstanz 2026-12-26, Termin 11).
     */
    public function canParticipate(): bool
    {
        return WCF::getUser()->userID && $this->getEvent()->canRead() && $this->getParticipationEndTime() >= \TIME_NOW;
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
