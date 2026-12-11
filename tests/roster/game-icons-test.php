<?php
// Integrationstest für die Klassen- und Volks-Symbole (CharacterArmory::storeGameIcons(), Roster 0.8.4) gegen eine
// lokale Testinstanz mit installiertem Roster-Paket. Aufruf (als Webserver-Benutzer, z. B. www-data):
//   php tests/roster/game-icons-test.php /var/www/wsc
// Zugangsdaten und Region setzt der Test selbst als Konstanten vor dem Laden von WoltLab (erfundene Werte, wie
// api-client-test.php); HTTP über einen Guzzle-Handler, der nach URL antwortet (Klassenmedien im Format von
// tests/fixtures/blizzard-forever/playable-class-media-1.json, mit GD erzeugte JPEGs): es geht keine Anfrage an
// Blizzard. Alles läuft in einer Transaktion, die am Ende zurückgerollt wird; der Registry-Eintrag `appToken` wird auf
// den vorherigen Stand zurückgesetzt. Nur für lokale Testinstanzen.
declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\CharacterArmory;
use wcf\system\lootandorder\ProfileRefresh;
use wcf\system\registry\RegistryHandler;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
if ($wscDir === '' || !is_file($wscDir . '/global.php')) {
    fwrite(STDERR, "usage: php tests/roster/game-icons-test.php <wsc-dir>\n");
    exit(2);
}
define('LOOTANDORDER_CLIENT_ID', 'test-client-id-4711');
define('LOOTANDORDER_CLIENT_SECRET', 'test-secret-0815');
define('LOOTANDORDER_REGION', 'eu');

chdir($wscDir);
$completed = false;
register_shutdown_function(static function () use (&$completed): void {
    if (!$completed) {
        fwrite(STDERR, "game-icons-test: aborted before the summary\n");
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
$rows = static function () use ($db): array {
    $statement = $db->prepare("SELECT imageKey, characterID, mimeType FROM wcf1_lootandorder_armory_image
                                WHERE imageKey LIKE 'class-%' OR imageKey LIKE 'race-%' ORDER BY imageKey");
    $statement->execute();

    return $statement->fetchAll(\PDO::FETCH_ASSOC);
};

$jpeg = (static function (): string {
    ob_start();
    imagejpeg(imagecreatetruecolor(56, 56));

    return (string)ob_get_clean();
})();
// $mode['foreignHost']: Klassenmedien mit fremder Bildadresse
$requests = [];
$mode = ['foreignHost' => false];
$json = static fn (int $status, mixed $body): Response
    => new Response($status, ['Content-Type' => 'application/json'], is_string($body) ? $body : json_encode($body));
$handler = static function (RequestInterface $request) use (&$requests, &$mode, $json, $jpeg) {
    $uri = $request->getUri();
    $path = $uri->getPath();
    if (str_ends_with($uri->getHost(), 'battle.net') && str_contains($path, 'token')) {
        return Create::promiseFor($json(200, ['access_token' => 'test-token', 'token_type' => 'bearer', 'expires_in' => 86399]));
    }
    $requests[] = $uri->getHost() . $path;
    if ($uri->getHost() === 'render.worldofwarcraft.com') {
        return Create::promiseFor(new Response(200, ['Content-Type' => 'image/jpeg'], $jpeg));
    }
    if (preg_match('~^/data/wow/media/playable-class/(\d+)$~', $path, $m)) {
        $host = $mode['foreignHost'] ? 'example.com' : 'render.worldofwarcraft.com';

        return Create::promiseFor($json(200, ['assets' => [[
            'key' => 'icon', 'value' => "https://{$host}/forever-eu/icons/56/62600{$m[1]}.jpg",
            'file_data_id' => (int)"62600{$m[1]}",
        ]], 'id' => (int)$m[1]]));
    }

    return Create::promiseFor($json(404, ['code' => 404, 'type' => 'BLZWEBAPI00000404', 'detail' => 'Not Found']));
};
$client = new BlizzardApiClient();
(new ReflectionProperty(BlizzardApiClient::class, 'httpClient'))->setValue($client, new Client(['handler' => HandlerStack::create($handler)]));
$armory = new CharacterArmory($client);

$registry = RegistryHandler::getInstance();
$savedToken = $registry->get('de.pf90.lootandorder.roster', 'appToken');

// Schlüssel
foreach (['class-1', 'class-11', 'race-2', 'race-96'] as $key) {
    $check(CharacterArmory::isValidImageKey($key), "key ok: {$key}");
}
foreach (['class-0', 'class-1000', 'race-', 'race-x', 'class-1-avatar', 'classes-1'] as $key) {
    $check(!CharacterArmory::isValidImageKey($key), "key rejected: {$key}");
}
$check(CharacterArmory::gameIconKeys([7, 1, 7, 0, -3], [2, 96, 4, 8]) === ['class-7', 'class-1', 'race-2', 'race-8'], 'keys: unique, races only with a known icon');

$db->beginTransaction();
try {
    $db->prepare("DELETE FROM wcf1_lootandorder_armory_image WHERE imageKey LIKE 'class-%' OR imageKey LIKE 'race-%'")->execute();
    $now = TIME_NOW;

    // 1) erster Abruf: Klassenmedien über die API, Volkssymbol im Verzeichnis eines Klassensymbols
    $known = $armory->storeGameIcons($client, [1, 7], [2, 96], $now);
    sort($requests);
    $check($requests === [
        'eu.api.blizzard.com/data/wow/media/playable-class/1',
        'eu.api.blizzard.com/data/wow/media/playable-class/7',
        'render.worldofwarcraft.com/forever-eu/icons/56/626001.jpg',
        'render.worldofwarcraft.com/forever-eu/icons/56/626007.jpg',
        'render.worldofwarcraft.com/forever-eu/icons/56/race_orc_male.jpg',
    ], 'first call: 2 class media, 3 downloads, no request for race 96');
    $check(count($known) === 3 && isset($known['class-1'], $known['class-7'], $known['race-2']), 'first call: 3 icons known');
    $check($rows() === [
        ['imageKey' => 'class-1', 'characterID' => null, 'mimeType' => 'image/jpeg'],
        ['imageKey' => 'class-7', 'characterID' => null, 'mimeType' => 'image/jpeg'],
        ['imageKey' => 'race-2', 'characterID' => null, 'mimeType' => 'image/jpeg'],
    ], 'stored without character (public)');
    $check(CharacterArmory::getImage('class-1') !== null && CharacterArmory::getImage('race-2') !== null, 'getImage finds the icons');

    // 2) alles aktuell: keine Anfrage
    $requests = [];
    $known = $armory->storeGameIcons($client, [7, 1], [2, 96], $now + 3600);
    $check($requests === [] && count($known) === 3, 'second call: no request');

    // 3) nur ein Volk fehlt: eine Klasse wird nur für das Verzeichnis abgefragt, kein Klassenbild geladen
    $requests = [];
    $known = $armory->storeGameIcons($client, [7, 1], [8], $now + 3600);
    $check($requests === [
        'eu.api.blizzard.com/data/wow/media/playable-class/7',
        'render.worldofwarcraft.com/forever-eu/icons/56/race_troll_male.jpg',
    ], 'race only: 1 class media for the directory, 1 download');
    $check(isset($known['race-8'], $known['class-7'], $known['class-1']), 'race only: known icons returned');

    // 4) nach Ablauf (wie Item-Symbole) neu laden
    $requests = [];
    $armory->storeGameIcons($client, [1], [], $now + ProfileRefresh::EXPIRE_AGE - CharacterArmory::IMAGE_TTL + 1);
    $check(count($requests) === 2, 'expired icon fetched again');

    // 5) fremde Bildadresse: nichts laden, nichts speichern
    $db->prepare("DELETE FROM wcf1_lootandorder_armory_image WHERE imageKey LIKE 'class-%' OR imageKey LIKE 'race-%'")->execute();
    $mode['foreignHost'] = true;
    $requests = [];
    $known = $armory->storeGameIcons($client, [3], [6], $now);
    $check($known === [] && $rows() === [] && $requests === ['eu.api.blizzard.com/data/wow/media/playable-class/3'], 'foreign host: no download, nothing stored');
    $mode['foreignHost'] = false;

    // 6) ohne bekannte IDs: keine Anfrage
    $requests = [];
    $check($armory->storeGameIcons($client, [], [96, 4], $now) === [] && $requests === [], 'no class, unknown races: no request');
} finally {
    $db->rollBackTransaction();
    if ($savedToken === null) {
        $registry->delete('de.pf90.lootandorder.roster', 'appToken');
    } else {
        $registry->set('de.pf90.lootandorder.roster', 'appToken', $savedToken);
    }
}

$completed = true;
echo "game-icons-test: {$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
