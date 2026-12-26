<?php
// Integrationstest (Roster 0.22.0, K1): Zehn gleichzeitige Aufrufe eines Charakters lösen einen Abruf aus.
// Aufruf (als Webserver-Benutzer, z. B. www-data):
//   php tests/roster/armory-lock-test.php /var/www/wsc
// Startet zehn eigene PHP-Prozesse, die im selben Augenblick CharacterArmory::get() aufrufen. HTTP über einen
// Guzzle-Handler, der jede Anfrage in eine Datei schreibt: es geht keine Anfrage an Blizzard. Der Testcharakter muss für
// die anderen Prozesse sichtbar sein, steht also wirklich in der Datenbank und wird am Ende gelöscht. Nur für lokale
// Testinstanzen, nie gegen eine Instanz mit echten Daten.
declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use wcf\data\lootandorder\character\Character;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\CharacterArmory;
use wcf\system\registry\RegistryHandler;
use wcf\system\WCF;

const PROCESSES = 10;

$wscDir = rtrim($argv[1] ?? '', '/');
if ($wscDir === '' || !is_file($wscDir . '/global.php')) {
    fwrite(STDERR, "usage: php tests/roster/armory-lock-test.php <wsc-dir>\n");
    exit(2);
}
$fixtures = __DIR__ . '/../fixtures/blizzard-forever/';
chdir($wscDir);
$completed = false;
register_shutdown_function(static function () use (&$completed): void {
    if (!$completed) {
        fwrite(STDERR, "armory-lock-test: aborted before the summary\n");
        exit(1);
    }
});
require $wscDir . '/global.php';

if (($argv[2] ?? '') === 'child') {
    [, , , $characterID, $start, $log] = $argv;
    $handler = static function (RequestInterface $request) use ($fixtures, $log) {
        $path = $request->getUri()->getPath();
        file_put_contents($log, $path . "\n", FILE_APPEND | LOCK_EX);
        $json = static fn (int $status, string $body): Response => new Response($status, ['Content-Type' => 'application/json'], $body);
        if (str_contains($path, 'token')) {
            return Create::promiseFor($json(200, '{"access_token":"test-token","token_type":"bearer","expires_in":86399}'));
        }
        if (str_ends_with($path, '/m07-surname')) {
            usleep(1_500_000); // lange genug, dass alle anderen Aufrufe in den laufenden Abruf fallen

            return Create::promiseFor($json(200, file_get_contents($fixtures . 'armory-profile-m07.json')));
        }

        return Create::promiseFor($json(404, '{"code":404}'));
    };
    $client = new BlizzardApiClient();
    (new ReflectionProperty(BlizzardApiClient::class, 'httpClient'))->setValue($client, new Client(['handler' => HandlerStack::create($handler)]));
    $character = new Character((int)$characterID);
    $armory = new CharacterArmory($client);
    $wait = (float)$start - microtime(true);
    if ($wait > 0) {
        usleep((int)($wait * 1_000_000));
    }
    $result = $armory->get($character, TIME_NOW);
    echo json_encode(['late' => $wait <= 0, 'refreshed' => $result['refreshed'], 'status' => $result['status'], 'data' => $result['data'] !== null]);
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
if (!BlizzardApiClient::isConfigured() || BlizzardApiClient::getRegion() !== 'eu') {
    fwrite(STDERR, "armory-lock-test: needs API options set and region eu on the test instance\n");
    $completed = true;
    exit(2);
}
$db = WCF::getDB();
$scalar = static function (string $sql, array $params = []) use ($db) {
    $statement = $db->prepare($sql);
    $statement->execute($params);

    return $statement->fetchSingleColumn();
};
$exec = static function (string $sql, array $params = []) use ($db): void {
    $db->prepare($sql)->execute($params);
};
$registry = RegistryHandler::getInstance();
$savedToken = $registry->get('de.pf90.lootandorder.roster', 'appToken');
$log = tempnam(sys_get_temp_dir(), 'lao-lock-');
$script = __FILE__;
/** @return list<?array{late: bool, refreshed: bool, status: ?string, data: bool}> */
$runAll = static function (int $characterID) use ($wscDir, $script, $log): array {
    file_put_contents($log, '');
    $start = microtime(true) + 3;
    $processes = [];
    for ($i = 0; $i < PROCESSES; $i++) {
        $pipes = [];
        $process = proc_open([PHP_BINARY, $script, $wscDir, 'child', (string)$characterID, sprintf('%.6F', $start), $log], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        $processes[] = [$process, $pipes];
    }
    $results = [];
    foreach ($processes as [$process, $pipes]) {
        $out = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        proc_close($process);
        $results[] = json_decode($out, true) ?? (print("child: {$out}{$error}\n") ? null : null);
    }

    return $results;
};
$profileRequests = static fn (): int => count(array_filter(file($log, FILE_IGNORE_NEW_LINES), static fn (string $p): bool => str_ends_with($p, '/m07-surname')));

$exec("DELETE FROM wcf1_lootandorder_character WHERE region = 'eu' AND blizzardCharacterID = 900007");
try {
    $exec(
        "INSERT INTO wcf1_lootandorder_character (region, blizzardCharacterID, slug, name, level, classID, raceID, faction, guildRank, lastUpdate, time)
         VALUES ('eu', 900007, 'm07-surname', 'M07', 1, 1, 2, 'HORDE', 3, ?, ?)",
        [TIME_NOW, TIME_NOW]
    );
    $id = (int)$scalar("SELECT characterID FROM wcf1_lootandorder_character WHERE blizzardCharacterID = 900007");

    // 1) ohne Stand
    $results = $runAll($id);
    $check(!in_array(null, $results, true) && array_filter(array_column($results, 'late')) === [], 'all processes started in time');
    $check($profileRequests() === 1, PROCESSES . ' simultaneous views: 1 profile request (' . $profileRequests() . ')');
    $check(count(array_filter(array_column($results, 'refreshed'))) === 1, 'exactly one view fetched');
    $busy = array_filter($results, static fn (?array $r): bool => $r !== null && !$r['refreshed']);
    $check(count($busy) === PROCESSES - 1 && array_unique(array_column($busy, 'status')) === ['busy'] && array_filter(array_column($busy, 'data')) === [],
        'the others show the busy notice (' . json_encode(array_count_values(array_column($busy, 'status'))) . ')');
    $stored = $scalar("SELECT status FROM wcf1_lootandorder_character_armory WHERE characterID = ?", [$id]);
    $check($stored === 'ok', 'result stored (' . json_encode([$stored, $results]) . ')');

    // 2) mit veraltetem Stand: die übrigen zeigen ihn weiter
    $exec("UPDATE wcf1_lootandorder_character_armory SET lastFetch = 1, lastAttempt = 1 WHERE characterID = ?", [$id]);
    $results = $runAll($id);
    $check($profileRequests() === 1 && !in_array(null, $results, true) && array_unique(array_column($results, 'data')) === [true],
        'stale data: 1 profile request (' . $profileRequests() . '), all views show data');
} finally {
    $exec("DELETE FROM wcf1_lootandorder_character WHERE region = 'eu' AND blizzardCharacterID = 900007");
    unlink($log);
    $savedToken === null
        ? $registry->delete('de.pf90.lootandorder.roster', 'appToken')
        : $registry->set('de.pf90.lootandorder.roster', 'appToken', $savedToken);
}
$completed = true;
echo "armory-lock-test: {$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
