<?php

namespace wcf\system\event\listener;

use wcf\data\lootandorder\application\Application;
use wcf\form\LootAndOrderApplicationStatusForm;
use wcf\form\RegisterForm;
use wcf\system\lootandorder\application\ApplicationService;
use wcf\system\request\LinkHandler;
use wcf\system\user\authentication\LoginRedirect;
use wcf\system\WCF;

/**
 * Übernahme nach der Registrierung (E13, ab 0.2.0): Ereignis `saved` von RegisterForm. Zu diesem Zeitpunkt hat der Core
 * das Konto angelegt und die Sitzung auf den neuen Benutzer umgestellt (RegisterForm::save()); SESSION_CLAIM überlebt
 * den Wechsel über PreserveVariablesCollecting (Bootstrap). Übernommen wird nur, wenn der Link seit dem Klick nicht
 * neu ausgestellt wurde (gleicher Hash) und die Bewerbung weiterhin übernommen werden kann; sonst geschieht nichts.
 * Auch bei noch nicht freigeschaltetem Konto (Aktivierung per E-Mail oder durch Administratoren) wird übernommen: das
 * Konto existiert, eine Gruppe vergibt das Modul nicht (E15).
 *
 * @license MIT
 */
final class LootAndOrderApplicationRegisterListener implements IParameterizedEventListener
{
    /**
     * @param RegisterForm $eventObj
     */
    #[\Override]
    public function execute($eventObj, $className, $eventName, array &$parameters)
    {
        $claim = WCF::getSession()->getVar(ApplicationService::SESSION_CLAIM);
        if ($claim === null) {
            return;
        }
        WCF::getSession()->unregister(ApplicationService::SESSION_CLAIM);

        $userID = (int)WCF::getUser()->userID;
        if (!\is_array($claim) || !isset($claim['applicationID'], $claim['accessTokenHash']) || $userID === 0) {
            return;
        }

        $application = new Application((int)$claim['applicationID']);
        if (
            !$application->applicationID
            || !\hash_equals($application->accessTokenHash, (string)$claim['accessTokenHash'])
            || !$application->canBeClaimed()
        ) {
            return;
        }

        if (ApplicationService::claim($application, $userID, true)) {
            // ab 0.3.0: Der Weg über Battle.net setzt als Ziel die Statusseite mit Link; nach der Übernahme ist der Link
            // ungültig, die Bewerbung steht dann über das Konto auf der Statusseite ohne Link (RegisterForm leitet nach
            // diesem Ereignis über LoginRedirect weiter).
            LoginRedirect::setUrl(
                LinkHandler::getInstance()->getControllerLink(LootAndOrderApplicationStatusForm::class)
            );
        }
    }
}
