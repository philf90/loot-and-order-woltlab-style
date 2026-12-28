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
use wcf\system\lootandorder\ApiThrottle;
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
/** Drosselung aufheben (Anfrage-Kopie und Registry). */
$endThrottle = static function () use ($registry): void {
    (new ReflectionProperty(ApiThrottle::class, 'end'))->setValue(null, null);
    $registry->delete(REGISTRY_PACKAGE, 'throttledUntil');
    $registry->shutdown(); // sofort schreiben: delete() gewinnt sonst gegen ein späteres set() derselben Anfrage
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

        // Stand der Gildenliste bei Blizzard (ab 0.28.2): Header `Last-Modified`, unlesbar oder fehlend = null
        $roster = static fn (array $headers): Response => new Response(200, $headers, '{"members":[]}');
        $client = $makeClient([
            $roster(['Last-Modified' => 'Sun, 27 Dec 2026 12:00:22 GMT']),
            $roster([]),
            $roster(['Last-Modified' => 'yesterday']),
            $json(404, ['code' => 404]),
        ], $history);
        $times = [];
        foreach ([1, 2, 3, 4] as $i) {
            $lastModified = 99;
            $body = $client->getGuildRoster('loot-and-order', $lastModified);
            $times[] = [$body, $lastModified];
        }
        $check($times[0] === [['members' => []], 1798372822], 'last-modified: read as UTC timestamp');
        $check($times[1] === [['members' => []], null] && $times[2] === [['members' => []], null], 'last-modified: missing or unreadable → null');
        $check($times[3] === [null, null], 'last-modified: 404 → null');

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
            $check($e !== null && $e->isThrottled() === ($status === 429), "HTTP {$status}: throttled only with 429");
            $endThrottle();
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

        // ab 0.22.0: Drosselung (K2). Vor Ablauf von Retry-After geht keine Anfrage hinaus, auch nicht in der nächsten
        // PHP-Anfrage; Zeiten mit 2 s Spielraum für die Laufzeit des Tests
        $near = static fn (?int $until, int $seconds): bool => $until !== null && abs($until - time() - $seconds) <= 2;
        $throttle = static function (int $status, array $headers) use ($makeClient, $catch, $endThrottle, &$history): ?BlizzardApiException {
            $endThrottle();
            $client = $makeClient([new Response($status, $headers, '')], $history);

            return $catch(static fn () => $client->getCharacterProfile('m01'));
        };
        $check($near($throttle(429, ['Retry-After' => '120'])?->throttledUntil, 120), '429: Retry-After in seconds');
        $client = $makeClient([$json(200, ['id' => 1])], $history);
        $e = $catch(static fn () => $client->getCharacterProfile('m01'));
        $check($e?->isThrottled() === true && $history === [] && str_starts_with($e->getMessage(), 'Throttled by Blizzard until '),
            '429: next request blocked, nothing sent');
        foreach ([
            'resources' => static fn () => $client->getCharacterResources('m01', ['equipment', 'media']),
            'recipes' => static fn () => $client->getRecipes([1, 2], 'de_DE'),
            'account profile' => static fn () => $client->getUserAccountProfile('user-tok'),
            'images' => static fn () => $client->downloadImages(['https://render.worldofwarcraft.com/forever-eu/icons/56/1.jpg']),
        ] as $label => $call) {
            $check($catch($call)?->isThrottled() === true && $history === [], "429: {$label} blocked, nothing sent");
        }
        $newRequest();
        (new ReflectionProperty(ApiThrottle::class, 'end'))->setValue(null, null);
        $check($catch(static fn () => $client->getCharacterProfile('m01'))?->isThrottled() === true && $history === [],
            '429: next PHP request blocked too (registry)');
        $login = $makeClient([$json(200, ['sub' => '1', 'id' => 1])], $history);
        $check($login->getUserInfo('user-tok') === ['sub' => '1', 'id' => 1] && count($history) === 1, '429: userinfo (login) not blocked');
        $registry->set(REGISTRY_PACKAGE, 'throttledUntil', (string)(time() - 1));
        $newRequest();
        $check(ApiThrottle::getEnd() === null && $makeClient([$json(200, ['id' => 1])], $history)->getCharacterProfile('m01') === ['id' => 1]
            && count($history) === 1, '429: requests resume afterwards');
        $check($near($throttle(429, ['Retry-After' => gmdate('D, d M Y H:i:s', time() + 300) . ' GMT'])?->throttledUntil, 300), '429: Retry-After as HTTP date');
        $check($near($throttle(429, [])?->throttledUntil, 60), '429 without Retry-After: 60 s');
        $check($near($throttle(429, ['Retry-After' => 'bald'])?->throttledUntil, 60), '429 with unreadable Retry-After: 60 s');
        $check($near($throttle(429, ['Retry-After' => '0'])?->throttledUntil, 1), '429 with Retry-After 0: 1 s');
        $check($near($throttle(429, ['Retry-After' => '999999999'])?->throttledUntil, 86400), '429: at most 1 day');
        $check($near($throttle(503, ['Retry-After' => '30'])?->throttledUntil, 30), '503 with Retry-After: throttled');
        $check($throttle(500, ['Retry-After' => '30'])?->isThrottled() === false && ApiThrottle::getEnd() === null, '500: not throttled');
        $endThrottle();

        // mehrere Anfragen: Fehler je Schlüssel statt des ersten; Drosselung hat Vorrang vor anderen Fehlern
        $client = $makeClient([$json(200, ['id' => 1]), new Response(500), $json(404, []), $json(200, ['id' => 4])], $history);
        $errors = null;
        $result = $client->getRecipes([1, 2, 3, 4], 'de_DE', $errors);
        $check($result === [1 => ['id' => 1], 3 => null, 4 => ['id' => 4]] && array_keys($errors) === [2]
            && str_contains($errors[2]->getMessage(), 'HTTP 500'), 'recipes: one error, the others usable');
        $client = $makeClient([new Response(500), new Response(429, ['Retry-After' => '5'])], $history);
        $check($catch(static fn () => $client->getRecipes([1, 2], 'de_DE'))?->isThrottled() === true, 'recipes: throttling wins over other errors');
        $endThrottle();

        // ab 0.27.0: Talentbäume und Symbole der Zauber
        $client = $makeClient([$json(200, ['spec_talent_trees' => []]), $json(200, ['id' => 1100]), new Response(500), $json(404, []), $json(200, ['id' => 20060])], $history);
        $check($client->getTalentTreeIndex() === ['spec_talent_trees' => []], 'talent trees: index');
        $errors = null;
        $check($client->getTalentTrees([184 => 1100, 50 => 1091], 'de_DE', $errors) === [184 => ['id' => 1100]] && array_keys($errors) === [50],
            'talent trees: per specialization, one error');
        $check($client->getSpellMedia([5, 20060]) === [5 => null, 20060 => ['id' => 20060]], 'spell media: 404 is null');
        $uris = array_map(static fn (array $entry) => (string)$entry['request']->getUri(), $history);
        $check(str_contains($uris[0], '/data/wow/talent-tree/?namespace=static-forever-eu')
            && str_contains($uris[1], '/data/wow/talent-tree/1100/playable-specialization/184?') && str_contains($uris[1], 'locale=de_DE')
            && str_contains($uris[4], '/data/wow/media/spell/20060?namespace=static-forever-eu'), 'talent trees, spell media: addresses (' . implode(' ', $uris) . ')');
        $client = $makeClient([new Response(500)], $history);
        $check($catch(static fn () => $client->getSpellMedia([5])) !== null, 'spell media: error without collecting');

        // ab 0.22.0: Bilder schon beim Laden begrenzen (K3)
        $render = static fn (string $name): string => "https://render.worldofwarcraft.com/forever-eu/icons/56/{$name}.png";
        $png = static function (int $width, int $height): string {
            $chunk = static fn (string $type, string $data): string => pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));

            return "\x89PNG\r\n\x1a\n" . $chunk('IHDR', pack('NNCCCCC', $width, $height, 8, 6, 0, 0, 0)) . $chunk('IEND', '');
        };
        $client = $makeClient([
            new Response(200, [], $png(1600, 1200)), new Response(200, [], $png(20000, 20000)),
            new Response(302, ['Location' => $render('other')]), new Response(500),
        ], $history);
        $errors = null;
        $images = $client->downloadImages([$render('ok'), $render('pixels'), $render('redirect'), $render('error')], $errors);
        $check(($images[$render('ok')]['width'] ?? null) === 1600, 'image 1600 x 1200 accepted (size of the figure)');
        $check(array_key_exists($render('pixels'), $images) && $images[$render('pixels')] === null, 'image 20000 x 20000 discarded before decoding');
        $check($images[$render('redirect')] === null && count($history) === 4, 'image: redirect not followed');
        $check(array_keys($errors) === [$render('error')], 'image: one error, the others usable');

        // zu große Bilder mit echtem cURL gegen einen lokalen Server: Der Abruf endet, bevor alles geladen ist
        $serverDir = sys_get_temp_dir() . '/lao-image-' . getmypid();
        mkdir($serverDir);
        file_put_contents($serverDir . '/router.php', '<?php
            ignore_user_abort(true);
            $path = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);
            $total = str_contains($path, "small") ? 1 : 40;
            if (str_contains($path, "length")) { header("Content-Length: " . $total * 1048576); }
            header("Content-Type: image/png");
            while (ob_get_level()) { ob_end_flush(); }
            for ($sent = 0; $sent < $total && !connection_aborted(); $sent++) { echo str_repeat("x", 1048576); flush(); }
            file_put_contents(__DIR__ . "/" . basename($path) . ".sent", (string)$sent);');
        $port = random_int(20000, 40000);
        $server = proc_open([PHP_BINARY, '-S', "127.0.0.1:{$port}", $serverDir . '/router.php'], [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes);
        try {
            for ($i = 0; $i < 50 && @fsockopen('127.0.0.1', $port) === false; $i++) {
                usleep(100000);
            }
            $curl = new GuzzleHttp\Handler\CurlHandler();
            $received = [];
            $handler = static function ($request, array $options) use ($curl, $port, &$received) {
                $name = basename($request->getUri()->getPath());
                $options['proxy'] = '';
                $options['on_stats'] = static function (GuzzleHttp\TransferStats $stats) use ($name, &$received): void {
                    $received[$name] = $stats->getHandlerStat('size_download');
                };

                return $curl($request->withUri(new GuzzleHttp\Psr7\Uri("http://127.0.0.1:{$port}/{$name}")), $options);
            };
            $client = new BlizzardApiClient();
            (new ReflectionProperty(BlizzardApiClient::class, 'httpClient'))->setValue($client, new Client(['handler' => HandlerStack::create($handler), 'timeout' => 20]));
            foreach (['length' => 0, 'chunked' => 6 * 1048576] as $name => $limit) {
                $url = $render($name);
                $errors = null;
                $images = $client->downloadImages([$url], $errors);
                $check($images === [$url => null] && $errors === [], "image 40 MB ({$name}): discarded, no error");
                $bytes = (int)($received["{$name}.png"] ?? PHP_INT_MAX);
                $check($bytes <= $limit, "image 40 MB ({$name}): aborted early ({$bytes} bytes received)");
            }
            $url = $render('small');
            $client->downloadImages([$url]);
            $check((int)$received['small.png'] === 1048576, 'image 1 MB: loaded completely');
        } finally {
            proc_terminate($server);
            proc_close($server);
            array_map('unlink', glob($serverDir . '/*'));
            rmdir($serverDir);
        }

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
    $endThrottle();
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
