<?php

namespace wcf\system\event\listener;

use wcf\form\AccountManagementForm;
use wcf\system\lootandorder\login\BattleNetLogin;
use wcf\system\WCF;

/**
 * Trennen der Anmeldung mit Battle.net in der Kontoverwaltung (E7, Roster 0.16.0, Plan 4.3, Befund 9). Das Template
 * des Core zeigt für jedes Konto mit `authData` den Haken `{anbieter}Disconnect`; ausgewertet wird er im Core nur für
 * die vier eingebauten Anbieter. Ereignis `save` von AccountManagementForm: `authData` wird leer, die
 * Roster-Verknüpfung bleibt. Ein Passwort setzt der Benutzer danach über „Passwort vergessen“.
 *
 * @license MIT
 */
final class LootAndOrderBattleNetAccountManagementListener implements IParameterizedEventListener
{
    /**
     * @param AccountManagementForm $eventObj
     */
    #[\Override]
    public function execute($eventObj, $className, $eventName, array &$parameters)
    {
        if (
            empty($_POST[BattleNetLogin::PROVIDER . 'Disconnect'])
            || !BattleNetLogin::isOwnAuthData((string)WCF::getUser()->authData)
        ) {
            return;
        }

        $eventObj->additionalFields['authData'] = '';
        // AccountManagementForm::save() hängt Meldungen aus der Template-Variable `success` an
        $success = WCF::getTPL()->get('success') ?: [];
        $success[] = 'wcf.user.3rdparty.lootAndOrderBattleNet.disconnect.success';
        WCF::getTPL()->assign('success', $success);
    }
}
