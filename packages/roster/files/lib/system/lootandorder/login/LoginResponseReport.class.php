<?php

namespace wcf\system\lootandorder\login;

use wcf\system\lootandorder\ResponseShape;
use wcf\system\registry\RegistryHandler;
use wcf\util\JSON;

/**
 * Feldnamen und Typen der Antworten bei der Anmeldung mit Battle.net, ohne Werte (Plan 4.8): `/oauth/userinfo` und der
 * Inhalt des `id_token` aus der Token-Antwort, falls vorhanden. Klärt, ob Battle.net eine E-Mail-Adresse liefert
 * (Befund 7). Nur der letzte Stand, ohne Bezug zu einem Benutzer; sichtbar in der ACP-Übersicht.
 *
 * @license MIT
 */
final class LoginResponseReport
{
    private const REGISTRY_PACKAGE = 'de.pf90.lootandorder.roster';

    private const REGISTRY_KEY = 'loginResponseShape';

    private function __construct()
    {
    }

    /**
     * @param array $userInfo Antwort von /oauth/userinfo
     * @param array|null $idTokenPayload Inhalt des id_token (BattleNetLogin::decodeIdTokenPayload()), null = keiner
     * @param bool $idTokenPresent ob die Token-Antwort ein Feld `id_token` hatte
     */
    public static function save(
        array $userInfo,
        #[\SensitiveParameter] ?array $idTokenPayload,
        bool $idTokenPresent,
        int $time
    ): void {
        RegistryHandler::getInstance()->set(
            self::REGISTRY_PACKAGE,
            self::REGISTRY_KEY,
            JSON::encode(self::build($userInfo, $idTokenPayload, $idTokenPresent, $time))
        );
    }

    /**
     * Ohne Core testbar (nutzt nur ResponseShape).
     *
     * @return array{time: int, userInfo: array, idTokenPresent: bool, idToken: ?array, emailFields: list<string>}
     */
    public static function build(
        array $userInfo,
        #[\SensitiveParameter] ?array $idTokenPayload,
        bool $idTokenPresent,
        int $time
    ): array {
        $userInfoShape = ResponseShape::describe($userInfo);
        $idTokenShape = $idTokenPayload === null ? null : ResponseShape::describe($idTokenPayload);

        $emailFields = [];
        foreach (['userinfo' => $userInfoShape, 'id_token' => $idTokenShape] as $source => $shape) {
            foreach (\array_keys($shape['keys'] ?? []) as $key) {
                if (\preg_match('/e[-_]?mail/i', (string)$key)) {
                    $emailFields[] = $source . '.' . $key;
                }
            }
        }

        return [
            'time' => $time,
            'userInfo' => $userInfoShape,
            'idTokenPresent' => $idTokenPresent,
            'idToken' => $idTokenShape,
            'emailFields' => $emailFields,
        ];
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
