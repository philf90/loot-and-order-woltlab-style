<?php

namespace wcf\system\background\job;

use wcf\data\lootandorder\application\Application;
use wcf\system\lootandorder\application\ApplicationArmory;

/**
 * Erster Abruf der Armory nach dem Absenden einer Bewerbung (K10, ab 0.4.0). Bis 0.3.1 lief er im Absenden selbst; bei
 * langsamer Blizzard-API wartete der Bewerber so lange auf seinen Link. Fehler der API speichert
 * ApplicationArmory::refresh() als Status; läuft die Aufgabe gar nicht, holt der Cronjob den Abruf nach
 * (ApplicationRules::needsArmoryRefresh()).
 *
 * @license MIT
 */
final class LootAndOrderApplicationArmoryBackgroundJob extends AbstractBackgroundJob
{
    public function __construct(private readonly int $applicationID) {}

    #[\Override]
    public function perform()
    {
        $application = new Application($this->applicationID);
        // inzwischen zurückgezogen, übernommen oder vom Cronjob abgerufen
        if (
            !$application->applicationID
            || $application->isClaimed()
            || ApplicationArmory::read($application->applicationID) !== null
        ) {
            return;
        }

        (new ApplicationArmory())->refresh($application, \TIME_NOW);
    }
}
