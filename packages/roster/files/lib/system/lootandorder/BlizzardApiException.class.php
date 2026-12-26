<?php

namespace wcf\system\lootandorder;

/**
 * Fehler beim Abruf der Blizzard-API (außer HTTP 404, das der Client als `null` meldet). Die Meldung enthält nie ein
 * Token oder die Zugangsdaten.
 *
 * Ab 0.22.0: `throttledUntil` (Unixzeit) ist gesetzt, wenn Blizzard den API-Client drosselt. Der Fehler liegt dann nicht
 * am abgefragten Charakter oder Rezept; Hintergrundläufe enden, ohne einen Fehlversuch zu zählen.
 *
 * @license MIT
 */
final class BlizzardApiException extends \RuntimeException
{
    public function __construct(
        string $message = '',
        int $code = 0,
        ?\Throwable $previous = null,
        public readonly ?int $throttledUntil = null
    ) {
        parent::__construct($message, $code, $previous);
    }

    public function isThrottled(): bool
    {
        return $this->throttledUntil !== null;
    }
}
