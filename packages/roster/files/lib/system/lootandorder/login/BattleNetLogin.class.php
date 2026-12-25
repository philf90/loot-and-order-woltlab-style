<?php

namespace wcf\system\lootandorder\login;

/**
 * Regeln der Anmeldung und Registrierung mit Battle.net (E7, Roster 0.16.0, `docs/battlenet-login-plan.md`).
 * Reine Logik ohne Core und Datenbank (Logiktest `tests/roster/battlenet-login-test.php`).
 *
 * Zwei Wege zum Forenkonto (Plan Abschnitt 3):
 * - Modell A: Konto wurde über Battle.net registriert, `wcf1_user.authData` = `lootAndOrderBattleNet:<region>:<id>`,
 *   kein Passwort. Meldet sich immer mit Battle.net an, auch wenn der Schalter aus ist (sonst ausgesperrt, 4.1 Nr. 3)
 *   und wie bei den Anbietern des Core ohne zweiten Faktor (Befund 3).
 * - Modell B: bestehendes Konto mit Roster-Verknüpfung (`wcf1_lootandorder_battlenet_account`). Nur bei
 *   eingeschaltetem Schalter und nicht für Konten mit Administrationszugang oder aktivem zweiten Faktor (D3).
 *
 * @license MIT
 */
final class BattleNetLogin
{
    /**
     * Name des Anbieters. „Passwort vergessen“ leitet Konten mit `authData` zum Controller
     * `ucfirst(<anbieter>) . 'Auth'` weiter (Befund 10): `LootAndOrderBattleNetAuth`.
     */
    public const PROVIDER = 'lootAndOrderBattleNet';

    public const LOGIN = 'login';

    public const REGISTER = 'register';

    /** Konto gefunden (Modell B), aber Administrationszugang oder zweiter Faktor (D3). */
    public const EXCLUDED = 'excluded';

    /** Schalter aus und kein Konto aus Modell A. */
    public const DISABLED = 'disabled';

    private function __construct()
    {
    }

    /**
     * Wert für `wcf1_user.authData`. Die Region gehört dazu, weil nicht belegt ist, dass Konto-IDs regionsübergreifend
     * eindeutig sind (Plan Abschnitt 8).
     */
    public static function getAuthData(string $region, string $accountID): string
    {
        return self::PROVIDER . ':' . $region . ':' . $accountID;
    }

    /**
     * Ob `authData` aus dieser Anmeldung stammt (Präfix des Anbieters).
     */
    public static function isOwnAuthData(string $authData): bool
    {
        return \str_starts_with($authData, self::PROVIDER . ':');
    }

    /**
     * Entscheidet, was mit einer erfolgreichen Battle.net-Anmeldung geschieht (Plan 4.2 Schritte 4–7).
     *
     * @param bool $enabled Option `lootandorder_battlenet_login`
     * @param int $authDataUserID Benutzer mit passendem `authData` (Modell A), 0 = keiner
     * @param array{userID: int, administrative: bool, multifactor: bool}|null $rosterUser Benutzer aus der
     *        Roster-Verknüpfung (Modell B), null = keiner
     * @return array{result: string, userID: int}
     */
    public static function resolve(bool $enabled, int $authDataUserID, ?array $rosterUser): array
    {
        if ($authDataUserID > 0) {
            return ['result' => self::LOGIN, 'userID' => $authDataUserID];
        }
        if (!$enabled) {
            return ['result' => self::DISABLED, 'userID' => 0];
        }
        if ($rosterUser !== null && $rosterUser['userID'] > 0) {
            if ($rosterUser['administrative'] || $rosterUser['multifactor']) {
                return ['result' => self::EXCLUDED, 'userID' => $rosterUser['userID']];
            }

            return ['result' => self::LOGIN, 'userID' => $rosterUser['userID']];
        }

        return ['result' => self::REGISTER, 'userID' => 0];
    }

    /**
     * Ob die Charakterliste bei der Anmeldung aufgefrischt wird: nur wenn das Battle.net-Konto im Roster mit genau
     * diesem Benutzer verknüpft ist. Wer bei Modell A auf „Meine Charaktere“ getrennt hat, bleibt getrennt (Plan 4.3).
     */
    public static function shouldRefreshLink(int $loginUserID, ?int $rosterUserID): bool
    {
        return $loginUserID > 0 && $rosterUserID === $loginUserID;
    }

    /**
     * Ob eine Registrierung mit diesem Battle.net-Konto noch zulässig ist (erneute Prüfung beim Speichern, falls das
     * Konto inzwischen anderweitig vergeben wurde; Plan 4.3 „ein Battle.net-Konto gehört höchstens einem Forenkonto“).
     */
    public static function canRegister(int $authDataUserID, ?int $rosterUserID): bool
    {
        return $authDataUserID === 0 && $rosterUserID === null;
    }

    /**
     * BattleTag aus `/oauth/userinfo` nur zur Anzeige auf der Registrierungsseite („Dein Battle.net-Konto Name#1234 ist
     * verbunden.“, Wunsch des Inhabers 2026-12-13). Leer, wenn das Feld fehlt, kein Text ist, leer ist, länger als
     * 64 Zeichen ist oder Steuerzeichen enthält. Escaping übernimmt das Template; gespeichert wird die BattleTag nicht.
     */
    public static function displayBattleTag(mixed $value): string
    {
        if (!\is_string($value)) {
            return '';
        }
        $value = \trim($value);
        if ($value === '' || \mb_strlen($value) > 64 || \preg_match('/[\p{Cc}\p{Cf}]/u', $value) !== 0) {
            return '';
        }

        return $value;
    }

    /**
     * Vorschlag für den Benutzernamen (D5): Name des Gildencharakters mit der höchsten Stufe (bei gleicher Stufe der
     * alphabetisch erste Name), sonst leer. Ist der Name für die Registrierung nicht nutzbar (`$isUsable`, z. B. zu
     * kurz, nicht erlaubt oder vergeben), bleibt das Feld leer. Die BattleTag wird dafür nie verwendet (sie würde als
     * Benutzername öffentlich).
     *
     * @param list<array{blizzardCharacterID: int, name: string, level: int}> $characters Charaktere des Kontos
     * @param list<int> $guildCharacterIDs blizzardCharacterIDs mit Gildenrang
     * @param callable(string): bool $isUsable
     */
    public static function suggestUsername(array $characters, array $guildCharacterIDs, callable $isUsable): string
    {
        $guild = \array_flip($guildCharacterIDs);
        $best = null;
        foreach ($characters as $character) {
            if (!isset($guild[$character['blizzardCharacterID']])) {
                continue;
            }
            $name = \trim($character['name']);
            if ($name === '') {
                continue;
            }
            if (
                $best === null
                || $character['level'] > $best['level']
                || ($character['level'] === $best['level'] && \strcmp($name, $best['name']) < 0)
            ) {
                $best = ['name' => $name, 'level' => $character['level']];
            }
        }

        if ($best === null || !$isUsable($best['name'])) {
            return '';
        }

        return $best['name'];
    }

    /**
     * Inhalt (Payload) eines `id_token` (JWT) ohne Prüfung der Signatur, nur für die Erfassung der Feldnamen (4.8).
     * Gibt null zurück, wenn der Wert kein JWT mit JSON-Objekt als Inhalt ist.
     */
    public static function decodeIdTokenPayload(#[\SensitiveParameter] mixed $idToken): ?array
    {
        if (!\is_string($idToken) || \substr_count($idToken, '.') !== 2) {
            return null;
        }
        $payload = \explode('.', $idToken)[1];
        if ($payload === '' || !\preg_match('/^[A-Za-z0-9_-]+={0,2}$/', $payload)) {
            return null;
        }
        $json = \base64_decode(\strtr($payload, '-_', '+/'), true);
        if ($json === false) {
            return null;
        }
        try {
            $data = \json_decode($json, true, 16, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        return \is_array($data) && !\array_is_list($data) ? $data : null;
    }
}
