<?php

namespace wcf\system\lootandorder;

use wcf\system\flood\FloodControl;
use wcf\system\WCF;

/**
 * Grenze für Abrufe bei Blizzard, die ein Benutzer im Editor auslöst (Gegenstände seit 0.32.0, Quests ab 0.33.0). Was darüber
 * hinausgeht, holen die Cronjobs.
 *
 * @license MIT
 */
final class EditorFetchLimit
{
    /** So oft kann ein Benutzer in INTERVAL laden lassen, je Art (ein Eintrag oder die Treffer einer Suche) */
    private const LIMIT = 60;

    private const INTERVAL = 'PT10M';

    private function __construct()
    {
    }

    /**
     * Darf der Editor gerade bei Blizzard nachfragen? Nur für angemeldete Benutzer, damit niemand ohne Konto das Kontingent aufbraucht,
     * nicht während einer Drosselung und höchstens LIMIT Mal; zählt den Aufruf.
     *
     * @param string $objectType `com.woltlab.wcf.floodControl` aus objectType.xml
     * @param bool $hasClient ein Test gibt den API-Client vor
     */
    public static function allow(string $objectType, bool $hasClient, int $time): bool
    {
        if (!WCF::getUser()->userID || (!$hasClient && (!BlizzardApiClient::isConfigured() || ApiThrottle::getEnd() !== null))) {
            return false;
        }
        $floodControl = FloodControl::getInstance();
        if ($floodControl->countContent($objectType, new \DateInterval(self::INTERVAL), $time)['count'] >= self::LIMIT) {
            return false;
        }
        $floodControl->registerContent($objectType, $time);

        return true;
    }
}
