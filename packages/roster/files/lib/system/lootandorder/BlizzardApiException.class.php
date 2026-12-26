<?php

namespace wcf\system\lootandorder;

use GuzzleHttp\Exception\BadResponseException;
use Psr\Http\Message\RequestInterface;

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

    /**
     * Fehler einer Anfrage: bei HTTP-Fehlern nur Status, Methode und URL ohne Query (nicht die Antwort des Servers), sonst
     * Methode, URL ohne Query und die Meldung des HTTP-Clients.
     */
    public static function fromFailure(mixed $reason, RequestInterface $request, ?int $throttledUntil = null): self
    {
        if ($reason instanceof BadResponseException) {
            return new self(\sprintf(
                'HTTP %d for %s %s',
                $reason->getResponse()->getStatusCode(),
                $request->getMethod(),
                $request->getUri()->withQuery('')
            ), 0, $reason, $throttledUntil);
        }

        return new self(\sprintf(
            'Request failed for %s %s: %s',
            $request->getMethod(),
            $request->getUri()->withQuery(''),
            $reason instanceof \Throwable ? $reason->getMessage() : 'unknown error'
        ), 0, $reason instanceof \Throwable ? $reason : null);
    }

    public function isThrottled(): bool
    {
        return $this->throttledUntil !== null;
    }
}
