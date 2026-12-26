<?php
// Test für die Anmeldung mit Battle.net zur Bewerbung (gemeinsamer Anmeldebaustein TBattleNetOauth), die Übernahme ins
// Benutzerkonto (E13–E16) und die Empfänger der Benachrichtigungen, gegen eine lokale Testinstanz mit installiertem Roster-
// und Bewerbungs-Paket. Antworten von Blizzard sind Attrappen; alles läuft in einer Transaktion, die am Ende zurückgerollt
// wird. Voraussetzung: Benutzer 1 (TestAdmin) darf Bewerbungen sehen.
// Aufruf (als Webserver-Benutzer, z. B. www-data):
//   php tests/applications/application-login-test.php /var/www/wsc
declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use wcf\action\AbstractOauth2AuthAction;
use wcf\action\LootAndOrderApplicationAuthAction;
use wcf\data\lootandorder\application\Application;
use wcf\data\user\User;
use wcf\system\event\listener\LootAndOrderApplicationRegisterListener;
use wcf\system\exception\NamedUserException;
use wcf\system\lootandorder\application\ApplicationNotifications;
use wcf\system\lootandorder\application\ApplicationRules;
use wcf\system\lootandorder\application\ApplicationService;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\registry\RegistryHandler;
use wcf\system\user\authentication\oauth\Success;
use wcf\system\user\storage\UserStorageHandler;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
if ($wscDir === '' || !is_file($wscDir . '/global.php')) {
    fwrite(STDERR, "usage: php tests/applications/application-login-test.php <wsc-dir>\n");
    exit(2);
}
chdir($wscDir);
$completed = false;
register_shutdown_function(static function () use (&$completed): void {
    if (!$completed) {
        fwrite(STDERR, "application-login-test: aborted before the summary\n");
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
$db = WCF::getDB();
$exec = static function (string $sql, array $params = []) use ($db): void {
    $db->prepare($sql)->execute($params);
};
$scalar = static function (string $sql, array $params = []) use ($db): mixed {
    $statement = $db->prepare($sql);
    $statement->execute($params);

    return $statement->fetchSingleColumn();
};
$as = static function (int $userID): void {
    WCF::getSession()->changeUser(new User($userID ?: null), true);
};
$json = static fn (array $data, int $status = 200): Response => new Response($status, [], json_encode($data));
/** HTTP-Client mit vorgegebenen Antworten; $history nimmt die Anfragen auf */
$httpClient = static function (array $responses, array &$history): Client {
    $history = [];
    $stack = HandlerStack::create(new MockHandler($responses));
    $stack->push(Middleware::history($history));

    return new Client(['handler' => $stack]);
};
$invoke = static fn (object $object, string $method, mixed ...$args): mixed
    => (new ReflectionMethod($object, $method))->invoke($object, ...$args);
$caught = static function (callable $call): ?\Throwable {
    try {
        $call();
    } catch (\Throwable $e) {
        return $e;
    }

    return null;
};

$profileShape = RegistryHandler::getInstance()->get('de.pf90.lootandorder.roster', 'accountProfileShape');
$db->beginTransaction();
try {
    $as(0);
    $history = [];

    // ---- Tausch des Codes gegen das Token ----
    $stateKey = (new ReflectionClassConstant(AbstractOauth2AuthAction::class, 'STATE'))->getValue();
    $exchange = static function (Response $response, string $state = 'state') use ($httpClient, $invoke, $stateKey, &$history): array {
        $action = new LootAndOrderApplicationAuthAction();
        (new ReflectionProperty(AbstractOauth2AuthAction::class, 'httpClient'))->setValue($action, $httpClient([$response], $history));
        WCF::getSession()->register($stateKey, 'state');

        return $invoke($action, 'getAccessToken', new Success('test-code', $state));
    };
    $check($exchange($json(['access_token' => 'user-token']))['access_token'] === 'user-token', 'token: returned');
    $request = $history[0]['request'];
    parse_str((string)$request->getBody(), $body);
    $check($request->getMethod() === 'POST' && (string)$request->getUri() === BlizzardApiClient::getOauthTokenUrl(), 'token: endpoint of Battle.net');
    $check(
        $request->getHeaderLine('Authorization') === 'Basic ' . base64_encode(BlizzardApiClient::getClientId() . ':' . BlizzardApiClient::getClientSecret())
            && !isset($body['client_secret']),
        'token: credentials in the header, not in the body'
    );
    $check(
        $body['grant_type'] === 'authorization_code' && $body['code'] === 'test-code'
            && str_contains($body['redirect_uri'], 'loot-and-order-application-auth'),
        'token: code and redirect address of the application, got ' . $body['redirect_uri']
    );
    $check($caught(static fn () => $exchange($json(['access_token' => 'user-token']), 'other')) !== null, 'token: foreign state refused');
    $check(count($history) === 1, 'token: the code is used up before the state is checked');
    $error = $caught(static fn () => $exchange($json(['error' => 'invalid_grant'])));
    $check($error !== null && str_contains($error->getMessage(), 'invalid_grant'), 'token: error of Battle.net');
    $check($caught(static fn () => $exchange($json(['token_type' => 'bearer']))) !== null, 'token: answer without a token');
    $error = $caught(static fn () => $exchange(new Response(200, [], '{"access_token":"user-token","x')));
    $check($error !== null && !str_contains((string)$error, 'user-token'), 'token: broken answer without the token in the error');
    $action = new LootAndOrderApplicationAuthAction();
    $check($invoke($action, 'getProviderName') === 'lootAndOrderApplication', 'provider name differs from the login');
    $check($invoke($action, 'getScope') === 'openid wow.profile' && $invoke($action, 'supportsState') === true, 'scope and state');

    // ---- Konto lesen: Reihenfolge der Abrufe und Filter auf die Fraktion der Gilde ----
    (new ReflectionProperty(BlizzardApiClient::class, 'appToken'))->setValue(null, [
        'token' => 'app-token', 'expires' => TIME_NOW + 7200, 'clientId' => hash('sha256', BlizzardApiClient::getClientId()),
    ]);
    $read = static function (array $responses) use ($httpClient, $invoke, &$history): object {
        $client = new BlizzardApiClient();
        (new ReflectionProperty(BlizzardApiClient::class, 'httpClient'))->setValue($client, $httpClient($responses, $history));
        $action = new LootAndOrderApplicationAuthAction();
        (new ReflectionProperty($action, 'apiClient'))->setValue($action, $client);

        return $invoke($action, 'getUser', ['access_token' => 'user-token']);
    };
    $member = static fn (int $id, string $name, string $faction): array => [
        'character' => ['href' => "https://eu.api.blizzard.com/profile/wow/character/test-{$id}?namespace=profile-forever-eu"],
        'id' => $id, 'name' => $name, 'level' => 20, 'playable_class' => ['id' => 1], 'playable_race' => ['id' => 2],
        'faction' => ['type' => $faction],
    ];
    $account = $json(['sub' => 'test-account', 'battletag' => 'Test#1']);
    $guild = $json(['id' => 1, 'name' => 'Test', 'faction' => ['type' => 'HORDE']]);
    $profile = $json(['wow_accounts' => [
        ['id' => 1, 'characters' => [$member(991001, 'Testorc', 'HORDE'), $member(991002, 'Testmensch', 'ALLIANCE')]],
        ['id' => 2, 'characters' => [$member(991003, 'Testtroll', 'HORDE')]],
    ]]);
    $hash = ApplicationService::hashAccount('test-account');

    $user = $read([$account, $guild, $profile]);
    $check($user->getId() === $hash && !str_contains(serialize($user), 'test-account'), 'account: only the hash is kept');
    $check(!str_contains(serialize($user), 'Test#1') && !str_contains(serialize($user), 'user-token'), 'account: neither BattleTag nor token kept');
    $names = array_column($user['characters'], 'name');
    sort($names);
    $check($names === ['Testorc', 'Testtroll'], 'account: only characters of the guild faction, got ' . implode(', ', $names));
    $paths = array_map(static fn (array $h): string => $h['request']->getUri()->getPath(), $history);
    $check(count($paths) === 3 && str_ends_with($paths[0], '/userinfo') && str_contains($paths[1], '/guild/') && $paths[2] === '/profile/user/wow', 'account: three requests, got ' . implode(' ', $paths));
    $tokens = array_map(static fn (array $h): string => $h['request']->getHeaderLine('Authorization'), $history);
    $check($tokens === ['Bearer user-token', 'Bearer app-token', 'Bearer user-token'], 'account: user token only for the account requests');
    $check(RegistryHandler::getInstance()->get('de.pf90.lootandorder.roster', 'accountProfileShape') === $profileShape, 'account: applicants do not change the ACP report');

    $check($read([$account, $guild, $json([], 404)])['characters'] === [], 'account: no characters shared');
    $error = $caught(static fn () => $read([$account, $json(['id' => 1])]));
    $check($error instanceof NamedUserException && count($history) === 2, 'account: unknown guild faction stops before reading the characters');
    $check($caught(static fn () => $read([$json(['battletag' => 'Test#1'])])) !== null && count($history) === 1, 'account: answer without an ID refused');

    // ---- bestehende Bewerbung: nur das Konto lesen ----
    $fields = ['roles' => ['tank'], 'playDays' => ['mon'], 'onlineTime' => '', 'experience' => '', 'motivation' => 'Test'];
    $character = ['blizzardCharacterID' => 991001, 'slug' => 'test-991001', 'name' => 'Testorc', 'surname' => '', 'level' => 20, 'classID' => 1, 'raceID' => 2];
    [$created, $token] = ApplicationService::create($hash, $character, $fields);
    $id = $created->applicationID;
    $check($read([$account])['characters'] === [] && count($history) === 1, 'existing application: one request');

    // ---- Übernahme ins Benutzerkonto ----
    $exec("INSERT INTO wcf1_user (username, email, password, registrationDate) VALUES (?, ?, 'invalid:', ?)", ['lo-claim-test', 'claim-test@example.invalid', TIME_NOW]);
    $userID = (int)$db->getInsertID('wcf1_user', 'userID');
    $load = static fn (): Application => new Application($id);
    foreach ([ApplicationRules::STATUS_NEW, ApplicationRules::STATUS_REVIEW, ApplicationRules::STATUS_REJECTED] as $status) {
        $exec("UPDATE wcf1_lootandorder_application SET status = ? WHERE applicationID = ?", [$status, $id]);
        $check(!ApplicationService::claim($load(), $userID) && $load()->userID === null, "claim: not in status {$status}");
    }
    $exec("UPDATE wcf1_lootandorder_application SET status = ? WHERE applicationID = ?", [ApplicationRules::STATUS_ACCEPTED, $id]);
    $check(!ApplicationService::claim($load(), 0) && $load()->userID === null, 'claim: not for guests');
    $exec(
        "INSERT INTO wcf1_lootandorder_application_armory (applicationID, data, lastFetch, lastAttempt, status) VALUES (?, '{}', 1, 1, 'ok')
         ON DUPLICATE KEY UPDATE data = VALUES(data)",
        [$id]
    );
    $before = $load();

    // über die Registrierung: falscher Hash, dann der richtige
    $listener = new LootAndOrderApplicationRegisterListener();
    $register = static function (string $hash) use ($listener, $id): void {
        WCF::getSession()->register(ApplicationService::SESSION_CLAIM, ['applicationID' => $id, 'accessTokenHash' => $hash]);
        $parameters = [];
        $listener->execute(new stdClass(), 'wcf\form\RegisterForm', 'saved', $parameters);
    };
    $as($userID);
    $register(ApplicationRules::hashToken('other'));
    $check($load()->userID === null, 'claim: registration with an outdated link changes nothing');
    $check(WCF::getSession()->getVar(ApplicationService::SESSION_CLAIM) === null, 'claim: the reservation is used once');
    $register($before->accessTokenHash);
    $claimed = $load();
    $check((int)$claimed->userID === $userID && $claimed->isClaimed(), 'claim: assigned after the registration');
    $check(ApplicationService::findByToken($token) === null, 'claim: the link is invalid');
    $check(
        $claimed->blizzardCharacterID === null && $claimed->characterSlug === '' && (int)$claimed->level === 0
            && (int)$claimed->classID === 0 && (int)$claimed->raceID === 0,
        'claim: copy of the character data deleted'
    );
    $check((int)$scalar("SELECT COUNT(*) FROM wcf1_lootandorder_application_armory WHERE applicationID = ?", [$id]) === 0, 'claim: armory deleted');
    $check($claimed->characterName === 'Testorc' && $claimed->motivation === 'Test', 'claim: name and text kept');
    $check((int)$scalar("SELECT COUNT(*) FROM wcf1_lootandorder_application_log WHERE applicationID = ? AND action = 'claimed'", [$id]) === 1, 'claim: one entry in the history');
    $check(!ApplicationService::claim($before, 1) && (int)$load()->userID === $userID, 'claim: a second attempt from another tab changes nothing');
    $check(ApplicationService::findByUser($userID)?->applicationID === $id, 'claim: found through the account');
    $data = $scalar(
        "SELECT n.additionalData FROM wcf1_user_notification n
           JOIN wcf1_user_notification_event e ON e.eventID = n.eventID
           JOIN wcf1_object_type t ON t.objectTypeID = e.objectTypeID
          WHERE t.objectType = ? AND e.eventName = 'claimed' AND n.objectID = ? AND n.userID = 1",
        [ApplicationNotifications::OBJECT_TYPE, $id]
    );
    $check(is_string($data) && (unserialize($data)['registered'] ?? null) === true, 'claim: the guild is told that it was a registration');

    // ---- Empfänger: Rechteinhaber, aber nicht der Auslöser ----
    $as(0);
    $check(in_array(1, ApplicationNotifications::getRecipientIDs(), true), 'recipients: officer included');
    $check(!in_array($userID, ApplicationNotifications::getRecipientIDs(), true), 'recipients: member without the permission not included');
    $as(1);
    $check(!in_array(1, ApplicationNotifications::getRecipientIDs(), true), 'recipients: not the acting person');
} finally {
    $db->rollBackTransaction();
    UserStorageHandler::getInstance()->clear();
}

$completed = true;
echo "application-login: {$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
