<?php

namespace calendar\data\event\date\participation;

use wcf\data\DatabaseObject;
use wcf\data\user\UserProfile;
use wcf\system\cache\runtime\UserProfileRuntimeCache;

/**
 * TEST-STUB: Teilnehmer (decision, participants = Person + Begleiter, getUserProfile()).
 */
class EventDateParticipation extends DatabaseObject
{
    protected static $databaseTableName = 'stubcal_participation';

    protected static $databaseTableIndexName = 'participationID';

    public static function getDatabaseTableName()
    {
        return 'wcf1_stubcal_participation';
    }

    public function getUserProfile(): ?UserProfile
    {
        return UserProfileRuntimeCache::getInstance()->getObject((int)$this->userID);
    }
}
