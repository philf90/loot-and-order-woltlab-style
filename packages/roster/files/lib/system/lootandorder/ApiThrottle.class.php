<?php

namespace wcf\system\lootandorder;

use Psr\Http\Message\ResponseInterface;
use wcf\system\registry\RegistryHandler;

/**
 * Drosselung durch Blizzard (ab 0.22.0, bis 0.25.0 Teil von BlizzardApiClient): Antwortet Blizzard mit HTTP 429 (oder 503 mit
 * `Retry-After`), geht bis zum genannten Zeitpunkt keine weitere Anfrage hinaus, auch nicht von anderen Aufrufen des Forums
 * (Registry).
 *
 * @license MIT
 */
final class ApiThrottle
{
    private const REGISTRY_PACKAGE = 'de.pf90.lootandorder.roster';

    private const REGISTRY_KEY = 'throttledUntil';

    /**
     * Wartezeit nach HTTP 429 ohne (lesbares) `Retry-After` und Obergrenze für die Angabe des Servers, in Sekunden.
     */
    public const DEFAULT_SECONDS = 60;

    public const MAX_SECONDS = 86400;

    /**
     * Ende der Drosselung, in dieser Anfrage gesetzt (aus demselben Grund wie bei BlizzardApiClient::$appToken); null = Registry fragen.
     */
    private static ?int $end = null;

    /**
     * Zeitpunkt, bis zu dem Blizzard diesen API-Client drosselt, sonst null (ab 0.22.0).
     */
    public static function getEnd(?int $time = null): ?int
    {
        $until = self::$end
            ?? (int)RegistryHandler::getInstance()->get(self::REGISTRY_PACKAGE, self::REGISTRY_KEY);

        return $until > ($time ?? \time()) ? $until : null;
    }

    /**
     * Wirft, solange Blizzard drosselt; steht vor jeder Anfrage außer `/userinfo`.
     */
    public static function assertInactive(): void
    {
        $until = self::getEnd();
        if ($until !== null) {
            throw new BlizzardApiException('Throttled by Blizzard until ' . \gmdate('Y-m-d H:i:s', $until) . ' UTC', 0, null, $until);
        }
    }

    /**
     * Ende der Drosselung laut Antwort oder null, wenn sie keine meldet.
     */
    public static function read(ResponseInterface $response, int $time): ?int
    {
        $status = $response->getStatusCode();
        $header = \trim($response->getHeaderLine('Retry-After'));
        if ($status !== 429 && ($status !== 503 || $header === '')) {
            return null;
        }

        // Sekunden oder HTTP-Datum (RFC 9110 §10.2.3)
        if (\preg_match('~^\d{1,9}$~', $header)) {
            $seconds = (int)$header;
        } else {
            $date = $header !== '' ? \strtotime($header) : false;
            $seconds = $date !== false ? $date - $time : self::DEFAULT_SECONDS;
        }

        return $time + \max(1, \min($seconds, self::MAX_SECONDS));
    }

    /**
     * Merkt eine Drosselung für diese und alle folgenden Anfragen des Forums (eine längere bleibt bestehen).
     */
    public static function save(int $until): void
    {
        $until = \max($until, self::getEnd() ?? 0);
        self::$end = $until;
        RegistryHandler::getInstance()->set(self::REGISTRY_PACKAGE, self::REGISTRY_KEY, (string)$until);
    }
}
