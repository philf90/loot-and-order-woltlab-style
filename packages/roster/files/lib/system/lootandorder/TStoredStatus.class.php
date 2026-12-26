<?php

namespace wcf\system\lootandorder;

use wcf\system\registry\RegistryHandler;
use wcf\util\JSON;

/**
 * Letztes Ergebnis eines Abgleichs in der Registry, für die ACP-Übersicht. Die nutzende Klasse nennt den Eintrag in
 * `REGISTRY_STATUS`. Bis 0.25.0 stand derselbe Code in fünf Klassen.
 *
 * @license MIT
 */
trait TStoredStatus
{
    /**
     * Zuletzt gelesener bzw. geschriebener Status dieser Anfrage. RegistryHandler::set() aktualisiert den eigenen Cache nicht,
     * solange für das Paket noch kein Eintrag geladen war.
     */
    private static ?array $status = null;

    /**
     * Ergebnis des letzten Laufs oder null.
     */
    public static function getStatus(): ?array
    {
        if (self::$status !== null) {
            return self::$status;
        }

        $value = RegistryHandler::getInstance()->get('de.pf90.lootandorder.roster', self::REGISTRY_STATUS);
        if ($value === null) {
            return null;
        }
        $data = JSON::decode($value, true);
        self::$status = \is_array($data) ? $data + self::getStatusDefaults() : null;

        return self::$status;
    }

    /**
     * Werte für Felder, die Einträge älterer Versionen nicht haben.
     */
    private static function getStatusDefaults(): array
    {
        return [];
    }

    private static function storeStatus(array $status): array
    {
        RegistryHandler::getInstance()->set('de.pf90.lootandorder.roster', self::REGISTRY_STATUS, JSON::encode($status));
        self::$status = $status;

        return $status;
    }
}
