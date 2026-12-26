<?php

namespace wcf\system\event\listener;

use wcf\system\lootandorder\raid\LootAndOrderRaidHandler;
use wcf\system\WCF;

/**
 * Stellt den Templates den Raid-Handler als Variable `$lootAndOrderRaidHandler` bereit (ab 0.3.0, K18).
 *
 * Bewusst kein Core-Objekt: Bei der Deinstallation entfernt der Core Core-Objekte vor Template-Listenern, ein Zugriff über
 * $__wcf->get…() bricht dann die Terminseiten ab. Eine fehlende Variable fangen die Template-Listener mit |isset ab
 * (wie das Winter-Paket ab 0.1.2).
 *
 * @license MIT
 */
final class LootAndOrderRaidTemplateListener implements IParameterizedEventListener
{
    #[\Override]
    public function execute($eventObj, $className, $eventName, array &$parameters)
    {
        WCF::getTPL()->assign('lootAndOrderRaidHandler', LootAndOrderRaidHandler::getInstance());
    }
}
