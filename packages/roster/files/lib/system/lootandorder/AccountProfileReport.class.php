<?php

namespace wcf\system\lootandorder;

use wcf\system\registry\RegistryHandler;
use wcf\util\JSON;

/**
 * Aufbau der letzten Antwort von /profile/user/wow (Battle.net-Verknüpfung), ohne Werte (ResponseShape):
 * Feldnamen, Typen, Zahl der Spielkonten und Charaktere sowie die Zahl der davon übernommenen Charaktere.
 * Belegt Phase-2-Prüfung 5 ohne personenbezogene Daten; sichtbar in der ACP-Übersicht. Überschreibt sich bei jeder
 * Verknüpfung (nur der letzte Stand, kein Bezug zu einem Benutzer).
 *
 * @license MIT
 */
final class AccountProfileReport
{
    private const REGISTRY_PACKAGE = 'de.pf90.lootandorder.roster';

    private const REGISTRY_KEY = 'accountProfileShape';

    /**
     * @param array|null $accountProfile Antwort von /profile/user/wow, null bei 404
     */
    public static function save(?array $accountProfile, int $accepted, int $time): void
    {
        $accounts = \is_array($accountProfile['wow_accounts'] ?? null) ? $accountProfile['wow_accounts'] : [];
        $characters = 0;
        foreach ($accounts as $account) {
            if (\is_array($account) && \is_array($account['characters'] ?? null)) {
                $characters += \count($account['characters']);
            }
        }

        RegistryHandler::getInstance()->set(self::REGISTRY_PACKAGE, self::REGISTRY_KEY, JSON::encode([
            'time' => $time,
            'notFound' => $accountProfile === null,
            'accounts' => \count($accounts),
            'characters' => $characters,
            'accepted' => $accepted,
            'shape' => $accountProfile === null ? null : ResponseShape::describe($accountProfile),
        ]));
    }

    public static function get(): ?array
    {
        $value = RegistryHandler::getInstance()->get(self::REGISTRY_PACKAGE, self::REGISTRY_KEY);
        if ($value === null) {
            return null;
        }
        $data = JSON::decode($value, true);

        return \is_array($data) ? $data : null;
    }
}
