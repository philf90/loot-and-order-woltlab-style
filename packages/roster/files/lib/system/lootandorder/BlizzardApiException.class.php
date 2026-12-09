<?php

namespace wcf\system\lootandorder;

/**
 * Fehler beim Abruf der Blizzard-API (außer HTTP 404, das der Client als `null` meldet). Die Meldung enthält nie ein
 * Token oder die Zugangsdaten.
 *
 * @license MIT
 */
final class BlizzardApiException extends \RuntimeException
{
}
