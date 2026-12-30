<?php

/**
 * Prüft die Questkarten (Roster 0.36.0: QuestMapImport, QuestMaps, Quest::getMapView(), LootAndOrderQuestMapAction) auf einer LOKALEN
 * Testinstanz mit erfundenen Karten, Schreibzugriffe in einer Transaktion, die am Ende zurückgerollt wird:
 *   sudo -u www-data php tests/roster/quest-map-test.php /var/www/wsc <Ordner von seed-quest-maps.php>
 */

use Laminas\Diactoros\ServerRequest;
use wcf\action\LootAndOrderQuestMapAction;
use wcf\data\lootandorder\quest\Quest;
use wcf\data\user\User;
use wcf\system\exception\IllegalLinkException;
use wcf\system\exception\PermissionDeniedException;
use wcf\system\lootandorder\QuestMapImport;
use wcf\system\lootandorder\QuestMaps;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
$files = rtrim($argv[2] ?? '', '/');
if (!is_file($wscDir . '/global.php') || !is_file("{$files}/karten.zip")) {
    fwrite(STDERR, "usage: php tests/roster/quest-map-test.php <wsc-dir> <directory>\n");
    exit(2);
}
$completed = false;
register_shutdown_function(static function () use (&$completed): void {
    if (!$completed) {
        fwrite(STDERR, "quest-map-test: aborted before the summary\n");
        exit(1);
    }
});
chdir($wscDir);
require $wscDir . '/global.php';

$checks = $failed = 0;
$check = static function (bool $ok, string $label, mixed $detail = null) use (&$checks, &$failed): void {
    $checks++;
    if (!$ok) {
        $failed++;
        echo "FAIL: {$label}" . ($detail !== null ? ' ' . json_encode($detail, JSON_UNESCAPED_UNICODE) : '') . "\n";
    }
};
$import = static function (string ...$names) use ($files): QuestMapImport {
    $import = new QuestMapImport();
    foreach ($names as $name) {
        $import->addFile("{$files}/{$name}", $name);
    }

    return $import;
};
$status = static function (int $map, array $headers = []): int|string {
    try {
        $request = (new ServerRequest())->withQueryParams(['map' => (string)$map]);
        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }

        return (new LootAndOrderQuestMapAction())->handle($request)->getStatusCode();
    } catch (IllegalLinkException) {
        return 'unbekannt';
    } catch (PermissionDeniedException) {
        return 'verboten';
    }
};

// 1) Einlesen
$all = $import('karten.zip');
$check(count($all->getImages()) === 54 && $all->getRejected() === [], '54 Karten aus einer ZIP-Datei', [count($all->getImages()), $all->getRejected()]);
$check(array_intersect_key($all->getImages()[1454], ['mimeType' => 1, 'width' => 1, 'height' => 1]) === ['mimeType' => 'image/webp', 'width' => 1002, 'height' => 668], 'Art und Maße');
$mixed = $import('gemischt.zip');
$check(array_keys($mixed->getImages()) === [1454, 1412] && $mixed->getImages()[1454]['mimeType'] === 'image/png' && $mixed->getImages()[1412]['mimeType'] === 'image/jpeg', 'Unterordner, Namenszusatz, PNG und JPEG', array_keys($mixed->getImages()));
$reasons = array_column($mixed->getRejected(), 'reason', 'file');
$check($reasons === [
    'liesmich.txt' => 'name', '9999.webp' => 'name', '14545.webp' => 'name', '1413.webp' => 'type', '1414.webp' => 'name', '1416.gif' => 'type', '1417.webp' => 'type',
    '1418.webp' => 'width', '1419.webp' => 'ratio', '1421.png' => 'width', '1420.webp' => 'size',
], 'Gründe der Ablehnung; versteckte Dateien zählen nicht', $reasons);
$start = microtime(true);
$check($import('kaputt.zip')->getRejected() === [['file' => 'kaputt.zip', 'reason' => 'archive']] && microtime(true) - $start < 2, 'abgeschnittene ZIP-Datei endet sofort');
$check($import('viele.zip')->getRejected() === [['file' => 'viele.zip', 'reason' => 'tooMany']], 'zu viele Dateien');
$both = $import('1455.webp', '1456 <b>x<b>.webp');
$check(array_keys($both->getImages()) === [1455] && array_column($both->getRejected(), 'reason') === ['type'], 'einzelne Bilder', $both->getRejected());

$db = WCF::getDB();
$db->beginTransaction();
try {
    // 2) Speichern
    QuestMaps::deleteAll();
    $check(QuestMaps::getCounts() === ['stored' => 0, 'zones' => 54] && QuestMaps::get(1454) === null, 'leer');
    $guest = new User(null);
    $admin = new User(1);
    WCF::getSession()->changeUser($admin, true);
    $check(QuestMaps::isEnabled() && QuestMaps::canView() && QuestMaps::getVisibleUrls() === [], 'ohne Karten keine Adressen');
    foreach ($all->getImages() as $mapID => $image) {
        QuestMaps::store($mapID, $image, 1000);
    }
    $check(QuestMaps::getCounts()['stored'] === 54 && QuestMaps::get(1454)['data'] === $all->getImages()[1454]['data'], 'gespeichert');
    $overview = QuestMaps::getOverview('de_DE');
    $check(count($overview) === 54 && array_column($overview, 'zone')[0] === 'Alteracgebirge' && $overview[0]['map']['width'] === 1002, 'Übersicht nach Namen', $overview[0]);
    $zones = array_column($overview, 'zone');
    $check(array_search('Ödland', $zones, true) < array_search('Silithus', $zones, true), 'Umlaute richtig sortiert', $zones);
    $old = QuestMaps::getVisibleUrls()[1454];
    QuestMaps::store(1454, $mixed->getImages()[1454], 2000);
    $check(QuestMaps::getCounts()['stored'] === 54 && QuestMaps::getVisibleUrls()[1454] !== $old, 'ersetzt: neue Adresse', $old);

    // 3) Ausliefern
    $response = (new LootAndOrderQuestMapAction())->handle((new ServerRequest())->withQueryParams(['map' => '1454']));
    $check($response->getStatusCode() === 200 && $response->getHeaderLine('content-type') === 'image/png' && $response->getHeaderLine('cache-control') === 'private, max-age=604800' && (string)$response->getBody() === $mixed->getImages()[1454]['data']
        && $response->getHeaderLine('x-content-type-options') === 'nosniff' && $response->getHeaderLine('x-robots-tag') === 'noindex', 'Bild mit Kopfzeilen', $response->getHeaders());
    $check($status(1454, ['if-none-match' => $response->getHeaderLine('etag')]) === 304 && $status(1454, ['if-none-match' => '"x"']) === 200, 'ETag');
    $check($status(9999) === 'unbekannt', 'unbekannte Karte');

    // 4) Quest
    $quest = new Quest(null, ['questID' => 4941, 'name' => 'x', 'places' => null, 'details' => null]);
    $view = $quest->getMapView();
    $check($view !== null && $view['crops']['start'][0]['url'] === QuestMaps::getVisibleUrls()[1418] && count($view['large']) === 2, 'Quest mit Karten', $view);
    $urls = $quest->getPlaces()['end']['urls'];
    $check($urls === ['https://foreverdb.net/maps/1454?pin=32.0%2C37.8%2CThrall'], 'Adresse bei ForeverDB.net', $urls);
    $wandering = new Quest(null, ['questID' => 6567, 'name' => 'x', 'places' => null, 'details' => null]);
    $check($wandering->getPlaces()['end']['urls'] === [], 'ohne Koordinaten keine Adresse');
    $faction = (new Quest(null, ['questID' => 79192, 'name' => 'x', 'places' => null, 'details' => null]))->getMapView();
    $check(array_column($faction['crops']['start'], 'zone') === ['Westfall (Horde)', 'Brachland (Allianz)'], 'Fraktion am Ausschnitt', $faction['crops']['start']);
    $check((new Quest(null, ['questID' => 1, 'name' => 'x', 'places' => null, 'details' => null]))->getMapView() === null, 'ohne Orte keine Karte');

    // 5) Rechte
    WCF::getSession()->changeUser($guest, true);
    $check(!QuestMaps::canView() && QuestMaps::getVisibleUrls() === [] && $quest->getMapView() === null, 'Gast: keine Karte');
    $check($quest->getPlaces()['end']['urls'] !== [], 'Gast: Link bleibt');
    $check($status(1454) === 'verboten' && $status(9999) === 'verboten', 'Gast: Bild gesperrt');
    $values = $db->prepare("SELECT g.groupType, v.optionValue FROM wcf1_user_group_option_value v JOIN wcf1_user_group_option o ON o.optionID = v.optionID JOIN wcf1_user_group g ON g.groupID = v.groupID WHERE o.optionName = 'user.lootandorder.canViewQuestMaps' AND g.groupType IN (1, 2, 3)");
    $values->execute();
    $values = $values->fetchMap('groupType', 'optionValue');
    ksort($values);
    $check(array_map('intval', $values) === [1 => 0, 2 => 0, 3 => 1], 'Vorgabe: Jeder und Gäste nein, registrierte Benutzer ja', $values);

    // 6) Löschen
    WCF::getSession()->changeUser($admin, true);
    QuestMaps::deleteAll();
    $check(QuestMaps::getVisibleUrls() === [] && $quest->getMapView() === null && $status(1454) === 'unbekannt', 'gelöscht');
} finally {
    $db->rollBackTransaction();
}

$completed = true;
echo "quest-map-test: {$checks} checks, {$failed} failed\n";
exit($failed ? 1 : 0);
