<?php

namespace wcf\system\cronjob;

use wcf\data\cronjob\Cronjob;
use wcf\system\lootandorder\application\ApplicationMaintenance;
use wcf\system\registry\RegistryHandler;
use wcf\util\JSON;

/**
 * Löschfristen und 30-Tage-Regel der Bewerbungen (ApplicationMaintenance). Das Ergebnis des letzten Laufs (Zeit,
 * Anzahlen, Fehlertext der API ohne Token) liegt wie im Roster-Paket in der Registry und erscheint auf der Liste der
 * Bewerbungen, nicht im Fehlerprotokoll.
 *
 * @license MIT
 */
final class LootAndOrderApplicationCronjob extends AbstractCronjob
{
    #[\Override]
    public function execute(Cronjob $cronjob)
    {
        parent::execute($cronjob);

        $result = ApplicationMaintenance::run();
        RegistryHandler::getInstance()->set(
            ApplicationMaintenance::REGISTRY_PACKAGE,
            ApplicationMaintenance::REGISTRY_STATUS,
            JSON::encode(['time' => \TIME_NOW] + $result)
        );
    }
}
