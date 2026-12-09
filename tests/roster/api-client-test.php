<?php
// Test für BlizzardApiClient gegen eine lokale Testinstanz mit installiertem Roster-Paket: echte Registry, echte
// Core-Klassen (JSON, StringUtil); HTTP über Guzzles MockHandler, es geht keine Anfrage an Blizzard.
// Aufruf (als Webserver-Benutzer, z. B. www-data):
//   php tests/roster/api-client-test.php /var/www/wsc
// Zugangsdaten und Region setzt der Test selbst als Konstanten vor dem Laden von WoltLab (options.inc.php definiert
// nur, was noch fehlt); die ACP-Werte der Instanz werden dabei weder gelesen noch geändert. Teil 2 (ohne
// Zugangsdaten, ungültige Region) läuft als eigener Prozess. Der Registry-Eintrag `appToken` wird am Ende auf den
// vorherigen Stand zurückgesetzt. Nur für lokale Testinstanzen.
declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\BlizzardApiException;
use wcf\system\registry\RegistryHandler;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
$mode = $argv[2] ?? 'configured';
if ($wscDir === '' || !is_file($wscDir . '/global.php') || !in_array($mode, ['configured', 'unconfigured'], true)) {
    fwrite(STDERR, "usage: php tests/roster/api-client-test.php <wsc-dir>\n");
    exit(2);
}

// erfundene Werte; das Secret darf in keiner Meldung, keinem Registry-Eintrag und keiner Anfrage außer im
// Basic-Auth-Kopf der Token-Anfrage auftauchen
const TEST_CLIENT_ID = 'test-client-id-4711';
const TEST_CLIENT_SECRET = 'test-secret-0815-geheim';
if ($mode === 'configured') {
    define('LOOTANDORDER_CLIENT_ID', ' ' . TEST_CLIENT_ID . ' ');
    define('LOOTANDORDER_CLIENT_SECRET', TEST_CLIENT_SECRET);
    define('LOOTANDORDER_REGION', 'us');
    define('LOOTANDORDER_NAMESPACE_PROFILE', 'profile-forever-us');
} else {
    define('LOOTANDORDER_CLIENT_ID', '');
    define('LOOTANDORDER_CLIENT_SECRET', '   ');
    define('LOOTANDORDER_REGION', 'xx');
}

chdir($wscDir);
// Fehler beim Laden von WoltLab beendet der Fehlerhandler des Core mit Exit-Code 0: ohne Zusammenfassung Fehlschlag
$completed = false;
register_shutdown_function(static function () use (&$completed): void {
    if (!$completed) {
        fwrite(STDERR, "api-client-test: aborted before the summary\n");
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

const REGISTRY_PACKAGE = 'de.pf90.lootandorder.roster';
const REGISTRY_FIELD = 'appToken';
$registry = RegistryHandler::getInstance();
$tokenProperty = new ReflectionProperty(BlizzardApiClient::class, 'appToken');
$registryCache = new ReflectionProperty(RegistryHandler::class, 'cache');

/** Neue PHP-Anfrage nachstellen: Registry schreiben, Caches leeren (nächstes get() liest aus der Datenbank). */
$newRequest = static function () use ($registry, $tokenProperty, $registryCache): void {
    $registry->shutdown();
    $registryCache->setValue($registry, []);
    $tokenProperty->setValue(null, null);
};
$storedRow = static function (): ?string {
    $statement = WCF::getDB()->prepare(
        'SELECT r.fieldValue FROM wcf1_registry r
           JOIN wcf1_package p ON p.packageID = r.packageID
          WHERE p.package = ? AND r.field = ?'
    );
    $statement->execute([REGISTRY_PACKAGE, REGISTRY_FIELD]);
    $value = $statement->fetchSingleColumn();

    return $value === false ? null : $value;
};

/**
 * Client mit vorgegebenen Antworten; $history sammelt die gesendeten Anfragen.
 *
 * @param list<Response|\Throwable> $responses
 */
$makeClient = static function (array $responses, ?array &$history) : BlizzardApiClient {
    $history = [];
    $stack = HandlerStack::create(new MockHandler($responses));
    $stack->push(Middleware::history($history));
    $client = new BlizzardApiClient();
    (new ReflectionProperty(BlizzardApiClient::class, 'httpClient'))->setValue($client, new Client(['handler' => $stack]));

    return $client;
};
$json = static fn (int $status, mixed $body): Response
    => new Response($status, ['Content-Type' => 'application/json'], is_string($body) ? $body : json_encode($body));
$tokenResponse = static fn (string $token, mixed $expiresIn = 86399): Response
    => $json(200, ['access_token' => $token, 'token_type' => 'bearer', 'expires_in' => $expiresIn, 'sub' => 'x']);
/** Fängt die erwartete Exception; null, wenn keine geworfen wurde. */
$catch = static function (callable $call): ?BlizzardApiException {
    try {
        $call();
    } catch (BlizzardApiException $e) {
        return $e;
    }

    return null;
};
/** Kein Zugangsdaten- oder Token-Text in Meldung und Vorgängern. */
$clean = static function (?\Throwable $e, string ...$secrets): bool {
    for (; $e !== null; $e = $e->getPrevious()) {
        foreach ([TEST_CLIENT_SECRET, base64_encode(TEST_CLIENT_ID . ':' . TEST_CLIENT_SECRET), ...$secrets] as $s) {
            if (str_contains($e->getMessage(), $s)) {
                return false;
            }
        }
    }

    return true;
};
$storeToken = static function (array $value) use ($registry, $newRequest): void {
    $registry->set(REGISTRY_PACKAGE, REGISTRY_FIELD, json_encode($value));
    $newRequest();
};
$clientHash = hash('sha256', TEST_CLIENT_ID);

$original = $registry->get(REGISTRY_PACKAGE, REGISTRY_FIELD);
try {
    if ($mode === 'unconfigured') {
        // ---- Teil 2: ohne Zugangsdaten ----
        $check(!BlizzardApiClient::isConfigured(), 'unconfigured: empty id / blank secret');
        $check(BlizzardApiClient::getRegion() === 'eu', 'unconfigured: invalid region falls back to eu');
        // auch ein noch gültiges Token aus der Registry wird ohne Client-ID nicht verwendet (Hash passt nicht)
        $storeToken(['token' => 'tok-left-over', 'expires' => TIME_NOW + 3600, 'clientId' => $clientHash]);
        $client = $makeClient([], $history);
        $e = $catch(static fn () => $client->getCharacterProfile('m01'));
        $check($e !== null && $e->getMessage() === 'Blizzard API client is not configured', 'unconfigured: exception');
        $check($history === [], 'unconfigured: no request sent');
    } else {
        // ---- Teil 1: Token-Zwischenspeicher ----
        $check(BlizzardApiClient::isConfigured(), 'configured');
        $check(BlizzardApiClient::getClientId() === TEST_CLIENT_ID, 'client id trimmed');
        $check(BlizzardApiClient::getRegion() === 'us', 'region from option');

        $registry->delete(REGISTRY_PACKAGE, REGISTRY_FIELD);
        $newRequest();
        $check($storedRow() === null, 'start: no stored token');

        // 1) kein Token gespeichert: Client-Credentials-Anfrage
        $client = $makeClient([$tokenResponse('tok-1'), $json(200, ['id' => 1])], $history);
        $profile = $client->getCharacterProfile('m01');
        $check($profile === ['id' => 1], 'fetch: profile returned');
        $check(count($history) === 2, 'fetch: token + profile request');
        /** @var Request $tokenRequest */
        $tokenRequest = $history[0]['request'];
        $check($tokenRequest->getMethod() === 'POST', 'token: POST');
        $check((string)$tokenRequest->getUri() === 'https://oauth.battle.net/token', 'token: URL');
        $check(
            $tokenRequest->getHeaderLine('Authorization') === 'Basic ' . base64_encode(TEST_CLIENT_ID . ':' . TEST_CLIENT_SECRET),
            'token: Basic auth with trimmed id and secret'
        );
        $check($tokenRequest->getHeaderLine('Content-Type') === 'application/x-www-form-urlencoded', 'token: content type');
        $check((string)$tokenRequest->getBody() === 'grant_type=client_credentials', 'token: body');
        $apiRequest = $history[1]['request'];
        $check($apiRequest->getMethod() === 'GET', 'api: GET');
        $check(
            (string)$apiRequest->getUri() === 'https://us.api.blizzard.com/profile/wow/character/m01?namespace=profile-forever-us',
            'api: URL with region and namespace'
        );
        $check($apiRequest->getHeaderLine('Authorization') === 'Bearer tok-1', 'api: bearer token');
        $check($apiRequest->getHeaderLine('Accept') === 'application/json', 'api: accept header');
        $check(!str_contains((string)$apiRequest->getUri() . implode('', array_merge(...array_values($apiRequest->getHeaders()))), TEST_CLIENT_SECRET), 'api: secret not sent');

        // 2) zweiter Abruf in derselben Anfrage: kein neues Token. RegistryHandler::set() schreibt erst beim Shutdown und
        //    aktualisiert seinen Cache nur, wenn für das Paket schon Einträge geladen waren; ohne Einträge liefert get()
        //    in derselben Anfrage weiter null. Nachgestellt durch Leeren des Registry-Caches ohne Schreiben.
        $registryCache->setValue($registry, []);
        $check($registry->get(REGISTRY_PACKAGE, REGISTRY_FIELD) === null, 'same request: registry does not return the new token yet');
        $client = $makeClient([$json(200, ['id' => 2])], $history);
        $client->getCharacterProfile('m02');
        $check(count($history) === 1 && $history[0]['request']->getHeaderLine('Authorization') === 'Bearer tok-1', 'same request: token reused');

        // 3) gespeichert in der Registry: Token, Ablauf, Hash der Client-ID; kein Secret, keine Client-ID im Klartext
        $newRequest();
        $row = $storedRow();
        $stored = $row !== null ? json_decode($row, true) : null;
        $check(is_array($stored) && array_keys($stored) === ['token', 'expires', 'clientId'], 'registry: stored keys');
        $check(($stored['token'] ?? null) === 'tok-1', 'registry: token');
        $check(($stored['expires'] ?? null) === TIME_NOW + 86399, 'registry: expires = now + expires_in');
        $check(($stored['clientId'] ?? null) === $clientHash, 'registry: client id hashed');
        $check($row !== null && !str_contains($row, TEST_CLIENT_SECRET) && !str_contains($row, TEST_CLIENT_ID), 'registry: no secret or raw id');

        // 4) neue Anfrage: Token aus der Registry, keine Token-Anfrage
        $client = $makeClient([$json(200, ['id' => 3])], $history);
        $client->getCharacterProfile('m03');
        $check(count($history) === 1 && $history[0]['request']->getHeaderLine('Authorization') === 'Bearer tok-1', 'next request: token from registry');

        // 5) Ablaufgrenze: mehr als 300 s Rest → weiterverwenden; genau 300 s → erneuern
        $storeToken(['token' => 'tok-301', 'expires' => TIME_NOW + 301, 'clientId' => $clientHash]);
        $client = $makeClient([], $history);
        $check($client->getAppToken() === 'tok-301' && $history === [], 'expiry: 301 s left → cached');
        $storeToken(['token' => 'tok-300', 'expires' => TIME_NOW + 300, 'clientId' => $clientHash]);
        $client = $makeClient([$tokenResponse('tok-2')], $history);
        $check($client->getAppToken() === 'tok-2' && count($history) === 1, 'expiry: 300 s left → renewed');

        // 6) anderer API-Client (Client-ID geändert) oder kaputter Eintrag → neues Token
        $storeToken(['token' => 'tok-other', 'expires' => TIME_NOW + 3600, 'clientId' => hash('sha256', 'other-client')]);
        $client = $makeClient([$tokenResponse('tok-3')], $history);
        $check($client->getAppToken() === 'tok-3' && count($history) === 1, 'client id changed → renewed');
        foreach (
            [
                'missing clientId' => json_encode(['token' => 't', 'expires' => TIME_NOW + 3600]),
                'missing token' => json_encode(['expires' => TIME_NOW + 3600, 'clientId' => $clientHash]),
                'list' => '[]',
            ] as $label => $value
        ) {
            $registry->set(REGISTRY_PACKAGE, REGISTRY_FIELD, $value);
            $newRequest();
            $client = $makeClient([$tokenResponse('tok-' . $label)], $history);
            $check($client->getAppToken() === 'tok-' . $label && count($history) === 1, "broken entry ({$label}) → renewed");
        }
        // kein JSON im Registry-Eintrag: JSON::decode() des Core wirft
        $registry->set(REGISTRY_PACKAGE, REGISTRY_FIELD, 'kein json');
        $newRequest();
        $client = $makeClient([$tokenResponse('tok-nojson')], $history);
        $thrown = null;
        try {
            $token = $client->getAppToken();
        } catch (\Throwable $thrown) {
        }
        $check($thrown === null && ($token ?? null) === 'tok-nojson', 'registry entry not JSON → renewed');

        // 7) expires_in fehlt / kein int → 3600 s
        foreach (['missing' => null, 'string' => '86399'] as $label => $expiresIn) {
            $registry->delete(REGISTRY_PACKAGE, REGISTRY_FIELD);
            $newRequest();
            $body = ['access_token' => 'tok-exp-' . $label];
            if ($expiresIn !== null) {
                $body['expires_in'] = $expiresIn;
            }
            $client = $makeClient([$json(200, $body)], $history);
            $client->getAppToken();
            $newRequest();
            $stored = json_decode((string)$storedRow(), true);
            $check(($stored['expires'] ?? null) === TIME_NOW + 3600, "expires_in {$label} → 3600 s");
        }

        // 8) fehlerhafte Token-Antworten: Exception, nichts gespeichert, keine Zugangsdaten im Text
        foreach (
            [
                'no access_token' => $json(200, ['token_type' => 'bearer']),
                'empty access_token' => $json(200, ['access_token' => '']),
                'access_token not string' => $json(200, ['access_token' => 12345]),
                'token 404' => $json(404, ['error' => 'not_found']),
            ] as $label => $response
        ) {
            $registry->delete(REGISTRY_PACKAGE, REGISTRY_FIELD);
            $newRequest();
            $client = $makeClient([$response], $history);
            $e = $catch(static fn () => $client->getCharacterProfile('m01'));
            $check($e !== null && $e->getMessage() === 'Token response without access_token', "token {$label}: exception");
            $check(count($history) === 1, "token {$label}: no API request");
            $newRequest();
            $check($storedRow() === null, "token {$label}: nothing stored");
        }
        $client = $makeClient([$json(401, ['error' => 'invalid_client'])], $history);
        $e = $catch(static fn () => $client->getAppToken());
        $check($e !== null && $e->getMessage() === 'HTTP 401 for POST https://oauth.battle.net/token', 'token 401: message');
        $check($clean($e), 'token 401: no credentials in message chain');

        // ---- Teil 1b: Fehlerbehandlung der Abrufe (mit gültigem Token) ----
        $storeToken(['token' => 'tok-valid', 'expires' => TIME_NOW + 3600, 'clientId' => $clientHash]);
        $profileUrl = 'https://us.api.blizzard.com/profile/wow/character/m01';

        // 404 → null (unter Stufe 10, „Spieldaten teilen“ aus …), alle öffentlichen Abrufe
        $client = $makeClient(array_fill(0, 5, $json(404, ['code' => 404])), $history);
        $check($client->getCharacterProfile('m01') === null, '404: profile → null');
        $check($client->getCharacterStatus('m01') === null, '404: status → null');
        $check($client->getGuild('loot-and-order') === null, '404: guild → null');
        $check($client->getGuildRoster('loot-and-order') === null, '404: roster → null');
        $check($client->getUserAccountProfile('user-tok') === null, '404: account profile → null');
        $check(
            array_map(static fn (array $h): string => $h['request']->getUri()->getPath(), $history) === [
                '/profile/wow/character/m01',
                '/profile/wow/character/m01/status',
                '/data/wow/guild/loot-and-order',
                '/data/wow/guild/loot-and-order/roster',
                '/profile/user/wow',
            ],
            'paths of all endpoints'
        );
        $check($history[4]['request']->getHeaderLine('Authorization') === 'Bearer user-tok', 'account profile: user token, not app token');

        // Slug wird kodiert (kein Pfad-Ausbruch)
        $client = $makeClient([$json(404, [])], $history);
        $client->getCharacterProfile('../a b');
        $check($history[0]['request']->getUri()->getPath() === '/profile/wow/character/..%2Fa%20b', 'slug rawurlencoded');

        // andere 4xx und 5xx → Exception mit Status, ohne Query, ohne Token
        foreach ([401, 403, 429, 500, 503] as $status) {
            $client = $makeClient([new Response($status, [], "<html>\nFehlerseite-XYZ\n</html>")], $history);
            $e = $catch(static fn () => $client->getCharacterProfile('m01'));
            $check($e !== null, "HTTP {$status}: exception");
            // Format wie im ACP-Status: kein Antworttext des Servers, keine Query
            $check($e !== null && $e->getMessage() === "HTTP {$status} for GET {$profileUrl}", "HTTP {$status}: message");
            $check($e !== null && $e->getPrevious() !== null, "HTTP {$status}: previous kept");
            $check($clean($e, 'tok-valid'), "HTTP {$status}: no token in message chain");
        }

        // Verbindungsfehler (Zeitüberschreitung, DNS)
        $client = $makeClient([
            new ConnectException('cURL error 28: Operation timed out', new Request('GET', $profileUrl . '?namespace=profile-forever-us')),
        ], $history);
        $e = $catch(static fn () => $client->getCharacterProfile('m01'));
        $check($e !== null && str_starts_with($e->getMessage(), "Request failed for GET {$profileUrl}: cURL error 28"), 'connect error: message');
        $check($clean($e, 'tok-valid'), 'connect error: no token');

        // Antwort 200, aber kein JSON-Objekt
        foreach (['invalid' => '{"id": 1', 'html' => '<html></html>', 'empty' => '', 'null' => 'null', 'scalar' => '"x"', 'number' => '42'] as $label => $body) {
            $client = $makeClient([new Response(200, [], $body)], $history);
            $e = $catch(static fn () => $client->getCharacterProfile('m01'));
            $check($e !== null && $e->getMessage() === "Invalid JSON from {$profileUrl}", "200 with {$label} body: exception (not null = not found)");
        }

        // userinfo: 200 → Daten, 404 → Exception (Verknüpfung braucht die Konto-ID)
        $client = $makeClient([$json(200, ['sub' => '1', 'id' => 1, 'battletag' => 'X#1']), $json(404, [])], $history);
        $check($client->getUserInfo('user-tok') === ['sub' => '1', 'id' => 1, 'battletag' => 'X#1'], 'userinfo: data');
        $check((string)$history[0]['request']->getUri() === 'https://oauth.battle.net/userinfo', 'userinfo: URL');
        $e = $catch(static fn () => $client->getUserInfo('user-tok'));
        $check($e !== null && $e->getMessage() === 'userinfo returned 404', 'userinfo 404: exception');
        $check(count($history) === 2, 'userinfo: no token request');

        // Teil 2 als eigener Prozess (andere Konstanten)
        $child = proc_open(
            [PHP_BINARY, __FILE__, $wscDir, 'unconfigured'],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes
        );
        $out = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
        $code = proc_close($child);
        echo $out;
        $check($code === 0 && preg_match('/^api-client-test \(unconfigured\): (\d+) checks, 0 failed$/m', $out, $m) === 1, 'part 2 passed');
        $checks += (int)($m[1] ?? 0);
    }
} finally {
    // vorherigen Registry-Stand wiederherstellen
    if ($original === null) {
        $registry->delete(REGISTRY_PACKAGE, REGISTRY_FIELD);
    } else {
        $registry->set(REGISTRY_PACKAGE, REGISTRY_FIELD, $original);
    }
    $newRequest();
    $check($storedRow() === $original, 'registry restored');
}

$completed = true;
echo "api-client-test ({$mode}): {$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
