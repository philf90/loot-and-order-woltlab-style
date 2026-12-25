<?php

namespace wcf\system\lootandorder\winter;

use wcf\system\SingletonFactory;
use wcf\system\style\StyleHandler;

/**
 * Entscheidet je Seitenaufruf, ob der Winter-Effekt erscheint (bereitgestellt von LootAndOrderWinterListener).
 *
 * @license MIT
 */
final class LootAndOrderWinterHandler extends SingletonFactory
{
    /**
     * Schneehauben und Schleier sind auf Rahmen und Kopfbild dieses Stils zugeschnitten.
     */
    private const STYLE_PACKAGE = 'de.pf90.lootandorder.style';

    public function isActive(): bool
    {
        // Während der Erstinstallation wirkt der Template-Listener schon, bevor der Core die neuen Optionen im letzten
        // Schritt in die options.inc.php schreibt. Seitenaufrufe in diesem Zeitfenster dürfen nicht scheitern.
        if (
            !\defined('LOOTANDORDER_WINTER_ENABLE')
            || !\defined('LOOTANDORDER_WINTER_FROM')
            || !\defined('LOOTANDORDER_WINTER_TO')
            || !\LOOTANDORDER_WINTER_ENABLE
        ) {
            return false;
        }

        // Zeitzone der Website, nicht des Benutzers: Der Effekt beginnt und endet für alle gleichzeitig
        $today = (new \DateTimeImmutable('@' . \TIME_NOW))->setTimezone(new \DateTimeZone(\TIMEZONE));
        if (!WinterSeason::contains($today, \LOOTANDORDER_WINTER_FROM, \LOOTANDORDER_WINTER_TO)) {
            return false;
        }

        return StyleHandler::getInstance()->getStyle()->packageName === self::STYLE_PACKAGE;
    }
}
