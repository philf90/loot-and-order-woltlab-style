<?php

namespace wcf\data\lootandorder\application\log;

use wcf\data\DatabaseObject;

/**
 * Eintrag im Statusverlauf (Tabelle wcf1_lootandorder_application_log).
 *
 * @property-read int $logID
 * @property-read int $applicationID
 * @property-read string $action
 * @property-read int|null $userID
 * @property-read string $username
 * @property-read int $time
 *
 * @license MIT
 */
class ApplicationLogEntry extends DatabaseObject
{
    public const ACTION_CREATED = 'created';

    public const ACTION_REVIEW = 'review';

    public const ACTION_ACCEPTED = 'accepted';

    public const ACTION_REJECTED = 'rejected';

    public const ACTION_MESSAGE = 'message';

    public const ACTION_REPLY = 'reply';

    public const ACTION_LINK_RENEWED = 'linkRenewed';

    public const ACTION_CHARACTER_EXPIRED = 'characterExpired';

    /**
     * Übernahme ins Benutzerkonto (E13, ab 0.2.0); Benutzername = übernehmendes Konto.
     */
    public const ACTION_CLAIMED = 'claimed';

    protected static $databaseTableName = 'lootandorder_application_log';

    protected static $databaseTableIndexName = 'logID';
}
