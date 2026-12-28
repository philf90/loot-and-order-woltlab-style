<?php
// Integrationstest für die Klassen- und Volks-Symbole (ArmoryImages::storeGameIcons(), Roster 0.8.4; Abruf im
// Gildenabgleich GuildRosterSync::run() ab 0.9.0, Antwort tests/fixtures/blizzard-forever/guild-roster.json) gegen eine
// lokale Testinstanz mit installiertem Roster-Paket. Aufruf (als Webserver-Benutzer, z. B. www-data):
//   php tests/roster/game-icons-test.php /var/www/wsc
// Zugangsdaten und Region setzt der Test selbst als Konstanten vor dem Laden von WoltLab (erfundene Werte, wie
// api-client-test.php); HTTP über einen Guzzle-Handler, der nach URL antwortet (Klassenmedien im Format von
// tests/fixtures/blizzard-forever/playable-class-media-1.json, mit GD erzeugte JPEGs): es geht keine Anfrage an
// Blizzard. Alles läuft in einer Transaktion, die am Ende zurückgerollt wird; der Registry-Eintrag `appToken` wird auf
// den vorherigen Stand zurückgesetzt, ebenso `guildSync` (Status des Gildenabgleichs). Fall 8 schreibt absichtlich einen
// Eintrag ins Fehlerprotokoll (fehlgeschlagener Symbolabruf). Nur für lokale Testinstanzen.
// Ab Roster 0.20.0 auch die Spezialisierungs-Symbole (Fälle 9–16): Medien-Antworten aus
// tests/fixtures/blizzard-forever/playable-specialization-media.json (echte Antworten vom 2026-12-18), Anzeige über
// ArmoryView::specializationIconUrl(), Character::getSpecializationIconUrl() und die Templates __lootAndOrderRoleText
// und __lootAndOrderArmoryPanels. Fall 16 schreibt absichtlich einen zweiten Eintrag ins Fehlerprotokoll.
declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use wcf\data\lootandorder\character\Character;
use wcf\system\lootandorder\ArmoryImages;
use wcf\system\lootandorder\ArmoryView;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\CharacterArmory;
use wcf\system\lootandorder\GameData;
use wcf\system\lootandorder\GuildRosterSync;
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
define('LOOTANDORDER_GUILD_SLUG', 'test-guild');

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
$specRows = static function () use ($db): array {
    $statement = $db->prepare("SELECT imageKey FROM wcf1_lootandorder_armory_image WHERE imageKey LIKE 'spec-%'
                                AND characterID IS NULL AND mimeType = 'image/jpeg' ORDER BY imageKey");
    $statement->execute();

    return $statement->fetchAll(\PDO::FETCH_COLUMN);
};
$specMedia = json_decode(
    (string)file_get_contents(__DIR__ . '/../fixtures/blizzard-forever/playable-specialization-media.json'),
    true,
    512,
    JSON_THROW_ON_ERROR
);
$professionMedia = json_decode(
    (string)file_get_contents(__DIR__ . '/../fixtures/blizzard-forever/profession-media.json'),
    true,
    512,
    JSON_THROW_ON_ERROR
);

$jpeg = (static function (): string {
    ob_start();
    imagejpeg(imagecreatetruecolor(56, 56));

    return (string)ob_get_clean();
})();
// $mode['foreignHost']: Klassenmedien mit fremder Bildadresse
$requests = [];
$mode = ['foreignHost' => false, 'mediaError' => false, 'specError' => false, 'profError' => false];
$guildRoster = (string)file_get_contents(__DIR__ . '/../fixtures/blizzard-forever/guild-roster.json');
$json = static fn (int $status, mixed $body): Response
    => new Response($status, ['Content-Type' => 'application/json'], is_string($body) ? $body : json_encode($body));
$handler = static function (RequestInterface $request) use (&$requests, &$mode, $json, $jpeg, $guildRoster, $specMedia, $professionMedia) {
    $uri = $request->getUri();
    $path = $uri->getPath();
    if (str_ends_with($uri->getHost(), 'battle.net') && str_contains($path, 'token')) {
        return Create::promiseFor($json(200, ['access_token' => 'test-token', 'token_type' => 'bearer', 'expires_in' => 86399]));
    }
    $requests[] = $uri->getHost() . $path;
    if ($uri->getHost() === 'render.worldofwarcraft.com') {
        return Create::promiseFor(new Response(200, ['Content-Type' => 'image/jpeg'], $jpeg));
    }
    if ($path === '/data/wow/guild/test-guild/roster') {
        return Create::promiseFor($json(200, $guildRoster)->withHeader('Last-Modified', 'Sun, 27 Dec 2026 12:00:22 GMT'));
    }
    if (preg_match('~^/data/wow/media/playable-class/(\d+)$~', $path, $m)) {
        if ($mode['mediaError']) {
            return Create::promiseFor($json(500, ['code' => 500, 'type' => 'BLZWEBAPI00000500', 'detail' => 'Internal']));
        }
        $host = $mode['foreignHost'] ? 'example.com' : 'render.worldofwarcraft.com';

        return Create::promiseFor($json(200, ['assets' => [[
            'key' => 'icon', 'value' => "https://{$host}/forever-eu/icons/56/62600{$m[1]}.jpg",
            'file_data_id' => (int)"62600{$m[1]}",
        ]], 'id' => (int)$m[1]]));
    }

    if (preg_match('~^/data/wow/media/playable-specialization/(\d+)$~', $path, $m) && isset($specMedia[$m[1]])) {
        if ($mode['specError']) {
            return Create::promiseFor($json(500, ['code' => 500, 'type' => 'BLZWEBAPI00000500', 'detail' => 'Internal']));
        }

        return Create::promiseFor($json(200, $specMedia[$m[1]]));
    }
    if (preg_match('~^/data/wow/media/profession/(\d+)$~', $path, $m) && isset($professionMedia[$m[1]])) {
        return Create::promiseFor($mode['profError']
            ? $json(500, ['code' => 500, 'type' => 'BLZWEBAPI00000500', 'detail' => 'Internal'])
            : $json(200, $professionMedia[$m[1]]));
    }

    return Create::promiseFor($json(404, ['code' => 404, 'type' => 'BLZWEBAPI00000404', 'detail' => 'Not Found']));
};
$client = new BlizzardApiClient();
(new ReflectionProperty(BlizzardApiClient::class, 'httpClient'))->setValue($client, new Client(['handler' => HandlerStack::create($handler)]));
$armory = new CharacterArmory($client);

$registry = RegistryHandler::getInstance();
$savedToken = $registry->get('de.pf90.lootandorder.roster', 'appToken');
$savedSync = $registry->get('de.pf90.lootandorder.roster', 'guildSync');

// Schlüssel
foreach (['class-1', 'class-11', 'race-2', 'race-96', 'spec-6', 'spec-613', 'prof-129'] as $key) {
    $check(ArmoryImages::isValidKey($key), "key ok: {$key}");
}
foreach (['class-0', 'class-1000', 'race-', 'race-x', 'class-1-avatar', 'classes-1', 'spec-0', 'spec-1000', 'specs-26', 'spec-26-x', 'prof-0', 'prof-2933', 'profs-129'] as $key) {
    $check(!ArmoryImages::isValidKey($key), "key rejected: {$key}");
}
$check(ArmoryImages::gameIconKeys([7, 1, 7, 0, -3], [2, 96, 4, 8]) === ['class-7', 'class-1', 'race-2', 'race-8'], 'keys: unique, races only with a known icon');
$check(ArmoryImages::gameIconKeys([7], [], [26, 62, 26, 0, 613]) === ['class-7', 'spec-26', 'spec-613'], 'keys: specializations unique, only known ones');
$check(ArmoryImages::gameIconKeys([], [], GameData::allSpecializationIDs()) === array_map(static fn (int $id) => "spec-{$id}", GameData::allSpecializationIDs()), 'keys: all 27 specializations');

$db->beginTransaction();
try {
    $db->prepare("DELETE FROM wcf1_lootandorder_armory_image WHERE imageKey LIKE 'class-%' OR imageKey LIKE 'race-%' OR imageKey LIKE 'spec-%' OR imageKey LIKE 'prof-%'")->execute();
    $now = TIME_NOW;

    // 1) erster Abruf: Klassenmedien über die API, Volkssymbol im Verzeichnis eines Klassensymbols
    $known = ArmoryImages::storeGameIcons($client, [1, 7], [2, 96], $now);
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
    $check(ArmoryImages::get('class-1') !== null && ArmoryImages::get('race-2') !== null, 'getImage finds the icons');

    // 2) alles aktuell: keine Anfrage
    $requests = [];
    $known = ArmoryImages::storeGameIcons($client, [7, 1], [2, 96], $now + 3600);
    $check($requests === [] && count($known) === 3, 'second call: no request');

    // 3) nur ein Volk fehlt: eine Klasse wird nur für das Verzeichnis abgefragt, kein Klassenbild geladen
    $requests = [];
    $known = ArmoryImages::storeGameIcons($client, [7, 1], [8], $now + 3600);
    $check($requests === [
        'eu.api.blizzard.com/data/wow/media/playable-class/7',
        'render.worldofwarcraft.com/forever-eu/icons/56/race_troll_male.jpg',
    ], 'race only: 1 class media for the directory, 1 download');
    $check(isset($known['race-8'], $known['class-7'], $known['class-1']), 'race only: known icons returned');

    // 4) nach Ablauf (wie Item-Symbole) neu laden
    $requests = [];
    ArmoryImages::storeGameIcons($client, [1], [], $now + ProfileRefresh::EXPIRE_AGE - ArmoryImages::CHARACTER_IMAGE_TTL + 1);
    $check(count($requests) === 2, 'expired icon fetched again');

    // 5) fremde Bildadresse: nichts laden, nichts speichern
    $db->prepare("DELETE FROM wcf1_lootandorder_armory_image WHERE imageKey LIKE 'class-%' OR imageKey LIKE 'race-%'")->execute();
    $mode['foreignHost'] = true;
    $requests = [];
    $known = ArmoryImages::storeGameIcons($client, [3], [6], $now);
    $check($known === [] && $rows() === [] && $requests === ['eu.api.blizzard.com/data/wow/media/playable-class/3'], 'foreign host: no download, nothing stored');
    $mode['foreignHost'] = false;

    // 6) ohne bekannte IDs: keine Anfrage
    $requests = [];
    $check(ArmoryImages::storeGameIcons($client, [], [96, 4], $now) === [] && $requests === [], 'no class, unknown races: no request');

    // 7) Gildenabgleich (ab 0.9.0): nach erfolgreichem Abgleich die Symbole der Mitglieder (Fixture: Klassen 2, 3, 5,
    // 8, 11; Völker 5, 6, 8, 96 – 96 ohne Symbol)
    $db->prepare("DELETE FROM wcf1_lootandorder_armory_image WHERE imageKey LIKE 'class-%' OR imageKey LIKE 'race-%'")->execute();
    $requests = [];
    $status = GuildRosterSync::run($client);
    $media = array_values(array_filter($requests, static fn (string $r) => str_contains($r, 'media/playable-class')));
    sort($media);
    $check($status['result'] === GuildRosterSync::RESULT_OK && $status['members'] === 8, 'sync: ok, 8 members');
    $check($status['dataTime'] === 1798372822, 'sync: data time from the Last-Modified header');
    $check($media === array_map(static fn (int $id) => "eu.api.blizzard.com/data/wow/media/playable-class/{$id}", [11, 2, 3, 5, 8]), 'sync: class media for the 5 member classes');
    $check(array_column($rows(), 'imageKey') === ['class-11', 'class-2', 'class-3', 'class-5', 'class-8', 'race-5', 'race-6', 'race-8'], 'sync: 5 class and 3 race icons stored');

    // 8) Symbolabruf scheitert (HTTP 500): Status des Abgleichs bleibt „ok“, nichts gespeichert
    $db->prepare("DELETE FROM wcf1_lootandorder_armory_image WHERE imageKey LIKE 'class-%' OR imageKey LIKE 'race-%'")->execute();
    $mode['mediaError'] = true;
    $status = GuildRosterSync::run($client);
    $mode['mediaError'] = false;
    $check($status['result'] === GuildRosterSync::RESULT_OK && $rows() === [], 'sync: icon error does not change the status');

    // 9) Spezialisierungen (ab 0.20.0): nur bekannte IDs, Medien über die API, gleiche Datei nur einmal geladen
    // (Waffen 26 und Meucheln 253 teilen sich 132292.jpg); 62 ist keine Spezialisierung
    $db->prepare("DELETE FROM wcf1_lootandorder_armory_image WHERE imageKey LIKE 'class-%' OR imageKey LIKE 'race-%' OR imageKey LIKE 'spec-%' OR imageKey LIKE 'prof-%'")->execute();
    $requests = [];
    $known = ArmoryImages::storeGameIcons($client, [], [], $now, [26, 253, 594, 0, 62, 26]);
    sort($requests);
    $check($requests === [
        'eu.api.blizzard.com/data/wow/media/playable-specialization/253',
        'eu.api.blizzard.com/data/wow/media/playable-specialization/26',
        'eu.api.blizzard.com/data/wow/media/playable-specialization/594',
        'render.worldofwarcraft.com/forever-eu/icons/56/132292.jpg',
        'render.worldofwarcraft.com/forever-eu/icons/56/135920.jpg',
    ], 'specs: 3 media requests, 2 downloads (shared file once), no class request');
    $check(array_keys($known) === ['spec-26', 'spec-253', 'spec-594'] || (count($known) === 3 && isset($known['spec-26'], $known['spec-253'], $known['spec-594'])), 'specs: 3 icons known');
    $check($specRows() === ['spec-253', 'spec-26', 'spec-594'] && $rows() === [], 'specs: stored without character, no class/race rows');
    $check(ArmoryImages::get('spec-26')['data'] === ArmoryImages::get('spec-253')['data'], 'specs: shared file stored for both');

    // 10) alles aktuell: keine Anfrage; Aufruf wie im Bewerbungspaket (ohne Spezialisierungen) fragt keine an
    $requests = [];
    ArmoryImages::storeGameIcons($client, [], [], $now + 3600, [253, 26, 594]);
    $check($requests === [], 'specs: second call, no request');
    $requests = [];
    ArmoryImages::storeGameIcons($client, [1], [], $now + 3600);
    $check($requests !== [] && array_filter($requests, static fn (string $r) => str_contains($r, 'specialization')) === [], 'call without specializations: no specialization request');

    // 11) nach Ablauf neu laden
    $requests = [];
    ArmoryImages::storeGameIcons($client, [], [], $now + ProfileRefresh::EXPIRE_AGE - ArmoryImages::CHARACTER_IMAGE_TTL + 1, [594]);
    $check($requests === [
        'eu.api.blizzard.com/data/wow/media/playable-specialization/594',
        'render.worldofwarcraft.com/forever-eu/icons/56/135920.jpg',
    ], 'specs: expired icon fetched again');

    // 12) Adressen: ArmoryView und Character (nur zur Klasse passende Auswahl)
    ArmoryView::resetSpecializationIconTimes();
    $url = ArmoryView::specializationIconUrl(26);
    $check($url !== null && str_contains($url, 'key=spec-26') && str_contains($url, '&t='), 'url: stored icon');
    $check(ArmoryView::specializationIconUrl(374) === null && ArmoryView::specializationIconUrl(62) === null
        && ArmoryView::specializationIconUrl(null) === null, 'url: null for not stored, unknown, none');
    $warrior = new Character(null, ['characterID' => 1, 'classID' => 1, 'specializationID' => 26]);
    $rogueSpecOnWarrior = new Character(null, ['characterID' => 2, 'classID' => 1, 'specializationID' => 253]);
    $noSpec = new Character(null, ['characterID' => 3, 'classID' => 1, 'specializationID' => null]);
    $check($warrior->getSpecializationIconUrl() === $url, 'character: icon of the chosen specialization');
    $check($rogueSpecOnWarrior->getSpecializationIconUrl() === null && $noSpec->getSpecializationIconUrl() === null, 'character: none for a foreign or no specialization');

    // 13) Template Rolle/Spezialisierung: Symbol vor dem Namen, ohne Adresse kein Symbol und kein Platzhalter
    $tpl = WCF::getTPL();
    $html = $tpl->render('wcf', '__lootAndOrderRoleText', ['role' => 'damage', 'roleLabel' => 'Schaden', 'specialization' => 'Waffen', 'specializationIconUrl' => $url]);
    $check(substr_count($html, 'class="lootAndOrderGameIcon"') === 1 && str_contains($html, htmlspecialchars($url))
        && str_contains($html, 'title="Waffen"') && strpos($html, 'lootAndOrderRoleIcon') < strpos($html, 'lootAndOrderGameIcon')
        && strpos($html, 'lootAndOrderGameIcon') < strpos($html, '<span>Waffen</span>'), 'role text: role icon, spec icon, name');
    $plain = $tpl->render('wcf', '__lootAndOrderRoleText', ['role' => 'damage', 'roleLabel' => 'Schaden', 'specialization' => 'Waffen']);
    $null = $tpl->render('wcf', '__lootAndOrderRoleText', ['role' => 'damage', 'roleLabel' => 'Schaden', 'specialization' => 'Waffen', 'specializationIconUrl' => null]);
    $check(!str_contains($plain, 'lootAndOrderGameIcon') && !str_contains($null, 'lootAndOrderGameIcon') && str_contains($plain, '<span>Waffen</span>'), 'role text: no icon without url');
    $roleOnly = $tpl->render('wcf', '__lootAndOrderRoleText', ['role' => 'tank', 'roleLabel' => 'Tank', 'specialization' => '', 'specializationIconUrl' => $url]);
    $check(!str_contains($roleOnly, 'lootAndOrderGameIcon'), 'role text: no spec icon without a specialization');

    // 14) Talente der Armory: Symbol je Baum mit bekannter ID, Platzhalter ohne (älterer Stand ohne id)
    $data = ['talents' => [['name' => 'Waffen', 'points' => 31, 'id' => 26], ['name' => 'Furor', 'points' => 5, 'id' => 256], ['name' => 'Schutz', 'points' => 0]]];
    $view = ArmoryView::variables($data, []);
    $check(array_column($view['talentTrees'], 'iconUrl') === [$url, null, null], 'talent trees: icon url per tree');
    $panels = $tpl->render('wcf', '__lootAndOrderArmoryPanels', ['armory' => $data] + $view);
    $check(substr_count($panels, '<img src="' . htmlspecialchars($url) . '"') === 1 && substr_count($panels, 'lootAndOrderGameIcon--none') === 2
        && str_contains($panels, 'lootAndOrderArmory__talents') && preg_match('~<dt><span class="lootAndOrderGameIcon lootAndOrderGameIcon--none"[^>]*></span>Furor</dt>~', $panels) === 1,
        'talent panel: 1 icon, 2 placeholders, icon directly in dt');

    // 15) Gildenabgleich: Symbole aller 27 Spezialisierungen (25 Dateien), danach keine weitere Anfrage
    $db->prepare("DELETE FROM wcf1_lootandorder_armory_image WHERE imageKey LIKE 'class-%' OR imageKey LIKE 'race-%' OR imageKey LIKE 'spec-%' OR imageKey LIKE 'prof-%'")->execute();
    $requests = [];
    $status = GuildRosterSync::run($client);
    $specRequests = array_values(array_filter($requests, static fn (string $r) => str_contains($r, 'playable-specialization')));
    $downloads = array_values(array_filter($requests, static fn (string $r) => str_starts_with($r, 'render.')));
    $check($status['result'] === GuildRosterSync::RESULT_OK && count($specRequests) === 27, 'sync: 27 specialization media requests');
    $check(count($downloads) === 25 + 12 + 5 + 3, 'sync: 25 spec files, 12 profession, 5 class and 3 race icons downloaded');
    $expectedSpecs = array_map(static fn (int $id) => "spec-{$id}", GameData::allSpecializationIDs());
    sort($expectedSpecs);
    $check($specRows() === $expectedSpecs, 'sync: 27 specialization icons stored');
    $requests = [];
    GuildRosterSync::run($client);
    $check(array_values(array_filter($requests, static fn (string $r) => str_contains($r, 'media/'))) === [], 'sync again: no media request');

    // 16) Spezialisierungs-Medien scheitern (HTTP 500): Status bleibt „ok“, nichts gespeichert
    $db->prepare("DELETE FROM wcf1_lootandorder_armory_image WHERE imageKey LIKE 'class-%' OR imageKey LIKE 'race-%' OR imageKey LIKE 'spec-%' OR imageKey LIKE 'prof-%'")->execute();
    $mode['specError'] = true;
    $status = GuildRosterSync::run($client);
    $mode['specError'] = false;
    $check($status['result'] === GuildRosterSync::RESULT_OK && $specRows() === [], 'sync: specialization media error does not change the status');

    // 17) Berufe (ab 0.25.0): nur bekannte IDs; Gildenabgleich holt alle 12; Fehler ändert den Status nicht
    $professionKeys = static function () use ($db): array {
        $statement = $db->prepare("SELECT imageKey FROM wcf1_lootandorder_armory_image WHERE imageKey LIKE 'prof-%' AND characterID IS NULL ORDER BY imageKey");
        $statement->execute();

        return $statement->fetchAll(\PDO::FETCH_COLUMN);
    };
    $check(ArmoryImages::gameIconKeys([], [], [], [186, 2933, 186, 0]) === ['prof-186'], 'professions: unique, only known ones');
    $requests = [];
    ArmoryImages::storeGameIcons($client, [], [], $now, [], [186, 2933]);
    sort($requests);
    $check($requests === [
        'eu.api.blizzard.com/data/wow/media/profession/186',
        'render.worldofwarcraft.com/forever-eu/icons/56/136248.jpg',
    ], 'professions: 1 media request, 1 download');
    ArmoryView::resetSpecializationIconTimes();
    $check(str_contains((string)ArmoryView::professionIconUrl(186), 'key=prof-186') && ArmoryView::professionIconUrl(129) === null
        && ArmoryView::professionIconUrl(2933) === null, 'professions: url only for the stored icon');
    $html = ArmoryView::professionHtml(186, 'Berg<bau');
    $check(str_contains($html, '<img') && str_ends_with($html, 'Berg&lt;bau</span>') && !str_contains($html, 'Berg<bau'), 'professions: icon and encoded name');
    $check(str_contains(ArmoryView::professionHtml(129, 'X'), 'lootAndOrderGameIcon--none'), 'professions: placeholder without icon');
    GuildRosterSync::run($client);
    $check(count($professionKeys()) === 12, 'sync: 12 profession icons stored');
    $requests = [];
    GuildRosterSync::run($client);
    $check(array_filter($requests, static fn (string $r) => str_contains($r, 'media/')) === [], 'sync again: no profession request');
    $db->prepare("DELETE FROM wcf1_lootandorder_armory_image WHERE imageKey LIKE 'prof-%'")->execute();
    $mode['profError'] = true;
    $status = GuildRosterSync::run($client);
    $mode['profError'] = false;
    $check($status['result'] === GuildRosterSync::RESULT_OK && $professionKeys() === [], 'sync: profession media error does not change the status');

    // 18) Höchststufe (ab 0.25.0)
    $max = GameData::maxLevel();
    $check((new Character(null, ['level' => $max]))->isMaxLevel() && !(new Character(null, ['level' => $max - 1]))->isMaxLevel(), 'max level: reached only at the configured level');
    $check(str_contains(ArmoryView::meter((string)$max, 100, true), 'lootAndOrderMeter--maxLevel') && !str_contains(ArmoryView::meter('225 / 225', 100), '--maxLevel'), 'meter: highlight only for the level, not for a full skill bar');
} finally {
    $db->rollBackTransaction();
    if ($savedToken === null) {
        $registry->delete('de.pf90.lootandorder.roster', 'appToken');
    } else {
        $registry->set('de.pf90.lootandorder.roster', 'appToken', $savedToken);
    }
    if ($savedSync === null) {
        $registry->delete('de.pf90.lootandorder.roster', 'guildSync');
    } else {
        $registry->set('de.pf90.lootandorder.roster', 'guildSync', $savedSync);
    }
}

$completed = true;
echo "game-icons-test: {$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
