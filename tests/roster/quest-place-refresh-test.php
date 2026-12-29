<?php

/**
 * Prüft das selbsttätige Laden von Beginn und Abgabe (Roster 0.35.0: QuestPlaceRefresh, QuestPlaceSource, QuestPlaces) auf einer LOKALEN
 * Testinstanz mit nachgebildeten Antworten, alles in einer Transaktion, die am Ende zurückgerollt wird:
 *   sudo -u www-data php tests/roster/quest-place-refresh-test.php /var/www/wsc
 * Aus dem Repository-Wurzelverzeichnis; Region eu, Sprache de_DE. Aufbau der Seiten wie am 2026-12-29 geprüft (108 Quests), gekürzt.
 */

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use wcf\data\lootandorder\quest\QuestList;
use wcf\system\lootandorder\ApiThrottle;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\CharacterArmory;
use wcf\system\lootandorder\QuestPlaceException;
use wcf\system\lootandorder\QuestPlaceRefresh;
use wcf\system\lootandorder\QuestPlaces;
use wcf\system\lootandorder\QuestPlaceSource;
use wcf\system\registry\RegistryHandler;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
if ($wscDir === '' || !is_file($wscDir . '/global.php')) {
    fwrite(STDERR, "usage: php tests/roster/quest-place-refresh-test.php <wsc-dir>\n");
    exit(2);
}
chdir($wscDir);
$completed = false;
register_shutdown_function(static function () use (&$completed): void {
    if (!$completed) {
        fwrite(STDERR, "quest-place-refresh-test: aborted before the summary\n");
        exit(1);
    }
});
if (($argv[2] ?? '') === 'disabled') {
    define('LOOTANDORDER_QUEST_PLACES', 0);
}
require $wscDir . '/global.php';

$checks = $failed = 0;
$check = static function (bool $ok, string $label, mixed $detail = null) use (&$checks, &$failed): void {
    $checks++;
    if (!$ok) {
        $failed++;
        echo "FAIL: {$label}" . ($detail !== null ? ' ' . json_encode($detail, JSON_UNESCAPED_UNICODE) : '') . "\n";
    }
};
if (!BlizzardApiClient::isConfigured() || BlizzardApiClient::getRegion() !== 'eu' || CharacterArmory::getLocale() !== 'de_DE') {
    fwrite(STDERR, "quest-place-refresh-test: needs API options set, region eu and German on the test instance\n");
    $completed = true;
    exit(2);
}

$exec = static fn (string $sql, array $params = []) => WCF::getDB()->prepare($sql)->execute($params);
$quest = static function (int $id): array {
    $statement = WCF::getDB()->prepare("SELECT places, lastPlaceFetch, lastPlaceAttempt FROM wcf1_lootandorder_quest_directory WHERE questID = ?");
    $statement->execute([$id]);
    $row = $statement->fetchArray();

    return ['places' => $row['places'] !== null ? json_decode($row['places'], true) : null, 'fetch' => (int)$row['lastPlaceFetch'], 'attempt' => (int)$row['lastPlaceAttempt']];
};

// Seite einer Quest: Bezeichnung => [Art, Adresse, Name, Hinweis] (HTML), sonst fertiger Wert
$page = static function (int $id, array $facts): string {
    $html = '';
    foreach (['Quest ID' => $id] + $facts as $label => $value) {
        if (is_array($value)) {
            [$kind, $path, $name, $note] = $value;
            $value = "<a href=\"/realms/forever/{$kind}/{$path}/\">{$name}</a><span class=\"fdb-fact-note\">{$note}</span>"
                . '<span class="fdb-fact-code"><code>/way X 1 2</code><button type="button"><svg><path d="M4 16"/></svg><span>Copy</span></button></span>';
        }
        $html .= "<div class=\"oog-cd-fact\">\n<dt>{$label}</dt>\n<dd>{$value}</dd></div>";
    }

    return '<!DOCTYPE html><html><head><title>Seite – Test</title></head><body><nav><a href="/x">Starts at</a></nav>'
        . '<dl class="oog-cd-stats"><div><dt>Starts at</dt><dd>falsche Liste</dd></div></dl><h2 class="fdb-facts-title">Quick facts</h2>'
        . "<dl class=\"oog-cd-facts fdb-facts\">{$html}</dl><custom-tag>&nbsp;</custom-tag></body></html>";
};
$npc = static fn (string $path, string $name, string $note): array => ['npc', $path, $name, $note];
$varimathras = $npc('2425-varimathras', 'Varimathras', 'Undercity 56.3, 92.2');
$pages = [
    201 => $page(201, ['Starts at' => $varimathras, 'Ends at' => $npc('11878-nathanos', 'Nathanos Blightcaller', 'Eastern Plaguelands 22.2, 63.5')]),
    202 => $page(202, ['Starts at' => ['item', '5099-hoof', 'Hoof of Lakota&#x27;mani', 'An item that starts the quest'], 'Ends at' => $npc('3387-jorn', 'Jorn Skyseer', 'The Barrens 44.9, 59.1')]),
    203 => $page(203, ['Starts at' => $npc('259988-gorgegut', 'Gorgegut', 'Riverglades 69.6, 25.9. Also Hamur'), 'Ends at' => $npc('259988-gorgegut', 'Gorgegut', 'Where it starts')]),
    204 => $page(204, ['Starts at' => $npc('14338-knot', 'Knot Thimblejack', 'Inside Dire Maul'), 'Ends at' => $npc('16013-deliana', 'Deliana', 'Location unknown')]),
    // stehen in der Liste: umherlaufend, deutscher Name; ein Name in zwei Zonen
    205 => $page(205, ['Starts at' => $npc('2988-morin', 'Morin Cloudstalker', 'Mulgore 54.8, 64.3'), 'Ends at' => $npc('3188-gadrin', 'Master Gadrin', 'Durotar 55.9, 74.6')]),
    206 => $page(206, ['Starts at' => $npc('3188-gadrin', 'Master Gadrin', 'Orgrimmar 1.0, 2.0'), 'Ends at' => ['object', '1-nailed-plank', 'Nailed Plank', 'The Barrens 46.4, 73.8. Also Nailed Plank']]),
    207 => $page(207, []),
];

// 1) Auswertung
$parse = static fn (int $id): array => QuestPlaceSource::parse($pages[$id], $id);
$check($parse(201) === [
    'start' => ['kind' => 'npc', 'id' => 2425, 'name' => 'Varimathras', 'zone' => 'Undercity', 'point' => [56.3, 92.2]],
    'end' => ['kind' => 'npc', 'id' => 11878, 'name' => 'Nathanos Blightcaller', 'zone' => 'Eastern Plaguelands', 'point' => [22.2, 63.5]],
], 'zwei Personen mit Koordinaten', $parse(201));
$check($parse(202)['start'] === ['kind' => 'item', 'id' => 5099, 'name' => "Hoof of Lakota'mani"], 'startender Gegenstand', $parse(202));
$check($parse(203)['start']['also'] === 'Hamur' && $parse(203)['end'] === ['kind' => 'npc', 'id' => 259988, 'name' => 'Gorgegut', 'zone' => 'Riverglades', 'point' => [69.6, 25.9]], '„Where it starts“ und weitere Person', $parse(203));
$check($parse(204) === ['start' => ['kind' => 'npc', 'id' => 14338, 'name' => 'Knot Thimblejack', 'zone' => 'Dire Maul', 'inside' => true], 'end' => ['kind' => 'npc', 'id' => 16013, 'name' => 'Deliana']], 'im Dungeon; Ort unbekannt', $parse(204));
$check(!isset($parse(206)['end']['also']) && $parse(207) === [], 'gleicher Name nicht doppelt; ohne Angaben leer');
$check(QuestPlaceSource::parse($page(8, ['Starts at' => $npc('1-x', 'Süßer „Wüterich“ À', "Un&#x27;Goro Crater 100.0, 0")]), 8)['start'] === ['kind' => 'npc', 'id' => 1, 'name' => 'Süßer „Wüterich“ À', 'zone' => "Un'Goro Crater", 'point' => [100.0, 0.0]], 'Umlaute und Sonderzeichen');
$rejects = static function (string $html, int $id = 8): bool {
    try {
        QuestPlaceSource::parse($html, $id);
    } catch (QuestPlaceException $e) {
        return $e->pausedUntil === null;
    }

    return false;
};
$check($rejects('') && $rejects('<html><body>Just a moment...</body></html>') && $rejects($pages[201]), 'leere, fremde und falsche Seite: Fehler statt Angaben');
foreach ([
    'unbekannter Hinweis' => $npc('1-x', 'X', 'Sold by Y'), 'Koordinate über 100' => $npc('1-x', 'X', 'Durotar 101.0, 5.0'), 'fremde Adresse' => ['guild', '1-x', 'X', 'Durotar 1.0, 5.0'],
    'ohne Namen' => $npc('1-x', ' ', 'Durotar 1.0, 5.0'), 'ohne Link' => 'Somebody', 'Beginn verweist auf sich' => $npc('1-x', 'X', 'Where it starts'),
] as $label => $value) {
    $check($rejects($page(8, ['Starts at' => $value])), "{$label}: Fehler statt Angaben");
}

$requests = $slept = [];
$respond = null;
$http = new Client(['handler' => HandlerStack::create(static function (RequestInterface $request, array $options) use (&$requests, &$respond, $pages) {
    $uri = (string)$request->getUri();
    $requests[] = $uri;
    if ($respond !== null) {
        return ($respond)($request);
    }
    if (preg_match('~^https://outof\.games/realms/forever/quest/(\d+)(-quest)?/$~', $uri, $m) !== 1 || !isset($pages[$m[1]])) {
        return Create::promiseFor(new Response(404, [], 'nicht gefunden'));
    }
    $response = isset($m[2]) ? new Response(200, [], $pages[$m[1]]) : new Response(301, ['Location' => "/realms/forever/quest/{$m[1]}-quest/"], 'Umleitung');
    // wie der echte Client: Der Inhalt geht in den angegebenen Puffer
    $options['sink']->write((string)$response->getBody());

    return Create::promiseFor($response);
})]);
$areas = ['en_US' => [1 => 'Undercity', 2 => 'The Barrens', 3 => 'Riverglades', 4 => 'Dire Maul', 5 => 'Dire Maul'], 'de_DE' => [1 => 'Undercity', 2 => 'Brachland', 3 => 'Flusslande', 4 => 'Düsterbruch', 5 => 'Anderer Name']];
$blizzardStatus = 200;
$blizzardCalls = [];
$blizzard = new BlizzardApiClient();
(new ReflectionProperty(BlizzardApiClient::class, 'httpClient'))->setValue($blizzard, new Client(['handler' => HandlerStack::create(static function (RequestInterface $request) use (&$areas, &$blizzardStatus, &$blizzardCalls) {
    if (str_contains($request->getUri()->getPath(), 'token')) {
        return Create::promiseFor(new Response(200, [], json_encode(['access_token' => 'test-token', 'token_type' => 'bearer', 'expires_in' => 86399])));
    }
    parse_str($request->getUri()->getQuery(), $query);
    $blizzardCalls[] = [$request->getUri()->getPath(), $query['namespace'], $query['locale']];
    $list = [];
    foreach ($areas[$query['locale']] as $id => $name) {
        $list[] = ['key' => ['href' => 'x'], 'name' => $name, 'id' => $id];
    }

    return Create::promiseFor(new Response($blizzardStatus, [], json_encode(['areas' => $list])));
})]));
$seconds = 0.0;
$clock = static function () use (&$seconds): float {
    return $seconds;
};
$sleep = static function (int $gap) use (&$slept, &$seconds): void {
    $slept[] = $gap;
    $seconds += $gap;
};
$run = static function (int $time) use ($http, $blizzard, $clock, $sleep, &$requests, &$slept): array {
    $requests = $slept = [];
    QuestPlaceRefresh::run($http, $blizzard, $time, $clock, $sleep);

    return QuestPlaceRefresh::getStatus() ?? [];
};
$questIDs = static function () use (&$requests): array {
    return array_values(array_unique(array_map(static fn (string $uri) => (int)preg_replace('~^.*/quest/(\d+).*$~', '$1', $uri), $requests)));
};
$tooltip = static function (int $id): array {
    $list = new QuestList();
    $list->setObjectIDs([$id]);
    $list->readObjects();
    $quest = $list->getObjects()[$id];
    $lines = array_map(static fn (array $place) => implode(' | ', [$place['name'], ...$place['spots']]), $quest->getPlaces());
    WCF::getTPL()->assign(['linkedQuest' => $quest]);

    // Koordinaten enthalten geschützte Leerzeichen
    return str_replace("\u{a0}", ' ', $lines + ['source' => $quest->getPlaceSource(), 'html' => WCF::getTPL()->fetch('__lootAndOrderQuestTooltip')]);
};

$registry = RegistryHandler::getInstance();
$saved = [];
foreach (['questPlaceRefresh', 'throttledUntil'] as $field) {
    $saved[$field] = $registry->get('de.pf90.lootandorder.roster', $field);
}
WCF::getDB()->beginTransaction();
try {
    foreach (['quest_directory', 'item', 'character'] as $table) {
        $exec("DELETE FROM wcf1_lootandorder_{$table}");
    }
    $exec("DELETE FROM wcf1_message_embedded_object");
    $registry->delete('de.pf90.lootandorder.roster', 'questPlaceRefresh');
    $registry->delete('de.pf90.lootandorder.roster', 'throttledUntil');
    (new ReflectionProperty(ApiThrottle::class, 'end'))->setValue(null, null);
    (new ReflectionProperty(QuestPlaceRefresh::class, 'status'))->setValue(null, null);
    $t = 1800000000;
    $exec("INSERT INTO wcf1_lootandorder_item (itemID, name, quality, source) VALUES (5099, 'Huf von Lakota''mani', 'COMMON', 'forever')");
    // 4941 steht vollständig in der Liste, 98325 nur mit Abgabe, 299 braucht niemand
    foreach ([201, 202, 203, 204, 205, 206, 207, 208, 299, 4941, 98325] as $id) {
        $exec("INSERT INTO wcf1_lootandorder_quest_directory (questID, name, lastSeen) VALUES (?, ?, ?)", [$id, "Quest {$id}", $t]);
    }
    $exec("INSERT INTO wcf1_lootandorder_character (region, blizzardCharacterID, slug, name, level, classID, raceID, faction, guildRank, lastUpdate, time)
           VALUES ('eu', 990001, 'tharok-test', 'Tharok', 60, 1, 2, 'HORDE', 3, ?, ?)", [$t, $t]);
    foreach ([201, 202, 203, 204, 205, 206, 207, 208, 4941, 98325] as $id) {
        $exec("INSERT INTO wcf1_lootandorder_character_quest (characterID, questID) SELECT characterID, ? FROM wcf1_lootandorder_character", [$id]);
    }
    $exec("INSERT INTO wcf1_message_embedded_object (messageObjectTypeID, messageID, embeddedObjectTypeID, embeddedObjectID)
           SELECT objectTypeID, 990001, objectTypeID, 203 FROM wcf1_object_type WHERE objectType = 'de.pf90.lootandorder.roster.quest'");

    if (($argv[2] ?? '') === 'disabled') {
        $exec("UPDATE wcf1_lootandorder_quest_directory SET places = ? WHERE questID = 201", [json_encode($parse(201))]);
        $check($run($t) === [] && $requests === [] && $blizzardCalls === [], 'abgeschaltet: keine Abrufe');
        $check($tooltip(201)['source'] === '' && !isset($tooltip(201)['start']) && $tooltip(4941)['end'] === 'Thrall | Orgrimmar 32,0 / 37,8', 'abgeschaltet: nur die Liste');
        $check(QuestPlaceRefresh::getCounts() === ['used' => 10, 'known' => 2], 'abgeschaltet: Zahlen', QuestPlaceRefresh::getCounts());
    } else {
        // 2) erster Lauf
        $status = $run($t);
        $check($questIDs() === [203, 201, 202, 204, 205, 206, 207, 208, 98325], 'nur gebrauchte Quests, verlinkte zuerst, ohne vollständige der Liste', $questIDs());
        $check($slept === array_fill(0, 8, 1), 'Pause zwischen den Quests', $slept);
        $check($status['result'] === 'ok' && $status['loaded'] === 6 && $status['message'] === '', 'Ergebnis: sechs mit Ort', $status);
        $check($requests[0] === 'https://outof.games/realms/forever/quest/203/' && $requests[1] === 'https://outof.games/realms/forever/quest/203-quest/', 'nur Nummer übertragen, Umleitung auf den Namen verfolgt', $requests);
        $check($quest(201) === ['places' => $parse(201), 'fetch' => $t, 'attempt' => $t] && $quest(208)['places'] === null && $quest(208)['fetch'] === $t && $quest(207)['places'] === [], 'gespeichert; unbekannte bleibt ohne', $quest(201));
        $check($blizzardCalls === [['/data/wow/quest/area/index', 'static-forever-eu', 'en_US'], ['/data/wow/quest/area/index', 'static-forever-eu', 'de_DE']], 'Zonennamen aus WoW Forever', $blizzardCalls);
        $check(QuestPlaceRefresh::getZones() === ['Undercity' => 'Undercity', 'The Barrens' => 'Brachland', 'Riverglades' => 'Flusslande', 'Dire Maul' => 'Düsterbruch'], 'Zonen übersetzt', QuestPlaceRefresh::getZones());
        $check(QuestPlaceRefresh::getCounts() === ['used' => 10, 'known' => 8], 'Zahlen für das ACP', QuestPlaceRefresh::getCounts());

        // 3) Anzeige
        $lines = static fn (int $id): array => array_diff_key($tooltip($id), ['html' => 1]);
        $check($lines(201) === ['start' => 'Varimathras | Undercity 56,3 / 92,2', 'end' => 'Nathanos Blightcaller | Eastern Plaguelands 22,2 / 63,5', 'source' => 'Out of Games'], 'Personen; Zone ohne Übersetzung bleibt englisch', $lines(201));
        $check($lines(202) === ['start' => 'Huf von Lakota\'mani | startet die Quest', 'end' => 'Jorn Skyseer | Brachland 44,9 / 59,1', 'source' => 'Out of Games'], 'Gegenstand mit deutschem Namen', $lines(202));
        $exec("UPDATE wcf1_lootandorder_item SET source = 'classic' WHERE itemID = 5099");
        $check($lines(202)['start'] === 'Hoof of Lakota\'mani | startet die Quest', 'Name nur aus WoW Forever', $lines(202));
        $check($lines(203) === ['start' => 'Gorgegut | Flusslande 69,6 / 25,9 | auch: Hamur', 'end' => 'Gorgegut | Flusslande 69,6 / 25,9', 'source' => 'Out of Games'], 'weitere Person', $lines(203));
        $check($lines(204) === ['start' => 'Knot Thimblejack | Düsterbruch', 'end' => 'Deliana', 'source' => 'Out of Games'], 'im Dungeon; ohne Ort nur der Name', $lines(204));
        $check($lines(205) === ['start' => 'Morin Cloudstalker | Mulgore, läuft umher', 'end' => 'Meister Gadrin | Durotar 56,0 / 74,7', 'source' => 'Out of Games'], 'bekannte Personen wie in der Liste', $lines(205));
        $check($lines(206) === ['start' => 'Meister Gadrin | Orgrimmar 1,0 / 2,0', 'end' => 'Festgenagelte Planke | Brachland 46,1 / 74,3', 'source' => 'Out of Games'], 'andere Zone: geladene Koordinaten, deutscher Name', $lines(206));
        $check($lines(207) === ['source' => ''] && $lines(208) === ['source' => ''], 'nichts bekannt: keine Orte, keine Quelle');
        $check($lines(4941)['source'] === '' && $lines(4941)['start'] === 'Kriegsherr Goretooth | Ödland 5,8 / 47,6', 'Liste ohne Quelle');
        $check(QuestPlaces::get(98325, 'de_DE', $parse(201))['end']['name'] === 'Kriegsherr Goretooth' && QuestPlaces::get(98325, 'de_DE', $parse(201))['start']['name'] === 'Varimathras', 'Liste hat Vorrang, Geladenes füllt die Lücke');
        $html = $tooltip(201)['html'];
        $check(substr_count($html, 'Orte: Out of Games') === 1 && str_contains($html, '<strong>Varimathras</strong><span>Undercity 56,3 / 92,2</span>'), 'Quelle im Tooltip', $html);
        $check(!str_contains($tooltip(4941)['html'], 'Orte:') && !str_contains($tooltip(207)['html'], '<dl'), 'ohne geladene Orte keine Quelle, ohne Orte keine Liste');
        $evil = '"><script>x</script>%s';
        $exec("UPDATE wcf1_lootandorder_quest_directory SET places = ? WHERE questID = 201", [json_encode(['start' => ['kind' => 'npc', 'id' => 1, 'name' => $evil, 'zone' => $evil, 'point' => [1, 2], 'also' => $evil]])]);
        $check(!str_contains($tooltip(201)['html'], '<script') && substr_count($tooltip(201)['html'], '&lt;script&gt;') === 3, 'eingeschleuster Code maskiert', $tooltip(201)['html']);
        $exec("UPDATE wcf1_lootandorder_quest_directory SET places = ? WHERE questID = 201", [json_encode($parse(201))]);

        // 4) danach
        $blizzardCalls = [];
        $status = $run($t + 900);
        $check($requests === [] && $blizzardCalls === [] && $status['loaded'] === 0 && $status['result'] === 'ok', 'nichts fällig: keine Abrufe', $requests);
        $run($t + 7 * 86400 + 1);
        $check($questIDs() === [207, 208, 98325] && count($blizzardCalls) === 2, 'nach einer Woche nur unvollständige, Zonen neu', $questIDs());
        $run($t + 30 * 86400 + 1);
        $check($questIDs() === [203, 201, 202, 204, 205, 206, 207, 208, 98325], 'nach 30 Tagen alle', $questIDs());

        // 5) Fehler: Gespeichertes bleibt immer stehen
        $reset = static function () use ($exec, $registry): void {
            $exec("UPDATE wcf1_lootandorder_quest_directory SET lastPlaceFetch = 0, lastPlaceAttempt = 0");
            $registry->delete('de.pf90.lootandorder.roster', 'questPlaceRefresh');
            (new ReflectionProperty(QuestPlaceRefresh::class, 'status'))->setValue(null, null);
        };
        $answer = static fn (int $status, array $headers = [], string $body = '') => static fn () => Create::promiseFor(new Response($status, $headers, $body));
        $t += 40 * 86400;
        foreach ([
            '429 mit Dauer' => [$answer(429, ['Retry-After' => '1200']), 1200], '429 ohne Dauer' => [$answer(429), 3600], '503 mit Datum' => [$answer(503, ['Retry-After' => gmdate('D, d M Y H:i:s', $t + 7200) . ' GMT']), 7200],
            '429 mit zu langer Dauer' => [$answer(429, ['Retry-After' => '9999999']), 86400], '403' => [$answer(403), 86400], '500' => [$answer(500), 3600],
        ] as $label => [$respond, $pause]) {
            $reset();
            $status = $run($t);
            $check(count($requests) === 1 && $status['result'] === 'paused' && $status['pausedUntil'] === $t + $pause && str_starts_with($status['message'], 'HTTP '), "{$label}: Lauf endet, Pause {$pause} s", $status);
        }
        $status = $run($t + 1800);
        $check($requests === [] && $status['result'] === 'paused' && $status['message'] === 'HTTP 500 for /realms/forever/quest/203/', 'während der Pause keine Abrufe, Grund bleibt', $status);
        $respond = null;
        $status = $run($t + 3700);
        $check($questIDs() === [201, 202, 204, 205, 206, 207, 208, 98325] && $status['result'] === 'ok' && $status['message'] === '', 'danach weiter, die fehlerhafte Quest erst am nächsten Tag', $questIDs());
        $check($quest(203)['places'] === $parse(203), 'Gespeichertes bleibt');
        $run($t + 86400 + 1);
        $check($questIDs() === [203], 'nächster Tag', $questIDs());

        $reset();
        $respond = static fn (RequestInterface $request) => Create::rejectionFor(new ConnectException('Connection refused', $request));
        $status = $run($t);
        $check($status['result'] === 'paused' && $status['pausedUntil'] === $t + 3600 && count($requests) === 1 && str_contains($status['message'], 'Connection refused'), 'nicht erreichbar', $status);
        foreach (['fremder Server' => 'https://example.invalid/realms/forever/quest/203-x/', 'andere Quest' => '/realms/forever/quest/2030-x/', 'andere Seite' => '/accounts/login/', 'ohne Ziel' => ''] as $label => $target) {
            $reset();
            $respond = $answer(302, ['Location' => $target]);
            $status = $run($t);
            $check($questIDs() === [203, 201, 202] && count($requests) === 3 && preg_grep('~^https://outof\.games/~', $requests) === $requests && $status['result'] === 'paused', "Umleitung, {$label}: nicht verfolgt, nach drei Fehlern Schluss", $requests);
        }
        $reset();
        $respond = static fn (RequestInterface $request) => $answer(302, ['Location' => (string)$request->getUri()])();
        $run($t);
        $check(count($requests) === 9, 'Umleitung im Kreis endet', count($requests));
        $respond = null;
        $reset();
        $good = $pages[201];
        $http2 = new Client(['handler' => HandlerStack::create(static function (RequestInterface $request, array $options) use ($good) {
            $options['sink']->write(str_repeat(' ', 2 * 1024 * 1024) . $good);

            return Create::promiseFor(new Response(200));
        })]);
        try {
            (new QuestPlaceSource($http2))->load(201, $t);
            $check(false, 'zu große Antwort');
        } catch (QuestPlaceException $e) {
            $check(str_contains($e->getMessage(), 'too large'), 'zu große Antwort', $e->getMessage());
        }

        // eine fehlerhafte Seite hält die übrigen nicht auf
        $reset();
        $respond = static function (RequestInterface $request) use ($pages, $page, $npc): mixed {
            preg_match('~/quest/(\d+)~', (string)$request->getUri(), $m);

            return Create::promiseFor(new Response($m[1] === '202' ? 418 : 404));
        };
        $exec("UPDATE wcf1_lootandorder_quest_directory SET places = NULL WHERE questID = 208");
        $status = $run($t);
        $check($status['result'] === 'paused' && $quest(201)['places'] === $parse(201), 'unbekannter Fehlerstatus: Pause; 404 löscht nichts', $status);
        $respond = null;

        // 6) Zeitbudget und Umfang
        $reset();
        $slow = static function (int $gap) use (&$seconds): void {
            $seconds += 8;
        };
        $requests = [];
        QuestPlaceRefresh::run($http, $blizzard, $t, $clock, $slow);
        $check($questIDs() === [203, 201, 202], 'Zeitbudget 20 s', $questIDs());
        for ($id = 300; $id < 330; $id++) {
            $exec("INSERT INTO wcf1_lootandorder_quest_directory (questID, name, lastSeen) VALUES (?, ?, ?)", [$id, "Quest {$id}", $t]);
            $exec("INSERT INTO wcf1_lootandorder_character_quest (characterID, questID) SELECT characterID, ? FROM wcf1_lootandorder_character", [$id]);
        }
        $run($t + 900);
        $check(count($questIDs()) === QuestPlaceRefresh::BATCH_SIZE, 'höchstens 15 Quests je Lauf', $questIDs());

        // 7) Blizzard fällt aus
        $reset();
        $blizzardStatus = 500;
        $status = $run($t + 1800);
        $check($status['result'] === 'error' && $status['loaded'] > 0 && $lines(203)['start'] === 'Gorgegut | Riverglades 69,6 / 25,9 | auch: Hamur' && $lines(202)['end'] === 'Jorn Skyseer | Brachland 44,9 / 59,1', 'ohne Zonennamen: Orte trotzdem, bekannte Zonen übersetzt', $status);
        $blizzardStatus = 200;
        $check($run($t + 2700)['result'] === 'ok' && $lines(203)['end'] === 'Gorgegut | Flusslande 69,6 / 25,9', 'Zonennamen nachgeholt', $lines(203));
    }
} finally {
    WCF::getDB()->rollBackTransaction();
    foreach ($saved as $field => $value) {
        $value === null ? $registry->delete('de.pf90.lootandorder.roster', $field) : $registry->set('de.pf90.lootandorder.roster', $field, $value);
    }
}

$completed = true;
echo "quest-place-refresh-test: {$checks} checks, {$failed} failed" . ($failed === 0 ? ' – OK' : '') . "\n";
exit($failed === 0 ? 0 : 1);
