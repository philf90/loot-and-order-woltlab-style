<?php

namespace wcf\system\lootandorder;

use wcf\util\JSON;

/**
 * Hält das Verzeichnis der Gegenstände und die Werte der verlinkten aktuell (ab Roster 0.32.0, docs/roster-0.32.0-plan.md, Cronjob alle
 * 15 Minuten):
 *
 * 1. Verzeichnis (ItemDirectory) einmal pro Woche: rund 40 Abrufe, erst Forever, dann Classic. Ein Lauf hört nach TIME_BUDGET auf, der
 *    nächste macht dort weiter; so ist es nach der Installation in zwei bis drei Läufen vollständig.
 * 2. Neu abgerufene Ausrüstung der Gildenmitglieder.
 * 3. Werte und Symbole der Gegenstände in Beiträgen (ItemDetails).
 *
 * Nach einem Fehler bleibt der letzte Stand; der nächste Lauf wiederholt den fehlgeschlagenen Abruf. `dataTime` ist der Beginn des letzten
 * vollständigen Durchgangs, 0 = noch keiner; `walk` der laufende (null = keiner): Beginn, Namespace und letzte gelesene Nummer.
 *
 * @method static array{time: int, result: string, message: string, tooltips: int, icons: int, dataTime: int, basis: string, armoryTime: int, walk: ?array{start: int, source: string, afterID: int}}|null getStatus()
 *
 * @license MIT
 */
final class ItemRefresh
{
    use TStoredStatus;

    public const RESULT_OK = 'ok';

    public const RESULT_ERROR = 'error';

    public const RESULT_NOT_CONFIGURED = 'notConfigured';

    public const RESULT_THROTTLED = 'throttled';

    private const MAX_AGE = 7 * 86400;

    private const TIME_BUDGET = 20;

    /** Bei Änderungen am gespeicherten Umfang erhöhen: Der erste Lauf nach dem Update liest dann alles neu */
    private const DATA_VERSION = 1;

    private const REGISTRY_STATUS = 'itemRefresh';

    /**
     * @param ?BlizzardApiClient $client für Tests mit vorgegebenem HTTP-Client; ohne Angabe der echte
     * @param ?\Closure(): float $clock Sekundenzähler für das Zeitbudget (Tests); ohne Angabe microtime(true)
     */
    public static function run(?BlizzardApiClient $client = null, ?int $time = null, ?\Closure $clock = null): array
    {
        $time ??= \TIME_NOW;
        $clock ??= static fn (): float => \microtime(true);
        $status = [
            'time' => $time,
            'result' => self::RESULT_OK,
            'message' => '',
            'tooltips' => 0,
            'icons' => 0,
        ] + (self::getStatus() ?? []) + self::getStatusDefaults();

        if ($client === null) {
            if (!BlizzardApiClient::isConfigured()) {
                return self::storeStatus(['result' => self::RESULT_NOT_CONFIGURED] + $status);
            }
            $client = new BlizzardApiClient();
        }

        $basis = self::getBasis($client);
        if ($status['basis'] !== $basis) {
            ItemDirectory::invalidate();
            $status = ['basis' => $basis, 'dataTime' => 0, 'armoryTime' => 0, 'walk' => null] + $status;
        }
        if ($status['walk'] === null && $status['dataTime'] < $time - self::MAX_AGE) {
            $status['walk'] = ['start' => $time, 'source' => ItemDirectory::SOURCE_FOREVER, 'afterID' => 0];
        }

        $error = null;
        try {
            self::walk($client, $status, $clock);
        } catch (BlizzardApiException $e) {
            $error = $e;
        }
        // erst mit vollständigem Verzeichnis: Nur dann ist ein unbekanntes Stück wirklich neu und ein Zufallszusatz am Namen zu erkennen
        if ($status['dataTime'] !== 0) {
            $status['armoryTime'] = ItemDirectory::importArmory($status['armoryTime']);
        }
        if (!$error?->isThrottled()) {
            $status = ItemDetails::refreshUsed($client, $time, $detailsError) + $status;
            $error = $detailsError?->isThrottled() ? $detailsError : ($error ?? $detailsError);
        }
        if ($error !== null) {
            $status['result'] = $error->isThrottled() ? self::RESULT_THROTTLED : self::RESULT_ERROR;
            $status['message'] = \mb_substr($error->getMessage(), 0, 300);
        }

        return self::storeStatus($status);
    }

    /**
     * Liest Seite um Seite, bis das Zeitbudget verbraucht ist, und hält den Fortschritt nach jeder in $status fest.
     *
     * @param \Closure(): float $clock
     */
    private static function walk(BlizzardApiClient $client, array &$status, \Closure $clock): void
    {
        $start = $clock();
        while ($status['walk'] !== null && $clock() - $start < self::TIME_BUDGET) {
            ['start' => $seen, 'source' => $source, 'afterID' => $afterID] = $status['walk'];
            $isForever = $source === ItemDirectory::SOURCE_FOREVER;
            $namespace = $isForever ? BlizzardApiClient::getStaticNamespace() : BlizzardApiClient::getClassicNamespace();
            $items = $client->listItems($namespace, CharacterArmory::getLocale(), $afterID, $isForever ? null : ItemDirectory::CLASSIC_END);
            if ($items !== []) {
                $lastID = \max(\array_keys($items));
                if ($lastID <= $afterID) {
                    throw new BlizzardApiException("Item search in {$namespace} does not advance after {$afterID}");
                }
                ItemDirectory::store($items, $source, $seen);
                $status['walk']['afterID'] = $lastID;
            } elseif ($afterID === 0) {
                throw new BlizzardApiException("Item search in {$namespace} is empty");
            } elseif ($isForever) {
                $status['walk'] = ['source' => ItemDirectory::SOURCE_CLASSIC, 'afterID' => 0] + $status['walk'];
            } else {
                $status = ['walk' => null, 'dataTime' => $seen, 'armoryTime' => 0] + $status;
                ItemDirectory::deleteExpired($seen);
            }
        }
    }

    /**
     * Wovon Namen und Werte abhängen; bei einer Änderung wird alles neu gelesen.
     */
    private static function getBasis(BlizzardApiClient $client): string
    {
        return \hash('sha256', JSON::encode([
            self::DATA_VERSION,
            $client->getApiBaseUrl(),
            BlizzardApiClient::getStaticNamespace(),
            BlizzardApiClient::getClassicNamespace(),
            CharacterArmory::getLocale(),
        ]));
    }

    private static function getStatusDefaults(): array
    {
        return ['dataTime' => 0, 'basis' => '', 'armoryTime' => 0, 'walk' => null, 'tooltips' => 0, 'icons' => 0];
    }
}
