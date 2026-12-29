<?php

/**
 * Prüft Verzeichnis und Angaben der Questlinks (Roster 0.33.0: QuestLinkRefresh, QuestDirectory, QuestDetails) auf einer LOKALEN Testinstanz
 * mit nachgebildeten API-Antworten, alles in einer Transaktion, die am Ende zurückgerollt wird:
 *   sudo -u www-data php tests/roster/quest-link-refresh-test.php /var/www/wsc
 * Aus dem Repository-Wurzelverzeichnis; Region eu, Sprache de_DE. Aufbau der Antworten wie am 2026-12-29 geprüft (1 161 Quests), Texte
 * erfunden. Die Einstellung „Namespace statische Daten“ steht hier absichtlich auf Classic: Quests müssen trotzdem aus WoW Forever kommen.
 */

use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use wcf\data\lootandorder\quest\Quest;
use wcf\data\lootandorder\quest\QuestList;
use wcf\data\user\User;
use wcf\system\html\input\HtmlInputProcessor;
use wcf\system\html\output\HtmlOutputProcessor;
use wcf\system\lootandorder\ApiThrottle;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\QuestDetails;
use wcf\system\lootandorder\QuestDirectory;
use wcf\system\lootandorder\QuestLinkRefresh;
use wcf\system\message\embedded\object\MessageEmbeddedObjectManager;
use wcf\system\registry\RegistryHandler;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
if ($wscDir === '' || !is_file($wscDir . '/global.php')) {
    fwrite(STDERR, "usage: php tests/roster/quest-link-refresh-test.php <wsc-dir>\n");
    exit(2);
}
chdir($wscDir);
$completed = false;
register_shutdown_function(static function () use (&$completed): void {
    if (!$completed) {
        fwrite(STDERR, "quest-link-refresh-test: aborted before the summary\n");
        exit(1);
    }
});
define('LOOTANDORDER_NAMESPACE_STATIC', 'static-classic1x-eu');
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
    fwrite(STDERR, "quest-link-refresh-test: needs API options set and region eu on the test instance\n");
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
$quest = static fn (int $id): ?array => $rows("SELECT * FROM wcf1_lootandorder_quest_directory WHERE questID = ?", [$id])[0] ?? null;
$ids = static fn (): array => array_map('intval', array_column($rows("SELECT questID FROM wcf1_lootandorder_quest_directory ORDER BY questID"), 'questID'));

$jpeg = (static function (): string {
    ob_start();
    imagejpeg(imagecreatetruecolor(56, 56));

    return (string)ob_get_clean();
})();
$links = static fn (string $path, string $game = 'forever'): array => ['self' => ['href' => "https://eu.api.blizzard.com{$path}?namespace=static-1.60.1_70399-{$game}-eu"]];
$named = static fn (int $id, string $name): array => ['key' => ['href' => 'https://example.invalid/'], 'name' => $name, 'id' => $id];
$response = static fn (int $id, array $more): array => ['_links' => $links("/data/wow/quest/{$id}"), 'id' => $id, 'title' => "Quest {$id}"] + $more;
$api = [
    // Gruppe => [Name, Nummer => Name der Quest]
    'groups' => [
        'type/81' => ['Dungeon', [11 => 'Rat der Alten', 15 => 'Ohne Gebiet']],
        'type/1' => ['Elite', []],
        'area/17' => ['Brachland', [11 => 'Rat der Alten', 12 => 'Der Rat', 13 => "100%_Rat \\ d'Or", 14 => '<TXT> INTERN', 16 => '', 17 => 'Der Rat']],
        'area/40' => ['Westfall', [18 => 'Der Rat', 19 => 'Jims Lied <ZU TRATSCH WECHSELN>', 20 => 'Ein weiter Weg zum alten Rat']],
        'category/22' => ['Handwerk', [21 => 'Meisterstück']],
    ],
    'game' => 'forever', 'groupStatus' => [], 'questStatus' => 200, 'details' => [
        12 => $response(12, [
            'description' => "Hört zu, {name}!\r\n\r\nEin {class} vom Volk der {race} <räuspert sich> kommt {unbekannt} gerade recht. " . str_repeat('Der Weg ist weit und voller Gefahren. ', 8),
            'requirements' => ['faction' => ['type' => 'HORDE', 'name' => 'Horde'], 'classes' => [$named(3, 'Jäger'), $named(4, 'Schurke')], 'races' => [$named(2, 'Orc')]],
            'rewards' => [
                'experience' => 1750, 'money' => ['value' => 24305, 'units' => ['gold' => 2, 'silver' => 43, 'copper' => 5]],
                'items' => ['items' => [['item' => $named(7001, 'Gürtel (alt)')], ['item' => $named(7009, 'Unbekannter Trank')]], 'choice_of' => [['item' => $named(7002, 'Bogen')]]],
                'reputations' => [['reward' => $named(76, 'Orgrimmar'), 'value' => 1500], ['reward' => $named(77, 'Gegner'), 'value' => -750]],
            ],
        ]),
        17 => $response(17, ['requirements' => [], 'rewards' => ['money' => ['value' => 7]]]),
        18 => ['_links' => $links('/data/wow/quest/18', 'classic1x')] + $response(18, ['rewards' => ['experience' => 99]]),
        20 => $response(20, ['description' => 'Kurz.', 'rewards' => ['experience' => 10]]),
    ],
];
$requests = [];
$handler = static function (RequestInterface $request) use (&$requests, &$api, $jpeg, $links, $named) {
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
    if (preg_match('~^/data/wow/media/item/(\d+)$~', $path, $m)) {
        return $respond(200, ['assets' => [['key' => 'icon', 'value' => "https://render.worldofwarcraft.com/forever-eu/icons/56/{$m[1]}.jpg"]], 'id' => (int)$m[1]]);
    }
    if (preg_match('~^/data/wow/quest/(area|category|type)/index$~', $path, $m)) {
        $list = [];
        foreach ($api['groups'] as $group => [$name]) {
            [$kind, $id] = explode('/', $group);
            if ($kind === $m[1]) {
                $list[] = $named((int)$id, $name);
            }
        }

        return $respond($api['groupStatus']['index'] ?? 200, ['_links' => $links($path), ['area' => 'areas', 'category' => 'categories', 'type' => 'types'][$m[1]] => $list]);
    }
    if (preg_match('~^/data/wow/quest/((area|category|type)/(\d+))$~', $path, $m)) {
        if (!isset($api['groups'][$m[1]])) {
            return $respond(404);
        }
        [$name, $quests] = $api['groups'][$m[1]];

        return $respond($api['groupStatus'][$m[1]] ?? 200, [
            // wie Blizzard: beim Gebiet ein Objekt mit `name`, bei Kategorie und Art auch als Text
            '_links' => $links($path, $api['game']), 'id' => (int)$m[3], $m[2] => $m[2] === 'area' ? ['name' => $name] : $name,
            'quests' => array_map(static fn (int $id) => $quests[$id] !== '' ? $named($id, $quests[$id]) : ['id' => $id], array_keys($quests)),
        ]);
    }
    if (preg_match('~^/data/wow/quest/(\d+)$~', $path, $m)) {
        return $api['questStatus'] === 200 && !isset($api['details'][$m[1]]) ? $respond(404) : $respond($api['questStatus'], $api['details'][$m[1]] ?? []);
    }

    return $respond(404);
};
$client = new BlizzardApiClient();
(new ReflectionProperty(BlizzardApiClient::class, 'httpClient'))->setValue($client, new Client(['handler' => HandlerStack::create($handler)]));
$namespaces = [];
$calls = static function (string $pattern) use (&$requests, &$namespaces): int {
    foreach ($requests as [$path, $query]) {
        if (str_contains($path, '/quest')) {
            $namespaces[$query['namespace']] = ($namespaces[$query['namespace']] ?? 0) + 1;
        }
    }
    $count = count(preg_grep($pattern, array_column($requests, 0)));
    $requests = [];

    return $count;
};

// 1) Auswertung einer Antwort
$parsed = QuestDetails::parse($api['details'][12]);
$check(mb_strlen($parsed['text']) <= QuestDetails::TEXT_LENGTH && str_ends_with($parsed['text'], ' …') && str_starts_with($parsed['text'], 'Hört zu, {name}! Ein {class}'), 'Auszug: höchstens 160 Zeichen, Wortgrenze, ohne Umbrüche', $parsed['text']);
$check(
    array_diff_key($parsed, ['text' => 1]) === [
        'items' => [['id' => 7001, 'name' => 'Gürtel (alt)'], ['id' => 7009, 'name' => 'Unbekannter Trank']], 'choices' => [['id' => 7002, 'name' => 'Bogen']],
        'experience' => 1750, 'money' => 24305, 'reputations' => [['name' => 'Orgrimmar', 'value' => 1500], ['name' => 'Gegner', 'value' => -750]],
        'faction' => 'Horde', 'classes' => ['Jäger', 'Schurke'], 'races' => ['Orc'],
    ],
    'alle Angaben',
    $parsed
);
$check(QuestDetails::parse($api['details'][18]) === null && QuestDetails::parse(null) === null && QuestDetails::parse(['id' => 1, 'rewards' => ['experience' => 5]]) === null, 'Antwort eines anderen Spiels oder ohne Herkunft: verworfen');
$check(QuestDetails::parse($response(1, ['description' => ['x'], 'requirements' => 'x', 'rewards' => ['experience' => '5', 'money' => 7, 'items' => 'x', 'reputations' => [null, ['value' => 3]]]])) === [], 'unerwartete Formen: nichts statt Fehler');
$check(QuestDetails::parse($response(1, ['description' => str_repeat('ä', 300)]))['text'] === str_repeat('ä', 159) . ' …', 'Text ohne Leerzeichen');
$check(QuestDetails::parse($response(1, ['description' => str_repeat('À ', 80) . '– Ende']))['text'] === str_repeat('À ', 78) . 'À …', 'Auszug zerlegt kein Zeichen am Ende', QuestDetails::parse($response(1, ['description' => str_repeat('À ', 80) . '– Ende']))['text']);
$check(QuestDetails::parse($response(1, ['description' => str_repeat('ä', 160)]))['text'] === str_repeat('ä', 160), 'genau 160 Zeichen bleiben');
$check(array_map(QuestDirectory::isPublicName(...), ['Weg hier', '', '<TXT> X', '... und <Name>']) === [true, false, false, false], 'interne und leere Namen');

$registry = RegistryHandler::getInstance();
$saved = [];
foreach (['questLinkRefresh', 'throttledUntil'] as $field) {
    $saved[$field] = $registry->get('de.pf90.lootandorder.roster', $field);
}
$resetThrottle = static function () use ($registry): void {
    $registry->delete('de.pf90.lootandorder.roster', 'throttledUntil');
    (new ReflectionProperty(ApiThrottle::class, 'end'))->setValue(null, null);
};
WCF::getDB()->beginTransaction();
try {
    foreach (['quest_directory', 'item', 'armory_image', 'character'] as $table) {
        $exec("DELETE FROM wcf1_lootandorder_{$table}");
    }
    $exec("DELETE FROM wcf1_message_embedded_object");
    $exec("INSERT INTO wcf1_lootandorder_item (itemID, name, quality, source) VALUES (7001, 'Gürtel der Weite', 'RARE', 'forever'), (7002, 'Bogen', 'UNCOMMON', 'forever')");
    $registry->delete('de.pf90.lootandorder.roster', 'questLinkRefresh');
    $resetThrottle();
    $t = 1800000000;
    // im echten Verzeichnis 176 Gruppen, hier in Zehnergruppen: mit leeren auffüllen
    for ($i = 1; $i <= 30; $i++) {
        $api['groups']["area/" . (500 + $i)] = ["Leer {$i}", []];
    }
    unset($api['groups']['type/1']);
    $groupCount = count($api['groups']);

    // 2) Fehler beim Index, dann bei einer Gruppe
    $api['groupStatus'] = ['index' => 500];
    $status = QuestLinkRefresh::run($client, $t);
    $check($status['result'] === 'error' && $status['walk'] === null && $status['dataTime'] === 0 && $ids() === [], 'Fehler beim Index: nichts gespeichert', $status);
    $calls('~~');
    $api['groupStatus'] = ['area/17' => 500];
    $status = QuestLinkRefresh::run($client, $t);
    $check($status['result'] === 'error' && in_array('area/17', $status['walk']['groups'], true) && !in_array('type/81', $status['walk']['groups'], true) && $quest(11) !== null, 'Fehler einer Gruppe: übrige gespeichert, sie bleibt offen', $status);
    $check($calls('~/index$~') === 3, 'drei Indizes');
    $api['groupStatus'] = [];

    // 3) Durchgang in Abschnitten: Die Uhr springt je Blick um 12 s, das Zeitbudget reicht für ein Bündel
    $seconds = 0;
    $clock = static function () use (&$seconds): float {
        return (float)($seconds += 12);
    };
    $before = count($status['walk']['groups']);
    $status = QuestLinkRefresh::run($client, $t + 900, $clock);
    $check(count($status['walk']['groups'] ?? []) === $before - 10 && $status['walk']['start'] === $t && $calls('~/index$~') === 0, 'Zeitbudget: Fortschritt gespeichert, Index nicht noch einmal', $status);
    $runs = 0;
    while ($status['walk'] !== null && $runs++ < 10) {
        $status = QuestLinkRefresh::run($client, $t + 1800, $clock);
    }
    $check($status['walk'] === null && $status['dataTime'] === $t && $status['result'] === 'ok', 'Durchgang vollständig', $status);
    $calls('~~');
    $check($ids() === [11, 12, 13, 15, 17, 18, 20, 21], 'namenlose und interne Quests fehlen', $ids());
    $check([$quest(11)['name'], $quest(11)['areaName'], $quest(11)['typeName']] === ['Rat der Alten', 'Brachland', 'Dungeon'], 'Gebiet und Art aus zwei Gruppen', $quest(11));
    $check($quest(15)['areaName'] === '' && $quest(15)['typeName'] === 'Dungeon' && $quest(21)['areaName'] === 'Handwerk', 'nur Art; Kategorie statt Gebiet');
    QuestLinkRefresh::run($client, $t + 2700);
    $check($requests === [], 'frisches Verzeichnis, nichts gebraucht: keine Abfrage', $requests);

    // 4) Suche
    $search = static fn (string $query, int $limit = 20): array => QuestDirectory::search($query, $limit);
    $check($search('rat') === [11, 12, 17, 18, 13, 20], 'Anfang vor Mitte, kurz vor lang, gleiche Namen nach Gebiet', $search('rat'));
    $check($search('alten rat') === [11, 20] && $search('rat', 2) === [11, 12], 'mehrere Wörter in beliebiger Reihenfolge, Grenze', $search('alten rat'));
    $check($search('12') === [12] && $search('99999999999999') === [], 'Nummer');
    $check($search('100%_') === [13] && $search('%') === [13] && $search('_') === [13] && $search('\\') === [13] && $search("d'or") === [13], 'Sonderzeichen sind keine Platzhalter');
    $check($search("' OR 1=1 --") === [] && $search('   ') === [] && $search('intern') === [] && $search('jims') === [], 'Einschleusen, Leerraum, interne Namen');
    $check(QuestDirectory::getAmbiguous([11, 12, 17, 18]) === [12, 17] && QuestDirectory::getAmbiguous([]) === [], 'gleicher Name und gleiches Gebiet', QuestDirectory::getAmbiguous([11, 12, 17, 18]));

    // 5) Beiträge
    WCF::getSession()->changeUser(new User(1), true);
    $render = static function (string $html, string $type = 'text/html'): string {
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
    $html = $render('<p>[quest=12]falscher Text[/quest]. [quest=18]b[/quest] [quest=777777]<em>Fremd</em>[/quest] [quest=14]intern[/quest]</p>');
    $check(substr_count($html, 'data-quest-tooltip="Der Rat"') === 2 && str_contains($html, '<em>Fremd</em>') && !str_contains($html, 'falscher Text') && !str_contains($html, 'TXT'), 'Beitrag: bekannte als Schaltfläche, unbekannte und interne als Text', $html);
    $check(str_contains($html, '</template>. ') && str_contains($html, 'noch nicht geladen') && $requests === [], 'Satzzeichen direkt dahinter; Hinweis statt Angaben; Anzeigen fragt nie bei Blizzard nach', $html);
    $check(trim($render('<p>[quest=12]x[/quest]</p>', 'text/simplified-html')) === 'Der Rat' && trim($render('<p>[quest=12]Der Rat[/quest]</p>', 'text/plain')) === 'Der Rat', 'E-Mail und reiner Text: nur der Name');
    $check(str_contains($render('<p>[quest=0]x[/quest] [quest=-7]x[/quest] [quest="7&quot; onclick=&quot;x"]x[/quest]</p>'), '[quest=0]x[/quest]'), 'ungültige Nummern bleiben Text');
    $check(QuestDirectory::getCounts() === ['total' => 8, 'linked' => 2, 'used' => 2, 'usedLoaded' => 0], 'Zahlen für das ACP', QuestDirectory::getCounts());

    // 6) Angaben: verlinkte und offene Quests
    $exec(
        "INSERT INTO wcf1_lootandorder_character (region, blizzardCharacterID, slug, name, level, classID, raceID, faction, guildRank, lastUpdate, time)
         VALUES ('eu', 990001, 'tharok-test', 'Tharok', 60, 1, 2, 'HORDE', 3, ?, ?)",
        [$t, $t]
    );
    $exec("INSERT INTO wcf1_lootandorder_character_quest (characterID, questID) SELECT characterID, 20 FROM wcf1_lootandorder_character");
    $status = QuestLinkRefresh::run($client, $t + 3600);
    $check($status['details'] === 2 && $status['icons'] === 2, 'verlinkte und offene Quests, Symbole ihrer Belohnungen', $status);
    $check(array_column(array_filter($requests, static fn (array $r) => str_contains($r[0], '/quest/')), 0) === ['/data/wow/quest/12', '/data/wow/quest/18', '/data/wow/quest/20'], 'sonst keine Quest abgerufen, verlinkte zuerst', $requests);
    $calls('~~');
    $check($quest(18)['details'] === null && (int)$quest(18)['lastFetch'] === $t + 3600, 'Quest eines anderen Spiels: keine Angaben übernommen');
    QuestLinkRefresh::run($client, $t + 4500);
    $check($calls('~~') === 0, 'danach keine weiteren Abrufe');
    $list = new QuestList();
    $list->setObjectIDs([12, 17]);
    $list->readObjects();
    $object = $list->getObjects()[12];
    $rewards = $object->getRewards();
    $check(
        array_map(static fn (array $list) => array_map(static fn (array $item) => [$item['name'], $item['quality'], $item['iconUrl'] !== null], $list), $rewards)
            === ['items' => [['Gürtel (alt)', 'rare', true], ['Unbekannter Trank', '', false]], 'choices' => [['Bogen', 'uncommon', true]]],
        'Belohnungen: Name aus der Quest, Qualität und Symbol aus dem Verzeichnis der Gegenstände',
        $rewards
    );
    $check($object->getFacts() === ['Nur Horde', 'Klassen: Jäger, Schurke', 'Völker: Orc', '1.750 Erfahrung', '2 Gold 43 Silber 5 Kupfer', '1.500 Ruf bei: Orgrimmar', '−750 Ruf bei: Gegner'], 'Bedingungen und Belohnungen als Text', $object->getFacts());
    $check(str_starts_with($object->getText(), 'Hört zu, <Name>! Ein <Klasse> vom Volk der <Volk> <räuspert sich> kommt … gerade recht.') && strpbrk($object->getText(), '{}') === false, 'Platzhalter', $object->getText());
    $check($object->getSummary() === 'Brachland, 1.750 Erfahrung, 2 Gold 43 Silber 5 Kupfer, Gürtel (alt), Unbekannter Trank, Bogen' && $list->getObjects()[17]->getSummary() === 'Brachland', 'Zeile in der Suche', $object->getSummary());
    $check($object->getSubtitle() === 'Quest · Brachland' && (new Quest(11))->getSubtitle() === 'Dungeon-Quest · Brachland' && (new Quest(15))->getSubtitle() === 'Dungeon-Quest', 'Zeile unter dem Namen');
    // Der Core merkt sich schon geladene Quests bis zum Ende des Aufrufs
    (new ReflectionProperty(MessageEmbeddedObjectManager::class, 'embeddedObjects'))->setValue(MessageEmbeddedObjectManager::getInstance(), []);
    $html = $render('<p>[quest=12]x[/quest]</p>');
    $check(str_contains($html, '&lt;Name&gt;') && str_contains($html, '&lt;räuspert sich&gt;') && !str_contains($html, '<räuspert') && str_contains($html, 'Ihr erhaltet') && str_contains($html, 'Zur Wahl') && str_contains($html, 'lootAndOrderItem--rare'), 'Tooltip im Beitrag, spitze Klammern maskiert', $html);
    // eingeschleuster Code in jedem Feld
    $evil = '"><script>x</script>';
    $exec("UPDATE wcf1_lootandorder_quest_directory SET name = ?, areaName = ?, typeName = ?, details = ? WHERE questID = 17", [$evil, $evil, $evil, json_encode([
        'text' => $evil, 'items' => [['id' => 1, 'name' => $evil]], 'faction' => $evil, 'classes' => [$evil], 'races' => [$evil], 'reputations' => [['name' => $evil, 'value' => 1]],
    ])]);
    $html = $render('<p>[quest=17]x[/quest]</p>') . $render('<p>[quest=17]x[/quest]</p>', 'text/simplified-html');
    $check(!str_contains($html, '<script') && substr_count($html, '&lt;script&gt;') >= 10, 'eingeschleuster Code maskiert', $html);
    $exec("UPDATE wcf1_lootandorder_quest_directory SET name = 'Der Rat', areaName = 'Brachland', typeName = '', details = NULL WHERE questID = 17");

    // 7) Editor: Auswahl und gleichnamige Treffer
    $exec("DELETE FROM wcf1_lootandorder_armory_image");
    $exec("UPDATE wcf1_lootandorder_item SET lastIconAttempt = 0");
    $exec("UPDATE wcf1_lootandorder_quest_directory SET details = NULL, lastFetch = 0, lastAttempt = 0");
    QuestDetails::load([12, 17], $client, $t + 6000);
    $check($quest(12)['details'] !== null && json_decode($quest(17)['details'], true) === ['money' => 7] && $calls('~~') === 2, 'gleichnamige Treffer: Angaben ohne Symbole');
    QuestDetails::prepare(12, $client, $t + 6001);
    $check($calls('~/media/~') === 2, 'Auswahl: Symbole der Belohnungen');
    QuestDetails::prepare(12, $client, $t + 6002);
    QuestDetails::prepare(888888, $client, $t + 6002);
    $check($calls('~~') === 0, 'vorhanden oder unbekannt: keine Abrufe');
    WCF::getSession()->changeUser(new User(null), true);
    QuestDetails::prepare(20, $client, $t + 6003);
    QuestDetails::load([20], $client, $t + 6003);
    $check($calls('~~') === 0 && $quest(20)['details'] === null, 'Gäste lösen keine Abrufe aus');
    WCF::getSession()->changeUser(new User(1), true);
    for ($i = 0; $i < 70; $i++) {
        $exec("UPDATE wcf1_lootandorder_quest_directory SET details = NULL, lastFetch = 0, lastAttempt = 0 WHERE questID = 20");
        QuestDetails::load([20], $client, $t + 6004);
    }
    $check(($count = $calls('~~')) === 59, 'höchstens 60 Abrufe in 10 Minuten', $count);

    // 8) Fehler und Drosselung
    $api['questStatus'] = 500;
    $exec("UPDATE wcf1_lootandorder_quest_directory SET lastFetch = 0, lastAttempt = 0 WHERE questID = 12");
    $status = QuestLinkRefresh::run($client, $t + 9000);
    $check($status['result'] === 'error' && $quest(12)['details'] !== null, 'Fehler: letzter Stand bleibt', $status);
    $calls('~~');
    QuestLinkRefresh::run($client, $t + 9900);
    $check($calls('~/quest/12$~') === 0, 'nächster Versuch erst nach einer Stunde');
    $api['questStatus'] = 429;
    $status = QuestLinkRefresh::run($client, $t + 13000);
    $check($status['result'] === 'throttled' && (int)$quest(12)['lastAttempt'] === 0, 'Drosselung', $status);
    $calls('~~');
    $status = QuestLinkRefresh::run($client, $t + 13100);
    $check($status['result'] === 'throttled' && $calls('~~') === 0, 'während der Drosselung keine Abrufe', $status);
    $resetThrottle();
    $api['questStatus'] = 200;
    unset($api['details'][12]);
    $status = QuestLinkRefresh::run($client, $t + 13900);
    $check($status['result'] === 'ok' && $quest(12)['details'] !== null && (int)$quest(12)['lastFetch'] === $t + 13900, 'Blizzard kennt die Quest nicht mehr: Angaben bleiben', $status);

    // 9) Wochen später
    $week = 7 * 86400;
    $api['groups']['area/17'][1] = [11 => 'Rat der Ältesten', 13 => 'Neu'];
    $api['groups']['type/81'][1] = [15 => 'Ohne Gebiet'];
    unset($api['groups']['category/22'][1][21]);
    $api['groups']['category/22'][1] = [22 => 'Gesellenstück'];
    $calls('~~');
    $status = QuestLinkRefresh::run($client, $t + $week + 100);
    $check($status['dataTime'] === $t + $week + 100 && $calls('~/quest/(area|type|category)/\d+$~') === $groupCount && in_array(12, $ids(), true), 'nach einer Woche neu gelesen, nichts sofort gelöscht', $status);
    $check($quest(11)['name'] === 'Rat der Ältesten' && $quest(11)['typeName'] === '', 'neuer Name, frühere Art entfällt', $quest(11));
    QuestLinkRefresh::run($client, $t + 6 * $week);
    $check($ids() === [11, 12, 13, 15, 17, 18, 20, 22], 'nach 30 Tagen gelöscht (21); Verlinktes (12, 17) und Offenes (20) bleibt', $ids());
    $api['game'] = 'classic1x';
    $status = QuestLinkRefresh::run($client, $t + 8 * $week);
    $check($status['result'] === 'error' && str_contains($status['message'], 'not from WoW Forever') && count($ids()) === 8 && $quest(11)['name'] === 'Rat der Ältesten', 'Gruppe eines anderen Spiels: abgewiesen, Stand bleibt', $status);
    $api['game'] = 'forever';
    foreach (array_keys($api['groups']) as $group) {
        $api['groups'][$group][1] = [];
    }
    $status = QuestLinkRefresh::run($client, $t + 8 * $week + 900);
    $check($status['result'] === 'error' && $status['walk'] === null && $status['dataTime'] < $t + 8 * $week && count($ids()) === 8, 'leere Gruppen sind ein Fehler, nichts gelöscht', $status);
    $calls('~~');

    // 10) Vorgabe des Inhabers: ausschließlich WoW Forever, auch wenn die Einstellung ein anderes Spiel nennt
    $check(BlizzardApiClient::getStaticNamespace() === 'static-classic1x-eu' && array_keys($namespaces) === ['static-forever-eu'] && $namespaces['static-forever-eu'] > 100, 'jeder Questabruf nennt static-forever-eu', $namespaces);
} finally {
    WCF::getDB()->rollBackTransaction();
    foreach ($saved as $field => $value) {
        $value === null ? $registry->delete('de.pf90.lootandorder.roster', $field) : $registry->set('de.pf90.lootandorder.roster', $field, $value);
    }
}

$completed = true;
echo "quest-link-refresh-test: {$checks} checks, {$failed} failed" . ($failed === 0 ? ' – OK' : '') . "\n";
exit($failed === 0 ? 0 : 1);
