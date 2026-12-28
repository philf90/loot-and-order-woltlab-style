<?php

/**
 * Prüft Verzeichnis und Werte der Gegenstandslinks (Roster 0.32.0: ItemRefresh, ItemDirectory, ItemDetails) auf einer LOKALEN Testinstanz
 * mit nachgebildeten API-Antworten, alles in einer Transaktion, die am Ende zurückgerollt wird:
 *   sudo -u www-data php tests/roster/item-refresh-test.php /var/www/wsc
 * Aus dem Repository-Wurzelverzeichnis; Region eu, Sprache de_DE.
 */

use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use wcf\data\lootandorder\item\ItemList;
use wcf\data\user\User;
use wcf\system\html\input\HtmlInputProcessor;
use wcf\system\html\output\HtmlOutputProcessor;
use wcf\system\lootandorder\ApiThrottle;
use wcf\system\lootandorder\ArmoryData;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\CharacterArmory;
use wcf\system\lootandorder\ItemDetails;
use wcf\system\lootandorder\ItemDirectory;
use wcf\system\lootandorder\ItemRefresh;
use wcf\system\message\embedded\object\MessageEmbeddedObjectManager;
use wcf\system\registry\RegistryHandler;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
if ($wscDir === '' || !is_file($wscDir . '/global.php')) {
    fwrite(STDERR, "usage: php tests/roster/item-refresh-test.php <wsc-dir>\n");
    exit(2);
}
$fixtures = getcwd() . '/tests/fixtures/blizzard-forever/';
chdir($wscDir);
$completed = false;
register_shutdown_function(static function () use (&$completed): void {
    if (!$completed) {
        fwrite(STDERR, "item-refresh-test: aborted before the summary\n");
        exit(1);
    }
});
require $wscDir . '/global.php';

$checks = $failed = 0;
$check = static function (bool $ok, string $label, mixed $detail = null) use (&$checks, &$failed): void {
    $checks++;
    if (!$ok) {
        $failed++;
        echo "FAIL: {$label}" . ($detail !== null ? ' ' . json_encode($detail, JSON_UNESCAPED_UNICODE) : '') . "\n";
    }
};
if (!BlizzardApiClient::isConfigured() || BlizzardApiClient::getRegion() !== 'eu') {
    fwrite(STDERR, "item-refresh-test: needs API options set and region eu on the test instance\n");
    $completed = true;
    exit(2);
}

$db = WCF::getDB();
$exec = static fn (string $sql, array $params = []) => $db->prepare($sql)->execute($params);
$rows = static function (string $sql, array $params = []) use ($db): array {
    $statement = $db->prepare($sql);
    $statement->execute($params);

    return $statement->fetchAll(PDO::FETCH_ASSOC);
};
$item = static fn (int $id): ?array => $rows("SELECT * FROM wcf1_lootandorder_item WHERE itemID = ?", [$id])[0] ?? null;
$ids = static fn (string $source): array => array_map('intval', array_column($rows("SELECT itemID FROM wcf1_lootandorder_item WHERE source = ? ORDER BY itemID", [$source]), 'itemID'));

$jpeg = (static function (): string {
    ob_start();
    imagejpeg(imagecreatetruecolor(56, 56));

    return (string)ob_get_clean();
})();
$axe = json_decode(file_get_contents($fixtures . 'item-2849.json'), true, 512, JSON_THROW_ON_ERROR);
$api = [
    // Namespace => Nummer => [Name, Qualität]
    'names' => [
        'static-forever-eu' => [
            7 => ['Kupferaxt', 'COMMON'], 2849 => ['Bronzene Axt', 'UNCOMMON'], 3000 => ['', 'COMMON'], 3001 => ['Monster - Axt', 'COMMON'],
            3002 => ["100%_Kupfer \\ O'Axt", 'RARE'], 250000 => ['Neue Axt der Kupferzwerge', 'EPIC'],
        ],
        'static-classic1x-eu' => [
            7 => ['Kupferaxt (alt)', 'POOR'], 3000 => ['Goldaxt', 'UNCOMMON'], 3003 => ['Kupfer', 'COMMON'], 3004 => ['Unsinn', 'QUATSCH'],
            200000 => ['Kupferaxt der Saison', 'EPIC'],
        ],
    ],
    'search' => 200, 'items' => [2849 => $axe], 'itemStatus' => 200, 'media' => 200,
];
$requests = [];
$handler = static function (RequestInterface $request) use (&$requests, &$api, $jpeg) {
    $path = $request->getUri()->getPath();
    parse_str($request->getUri()->getQuery(), $query);
    $respond = static fn (int $status, mixed $body = []) => Create::promiseFor(
        new Response($status, $status === 429 ? ['Retry-After' => '900'] : [], json_encode($body, JSON_UNESCAPED_UNICODE))
    );
    if (str_contains($path, 'token')) {
        return $respond(200, ['access_token' => 'test-token', 'token_type' => 'bearer', 'expires_in' => 86399]);
    }
    if ($request->getUri()->getHost() === 'render.worldofwarcraft.com') {
        return Create::promiseFor(new Response(200, ['Content-Type' => 'image/jpeg'], $jpeg));
    }
    $requests[] = [$path, $query];
    if ($path === '/data/wow/search/item' && preg_match('~^\((\d+),(?:(\d+)\)|\])$~', $query['id'], $m)) {
        $results = [];
        foreach ($api['names'][$query['namespace']] as $id => [$name, $quality]) {
            // Seiten zu 2 Einträgen
            if ($id > $m[1] && (!isset($m[2]) || $id < $m[2]) && count($results) < 2) {
                $results[] = ['data' => ['id' => $id, 'name' => ['en_US' => 'x'] + ($name !== '' ? [CharacterArmory::getLocale() => $name] : []), 'quality' => ['type' => $quality]]];
            }
        }

        return $respond($api['search'], ['results' => $results]);
    }
    if (preg_match('~^/data/wow/item/(\d+)$~', $path, $m)) {
        return isset($api['items'][$m[1]]) || $api['itemStatus'] !== 200 ? $respond($api['itemStatus'], $api['items'][$m[1]] ?? []) : $respond(404);
    }
    if (preg_match('~^/data/wow/media/item/(\d+)$~', $path, $m)) {
        return $respond($api['media'], [
            'assets' => [['key' => 'icon', 'value' => "https://render.worldofwarcraft.com/forever-eu/icons/56/{$m[1]}.jpg"]], 'id' => (int)$m[1],
        ]);
    }

    return $respond(404);
};
$client = new BlizzardApiClient();
(new ReflectionProperty(BlizzardApiClient::class, 'httpClient'))->setValue($client, new Client(['handler' => HandlerStack::create($handler)]));
$calls = static function (string $pattern) use (&$requests): int {
    $count = count(preg_grep($pattern, array_column($requests, 0)));
    $requests = [];

    return $count;
};

// 1) Reine Prüfung: Tooltip der Ausrüstung ohne alles, was nur für den Träger gilt
$clean = ItemDirectory::cleanTooltip([
    'name' => 'Axt', 'durability' => 'Haltbarkeit 116 / 120', 'enchantments' => ['x'], 'sockets' => ['y'], 'emptySockets' => 1, 'stats' => ['+3 Stärke'],
    'set' => ['name' => 'Gewandung (3/5)', 'items' => [['name' => 'A', 'equipped' => true], ['name' => 'B', 'equipped' => false]], 'effects' => [['text' => 'E', 'active' => true]]],
]);
$check($clean === [
    'name' => 'Axt', 'durability' => 'Haltbarkeit 120 / 120', 'stats' => ['+3 Stärke'],
    'set' => ['name' => 'Gewandung', 'items' => [['name' => 'A', 'equipped' => false], ['name' => 'B', 'equipped' => false]], 'effects' => [['text' => 'E', 'active' => false]]],
], 'cleanTooltip', $clean);
$check(ItemDirectory::cleanTooltip(['name' => 'Axt']) === ['name' => 'Axt'], 'cleanTooltip: ohne diese Felder unverändert');
$equipment = json_decode(file_get_contents($fixtures . 'item-2849.json'), true)['preview_item'];
$parsed = ArmoryData::equipment(['equipped_items' => [
    ['slot' => ['type' => 'HEAD'], 'item' => ['id' => 1]] + $equipment,
    ['slot' => ['type' => 'CHEST'], 'item' => ['id' => 2], 'bonus_list' => [6655]] + $equipment,
]]);
$check(array_column($parsed, 'isVariant') === [false, true], 'Zufallszusatz an bonus_list erkannt', array_column($parsed, 'isVariant'));

$registry = RegistryHandler::getInstance();
$saved = [];
foreach (['itemRefresh', 'throttledUntil'] as $field) {
    $saved[$field] = $registry->get('de.pf90.lootandorder.roster', $field);
}
$resetThrottle = static function () use ($registry): void {
    $registry->delete('de.pf90.lootandorder.roster', 'throttledUntil');
    (new ReflectionProperty(ApiThrottle::class, 'end'))->setValue(null, null);
};
WCF::getDB()->beginTransaction();
try {
    $exec("DELETE FROM wcf1_lootandorder_item");
    $exec("DELETE FROM wcf1_lootandorder_armory_image");
    $exec("DELETE FROM wcf1_lootandorder_character");
    $exec("DELETE FROM wcf1_message_embedded_object");
    $registry->delete('de.pf90.lootandorder.roster', 'itemRefresh');
    $resetThrottle();
    $t = 1800000000;

    // 2) Fehler beim ersten Abruf
    $api['search'] = 500;
    $status = ItemRefresh::run($client, $t);
    $check($status['result'] === 'error' && $status['dataTime'] === 0 && ItemDirectory::getCounts()['total'] === 0, 'Fehler der Suche: nichts gespeichert, Durchgang bleibt offen', $status);
    $api['search'] = 200;

    // 3) Durchgang in Abschnitten: Die Uhr springt je Abfrage um 15 s, das Zeitbudget reicht für zwei Seiten
    $seconds = 0;
    $clock = static function () use (&$seconds): float {
        return (float)($seconds += 7);
    };
    $requests = [];
    $status = ItemRefresh::run($client, $t + 900, $clock);
    $check($status['result'] === 'ok' && $status['walk'] === ['start' => $t, 'source' => 'forever', 'afterID' => 3001] && $status['dataTime'] === 0, 'Zeitbudget: Fortschritt gespeichert', $status);
    $check($requests[0][1]['orderby'] === 'id' && $requests[0][1]['_pageSize'] === '1000' && $requests[1][1]['id'] === '(2849,]', 'Abfrage der Seiten', $requests);
    $check($ids('forever') === [7, 2849], 'ohne deutschen Namen und „Monster -“ ausgelassen', $ids('forever'));
    $runs = 0;
    while ($status['walk'] !== null && $runs++ < 10) {
        $status = ItemRefresh::run($client, $t + 1800, $clock);
    }
    $check($status['walk'] === null && $status['dataTime'] === $t && $runs > 1, 'Durchgang über mehrere Läufe vollständig', [$runs, $status]);
    $check($ids('forever') === [7, 2849, 3002, 250000] && $ids('classic') === [3000, 3003, 3004], 'Forever geht vor, Classic ergänzt, Saison fehlt', [$ids('forever'), $ids('classic')]);
    $check($item(7)['name'] === 'Kupferaxt' && $item(7)['quality'] === 'COMMON' && $item(3004)['quality'] === '', 'Name aus Forever, unbekannte Qualität leer');
    $requests = [];
    ItemRefresh::run($client, $t + 2700);
    $check($requests === [], 'frisches Verzeichnis, nichts verlinkt: keine Abfrage', $requests);

    // 4) Suche
    $search = static fn (string $query, int $limit = 20): array => ItemDirectory::search($query, $limit);
    $check($search('kupfer') === [7, 3002, 250000, 3003], 'Reihenfolge: Forever vor Classic, Anfang vor Mitte', $search('kupfer'));
    $check($search('axt kupf') === [7, 3002, 250000], 'mehrere Wörter in beliebiger Reihenfolge', $search('axt kupf'));
    $check($search('7')[0] === 7 && $search('2849') === [2849] && $search('99999999999999') === [], 'Nummer', $search('7'));
    $check($search('100%_') === [3002] && $search('%') === [3002] && $search('_') === [3002] && $search('\\') === [3002] && $search("o'axt") === [3002], 'Sonderzeichen sind keine Platzhalter');
    $check($search("' OR 1=1 --") === [] && $search('   ') === [] && $search('kupfer', 2) === [7, 3002], 'Einschleusen, Leerraum, Grenze');

    // 5) Ausrüstung der Gilde
    $character = static function (string $name, ?int $rank, array $items, int $fetch) use ($exec, $rows): void {
        $exec(
            "INSERT INTO wcf1_lootandorder_character (region, blizzardCharacterID, slug, name, level, classID, raceID, faction, guildRank, lastUpdate, time)
             VALUES ('eu', ?, ?, ?, 60, 1, 2, 'HORDE', ?, ?, ?)",
            [crc32($name), strtolower($name) . '-test', $name, $rank, $fetch, $fetch]
        );
        $exec(
            "INSERT INTO wcf1_lootandorder_character_armory (characterID, data, lastFetch) VALUES (?, ?, ?)",
            [(int)$rows("SELECT characterID FROM wcf1_lootandorder_character WHERE name = ?", [$name])[0]['characterID'], json_encode(['version' => ArmoryData::VERSION, 'items' => $items]), $fetch]
        );
    };
    $worn = static fn (int $id, string $name, array $more = []): array => $more + [
        'itemID' => $id, 'name' => $name, 'quality' => 'RARE', 'isVariant' => false, 'tooltip' => ['name' => $name, 'durability' => 'Haltbarkeit 1 / 9', 'enchantments' => ['Verzaubert']],
    ];
    $character('Tharok', 3, [
        $worn(3003, 'Kupfer'), $worn(3000, 'Goldaxt des Bären'), $worn(3004, 'Unsinn', ['isVariant' => true]), $worn(260000, 'Ganz neue Axt'),
        $worn(260001, 'Zufallsaxt', ['isVariant' => true]), array_diff_key($worn(260002, 'Alter Stand'), ['isVariant' => 1]),
    ], $t + 100);
    $character('Vela', null, [$worn(260003, 'Axt ohne Gilde')], $t + 200);
    $status = ItemRefresh::run($client, $t + 3600);
    $check($status['armoryTime'] === $t + 100, 'Stand der Ausrüstung', $status['armoryTime']);
    $check($ids('armory') === [260000], 'neu nur Stücke der Gilde ohne Zufallszusatz', $ids('armory'));
    $check(json_decode($item(3003)['tooltip'], true) === ['name' => 'Kupfer', 'durability' => 'Haltbarkeit 9 / 9'] && $item(3003)['tooltipSource'] === 'armory', 'Werte aus der Ausrüstung, bereinigt', $item(3003));
    $check($item(3000)['tooltip'] === null && $item(3004)['tooltip'] === null, 'anderer Name oder Zufallszusatz: keine Werte');

    // 6) Verlinkte Gegenstände: Werte und Symbole
    WCF::getSession()->changeUser(new User(1), true);
    $render = static function (string $html, string $type = 'text/html') use ($exec): string {
        static $id = 990000;
        $id++;
        $input = new HtmlInputProcessor();
        $input->process($html, 'com.woltlab.wcf.article.content', $id);
        MessageEmbeddedObjectManager::getInstance()->registerObjects($input);
        MessageEmbeddedObjectManager::getInstance()->loadObjects('com.woltlab.wcf.article.content', [$id]);
        $output = new HtmlOutputProcessor();
        $output->setOutputType($type);
        $output->process($input->getHtml(), 'com.woltlab.wcf.article.content', $id);

        return $output->getHtml();
    };
    $html = $render('<p>[item=2849]a[/item] [item=3003]b[/item] [item=3000]c[/item] [item=777777]<em>Fremd</em>[/item]</p>');
    $check(substr_count($html, 'data-item-tooltip=') === 3 && str_contains($html, '<em>Fremd</em>'), 'Beitrag: bekannte als Schaltfläche, unbekannte als Text', $html);
    $requests = [];
    $render('<p>[item=2849]a[/item]</p>');
    $check($requests === [], 'Anzeigen fragt nie bei Blizzard nach');
    $counts = ItemDirectory::getCounts();
    $check($counts === ['total' => 8, 'forever' => 4, 'classic' => 3, 'armory' => 1, 'used' => 3, 'usedUnknown' => 0], 'Zahlen für das ACP', $counts);
    $status = ItemRefresh::run($client, $t + 4500);
    $check($status['tooltips'] === 1 && $status['icons'] === 3 && $calls('~/item/~') === 6, 'nur verlinkte Gegenstände werden geladen', $status);
    $check($item(2849)['tooltipSource'] === 'forever' && json_decode($item(2849)['tooltip'], true)['stats'] !== [] && $item(2849)['quality'] === 'UNCOMMON', 'Werte aus Forever');
    $check($item(3003)['tooltipSource'] === 'armory' && $item(3000)['tooltip'] === null && (int)$item(3000)['lastFetch'] === $t + 4500, 'Forever unbekannt: Ausrüstung bleibt, sonst ohne Werte');
    $check(ItemDirectory::getCounts()['usedUnknown'] === 1, 'ACP: ein Gegenstand ohne Werte');
    ItemRefresh::run($client, $t + 5400);
    $check($calls('~~') === 0, 'danach keine weiteren Abrufe');
    $html = $render('<p>[item=3000]c[/item]. [item=3003]x[/item]</p>');
    $check(str_contains($html, 'noch nicht bekannt') && str_contains($html, '9 / 9') && str_contains($html, '</template>. <'), 'Hinweis statt Werten, Satzzeichen direkt dahinter', $html);
    $simple = $render('<p>[item=2849]<b>x</b>[/item]!</p>', 'text/simplified-html');
    // der Core setzt hier vor und hinter jeden BBCode ein Leerzeichen (HtmlOutputNodeProcessor)
    $check(trim($simple) === 'Bronzene Axt !' && !str_contains($simple, 'button') && !str_contains($simple, 'template'), 'vereinfachtes HTML: nur der Name', $simple);
    $exec("UPDATE wcf1_lootandorder_item SET name = ? WHERE itemID = 3002", ['Axt "Müll" & <Co>']);
    $html = $render('<p>[item=3002]x[/item]</p>') . $render('<p>[item=3002]x[/item]</p>', 'text/simplified-html');
    $check(substr_count($html, 'Müll&quot; &amp; &lt;Co&gt;') + substr_count($html, 'Müll" &amp; &lt;Co&gt;') === 4 && !str_contains($html, '<Co>'), 'Sonderzeichen im Namen maskiert', $html);
    // den reinen Text baut der Core aus dem Beitrag, ohne die Klasse des BBCodes
    $check(trim($render('<p>[item=2849]Bronzene Axt[/item]</p>', 'text/plain')) === 'Bronzene Axt', 'reiner Text: ohne Marken');
    $check(str_contains($render('<p>[item=0]x[/item] [item=-7]x[/item] [item="7&quot; onclick=&quot;x"]x[/item]</p>'), '[item=0]x[/item]'), 'ungültige Nummern bleiben Text');

    // 7) Auswahl im Editor
    $exec("DELETE FROM wcf1_lootandorder_armory_image");
    $api['items'][7] = ['id' => 7, 'name' => 'Kupferaxt'] + $axe;
    ItemDetails::prepare(7, $client, $t + 6000);
    $check($item(7)['tooltipSource'] === 'forever' && $calls('~~') === 2, 'Auswahl: Werte und Symbol');
    ItemDetails::prepare(7, $client, $t + 6001);
    ItemDetails::prepare(888888, $client, $t + 6001);
    $check($calls('~~') === 0, 'vorhanden oder unbekannt: keine Abrufe');
    $exec("UPDATE wcf1_lootandorder_item SET lastIconAttempt = 0");
    ItemDetails::prepareIcons([7, 2849, 3002, 888888], $client, $t + 6002);
    $check($calls('~/media/~') === 2, 'Symbole der Treffer: nur fehlende');
    $list = new ItemList();
    $list->setObjectIDs([2849, 3003]);
    $list->readObjects();
    $check($list->getObjects()[2849]->getIconUrl() !== null && $list->getObjects()[3003]->getIconUrl() === null, 'Adresse des Symbols');
    WCF::getSession()->changeUser(new User(null), true);
    ItemDetails::prepareIcons([3003], $client, $t + 6003);
    ItemDetails::prepare(250000, $client, $t + 6003);
    $check($calls('~~') === 0, 'Gäste lösen keine Abrufe aus');
    WCF::getSession()->changeUser(new User(1), true);
    for ($i = 0; $i < 70; $i++) {
        $exec("UPDATE wcf1_lootandorder_item SET lastIconAttempt = 0 WHERE itemID = 3003");
        $exec("DELETE FROM wcf1_lootandorder_armory_image WHERE imageKey = 'item-3003'");
        ItemDetails::prepareIcons([3003], $client, $t + 6004);
    }
    $check(($count = $calls('~~')) === 58, 'höchstens 60 Abrufe in 10 Minuten', $count);

    // 8) Fehler und Drosselung
    $api['itemStatus'] = 500;
    $exec("UPDATE wcf1_lootandorder_item SET lastFetch = 0, lastAttempt = 0 WHERE itemID = 2849");
    $status = ItemRefresh::run($client, $t + 9000);
    $check($status['result'] === 'error' && $item(2849)['tooltip'] !== null, 'Fehler: letzter Stand bleibt', $status);
    $calls('~~');
    ItemRefresh::run($client, $t + 9900);
    $check($calls('~/item/\d~') === 0, 'nächster Versuch erst nach einer Stunde');
    $api['itemStatus'] = 429;
    $status = ItemRefresh::run($client, $t + 13000);
    $check($status['result'] === 'throttled' && (int)$item(2849)['lastAttempt'] === 0, 'Drosselung', $status);
    $resetThrottle();
    $api['itemStatus'] = 200;
    $check(ItemRefresh::run($client, $t + 13900)['result'] === 'ok', 'danach wieder');

    // 9) Wochen später: neue und verschwundene Gegenstände
    $week = 7 * 86400;
    $api['names']['static-forever-eu'][3003] = ['Kupfer', 'COMMON'];
    ksort($api['names']['static-forever-eu']);
    unset($api['names']['static-forever-eu'][2849], $api['names']['static-forever-eu'][3002], $api['names']['static-classic1x-eu'][3004]);
    $status = ItemRefresh::run($client, $t + $week + 100);
    $check($status['dataTime'] === $t + $week + 100 && $ids('forever') === [7, 2849, 3002, 3003, 250000], 'nach einer Woche neu gelesen, nichts sofort gelöscht', [$status, $ids('forever')]);
    ItemRefresh::run($client, $t + 6 * $week);
    $check($ids('forever') === [7, 2849, 3002, 3003, 250000] && $ids('classic') === [3000] && $ids('armory') === [260000], 'nach 30 Tagen gelöscht; Verlinktes und Ausrüstung bleiben', [$ids('forever'), $ids('classic'), $ids('armory')]);
    $api['names']['static-forever-eu'] = [];
    $status = ItemRefresh::run($client, $t + 8 * $week);
    $check($status['result'] === 'error' && count($ids('forever')) === 5, 'leere Antwort ist ein Fehler, nichts gelöscht', $status);
} finally {
    WCF::getDB()->rollBackTransaction();
    foreach ($saved as $field => $value) {
        $value === null ? $registry->delete('de.pf90.lootandorder.roster', $field) : $registry->set('de.pf90.lootandorder.roster', $field, $value);
    }
}

$completed = true;
echo "item-refresh-test: {$checks} checks, {$failed} failed" . ($failed === 0 ? ' – OK' : '') . "\n";
exit($failed === 0 ? 0 : 1);
