<?php

/**
 * Prüft das selbsttätige Laden von Beginn und Abgabe (Roster 0.35.0: QuestPlaceRefresh, QuestPlaceSource, QuestPlaceData, QuestPlaces) auf
 * einer LOKALEN Testinstanz mit nachgebildeten Antworten, alles in einer Transaktion, die am Ende zurückgerollt wird:
 *   sudo -u www-data php tests/roster/quest-place-refresh-test.php /var/www/wsc
 * Aus dem Repository-Wurzelverzeichnis; Sprache de_DE. Aufbau der Dateien wie am 2026-12-29 geprüft; Inhalte erfunden oder einzelne
 * Zahlen, keine Datendatei von ForeverDB.net.
 */

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use wcf\data\lootandorder\quest\QuestList;
use wcf\system\lootandorder\CharacterArmory;
use wcf\system\lootandorder\QuestPlaceData;
use wcf\system\lootandorder\QuestPlaceException;
use wcf\system\lootandorder\QuestPlaceRefresh;
use wcf\system\lootandorder\QuestPlaces;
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
if (CharacterArmory::getLocale() !== 'de_DE') {
    fwrite(STDERR, "quest-place-refresh-test: needs German on the test instance\n");
    $completed = true;
    exit(2);
}

$exec = static fn (string $sql, array $params = []) => WCF::getDB()->prepare($sql)->execute($params);
$stored = static function (int $id): ?array {
    $statement = WCF::getDB()->prepare("SELECT places FROM wcf1_lootandorder_quest_directory WHERE questID = ?");
    $statement->execute([$id]);
    $places = $statement->fetchSingleColumn();

    return is_string($places) ? json_decode($places, true) : null;
};

// 1) Dateien nachbilden: Tabelle => Nummer => Text (Felder) oder ['s' => Punkte, 'e' => Punkte, 'o' => [Punkte je Ziel]]
$spot = static fn (int $map, float $x, float $y): string => base_convert((string)($map * 1_000_000 + (int)round($x * 10) * 1000 + (int)round($y * 10)), 10, 36);
$tables = static fn (): array => [
    'QuestForever' => [
        // Titel | Stufe | Mindeststufe | Ziel | Beginn | Abgabe | Spieler …
        'qfQuests' => [
            201 => 'A|60|56|Text.|n2425|n11878|21|0|0|59||0|', 202 => 'B "x"|22|10|Text \\ y|i5099|n3387|71|0|0|18||18|', 203 => 'C|1|1||n1|n1|3|1',
            220 => 'M|1|1||n1|n1|1', 221 => 'N|1|1||n1||1', 223 => 'P|1|1||n1||1', 224 => 'R|1|1||n1||1',
            206 => 'F|1|1||n3188|o11|1', 209 => 'I|1|1||n50|o51|1', 211 => 'K|1|1||n60||1',
        ],
        'qfSeen' => [
            201 => ['s' => $spot(1458, 56.3, 92.2), 'e' => $spot(1423, 22.2, 63.5), 'o' => ['zzz']], 202 => ['s' => $spot(1413, 1, 1), 'e' => $spot(1413, 44.9, 59.1)],
            // ganzer Kontinent und unbekannte Karte: unbrauchbar
            203 => ['s' => $spot(1414, 51.9, 55.4), 'e' => $spot(9999, 1, 2)], 206 => ['s' => $spot(1454, 1, 2), 'e' => $spot(1413, 46.4, 73.8)],
            209 => ['s' => $spot(1449, 99.9, 0)],
            // Ziele (ab 0.37.0) eigens unten geprüft
            220 => ['s' => $spot(1413, 45.9, 35.7), 'e' => $spot(1413, 45.9, 35.6), 'o' => [
                // bei der Abgabe, doppelt, Kontinent, zwei brauchbare; die Nachbarkarte hat weniger
                implode(' ', [$spot(1413, 45.8, 35.4), $spot(1413, 46.0, 33.8), $spot(1413, 46.0, 33.8), $spot(1414, 52, 55), $spot(1413, 47.3, 33.5), $spot(1412, 5, 5)]),
                // gleich viele auf zwei Karten: nicht eindeutig
                $spot(1411, 10, 10) . ' ' . $spot(1454, 10, 10),
                $spot(1412, 60, 60),
            ]],
            221 => ['o' => [implode(' ', array_map(static fn (int $i) => $spot(1413, 10 + $i, 10), range(1, 30)))]],
            222 => ['o' => [$spot(1413, 20, 20)]], 223 => ['s' => $spot(1413, 20, 20), 'o' => [$spot(1413, 20.5, 20.5)]],
        ],
        'qfPoi' => [201 => ['s' => $spot(1411, 9, 9)], 203 => ['e' => $spot(2548, 67.2, 21.7)], 221 => ['o' => [$spot(1412, 1, 1)]], 224 => ['o' => [$spot(1412, 7, 7)]]],
        'qfNpcNames' => [2425 => 'Varimathras', 11878 => 'Nathanos Blightcaller', 3387 => 'Jorn Skyseer', 1 => 'Süßer „Wüterich“ À', 3188 => 'Master Gadrin', 60 => 'Six'],
        'qfNpcSpots' => [1 => $spot(2548, 69.6, 25.9), 60 => $spot(1411, 10, 10) . ' ' . $spot(1411, 12, 11)],
        'qfItems' => [5099 => "Hoof of Lakota'mani"],
    ],
    'QuestQuestie' => [
        // … | Beginn (Feld 5) | Abgabe | … | was Classic ersetzt (Feld 10)
        'qqQuests' => [204 => '||||n70|n71||n||s', 205 => '||||n72 n73 n74 n72 n75 n76|', 210 => '||20'],
        'qqNpc' => [70 => 'Seventy|' . $spot(1411, 20, 20) . ' ' . $spot(1411, 60, 20), 72 => 'Two|' . $spot(1411, 5, 5) . ' ' . $spot(1412, 5, 5), 73 => 'Three|', 74 => 'Four|', 75 => 'Five|', 76 => 'Six|'],
        'qqObj' => [11 => 'Nailed Plank|'],
    ],
    'QuestClassic' => [
        // … | Beginn (Feld 10) | Abgabe | …
        'qcQuests' => [
            201 => 'A|60|56|h|0|178|||0|n9|n9|||||', 204 => 'D|1|1|h|0|0|||0|n80|n81|||||', 205 => 'E|1|1|h|0|0|||0||n2988|||||', 208 => 'H|1|1|h|0|0|||0|n82|n83|||||',
        ],
        'qcNpc' => [81 => 'Classic Person|' . $spot(1413, 30, 30), 82 => 'Knot|', 83 => '|' . $spot(1413, 31, 31), 2988 => 'Morin Cloudstalker|' . $spot(1412, 54.8, 64.3), 80 => 'Falsch|'],
        'qcObj' => [51 => 'Kiste|' . $spot(1413, 33, 33) . ' ' . $spot(1413, 33.5, 33.5) . ':2'],
    ],
    'QuestAtt' => ['qaQuests' => [207 => '||60||n90'], 'qaNpc' => [90 => 'Thera Duskwhisper|' . $spot(1452, 52.9, 40.4)]],
];
$lua = static function (array $tables): string {
    $text = "-- Data: test\nlocal FDB_text = [=====[\n-- [quest] = \"title|level\"\nlocal _, ns = ...\n";
    foreach ($tables as $name => $rows) {
        $text .= "ns.{$name} = {\n";
        foreach ($rows as $id => $row) {
            $text .= "[{$id}]=" . (is_array($row)
                ? '{' . implode(',', array_map(static fn ($key, $value) => $key === 'o' ? 'o={' . implode(',', array_map(static fn (int $i, string $spots) => '[' . ($i + 1) . "]=\"{$spots}\"", array_keys($value), $value)) . '}' : "{$key}=\"{$value}\"", array_keys($row), $row)) . '}'
                : '"' . addcslashes((string)$row, '"\\') . '"') . ",\n";
        }
        $text .= "}\n-- Kommentar\n";
    }

    return $text . "]=====]\nlocal FDB_lazy = 1\n";
};
$files = static fn (array $tables): array => array_map($lua, $tables);
$error = static function (array $files): string {
    try {
        new QuestPlaceData($files);
    } catch (QuestPlaceException $e) {
        return $e->pausedUntil === null ? $e->getMessage() : 'pausedUntil';
    }

    return '';
};

// 2) Auswertung
$data = new QuestPlaceData($files($tables()));
// wie in der Datenbank: Aus 30.0 wird 30
$expected = static fn (int $id): array => json_decode(json_encode($data->get($id)), true);
$is = static function (int $id, array $places, string $label) use ($check, $data): void {
    $check($data->get($id) === $places, $label, $data->get($id));
};
$npc = static fn (int $id, string $name, array $more = []): array => ['kind' => 'npc', 'id' => $id, 'name' => $name] + $more;
$is(201, ['start' => $npc(2425, 'Varimathras', ['map' => 1458, 'point' => [56.3, 92.2]]), 'end' => $npc(11878, 'Nathanos Blightcaller', ['map' => 1423, 'point' => [22.2, 63.5]])], 'in Forever gesehen geht vor Karte des Clients und Classic');
$is(202, ['start' => ['kind' => 'item', 'id' => 5099, 'name' => "Hoof of Lakota'mani"], 'end' => $npc(3387, 'Jorn Skyseer', ['map' => 1413, 'point' => [44.9, 59.1]])], 'startender Gegenstand ohne Ort; Anführungszeichen und Rückstrich im Text');
$is(203, ['start' => $npc(1, 'Süßer „Wüterich“ À', ['map' => 2548, 'point' => [69.6, 25.9]]), 'end' => $npc(1, 'Süßer „Wüterich“ À', ['map' => 2548, 'point' => [67.2, 21.7]])], 'Kontinent und unbekannte Karte übergangen; dann Karte des Clients, dann Ort der Person');
$is(204, ['start' => $npc(70, 'Seventy', ['map' => 1411, 'several' => true]), 'end' => $npc(81, 'Classic Person', ['map' => 1413, 'point' => [30.0, 30.0], 'classic' => true])], 'QuestieDB ersetzt Classic nur, wo es das sagt; mehrere Stellen; Classic gekennzeichnet');
$is(205, ['start' => $npc(72, 'Two', ['several' => true, 'also' => 'Three, Four, Five, …']), 'end' => $npc(2988, 'Morin Cloudstalker', ['map' => 1412, 'point' => [54.8, 64.3], 'classic' => true])], 'mehrere Gebiete, weitere Personen; leere Felder am Ende fehlen');
$is(206, ['start' => $npc(3188, 'Master Gadrin', ['map' => 1454, 'point' => [1.0, 2.0]]), 'end' => ['kind' => 'object', 'id' => 11, 'name' => 'Nailed Plank', 'map' => 1413, 'point' => [46.4, 73.8]]], 'Gegenstand in der Welt');
$is(207, ['start' => $npc(90, 'Thera Duskwhisper', ['map' => 1452, 'point' => [52.9, 40.4]])], 'All The Things; ohne Abgabe');
$is(208, ['start' => $npc(82, 'Knot', ['classic' => true]), 'end' => $npc(83, '', ['map' => 1413, 'point' => [31.0, 31.0], 'classic' => true])], 'ohne Ort nur der Name, ohne Namen nur der Ort');
$is(209, ['start' => $npc(50, '', ['map' => 1449, 'point' => [99.9, 0.0]]), 'end' => ['kind' => 'object', 'id' => 51, 'name' => 'Kiste', 'map' => 1413, 'point' => [33.0, 33.0], 'classic' => true]], 'dicht beieinander ist ein Ort; Ort nur aus Classic');
$is(210, [], 'ohne Beginn und Abgabe');
$is(211, ['start' => $npc(60, 'Six', ['map' => 1411, 'point' => [10.0, 10.0]])], 'Stellen der Person dicht beieinander');
$is(999, [], 'unbekannte Quest');
$goals = static fn (int $id): ?array => $data->get($id)['goals'] ?? null;
$check($goals(201) === null, 'unbekannte Karte: kein Ziel', $goals(201));
$check($goals(220) === [['map' => 1413, 'points' => [[46.0, 33.8], [47.3, 33.5]]], ['map' => 1412, 'points' => [[60.0, 60.0]]]], 'Ziele: ohne Abgabeort, Kontinent und Doppelte, eindeutige Zone je Ziel', $goals(220));
$check(count($goals(221)[0]['points']) === 20 && $goals(221)[0]['map'] === 1413, 'höchstens 20 Punkte; in Forever gesehen geht vor Karte des Clients', $goals(221));
$check($data->get(222) === [], 'Ziel ohne Beginn und Abgabe zählt nicht als bekannter Ort', $data->get(222));
$check($goals(223) === null, 'Ziel am Ort des Beginns entfällt', $goals(223));
$check($goals(224) === [['map' => 1412, 'points' => [[7.0, 7.0]]]], 'Ziel von der Karte des Clients', $goals(224));

// 3) geänderter Aufbau: Fehler statt geratener Orte
$change = static function (callable $edit) use ($tables, $files): array {
    $changed = $tables();
    $edit($changed);

    return $files($changed);
};
$check($error(array_diff_key($files($tables()), ['QuestAtt' => 1])) === 'Table qaQuests not found', 'Datei fehlt');
foreach (['qfSeen' => 'QuestForever', 'qqNpc' => 'QuestQuestie', 'qcQuests' => 'QuestClassic'] as $table => $file) {
    $check($error($change(static function (array &$t) use ($table, $file): void {
        unset($t[$file][$table]);
    })) === "Table {$table} not found", "Tabelle {$table} fehlt");
}
$check($error($change(static function (array &$t): void {
    $t['QuestForever']['qfQuests'] = array_map(static fn (string $row) => "neu|{$row}", $t['QuestForever']['qfQuests']);
})) === 'Unexpected format of qfQuests: 2 of 10 rows', 'Felder verschoben');
$check(str_starts_with($error($change(static function (array &$t): void {
    $t['QuestForever']['qfSeen'][201] = 'Text';
})), 'Unexpected format of qfSeen'), 'Text statt Tabelle');
$check(str_starts_with($error(array_map(static fn (string $file) => str_replace('[204]=', '204:', $file), $files($tables()))), 'Unexpected format of qqQuests'), 'andere Schreibweise');
$check($error(array_map(static fn (string $file) => str_replace('À', "\xC0", $file), $files($tables()))) !== '', 'kein UTF-8');
$check($error($change(static function (array &$t): void {
    for ($id = 1000; $id < 1300; $id++) {
        $t['QuestClassic']['qcQuests'][$id] = 'X|1|1|h|0|0|||0|n1|n1|';
    }
    $t['QuestClassic']['qcQuests'][1300] = 'X|1|1|h|0|0|||0|kaputt|n1|';
})) === '', 'einzelne unlesbare Zeile hält den Rest nicht auf');
$check($error($change(static function (array &$t): void {
    $t['QuestAtt'] = ['qaQuests' => [], 'qaNpc' => []];
})) === '', 'leere Tabelle ist erlaubt');

// 4) Webseite nachbilden
$requests = [];
$respond = null;
$served = $files($tables());
$served['Sonstiges'] = 'x';
$manifestEdit = null;
$version = '2026-12-29.test';
$http = new Client(['handler' => HandlerStack::create(static function (RequestInterface $request, array $options) use (&$requests, &$respond, &$served, &$manifestEdit, &$version) {
    $uri = (string)$request->getUri();
    $requests[] = $uri;
    if ($respond !== null && ($response = ($respond)($request)) !== null) {
        return $response;
    }
    if ($uri === 'https://foreverdb.net/downloads/addon-manifest.json') {
        $list = [];
        foreach ($served as $name => $content) {
            $hash = hash('sha256', $content);
            $list[] = ['path' => "Data/{$name}.lua", 'url' => "downloads/addon-data/{$name}.lua?v=" . substr($hash, 0, 10), 'sha256' => $hash, 'bytes' => strlen($content)];
        }
        $manifest = ['addon' => ['version' => '1'], 'data' => ['version' => $version, 'files' => $list]];
        $body = json_encode($manifestEdit !== null ? $manifestEdit($manifest) : $manifest);
    } elseif (preg_match('~^https://foreverdb\.net/downloads/addon-data/(\w+)\.lua\?v=[0-9a-f]{10}$~', $uri, $match) === 1) {
        $body = $served[$match[1]];
    } else {
        return Create::promiseFor(new Response(404, [], 'nicht gefunden'));
    }
    // wie der echte Client: Der Inhalt geht in den angegebenen Puffer
    $options['sink']->write($body);

    return Create::promiseFor(new Response(200));
})]);
$run = static function (int $time) use ($http, &$requests): array {
    $requests = [];
    QuestPlaceRefresh::run($http, $time);

    return QuestPlaceRefresh::getStatus() ?? [];
};
$tooltip = static function (int $id): array {
    $list = new QuestList();
    $list->setObjectIDs([$id]);
    $list->readObjects();
    $quest = $list->getObjects()[$id];
    $lines = array_map(static fn (array $place) => implode(' | ', [$place['name'], ...$place['spots']]), $quest->getPlaces());
    WCF::getTPL()->assign(['linkedQuest' => $quest]);

    // Koordinaten enthalten geschützte Leerzeichen
    return str_replace("\u{a0}", ' ', $lines + ['html' => WCF::getTPL()->fetch('__lootAndOrderQuestTooltip')]) + ['source' => (static fn (?array $source) => $source === null ? '' : ($source['isLoaded'] ? $source['name'] : 'Liste') . ($source['isLoaded'] && $source['manual'] !== '' ? " + {$source['manual']}" : ''))($quest->getPlaceSource())];
};

$registry = RegistryHandler::getInstance();
$saved = $registry->get('de.pf90.lootandorder.roster', 'questPlaceRefresh');
$reset = static function () use ($registry): void {
    $registry->delete('de.pf90.lootandorder.roster', 'questPlaceRefresh');
    (new ReflectionProperty(QuestPlaceRefresh::class, 'status'))->setValue(null, null);
};
WCF::getDB()->beginTransaction();
try {
    foreach (['quest_directory', 'item', 'character'] as $table) {
        $exec("DELETE FROM wcf1_lootandorder_{$table}");
    }
    $exec("DELETE FROM wcf1_message_embedded_object");
    $reset();
    $t = 1800000000;
    $check($run($t) === [] && $requests === [], 'leeres Verzeichnis: keine Abrufe');
    $exec("INSERT INTO wcf1_lootandorder_item (itemID, name, quality, source) VALUES (5099, 'Huf von Lakota''mani', 'COMMON', 'forever')");
    // 4941 steht vollständig in der Liste, 98325 nur mit Abgabe
    $ids = [201, 202, 203, 204, 205, 206, 207, 208, 210, 4941, 98325];
    foreach ($ids as $id) {
        $exec("INSERT INTO wcf1_lootandorder_quest_directory (questID, name, lastSeen) VALUES (?, ?, ?)", [$id, "Quest {$id}", $t]);
    }
    $exec("INSERT INTO wcf1_lootandorder_character (region, blizzardCharacterID, slug, name, level, classID, raceID, faction, guildRank, lastUpdate, time)
           VALUES ('eu', 990001, 'tharok-test', 'Tharok', 60, 1, 2, 'HORDE', 3, ?, ?)", [$t, $t]);
    foreach ([201, 202, 210, 4941, 98325] as $id) {
        $exec("INSERT INTO wcf1_lootandorder_character_quest (characterID, questID) SELECT characterID, ? FROM wcf1_lootandorder_character", [$id]);
    }

    if (($argv[2] ?? '') === 'disabled') {
        $exec("UPDATE wcf1_lootandorder_quest_directory SET places = ? WHERE questID = 201", [json_encode($data->get(201))]);
        $check($run($t) === [] && $requests === [], 'abgeschaltet: keine Abrufe');
        $check($tooltip(201)['source'] === '' && !isset($tooltip(201)['start']) && $tooltip(4941)['end'] === 'Thrall | Orgrimmar 32,0 / 37,8', 'abgeschaltet: nur die Liste');
        $check(QuestPlaceRefresh::getCounts() === ['used' => 5, 'known' => 2], 'abgeschaltet: Zahlen', QuestPlaceRefresh::getCounts());
    } else {
        // 5) erster Lauf
        $status = $run($t);
        $check(count($requests) === 5 && $requests[0] === 'https://foreverdb.net/downloads/addon-manifest.json' && preg_grep('~Sonstiges~', $requests) === [], 'Verzeichnis und nur die vier Questdateien', $requests);
        $check(array_diff_key($status, ['hash' => 1]) === ['time' => $t, 'result' => 'ok', 'message' => '', 'pausedUntil' => 0, 'version' => $version, 'quests' => 11, 'loaded' => 8], 'Ergebnis', $status);
        $check($stored(201) === $expected(201) && $stored(208) === $expected(208) && $stored(210) === null, 'für alle Quests gespeichert, auch nicht verlinkte');
        $check(QuestPlaceRefresh::getCounts() === ['used' => 5, 'known' => 4], 'Zahlen für das ACP', QuestPlaceRefresh::getCounts());

        // 6) Anzeige
        $lines = static fn (int $id): array => array_diff_key($tooltip($id), ['html' => 1]);
        $source = ['source' => 'ForeverDB.net'];
        $check($lines(201) === ['start' => 'Varimathras | Undercity 56,3 / 92,2', 'end' => 'Nathanos Blightcaller | Östliche Pestländer 22,2 / 63,5'] + $source, 'Personen, Zonen übersetzt', $lines(201));
        $check($lines(202) === ['start' => 'Huf von Lakota\'mani | startet die Quest', 'end' => 'Jorn Skyseer | Brachland 44,9 / 59,1'] + $source, 'Gegenstand mit deutschem Namen', $lines(202));
        $exec("UPDATE wcf1_lootandorder_item SET source = 'classic' WHERE itemID = 5099");
        $check($lines(202)['start'] === 'Hoof of Lakota\'mani | startet die Quest', 'Name nur aus WoW Forever', $lines(202));
        $check($lines(204) === ['start' => 'Seventy | Durotar, an mehreren Stellen', 'end' => 'Classic Person | Brachland 30,0 / 30,0 | Stand Classic, für Forever nicht bestätigt'] + $source, 'mehrere Stellen; Classic', $lines(204));
        $check($lines(205) === ['start' => 'Two | in mehreren Gebieten | auch: Three, Four, Five, …', 'end' => 'Morin Cloudstalker | Mulgore, läuft umher', 'source' => 'ForeverDB.net + end'], 'mehrere Gebiete und Personen; bekannte Person wie in der Liste', $lines(205));
        $check($lines(206) === ['start' => 'Meister Gadrin | Orgrimmar 1,0 / 2,0', 'end' => 'Festgenagelte Planke | Brachland 46,4 / 73,8'] + $source, 'geladene Koordinaten, deutscher Name aus der Liste', $lines(206));
        $check($lines(208) === ['start' => 'Knot | Stand Classic, für Forever nicht bestätigt', 'end' => 'Name nicht bekannt | Brachland 31,0 / 31,0 | Stand Classic, für Forever nicht bestätigt'] + $source, 'ohne Ort; ohne Namen', $lines(208));
        $check($lines(210) === ['source' => ''], 'nichts bekannt: keine Orte, keine Quelle');
        $check($lines(4941)['source'] === 'Liste' && $lines(4941)['start'] === 'Kriegsherr Goretooth | Ödland 5,8 / 47,6', 'nur Liste, so gekennzeichnet', $lines(4941));
        $exec("UPDATE wcf1_lootandorder_quest_directory SET places = ? WHERE questID = 4941", [json_encode($data->get(201))]);
        $check($lines(4941) === $lines(201), 'Geladenes hat Vorrang vor der Liste', $lines(4941));
        $exec("UPDATE wcf1_lootandorder_quest_directory SET places = ? WHERE questID = 4941", [json_encode(['end' => $data->get(201)['end']])]);
        $check($lines(4941)['start'] === 'Kriegsherr Goretooth | Ödland 5,8 / 47,6' && $lines(4941)['source'] === 'ForeverDB.net + start' && str_contains($tooltip(4941)['html'], 'ForeverDB.net</a>, Beginn von Hand ergänzt</p>'), 'Liste füllt die Lücke', $tooltip(4941)['html']);
        $morin = ['kind' => 'npc', 'id' => 2988, 'name' => 'Morin Cloudstalker', 'map' => 1412, 'point' => [52.2, 63.6]];
        $exec("UPDATE wcf1_lootandorder_quest_directory SET places = ? WHERE questID = 4941", [json_encode(['start' => $morin, 'end' => $morin])]);
        $check($lines(4941)['source'] === 'ForeverDB.net + both' && str_contains($tooltip(4941)['html'], 'ForeverDB.net</a>, Beginn und Abgabe von Hand ergänzt</p>'), 'beide Seiten ergänzt', $tooltip(4941)['html']);
        $exec("UPDATE wcf1_lootandorder_quest_directory SET places = NULL WHERE questID = 4941");
        $check(QuestPlaces::get(201, 'en_US', $data->get(201))['end']['spots'][0]['zone'] === 'Eastern Plaguelands', 'englische Zonen');
        $html = $tooltip(201)['html'];
        $check(preg_match('~Ortsdaten von <a href="https://foreverdb\.net" class="externalURL" rel="nofollow noopener"(?: target="_blank")?>ForeverDB\.net</a>~', $html) === 1 && preg_match('~<strong>Varimathras</strong><span><a href="https://foreverdb\.net/maps/1458\?pin=56\.3%2C92\.2%2CVarimathras" class="externalURL" title="Auf ForeverDB\.net öffnen" rel="nofollow noopener"(?: target="_blank")?>Undercity 56,3 / 92,2</a></span>~', $html) === 1, 'Quelle mit Link, wie die Lizenz verlangt', $html);
        $check(str_contains($tooltip(4941)['html'], '>Ortsdaten von Hand gepflegt</p>') && !str_contains($tooltip(4941)['html'], 'ForeverDB.net</a>') && !str_contains($tooltip(210)['html'], '<dl'), 'ohne geladene Orte ForeverDB nicht als Quelle genannt, ohne Orte keine Liste');
        $evil = '"><script>x</script>%s';
        $exec("UPDATE wcf1_lootandorder_quest_directory SET places = ? WHERE questID = 201", [json_encode(['start' => ['kind' => 'npc', 'id' => 1, 'name' => $evil, 'also' => $evil]])]);
        $check(!str_contains($tooltip(201)['html'], '<script') && substr_count($tooltip(201)['html'], '&lt;script&gt;') === 2, 'eingeschleuster Code maskiert', $tooltip(201)['html']);
        $exec("UPDATE wcf1_lootandorder_quest_directory SET places = ? WHERE questID = 201", [json_encode($data->get(201))]);

        // 7) danach
        $check($run($t + 900) === $status && $requests === [], 'am selben Tag keine Abrufe');
        $store = new ReflectionMethod(QuestPlaceRefresh::class, 'storeStatus');
        $store->invoke(null, ['hash' => preg_replace('/^\d+:/', '0:', $status['hash'])] + $status);
        $check($run($t + 900)['hash'] === $status['hash'] && count($requests) === 5, 'nach einem Update mit anderer Auswertung: sofort neu eingelesen', $requests);
        $store->invoke(null, $status);
        $status = $run($t + 86400);
        $check(count($requests) === 1 && $status['time'] === $t + 86400 && $status['result'] === 'ok' && $status['loaded'] === 8, 'nächster Tag: unverändert, nur das Verzeichnis', $requests);
        $exec("INSERT INTO wcf1_lootandorder_quest_directory (questID, name, lastSeen) VALUES (211, 'Quest 211', ?)", [$t]);
        $status = $run($t + 86400 + 900);
        $check(count($requests) === 5 && $stored(211) === $expected(211) && $status['quests'] === 12, 'neue Quest im Verzeichnis: sofort mit Ort', $status);
        $changed = $tables();
        $changed['QuestForever']['qfSeen'][201]['e'] = $spot(1423, 30, 40);
        unset($changed['QuestAtt']['qaQuests'][207]);
        $served = $files($changed);
        $version = '2026-12-31.test';
        $status = $run($t + 2 * 86400 + 900);
        $check($stored(201)['end']['point'] === [30, 40] && $stored(207) === null && $stored(202) === $expected(202) && $status['version'] === $version && $status['loaded'] === 8, 'neuer Stand: Änderungen übernommen, Entferntes gelöscht', $status);

        // 8) Fehler: Gespeichertes bleibt immer stehen
        $before = array_map($stored, $ids);
        $served = $files($tables());
        $answer = static fn (int $status, array $headers = []) => static fn () => Create::promiseFor(new Response($status, $headers));
        $onlyFile = static fn (int $status) => static fn (RequestInterface $request) => str_contains((string)$request->getUri(), 'QuestForever') ? Create::promiseFor(new Response($status)) : null;
        $t += 10 * 86400;
        foreach ([
            '429 mit Dauer' => [$answer(429, ['Retry-After' => '1200']), 1200, 'HTTP 429 '], '429 ohne Dauer' => [$answer(429), 3600, 'HTTP 429 '],
            '503 mit Datum' => [$answer(503, ['Retry-After' => gmdate('D, d M Y H:i:s', $t + 7200) . ' GMT']), 7200, 'HTTP 503 '], '429 mit zu langer Dauer' => [$answer(429, ['Retry-After' => '9999999']), 86400, 'HTTP 429 '],
            '403' => [$answer(403), 86400, 'HTTP 403 '], '404' => [$answer(404), 86400, 'HTTP 404 '], '500' => [$answer(500), 3600, 'HTTP 500 '], 'Datei 404' => [$onlyFile(404), 86400, 'HTTP 404 '],
            'Umleitung' => [$answer(302, ['Location' => 'https://example.invalid/']), 86400, 'HTTP 302 '],
            'nicht erreichbar' => [static fn (RequestInterface $request) => Create::rejectionFor(new ConnectException('Connection refused', $request)), 3600, 'Request failed '],
        ] as $label => [$respond, $pause, $message]) {
            $reset();
            $status = $run($t);
            $check($status['result'] === 'paused' && $status['pausedUntil'] === $t + $pause && str_starts_with($status['message'], $message) && preg_grep('~^https://foreverdb\.net/~', $requests) === $requests, "{$label}: Pause {$pause} s", $status);
        }
        $respond = null;
        $status = $run($t + 1800);
        $check($requests === [] && $status['result'] === 'paused' && str_contains($status['message'], 'Connection refused'), 'während der Pause keine Abrufe, Grund bleibt', $status);

        $edit = static fn (string $key, mixed $value) => static function (array $manifest) use ($key, $value): array {
            foreach ($manifest['data']['files'] as &$file) {
                if ($file['path'] === 'Data/QuestForever.lua') {
                    $file[$key] = $value;
                }
            }

            return $manifest;
        };
        foreach ([
            'fremde Adresse' => [$edit('url', 'https://example.invalid/QuestForever.lua'), 'Unexpected list of files, missing: QuestForever', 1], 'andere Datei' => [$edit('url', 'downloads/addon-data/../x.lua'), 'Unexpected list', 1],
            'keine Prüfsumme' => [$edit('sha256', 'abc'), 'Unexpected list', 1], 'falsche Größe' => [$edit('bytes', 1), 'Checksum of QuestForever', 4], 'falsche Prüfsumme' => [$edit('sha256', str_repeat('0', 64)), 'Checksum of QuestForever', 4],
            'kein Verzeichnis' => [static fn () => 'Just a moment...', 'Unexpected list of files, missing: QuestAtt', 1],
        ] as $label => [$manifestEdit, $message, $count]) {
            $reset();
            $status = $run($t);
            $check($status['result'] === 'paused' && str_starts_with($status['message'], $message) && count($requests) <= $count, "Verzeichnis, {$label}: nichts übernommen", [$status, $requests]);
        }
        $manifestEdit = null;
        $broken = $tables();
        $broken['QuestForever']['qfQuests'] = $broken['QuestQuestie']['qqQuests'] = $broken['QuestClassic']['qcQuests'] = [];
        foreach (['falscher Aufbau' => [['QuestForever' => 'x'] + $files($tables()), 'Table qfQuests not found'], 'fast alles fehlt' => [$files($broken), 'Only 1 quests with places, 8 before'], 'zu groß' => [['QuestAtt' => str_repeat(' ', 8 * 1024 * 1024 + 1)] + $files($tables()), 'Response too large']] as $label => [$served, $message]) {
            $reset();
            $status = $run($t);
            $check($status['result'] === 'paused' && $status['pausedUntil'] === $t + 86400 && str_starts_with($status['message'], $message), "{$label}: Pause bis zum nächsten Tag", $status);
        }
        $check(array_map($stored, $ids) === $before, 'nach allen Fehlern alles wie zuvor');
        $served = $files($tables());
        $status = $run($t + 86400);
        $check($status['result'] === 'ok' && $status['message'] === '' && $status['pausedUntil'] === 0 && $stored(207) === $expected(207), 'danach weiter', $status);
    }
} finally {
    WCF::getDB()->rollBackTransaction();
    $saved === null ? $registry->delete('de.pf90.lootandorder.roster', 'questPlaceRefresh') : $registry->set('de.pf90.lootandorder.roster', 'questPlaceRefresh', $saved);
}

$completed = true;
echo "quest-place-refresh-test: {$checks} checks, {$failed} failed" . ($failed === 0 ? ' – OK' : '') . "\n";
exit($failed === 0 ? 0 : 1);
