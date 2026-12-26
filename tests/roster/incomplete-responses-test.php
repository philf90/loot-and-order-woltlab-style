<?php
// Test (Etappe 3, Roster 0.21.0): Unvollständige Antworten von Blizzard löschen nichts, die Anmeldung klappt ohne
// Charakterliste, ein Battle.net-Konto wird auch bei gleichzeitigen Versuchen nur einmal vergeben, und die
// Deinstallation leert `authData`. Befunde R2 (Teil 2), R4, R5, R7 und K4 der Prüfung vom 2026-12-25.
// Aufruf (als Webserver-Benutzer, z. B. www-data):
//   php tests/roster/incomplete-responses-test.php /var/www/wsc
// HTTP über Guzzles MockHandler, keine Anfrage an Blizzard. Abschnitte 1–5 laufen in einer Transaktion, die am Ende
// zurückgerollt wird. Abschnitt 6 braucht zwei echte Verbindungen und schreibt deshalb zwei Testbenutzer fest, die er
// wieder löscht. Nur für lokale Testinstanzen.
declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use wcf\action\LootAndOrderBattleNetAction;
use wcf\action\LootAndOrderBattleNetAuthAction;
use wcf\data\lootandorder\character\UserCharacterList;
use wcf\data\package\PackageCache;
use wcf\data\user\User;
use wcf\event\package\PackageUninstallationStarted;
use wcf\system\event\EventHandler;
use wcf\system\lootandorder\OfficerAssignment;
use wcf\system\lootandorder\CharacterSelection;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\CharacterArmory;
use wcf\system\lootandorder\CharacterData;
use wcf\system\lootandorder\CharacterStore;
use wcf\system\lootandorder\GuildRosterSync;
use wcf\system\lootandorder\login\BattleNetLogin;
use wcf\system\registry\RegistryHandler;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
if ($wscDir === '' || !is_file($wscDir . '/global.php')) {
    fwrite(STDERR, "usage: php tests/roster/incomplete-responses-test.php <wsc-dir>\n");
    exit(2);
}
$fixtures = __DIR__ . '/../fixtures/blizzard-forever/';
chdir($wscDir);
$completed = false;
register_shutdown_function(static function () use (&$completed): void {
    if (!$completed) {
        fwrite(STDERR, "incomplete-responses-test: aborted before the summary\n");
        exit(1);
    }
});
require $wscDir . '/global.php';

$db = WCF::getDB();
$scalar = static function (string $sql, array $params = []) use ($db) {
    $statement = $db->prepare($sql);
    $statement->execute($params);

    return $statement->fetchSingleColumn();
};
$exec = static function (string $sql, array $params = []) use ($db): void {
    $db->prepare($sql)->execute($params);
};
$roster = json_decode(file_get_contents($fixtures . 'guild-roster.json'), true, 512, JSON_THROW_ON_ERROR);
$accountCharacter = static fn (array $m): array => [
    'character' => ['href' => "https://eu.api.blizzard.com/profile/wow/character/{$m['character']['slug']}?namespace=profile-forever-eu"],
    'id' => $m['character']['id'],
    'name' => $m['character']['name'],
    'level' => $m['character']['level'],
    'playable_class' => ['id' => $m['character']['playable_class']['id']],
    'playable_race' => ['id' => $m['character']['playable_race']['id']],
    'faction' => ['type' => $m['character']['faction']['type']],
];
$profileOf = static fn (int $offset, int $length): array => ['wow_accounts' => [
    ['id' => 1, 'characters' => array_map($accountCharacter, array_slice($roster['members'], $offset, $length))],
]];

// zweiter Prozess für Abschnitt 6: verknüpft das Konto mit dem angegebenen Benutzer und meldet das Ergebnis
if (($argv[2] ?? '') === 'link') {
    try {
        CharacterStore::linkBattleNetAccount((int)$argv[3], 'eu', 'acct-race', CharacterData::fromAccountProfile($profileOf(0, 2)), 200);
        echo 'linked';
    } catch (\Throwable $e) {
        echo (new ReflectionClass($e))->getShortName();
    }
    $completed = true;
    exit(0);
}

$checks = 0;
$failed = 0;
$check = static function (bool $ok, string $label) use (&$checks, &$failed): void {
    $checks++;
    if (!$ok) {
        $failed++;
        echo "FAIL: {$label}\n";
    }
};
$createUser = static function (string $name, string $authData = '') use ($exec, $scalar): int {
    $exec(
        "INSERT INTO wcf1_user (username, email, password, registrationDate, authData) VALUES (?, ?, 'invalid:', ?, ?)",
        [$name, $name . '@example.invalid', TIME_NOW, $authData]
    );

    return (int)$scalar("SELECT userID FROM wcf1_user WHERE username = ?", [$name]);
};
$ids = array_column(array_column($roster['members'], 'character'), 'id');
$in = implode(',', array_map('intval', $ids));
if ((int)$scalar("SELECT COUNT(*) FROM wcf1_lootandorder_character WHERE blizzardCharacterID IN ({$in})") > 0) {
    fwrite(STDERR, "precondition failed: fixture characters already stored on this instance\n");
    $completed = true;
    exit(2);
}

$owned = static fn (int $userID): int => (int)$scalar(
    "SELECT COUNT(*) FROM wcf1_lootandorder_character_to_user WHERE userID = ?",
    [$userID]
);
$guild = static fn (): int => (int)$scalar(
    "SELECT COUNT(*) FROM wcf1_lootandorder_character WHERE region = 'eu' AND guildRank IS NOT NULL"
);
$characterID = static fn (int $index): int => (int)$scalar(
    "SELECT characterID FROM wcf1_lootandorder_character WHERE region = 'eu' AND blizzardCharacterID = ?",
    [$ids[$index]]
);
/** Antwort ohne die Mitglieder mit diesen Positionen */
$without = static fn (int ...$missing): array => ['members' => array_values(array_diff_key(
    $roster['members'],
    array_flip($missing)
))] + $roster;
$sync = static fn (array $response, int $time, mixed ...$more): array
    => GuildRosterSync::applyResponse($response, 'eu', $time, ...$more);
const HOUR = 3600;

$registry = [];
foreach (['guildSync', 'guildMemberGroup', 'accountProfileShape', 'loginResponseShape'] as $key) {
    $registry[$key] = RegistryHandler::getInstance()->get('de.pf90.lootandorder.roster', $key);
}

$db->beginTransaction();
try {
    $userA = $createUser('lo-incomplete-a');
    $userB = $createUser('lo-incomplete-b');

    // 1) R5: leere oder unvollständige Kontoantwort entfernt keine Zuordnung
    $all = CharacterData::fromAccountProfile($profileOf(0, 3));
    $check(CharacterStore::linkBattleNetAccount($userA, 'eu', 'acct-a', $all, 100) === 3 && $owned($userA) === 3, 'link: 3 characters');
    CharacterStore::linkBattleNetAccount($userA, 'eu', 'acct-a', [], 200);
    $check($owned($userA) === 3, 'R5: empty account response keeps the assignments, got ' . $owned($userA));

    $httpClient = static fn (Response ...$responses): Client
        => new Client(['handler' => HandlerStack::create(new MockHandler($responses))]);
    $json = static fn (array $data): Response => new Response(200, [], json_encode($data));
    /** liest das Konto mit der Aktion (Mock) und gibt den OAuth-Benutzer zurück */
    $read = static function (string $class, Response $profile) use ($httpClient, $json): object {
        $client = new BlizzardApiClient();
        (new ReflectionProperty(BlizzardApiClient::class, 'httpClient'))
            ->setValue($client, $httpClient($json(['sub' => 'acct-a', 'battletag' => 'Test#1']), $profile));
        $action = new $class();
        (new ReflectionProperty($class, 'apiClient'))->setValue($action, $client);

        return (new ReflectionMethod($class, 'getUser'))->invoke($action, ['access_token' => 'token']);
    };
    $relink = static function (Response $profile) use ($read, $userA): int {
        $user = $read(LootAndOrderBattleNetAction::class, $profile);

        return CharacterStore::linkBattleNetAccount($userA, 'eu', $user->getId(), $user['characters'], 300, $user['charactersComplete'] ?? true);
    };
    foreach ([
        '404' => new Response(404, [], '{}'),
        'no accounts' => $json(['wow_accounts' => []]),
        'account without characters' => $json(['wow_accounts' => [['id' => 1, 'characters' => []]]]),
        'other JSON' => $json(['code' => 0]),
    ] as $name => $response) {
        $relink($response);
        $check($owned($userA) === 3, "R5: {$name} keeps the assignments, got " . $owned($userA));
    }
    $partial = $profileOf(0, 3);
    unset($partial['wow_accounts'][0]['characters'][2]['name']);
    $relink($json($partial));
    $check($owned($userA) === 3, 'R5: unreadable entry: nothing removed, got ' . $owned($userA));
    // Gegenprobe: eine vollständige Liste entfernt weiterhin, was nicht mehr im Konto ist
    $relink($json($profileOf(0, 2)));
    $check($owned($userA) === 2, 'complete list still removes a missing character');
    // anderes Battle.net-Konto: Nachweise des bisherigen Kontos gelten nicht weiter, auch ohne Charakterliste
    CharacterStore::linkBattleNetAccount($userA, 'eu', 'acct-other', [], 400);
    $check($owned($userA) === 0, 'different account: proofs of the previous account end');
    CharacterStore::unlinkBattleNetAccount($userA);

    // K4 ohne Gleichzeitigkeit: vergebenes Konto, einmal ohne und einmal mit eigener Verknüpfung des zweiten Benutzers
    CharacterStore::linkBattleNetAccount($userA, 'eu', 'acct-a', $all, 450);
    foreach (['without own link', 'with own link'] as $case) {
        try {
            CharacterStore::linkBattleNetAccount($userB, 'eu', 'acct-a', $all, 460);
            $check(false, "K4: {$case}: must be rejected");
        } catch (\Throwable $e) {
            $check($e::class === 'wcf\system\lootandorder\AccountInUseException', "K4: {$case}: message, got " . $e::class);
        }
        $check($owned($userA) === 3 && $owned($userB) === 0, "K4: {$case}: characters stay with A");
        if ($case === 'without own link') {
            CharacterStore::linkBattleNetAccount($userB, 'eu', 'acct-b', [], 455);
        }
    }
    $check(CharacterStore::getUserIDByAccount('eu', 'acct-b') === $userB, 'K4: own link of B kept');
    CharacterStore::unlinkBattleNetAccount($userA);
    CharacterStore::unlinkBattleNetAccount($userB);

    // 2) R4: Anmeldung, wenn nur die Charakterliste ausfällt
    CharacterStore::linkBattleNetAccount($userA, 'eu', 'acct-a', $all, 500);
    $exec("UPDATE wcf1_user SET authData = ? WHERE userID = ?", [BattleNetLogin::getAuthData('eu', 'acct-a'), $userA]);
    foreach (['503' => new Response(503, [], 'unavailable'), 'broken JSON' => new Response(200, [], '{"x":')] as $name => $response) {
        try {
            $user = $read(LootAndOrderBattleNetAuthAction::class, $response);
            $check($user->getId() === 'acct-a' && $user['characters'] === [], "R4: {$name}: login goes on without characters");
            $result = (new ReflectionMethod(LootAndOrderBattleNetAuthAction::class, 'processUser'))
                ->invoke(new LootAndOrderBattleNetAuthAction(), $user);
            $check($result->getStatusCode() === 302 && WCF::getUser()->userID === $userA, "R4: {$name}: user A logged in");
        } catch (\Throwable $e) {
            $check(false, "R4: {$name}: login fails with " . $e::class);
        }
        WCF::getSession()->changeUser(new User(null), true);
        $check($owned($userA) === 3, "R4: {$name}: assignments kept");
    }
    // die Verknüpfung selbst meldet den Fehler weiter: ohne Liste gäbe es nichts zu übernehmen
    try {
        $read(LootAndOrderBattleNetAction::class, new Response(503, [], 'unavailable'));
        $check(false, 'linking: 503 must be reported');
    } catch (\Throwable) {
        $check(true, 'linking: 503 reported');
    }
    CharacterStore::unlinkBattleNetAccount($userA);

    // 3) R7: zwei unvollständige Gildenlisten kurz nacheinander (Nachstellung aus der Prüfung: 8, 8, 1)
    $check($sync($roster, 100 * HOUR)['result'] === 'ok' && $guild() === 8, 'R7: 8 members');
    $one = $without(1, 2, 3, 4, 5, 6, 7);
    $first = $sync($one, 100 * HOUR + 30);
    $check($guild() === 8, 'R7: 1 of 8 answered: still 8');
    $sync($one, 100 * HOUR + 60);
    $check($guild() === 8, 'R7: again after 30 s: still 8, got ' . $guild());
    $blocked = $sync($one, 110 * HOUR);
    $check($guild() === 8, 'R7: more than half missing for 10 h: still 8, got ' . $guild());
    $check($first['result'] === 'shrunk' && $blocked['result'] === 'shrunk', 'R7: status shrunk');
    $check($blocked['lastSuccess'] === 100 * HOUR, 'R7: shrunk list is no successful sync');
    $check(($blocked['missing'] ?? null) === 7 && ($blocked['pending'] ?? null) === 7, 'R7: 7 missing, 7 could be confirmed');

    // Administrator bestätigt den Schwund: erst nach der Wartezeit entfernt
    $sync($roster, 111 * HOUR);
    $confirmed = $sync($one, 112 * HOUR, null, true);
    $check($guild() === 8 && $confirmed['removed'] === 0, 'R7: confirmation does not skip the 6 hours');
    $confirmed = $sync($one, 118 * HOUR, null, true);
    $check($guild() === 1 && $confirmed['result'] === 'ok' && $confirmed['removed'] === 7, 'R7: confirmed after 6 h: 7 left, got ' . $guild());
    $sync($roster, 119 * HOUR);
    $check($guild() === 8, 'R7: members are back');

    // echter Austritt: ein Mitglied fehlt, Abstand der Abgleiche zählt ab dem ersten Fehlen
    $sync($without(7), 130 * HOUR);
    $sync($without(7), 130 * HOUR + 30);
    $check($guild() === 8, 'R7: first miss after an 11 h pause, second 30 s later: still 8, got ' . $guild());
    $sync($without(7), 136 * HOUR - 1);
    $check($guild() === 8, 'R7: missing for less than 6 h: still 8');
    $status = $sync($without(7), 136 * HOUR);
    $check($guild() === 7 && $status['removed'] === 1, 'R7: missing for 6 h: left the guild');
    $sync($roster, 137 * HOUR);
    $sync($without(7), 138 * HOUR);
    $sync($roster, 141 * HOUR);
    $sync($without(7), 144 * HOUR);
    $check($guild() === 8, 'R7: seen in between: waiting time starts again');
    $sync($roster, 145 * HOUR);
    // genau die Hälfte ist erlaubt, viele Abrufe innerhalb der Wartezeit laufen nicht über
    for ($i = 0; $i < 300; $i++) {
        $sync($without(4, 5, 6, 7), 150 * HOUR + $i);
    }
    $check($guild() === 8, 'R7: 300 syncs in 5 minutes: still 8');
    $check($sync($without(4, 5, 6, 7), 156 * HOUR)['removed'] === 4 && $guild() === 4, 'R7: exactly half may leave');

    // andere Gilde eingestellt: die Mitglieder der alten zählen nicht als Schwund
    $sync($roster, 160 * HOUR, 'guild-one');
    $status = $sync($without(1, 2, 3, 4, 5, 6, 7), 161 * HOUR, 'guild-two');
    $check($status['result'] === 'ok' && $guild() === 1, 'R7: guild setting changed: old members removed at once, got ' . $guild());

    // 4) R7: Zuordnung durch Offiziere ruht beim Austritt und lebt bei der Rückkehr wieder auf
    $sync($roster, 200 * HOUR);
    $id = $characterID(7);
    $check(OfficerAssignment::assign('eu', $id, $userB, $userA, 200 * HOUR), 'officer: assigned to B');
    $listed = static fn (): int => (new UserCharacterList($userB))->countObjects();
    CharacterSelection::setMainCharacter($userB, $id);
    $check($listed() === 1 && CharacterArmory::getOwnerUserID($id) === $userB, 'officer: active');
    $sync($without(7), 201 * HOUR);
    $sync($without(7), 207 * HOUR);
    $check($guild() === 7 && $owned($userB) === 1, 'officer: assignment kept after leaving, got ' . $owned($userB));
    $check(
        $listed() === 0 && CharacterArmory::getOwnerUserID($id) === null && CharacterSelection::getMainCharacter($userB) === null
            && CharacterSelection::getRoleSelection($id) === null && !CharacterSelection::setMainCharacter($userB, $id)
            && CharacterSelection::setCharacterRole($userB, $id, null, null) === null,
        'officer: suspended assignment has no effect'
    );
    $sync($roster, 208 * HOUR);
    $check($listed() === 1 && CharacterSelection::getMainCharacter($userB)?->characterID === $id, 'officer: active again with main character');
    $sync($without(7), 209 * HOUR);
    $sync($without(7), 215 * HOUR);
    $sync($without(7), (208 + 30 * 24) * HOUR);
    $check($owned($userB) === 1, 'officer: suspended for 30 days: still kept');
    $sync($without(7), (208 + 30 * 24) * HOUR + 1);
    $check($owned($userB) === 0 && $characterID(7) === 0, 'officer: ends after more than 30 days, character deleted');

    // 5) R2: Deinstallation leert authData, andere Anbieter und Pakete bleiben unberührt
    $other = $createUser('lo-incomplete-c', 'github:4711');
    $package = PackageCache::getInstance()->getPackageByIdentifier('com.woltlab.wcf');
    EventHandler::getInstance()->fire(new PackageUninstallationStarted($package));
    $auth = static fn (int $userID): string => (string)$scalar("SELECT authData FROM wcf1_user WHERE userID = ?", [$userID]);
    $check($auth($userA) === BattleNetLogin::getAuthData('eu', 'acct-a'), 'R2: other package: authData unchanged');
    $package = PackageCache::getInstance()->getPackageByIdentifier('de.pf90.lootandorder.roster');
    EventHandler::getInstance()->fire(new PackageUninstallationStarted($package));
    $check($auth($userA) === '', 'R2: authData of Battle.net accounts emptied');
    $check($auth($other) === 'github:4711', 'R2: authData of other providers kept');
} catch (\Throwable $e) {
    $failed++;
    echo 'FAIL: exception ' . $e::class . ': ' . $e->getMessage() . ' in ' . basename($e->getFile()) . ':' . $e->getLine() . "\n";
} finally {
    $db->rollBackTransaction();
}

// 6) K4: zwei Versuche mit demselben Battle.net-Konto zur selben Zeit. Der erste ist noch nicht festgeschrieben, wenn
// der zweite beginnt; die Datenbank lässt den zweiten warten, bis der erste fertig ist.
$userA = $createUser('lo-incomplete-a');
$userB = $createUser('lo-incomplete-b');
try {
    $db->beginTransaction();
    CharacterStore::linkBattleNetAccount($userA, 'eu', 'acct-race', CharacterData::fromAccountProfile($profileOf(0, 2)), 200);
    $process = proc_open(
        [PHP_BINARY, __FILE__, $wscDir, 'link', (string)$userB],
        [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes
    );
    sleep(3);
    $check(proc_get_status($process)['running'], 'K4: second attempt waits for the first');
    $db->commitTransaction();
    $result = trim(stream_get_contents($pipes[1]));
    proc_close($process);
    $check($result === 'AccountInUseException', "K4: second attempt gets the message, got {$result}");
    $check(CharacterStore::getUserIDByAccount('eu', 'acct-race') === $userA, 'K4: account belongs to A');
    $check($owned($userA) === 2 && $owned($userB) === 0, "K4: characters stay with A, got {$owned($userA)}/{$owned($userB)}");
} catch (\Throwable $e) {
    $failed++;
    echo 'FAIL: exception ' . $e::class . ': ' . $e->getMessage() . "\n";
} finally {
    $exec("DELETE FROM wcf1_user WHERE userID IN (?, ?)", [$userA, $userB]);
    CharacterStore::deleteOrphans();
    foreach ($registry as $key => $value) {
        if ($value === null) {
            RegistryHandler::getInstance()->delete('de.pf90.lootandorder.roster', $key);
        } else {
            RegistryHandler::getInstance()->set('de.pf90.lootandorder.roster', $key, $value);
        }
    }
}

$completed = true;
echo "incomplete-responses-test: {$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
