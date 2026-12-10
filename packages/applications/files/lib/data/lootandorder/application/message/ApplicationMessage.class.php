<?php

namespace wcf\data\lootandorder\application\message;

use wcf\data\DatabaseObject;

/**
 * Nachricht zwischen Gilde und Bewerber (Tabelle wcf1_lootandorder_application_message); Klartext.
 *
 * @property-read int $messageID
 * @property-read int $applicationID
 * @property-read int $fromApplicant
 * @property-read int|null $userID
 * @property-read string $username
 * @property-read string $message
 * @property-read int $time
 *
 * @license MIT
 */
class ApplicationMessage extends DatabaseObject
{
    protected static $databaseTableName = 'lootandorder_application_message';

    protected static $databaseTableIndexName = 'messageID';
}
