<?php
// Test (R1, Etappe 1): Zugangstoken, Client-Geheimnis und Statusschlüssel stehen nach einem Fehler nicht im
// Fehlerprotokoll. Läuft gegen eine lokale Testinstanz mit installiertem Roster- und Bewerbungs-Paket und nutzt die
// echte Protokollfunktion des Core (logThrowable) mit einer eigenen Datei. HTTP über Guzzles MockHandler; wo die
// Bewerbungen einen eigenen Client anlegen, zeigt der Proxy auf einen geschlossenen lokalen Port. Es geht keine Anfrage
// an Blizzard.
// Aufruf (als Webserver-Benutzer, z. B. www-data):
//   php tests/roster/log-secrets-test.php /var/www/wsc
declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use wcf\action\AbstractOauth2AuthAction;
use wcf\action\LootAndOrderApplicationAuthAction;
use wcf\action\LootAndOrderBattleNetAction;
use wcf\action\LootAndOrderBattleNetAuthAction;
use wcf\system\lootandorder\application\ApplicationRules;
use wcf\system\lootandorder\application\ApplicationService;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\user\authentication\oauth\Success;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
if ($wscDir === '' || !is_file($wscDir . '/global.php')) {
    fwrite(STDERR, "usage: php tests/roster/log-secrets-test.php <wsc-dir>\n");
    exit(2);
}

// erfundene Werte
const TEST_CLIENT_ID = 'test-client-id-4711';
const TEST_CLIENT_SECRET = 'test-secret-0815-geheim';
const USER_TOKEN = 'EUtoken4711nutzer';
const APP_TOKEN = 'EUtoken0815app';
const ACCOUNT_ID = '987654321012';
define('LOOTANDORDER_CLIENT_ID', TEST_CLIENT_ID);
define('LOOTANDORDER_CLIENT_SECRET', TEST_CLIENT_SECRET);
define('LOOTANDORDER_REGION', 'eu');
define('LOOTANDORDER_NAMESPACE_PROFILE', 'profile-forever-eu');
define('PROXY_SERVER_HTTP', 'http://127.0.0.1:9');

chdir($wscDir);
$completed = false;
register_shutdown_function(static function () use (&$completed): void {
    if (!$completed) {
        fwrite(STDERR, "log-secrets-test: aborted before the summary\n");
        exit(1);
    }
});
require $wscDir . '/global.php';

$checks = 0;
$failed = 0;
$check = static function (bool $ok, string $label) use (&$checks, &$failed): void {
    $checks++;
    if (!$ok) {
        $failed++;
        echo "FAIL: {$label}\n";
    }
};

$statusKey = str_repeat('ab12', 10);
$logFile = tempnam(sys_get_temp_dir(), 'lo-log-');
/** Sucht die Werte im Protokoll; $frame muss vorkommen, sonst prüfte der Test einen anderen Fehler als gemeint. */
$scan = static function (string $label, string $log, string $frame) use ($check, $statusKey): void {
    $check(str_contains($log, $frame), "{$label}: frame {$frame} in the log");
    foreach ([
        'user token' => USER_TOKEN,
        'app token' => APP_TOKEN,
        'client secret' => TEST_CLIENT_SECRET,
        'basic auth' => base64_encode(TEST_CLIENT_ID . ':' . TEST_CLIENT_SECRET),
        'status key' => $statusKey,
        'account id' => ACCOUNT_ID,
    ] as $what => $value) {
        $count = substr_count($log, $value);
        $check($count === 0, "{$label}: {$what} {$count}x in the log");
    }
};
/** Führt den Aufruf aus, protokolliert die erwartete Exception wie der Core und prüft das Protokoll. */
$logged = static function (string $label, callable $call, string $frame) use ($check, $logFile, $scan): void {
    file_put_contents($logFile, '');
    try {
        $call();
        $check(false, "{$label}: exception expected");

        return;
    } catch (\Throwable $e) {
        \wcf\functions\exception\logThrowable($e, $logFile);
    }
    $scan("{$label} ({$e->getMessage()})", file_get_contents($logFile), $frame);
};
$httpClient = static fn (Response|\Throwable ...$responses): Client
    => new Client(['handler' => HandlerStack::create(new MockHandler($responses))]);
$apiClient = static function (Response|\Throwable ...$responses) use ($httpClient): BlizzardApiClient {
    $client = new BlizzardApiClient();
    (new ReflectionProperty(BlizzardApiClient::class, 'httpClient'))->setValue($client, $httpClient(...$responses));

    return $client;
};
$invoke = static fn (object $object, string $method, mixed ...$args): mixed
    => (new ReflectionMethod($object, $method))->invoke($object, ...$args);
$unavailable = new Response(503, [], 'unavailable');
$userInfo = new Response(200, [], json_encode(['sub' => ACCOUNT_ID, 'battletag' => 'Test#1']));
$connectError = new ConnectException('cURL error 28: timed out', new Request('GET', 'https://eu.api.blizzard.com/'));

$appToken = new ReflectionProperty(BlizzardApiClient::class, 'appToken');
$appToken->setValue(null, ['token' => APP_TOKEN, 'expires' => TIME_NOW + 7200, 'clientId' => hash('sha256', TEST_CLIENT_ID)]);

// API-Client
foreach (['503' => $unavailable, 'timeout' => $connectError, 'broken JSON' => new Response(200, [], '{"x":')] as $name => $response) {
    $logged("client getUserInfo, {$name}", static fn () => $apiClient($response)->getUserInfo(USER_TOKEN), 'getUserInfo');
    $logged("client getUserAccountProfile, {$name}", static fn () => $apiClient($response)->getUserAccountProfile(USER_TOKEN), 'getUserAccountProfile');
    $logged("client getCharacterProfile, {$name}", static fn () => $apiClient($response)->getCharacterProfile('m01'), 'getCharacterProfile');
}
// Antwort bricht mitten im Token ab: Die Meldung des Core enthielte den Anfang der Antwort
$truncated = static fn (string $token): Response => new Response(200, [], '{"access_token":"' . $token . '","token_ty');
$appToken->setValue(null, ['token' => 'x', 'expires' => 0, 'clientId' => '']);
$logged('client getAppToken, truncated response', static fn () => $apiClient($truncated(APP_TOKEN))->getAppToken(), 'getAppToken');
$appToken->setValue(null, ['token' => APP_TOKEN, 'expires' => TIME_NOW + 7200, 'clientId' => hash('sha256', TEST_CLIENT_ID)]);

$stateKey = (new ReflectionClassConstant(AbstractOauth2AuthAction::class, 'STATE'))->getValue();

// Aktionen von Roster und Bewerbungen: Code gegen Token tauschen, danach Konto lesen
foreach ([LootAndOrderBattleNetAction::class, LootAndOrderBattleNetAuthAction::class, LootAndOrderApplicationAuthAction::class] as $class) {
    $name = substr($class, strrpos($class, '\\') + 1);
    foreach (['503' => $unavailable, 'truncated response' => $truncated(USER_TOKEN)] as $case => $response) {
        $action = new $class();
        (new ReflectionProperty(AbstractOauth2AuthAction::class, 'httpClient'))->setValue($action, $httpClient($response));
        WCF::getSession()->register($stateKey, 'state');
        $logged("{$name} getAccessToken, {$case}", static fn () => $invoke($action, 'getAccessToken', new Success('code', 'state')), 'getAccessToken');
    }
    $token = ['access_token' => USER_TOKEN, 'id_token' => USER_TOKEN . '.x.y'];
    if ($class === LootAndOrderApplicationAuthAction::class) {
        // legt den Client selbst an; der Proxy lehnt die Verbindung ab
        $logged("{$name} getUser", static fn () => $invoke(new $class(), 'getUser', $token), 'getUserInfo');
        continue;
    }
    $action = new $class();
    (new ReflectionProperty($class, 'apiClient'))->setValue($action, $apiClient($userInfo, $unavailable));
    if ($class === LootAndOrderBattleNetAuthAction::class) {
        // ab 0.21.0 läuft die Anmeldung weiter; die Aktion schreibt den Fehler selbst ins Protokoll des Core
        $coreLog = WCF_DIR . 'log/' . gmdate('Y-m-d', TIME_NOW) . '.txt';
        $size = is_file($coreLog) ? filesize($coreLog) : 0;
        $invoke($action, 'getUser', $token);
        $scan("{$name} getUser, profile 503", (string)file_get_contents($coreLog, offset: $size), 'readAccountProfile');
        continue;
    }
    $logged("{$name} getUser, profile 503", static fn () => $invoke($action, 'getUser', $token), 'readAccountProfile');
}

// Statusschlüssel und Konto-ID der Bewerbungen
$db = new ReflectionProperty(WCF::class, 'dbObj');
$original = $db->getValue();
$db->setValue(null, null);
$logged('findByToken, database error', static fn () => ApplicationService::findByToken($statusKey), 'findByToken');
$db->setValue(null, $original);
$logged('hashAccount, empty secret', static fn () => ApplicationRules::hashAccount('eu', ACCOUNT_ID, ''), 'hashAccount');

unlink($logFile);
$completed = true;
echo "log-secrets: {$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
