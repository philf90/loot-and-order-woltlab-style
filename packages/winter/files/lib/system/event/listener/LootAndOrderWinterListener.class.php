<?php

namespace wcf\system\event\listener;

use wcf\system\lootandorder\winter\LootAndOrderWinterHandler;
use wcf\system\WCF;

/**
 * Stellt den Winter-Handler den Templates als Variable bereit (eventListener.xml, templateListener.xml).
 *
 * Bewusst kein Core-Objekt: Bei der Deinstallation entfernt der Core Core-Objekte vor Template-Listenern, ein Zugriff über
 * $__wcf->get…() bricht dann jede Seite ab. Eine fehlende Variable fängt der Template-Listener mit |isset ab.
 *
 * @license MIT
 */
final class LootAndOrderWinterListener implements IParameterizedEventListener
{
    /**
     * @inheritDoc
     */
    public function execute($eventObj, $className, $eventName, array &$parameters)
    {
        WCF::getTPL()->assign('lootAndOrderWinterHandler', LootAndOrderWinterHandler::getInstance());
    }
}
