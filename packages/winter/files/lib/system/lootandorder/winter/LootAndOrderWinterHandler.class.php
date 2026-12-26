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

    /**
     * Kennzeichen im SCSS des Stils (`src/scss/_variables.scss`, seit 1.0.1). Gibt ein Administrator den Stil im ACP zum
     * Bearbeiten frei, leert der Core die Paketkennung (StyleAction::markAsTainted()); auch eine Kopie hat keine. Das SCSS
     * des Stils bleibt in beiden Fällen erhalten (ab 0.1.4).
     */
    private const STYLE_MARKER = '$lo-version:';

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

        $style = StyleHandler::getInstance()->getStyle();

        return $style->packageName === self::STYLE_PACKAGE
            || \str_contains((string)($style->getVariables()['individualScss'] ?? ''), self::STYLE_MARKER);
    }
}
