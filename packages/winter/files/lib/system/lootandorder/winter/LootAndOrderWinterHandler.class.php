<?php

namespace wcf\system\lootandorder\winter;

use wcf\system\SingletonFactory;
use wcf\system\style\StyleHandler;

/**
 * Entscheidet je Seitenaufruf, ob der Winter-Effekt erscheint (Core-Objekt, coreObject.xml).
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
        if (!\LOOTANDORDER_WINTER_ENABLE) {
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
