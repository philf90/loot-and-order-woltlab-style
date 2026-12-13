<?php
// Logiktest für BattleNetLogin und LoginResponseReport::build() (Anmeldung mit Battle.net ab 0.16.0,
// docs/battlenet-login-plan.md), ohne Core.
// Aufruf: php tests/roster/battlenet-login-test.php [<lib-Verzeichnis>]   (Exit-Code 0 = alle Prüfungen bestanden)
declare(strict_types=1);

$lib = $argv[1] ?? __DIR__ . '/../../packages/roster/files/lib';
require $lib . '/system/lootandorder/ResponseShape.class.php';
require $lib . '/system/lootandorder/login/BattleNetLogin.class.php';
require $lib . '/system/lootandorder/login/LoginResponseReport.class.php';

use wcf\system\lootandorder\login\BattleNetLogin;
use wcf\system\lootandorder\login\LoginResponseReport;

$checks = 0;
$failed = 0;
$check = static function (bool $ok, string $label) use (&$checks, &$failed): void {
    $checks++;
    if (!$ok) {
        $failed++;
        echo "FAIL: {$label}\n";
    }
};

// authData: Anbietername passt zum Controller LootAndOrderBattleNetAuth (Befund 10: ucfirst(<anbieter>) . 'Auth')
$check(BattleNetLogin::getAuthData('eu', '12345') === 'lootAndOrderBattleNet:eu:12345', 'authData format provider:region:id');
$check(ucfirst(BattleNetLogin::PROVIDER) . 'Auth' === 'LootAndOrderBattleNetAuth', 'provider name matches controller');
$authData = BattleNetLogin::getAuthData('eu', '1');
$check(mb_substr($authData, 0, mb_strpos($authData, ':')) === BattleNetLogin::PROVIDER, 'User::getAuthProvider() logic yields provider');
$check(BattleNetLogin::isOwnAuthData('lootAndOrderBattleNet:eu:1'), 'own authData recognised');
$check(!BattleNetLogin::isOwnAuthData('github:1') && !BattleNetLogin::isOwnAuthData('') && !BattleNetLogin::isOwnAuthData('lootAndOrderBattleNetX:1'), 'foreign/empty authData not own');

// resolve(): Plan 4.2 Schritte 4–7, D3, Schalter 4.1 Nr. 3
$plain = ['userID' => 7, 'administrative' => false, 'multifactor' => false];
$admin = ['userID' => 8, 'administrative' => true, 'multifactor' => false];
$mfa = ['userID' => 9, 'administrative' => false, 'multifactor' => true];
$r = static fn (bool $on, int $a, ?array $b): array => BattleNetLogin::resolve($on, $a, $b);
$check($r(true, 5, null) === ['result' => 'login', 'userID' => 5], 'model A: login');
$check($r(false, 5, null) === ['result' => 'login', 'userID' => 5], 'model A: login even when switched off');
$check($r(true, 5, $plain) === ['result' => 'login', 'userID' => 5], 'authData wins over roster link');
$check($r(true, 5, $admin) === ['result' => 'login', 'userID' => 5], 'model A not affected by D3 of the roster user');
$check($r(true, 0, $plain) === ['result' => 'login', 'userID' => 7], 'model B: login');
$check($r(true, 0, $admin) === ['result' => 'excluded', 'userID' => 8], 'model B: administrator excluded (D3)');
$check($r(true, 0, $mfa) === ['result' => 'excluded', 'userID' => 9], 'model B: second factor excluded (D3)');
$check($r(false, 0, $plain) === ['result' => 'disabled', 'userID' => 0], 'model B: switched off');
$check($r(false, 0, $admin) === ['result' => 'disabled', 'userID' => 0], 'switched off before exclusion (no hint about the account)');
$check($r(true, 0, null) === ['result' => 'register', 'userID' => 0], 'unknown: register');
$check($r(false, 0, null) === ['result' => 'disabled', 'userID' => 0], 'unknown and switched off: no registration');
$check($r(true, 0, ['userID' => 0, 'administrative' => false, 'multifactor' => false]) === ['result' => 'register', 'userID' => 0], 'roster entry without user: register');

// Auffrischen nur bei Verknüpfung mit genau diesem Benutzer (Plan 4.3)
$check(BattleNetLogin::shouldRefreshLink(5, 5), 'refresh: linked to same user');
$check(!BattleNetLogin::shouldRefreshLink(5, null), 'no refresh: unlinked on "My Characters" (model A)');
$check(!BattleNetLogin::shouldRefreshLink(5, 6), 'no refresh: linked to another user');
$check(!BattleNetLogin::shouldRefreshLink(0, null) && !BattleNetLogin::shouldRefreshLink(0, 0), 'no refresh without user');

// erneute Prüfung beim Speichern der Registrierung (ein Battle.net-Konto je Forenkonto)
$check(BattleNetLogin::canRegister(0, null), 'register: account unused');
$check(!BattleNetLogin::canRegister(3, null), 'register refused: authData in use');
$check(!BattleNetLogin::canRegister(0, 4), 'register refused: roster link in use');

// Benutzername (D5)
$chars = [
    ['blizzardCharacterID' => 1, 'name' => 'Twinkchen', 'level' => 60],
    ['blizzardCharacterID' => 2, 'name' => 'Gildenheld', 'level' => 42],
    ['blizzardCharacterID' => 3, 'name' => 'Abendrot', 'level' => 42],
    ['blizzardCharacterID' => 4, 'name' => 'Xo', 'level' => 10],
];
$valid = static fn (string $n): bool => mb_strlen($n) >= 3 && mb_strlen($n) <= 25;
$check(BattleNetLogin::suggestUsername($chars, [2, 3], $valid) === 'Abendrot', 'highest-level guild character, tie -> alphabetical');
$check(BattleNetLogin::suggestUsername($chars, [2], $valid) === 'Gildenheld', 'non-guild character ignored even with higher level');
$check(BattleNetLogin::suggestUsername($chars, [], $valid) === '', 'no guild character: empty');
$check(BattleNetLogin::suggestUsername([], [1], $valid) === '', 'no characters: empty');
$check(BattleNetLogin::suggestUsername($chars, [4], $valid) === '', 'invalid name (2 chars): empty');
$check(BattleNetLogin::suggestUsername($chars, [2, 3], static fn (string $n): bool => $n !== 'Abendrot') === '', 'best name unusable (taken): empty, no fallback');
$check(BattleNetLogin::suggestUsername([['blizzardCharacterID' => 5, 'name' => '  Umlautä ', 'level' => 1]], [5], $valid) === 'Umlautä', 'name trimmed, multibyte kept');
$check(BattleNetLogin::suggestUsername([['blizzardCharacterID' => 6, 'name' => '', 'level' => 60], ['blizzardCharacterID' => 7, 'name' => 'Leise', 'level' => 1]], [6, 7], $valid) === 'Leise', 'empty name skipped');
$called = [];
BattleNetLogin::suggestUsername($chars, [1, 2, 3], static function (string $n) use (&$called): bool {
    $called[] = $n;

    return true;
});
$check($called === ['Twinkchen'], 'validator called once with the best name only');

// id_token (4.8): nur Inhalt lesen, keine Prüfung
$b64 = static fn (array $d): string => rtrim(strtr(base64_encode(json_encode($d)), '+/', '-_'), '=');
$payload = ['sub' => '999', 'iss' => 'https://oauth.battle.net', 'battle_tag' => 'Test#1234', 'email' => 'x@example.invalid'];
$jwt = $b64(['alg' => 'RS256']) . '.' . $b64($payload) . '.c2ln';
$check(BattleNetLogin::decodeIdTokenPayload($jwt) === $payload, 'id_token payload decoded');
$check(BattleNetLogin::decodeIdTokenPayload(null) === null && BattleNetLogin::decodeIdTokenPayload(123) === null, 'id_token missing/not a string');
$check(BattleNetLogin::decodeIdTokenPayload('a.b') === null && BattleNetLogin::decodeIdTokenPayload('a.b.c.d') === null, 'id_token wrong segment count');
$check(BattleNetLogin::decodeIdTokenPayload('a.!!!.c') === null, 'id_token invalid base64url');
$check(BattleNetLogin::decodeIdTokenPayload('a.' . rtrim(base64_encode('not json'), '=') . '.c') === null, 'id_token payload not JSON');
$check(BattleNetLogin::decodeIdTokenPayload('a.' . $b64([1, 2]) . '.c') === null, 'id_token payload list rejected');

// LoginResponseReport: nur Feldnamen und Typen, keine Testwerte
$userInfo = ['sub' => '999', 'id' => 999, 'battletag' => 'Test#1234'];
$report = LoginResponseReport::build($userInfo, $payload, true, 1700000000);
$json = json_encode($report);
foreach (['999', 'Test#1234', 'x@example.invalid', 'oauth.battle.net'] as $value) {
    $check(!str_contains($json, $value), "report contains no value: {$value}");
}
$check(array_keys($report['userInfo']['keys']) === ['battletag', 'id', 'sub'], 'userinfo field names kept (sorted by ResponseShape)');
$check($report['userInfo']['keys']['id']['type'] === 'int' && $report['userInfo']['keys']['sub']['type'] === 'string', 'userinfo types kept');
$check($report['idTokenPresent'] === true && isset($report['idToken']['keys']['battle_tag']), 'id_token shape kept');
$check($report['emailFields'] === ['id_token.email'], 'email-related field found by name');
$none = LoginResponseReport::build($userInfo, null, false, 1);
$check($none['idToken'] === null && $none['idTokenPresent'] === false && $none['emailFields'] === [], 'no id_token: null, no email fields');
$mail = LoginResponseReport::build(['sub' => '1', 'e_mail' => 'a', 'email_verified' => true], null, true, 1);
$check($mail['emailFields'] === ['userinfo.e_mail', 'userinfo.email_verified'] && $mail['idTokenPresent'] === true, 'email variants in userinfo; unreadable id_token flagged');

// BattleTag nur zur Anzeige (0.16.2)
$check(BattleNetLogin::displayBattleTag('Name#1234') === 'Name#1234', 'battleTag: plain value kept');
$check(BattleNetLogin::displayBattleTag("  Näme#1  ") === 'Näme#1', 'battleTag: trimmed, umlaut kept');
$check(BattleNetLogin::displayBattleTag(null) === '' && BattleNetLogin::displayBattleTag(1234) === '' && BattleNetLogin::displayBattleTag(['a']) === '', 'battleTag: missing or not a string -> empty');
$check(BattleNetLogin::displayBattleTag('') === '' && BattleNetLogin::displayBattleTag('   ') === '', 'battleTag: empty -> empty');
$check(BattleNetLogin::displayBattleTag(str_repeat('a', 65)) === '' && BattleNetLogin::displayBattleTag(str_repeat('a', 64)) === str_repeat('a', 64), 'battleTag: more than 64 characters -> empty');
$check(BattleNetLogin::displayBattleTag("Name\n#1") === '' && BattleNetLogin::displayBattleTag("Name\u{202E}#1") === '', 'battleTag: control or format characters -> empty');
$check(BattleNetLogin::displayBattleTag('<b>x</b>#1') === '<b>x</b>#1', 'battleTag: markup left as text (escaped by the template)');

echo $failed === 0 ? "battlenet-login: {$checks} checks – OK\n" : "battlenet-login: {$failed} of {$checks} checks failed\n";
exit($failed === 0 ? 0 : 1);
