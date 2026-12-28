<?php
// Integrationstest für Auktionshaus und Spielstatus (Roster 0.30.0, Suche und Namen ab 0.31.0): MarketRefresh, MarketItemNames, RulesetStatus, WorkbenchRecipeList, die Grid Views
// der Werkbank und beide Boxen, gegen eine lokale Testinstanz mit installiertem Roster-Paket und gesetzten API-Optionen. Aufruf (als
// Webserver-Benutzer, z. B. www-data):
//   php tests/roster/market-refresh-test.php /var/www/wsc
// HTTP über einen Guzzle-Handler: es geht keine Anfrage an Blizzard. Rezepte, Preise und Charakter sind erfunden, der Aufbau der Antworten
// steht in docs/blizzard-api-forever.md §13. Alles läuft in einer Transaktion, die am Ende zurückgerollt wird; Registry-Einträge werden
// zurückgesetzt. Nur für lokale Testinstanzen.
declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use wcf\data\lootandorder\market\AuctionItemList;
use wcf\data\lootandorder\recipe\WorkbenchRecipeList;
use wcf\data\user\User;
use wcf\system\gridView\user\LootAndOrderAuctionGridView;
use wcf\system\gridView\user\LootAndOrderMarketItemGridView;
use wcf\system\gridView\user\LootAndOrderWorkbenchGridView;
use wcf\system\lootandorder\ApiThrottle;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\CharacterArmory;
use wcf\system\lootandorder\MarketItemNames;
use wcf\system\lootandorder\MarketRefresh;
use wcf\system\lootandorder\MarketView;
use wcf\system\lootandorder\ProfileRefresh;
use wcf\system\lootandorder\RulesetStatus;
use wcf\system\registry\RegistryHandler;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
if ($wscDir === '' || !is_file($wscDir . '/global.php')) {
    fwrite(STDERR, "usage: php tests/roster/market-refresh-test.php <wsc-dir>\n");
    exit(2);
}
chdir($wscDir);
$completed = false;
register_shutdown_function(static function () use (&$completed): void {
    if (!$completed) {
        fwrite(STDERR, "market-refresh-test: aborted before the summary\n");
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
    fwrite(STDERR, "market-refresh-test: needs API options set and region eu on the test instance\n");
    $completed = true;
    exit(2);
}

$db = WCF::getDB();
$exec = static function (string $sql, array $params = []) use ($db): void {
    $db->prepare($sql)->execute($params);
};
$rows = static function (string $sql) use ($db): array {
    $statement = $db->prepare($sql);
    $statement->execute();

    return $statement->fetchAll(PDO::FETCH_ASSOC);
};

$png = (static function (): string {
    ob_start();
    imagejpeg(imagecreatetruecolor(56, 56));

    return (string)ob_get_clean();
})();
$auction = static fn (int $item, int $buyout, int $quantity = 1): array
    => ['id' => $item * 1000 + $buyout, 'item' => ['id' => $item], 'buyout' => $buyout, 'quantity' => $quantity, 'time_left' => 'LONG'];
$commodity = static fn (int $item, int $price, int $quantity): array
    => ['id' => $item * 1000 + $price, 'item' => ['id' => $item], 'quantity' => $quantity, 'unit_price' => $price, 'time_left' => 'LONG'];

// Zustand der nachgebildeten API: Antwort und Last-Modified je Liste
$t0 = 1800000000;
$api = [
    'single' => ['body' => null, 'modified' => $t0 - 3000, 'status' => 200],
    'commodities' => ['body' => null, 'modified' => $t0 - 3600, 'status' => 200],
    'ruleset' => ['status' => 200, 'body' => ['id' => 2, 'name' => 'Normal', 'status' => ['type' => 'UP', 'name' => 'Verfügbar']]],
    'media' => 200,
    'items' => 200,
    // Namespace => Nummer => [Name, Qualität]; HTTP-Status der Suche
    'names' => ['static-forever-eu' => [], 'static-classic1x-eu' => []],
    'search' => 200,
];
$setAuctions = static function (array $single, array $commodities) use (&$api): void {
    $api['single']['body'] = json_encode(['_links' => [], 'auctions' => $single, 'id' => 114, 'name' => 'Auktionshaus der Horde'], JSON_UNESCAPED_UNICODE);
    $api['commodities']['body'] = json_encode(['_links' => [], 'auctions' => $commodities]);
};
$requests = [];
$handler = static function (RequestInterface $request, array $options) use (&$requests, &$api, $png) {
    $path = $request->getUri()->getPath();
    parse_str($request->getUri()->getQuery(), $query);
    if (str_contains($path, 'token')) {
        return Create::promiseFor(new Response(200, [], '{"access_token":"test-token","token_type":"bearer","expires_in":86399}'));
    }
    if ($request->getUri()->getHost() === 'render.worldofwarcraft.com') {
        return Create::promiseFor(new Response(200, ['Content-Type' => 'image/jpeg'], $png));
    }
    $requests[] = [$path, $query, $request->getHeaderLine('If-Modified-Since'), $request->getHeaderLine('Accept-Encoding')];
    if (preg_match('~^/data/wow/ruleset/2/auctions/114(/commodities)?$~', $path, $m)) {
        $list = $api[isset($m[1]) ? 'commodities' : 'single'];
        if ($list['status'] !== 200) {
            return Create::promiseFor(new Response($list['status'], $list['status'] === 429 ? ['Retry-After' => '900'] : [], '{"code":1}'));
        }
        $date = gmdate('D, d M Y H:i:s', $list['modified']) . ' GMT';
        if ($request->getHeaderLine('If-Modified-Since') !== '' && strtotime($request->getHeaderLine('If-Modified-Since')) >= $list['modified']) {
            return Create::promiseFor(new Response(304, ['Last-Modified' => $date]));
        }
        // wie der echte Handler: in Blöcken in das Ziel schreiben
        foreach (str_split($list['body'], 100) as $chunk) {
            if ($options['sink']->write($chunk) !== strlen($chunk)) {
                throw new RuntimeException('sink refused data');
            }
        }

        return Create::promiseFor(new Response(200, ['Last-Modified' => $date], $options['sink']));
    }
    if ($path === '/data/wow/ruleset/2') {
        return Create::promiseFor(new Response($api['ruleset']['status'], [], json_encode($api['ruleset']['body'])));
    }
    if ($path === '/data/wow/search/item') {
        $results = [];
        foreach (explode('||', $query['id']) as $id) {
            if (isset($api['names'][$query['namespace']][$id])) {
                [$name, $quality] = $api['names'][$query['namespace']][$id];
                $results[] = ['data' => ['id' => (int)$id, 'name' => ['en_US' => 'x', CharacterArmory::getLocale() => $name], 'quality' => ['type' => $quality]]];
            }
        }

        return Create::promiseFor(new Response($api['search'], [], json_encode(['results' => $results])));
    }
    if (preg_match('~^/data/wow/item/(\d+)$~', $path, $m)) {
        return Create::promiseFor(new Response($api['items'], [], json_encode(['id' => (int)$m[1], 'name' => "Ware {$m[1]}"])));
    }
    if (preg_match('~^/data/wow/media/item/(\d+)$~', $path, $m)) {
        return Create::promiseFor(new Response($api['media'], [], json_encode([
            'assets' => [['key' => 'icon', 'value' => "https://render.worldofwarcraft.com/forever-eu/icons/56/{$m[1]}.jpg"]], 'id' => (int)$m[1],
        ])));
    }

    return Create::promiseFor(new Response(404, [], '{}'));
};
$client = new BlizzardApiClient();
(new ReflectionProperty(BlizzardApiClient::class, 'httpClient'))->setValue($client, new Client(['handler' => HandlerStack::create($handler)]));
$paths = static function () use (&$requests): array {
    $result = array_column($requests, 0);
    $requests = [];

    return $result;
};

$registry = RegistryHandler::getInstance();
$fields = ['appToken', 'marketRefresh', 'rulesetStatus', 'throttledUntil'];
$saved = [];
foreach ($fields as $field) {
    $saved[$field] = $registry->get('de.pf90.lootandorder.roster', $field);
}
$caches = [new ReflectionProperty(MarketRefresh::class, 'status'), new ReflectionProperty(RulesetStatus::class, 'status')];
$throttled = new ReflectionProperty(ApiThrottle::class, 'end');
$auctionPath = '/data/wow/ruleset/2/auctions/114';

$db->beginTransaction();
try {
    foreach (['character', 'recipe', 'market_item', 'recipe_value', 'armory_image'] as $table) {
        $exec("DELETE FROM wcf1_lootandorder_{$table}");
    }
    foreach ($fields as $field) {
        $registry->delete('de.pf90.lootandorder.roster', $field);
    }
    foreach ($caches as $cache) {
        $cache->setValue(null, null);
    }
    $throttled->setValue(null, null);

    // vor dem ersten Abruf
    $check(MarketRefresh::getDataState($t0) === null && RulesetStatus::getCurrent($t0)['time'] === 0, 'before the first run: no prices, no status');

    // ohne Rezepte bleiben die Waren der Box; dazu alles, was angeboten wird
    $setAuctions([$auction(1, 5)], [$commodity(3577, 1500, 7), $commodity(2842, 900, 3)]);
    $status = MarketRefresh::run($client, $t0);
    $check($status['result'] === 'ok' && count($rows("SELECT itemID FROM wcf1_lootandorder_market_item")) === 6, 'without recipes: goods of the box and everything on offer', $status);
    $check(array_map(static fn ($i) => [$i->itemID, $i->name, $i->price], MarketView::getBoxItems())
        === [[2842, 'Ware 2842', 900], [3577, 'Ware 3577', 1500], [3859, 'Ware 3859', null], [4306, 'Ware 4306', null], [2450, 'Ware 2450', null]],
        'box: order of the option, names from the API, missing offers as null');
    $check($status['icons'] === 6 && MarketView::getBoxItems()[0]->getIconUrl() !== null, 'icons stored', $status['icons']);
    $check(array_filter($requests, static fn (array $r) => $r[1]['namespace'] === 'dynamic-forever-eu') === array_slice($requests, 0, 2)
        && $requests[0][1]['locale'] === CharacterArmory::getLocale() && $requests[0][3] === 'gzip' && $requests[0][2] === '', 'auction requests: namespace, locale, compression, unconditional');
    $paths();

    $exec("INSERT INTO wcf1_lootandorder_character (region, blizzardCharacterID, slug, name, surname, level, classID, raceID, faction, guildRank, lastUpdate, time)
           VALUES ('eu', 990001, 'tharok-aschenfaust', 'Tharok', 'Aschenfaust', 24, 1, 2, 'HORDE', 2, ?, ?)", [$t0, $t0]);
    $characterID = (int)$rows("SELECT MAX(characterID) AS id FROM wcf1_lootandorder_character")[0]['id'];
    $re = static fn (int $id, int $quantity): array => ['id' => $id, 'name' => "Material {$id}", 'quantity' => $quantity];
    // ID, Name, Gegenstand, Menge, Reagenzien, Beruf; bekannt
    foreach ([
        [901, 'Lohnt sich', 'Schwert', 5001, 1, [$re(601, 2), $re(3577, 1)], 164, true],
        [902, 'Verlust', 'Axt', 5002, 1, [$re(601, 10)], 164, true],
        [903, 'Zu wenige Angebote', 'Helm', 5003, 1, [$re(602, 1)], 164, true],
        [904, 'Drei Stück', 'Trank', 5004, 3, [$re(602, 2)], 171, true],
        [905, 'Material fehlt', 'Ring', 5005, 1, [$re(601, 1), $re(699, 1)], 164, true],
        [906, 'Waffe verzaubern', '', 0, 0, [$re(602, 5)], 333, true],
        [907, 'Kennt niemand', 'Schild', 5007, 1, [$re(601, 1)], 164, false],
    ] as [$id, $name, $item, $itemID, $quantity, $reagents, $profession, $known]) {
        $exec("INSERT INTO wcf1_lootandorder_recipe (recipeID, professionID, name, craftedItemID, craftedItemName, craftedQuantity, reagents, isCraftable, locale, status)
               VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, 'ok')", [$id, $profession, $name, $itemID, $item, $quantity, json_encode($reagents), CharacterArmory::getLocale()]);
        if ($known) {
            $exec("INSERT INTO wcf1_lootandorder_character_recipe (characterID, recipeID, professionID, time) VALUES (?, ?, ?, ?)", [$characterID, $id, $profession, $t0]);
        }
    }
    $single = [
        $auction(5001, 9000, 1), $auction(5001, 50000, 10), $auction(5002, 800, 12), $auction(5003, 99999), $auction(5004, 1200, 4), $auction(5004, 4000, 10),
        $auction(5005, 70000, 20), $auction(5007, 70000, 20),
    ];
    $commodities = [$commodity(601, 100, 5), $commodity(601, 200, 50), $commodity(602, 300, 100), $commodity(3577, 1500, 7), $commodity(2842, 900, 3)];
    $setAuctions($single, $commodities);

    // neue Rezepte: ohne Bedingung, obwohl Blizzard keinen neuen Stand hat
    $status = MarketRefresh::run($client, $t0 + 900);
    $check($status['result'] === 'ok' && $requests[0][2] === '' && $requests[1][2] === '', 'new recipes: unconditional requests');
    $values = [];
    foreach ($rows("SELECT * FROM wcf1_lootandorder_recipe_value ORDER BY recipeID") as $row) {
        $values[(int)$row['recipeID']] = array_map(static fn ($v) => $v === null ? null : (int)$v, [$row['materialCost'], $row['marketPrice'], $row['difference'], $row['offers']]);
    }
    $check($values === [
        901 => [1700, 5000, 3300, 11], 902 => [1500, 67, -1433, 12], 903 => [300, 99999, 99699, 1], 904 => [600, 900, 300, 14],
        905 => [null, 3500, null, 20], 906 => [1500, null, null, 0],
    ], 'values per recipe, only recipes of the guild', $values);
    $items = array_column($rows("SELECT itemID, name, recipeCount, price, quantity FROM wcf1_lootandorder_market_item WHERE itemID BETWEEN 600 AND 5000 ORDER BY itemID"), null, 'itemID');
    $check(array_map('intval', array_column($items, 'recipeCount', 'itemID')) === [601 => 3, 602 => 3, 699 => 1, 2450 => 0, 2842 => 0, 3577 => 1, 3859 => 0, 4306 => 0]
        && $items[699]['price'] === null && (int)$items[601]['quantity'] === 55 && $items[3577]['name'] === 'Material 3577', 'items: use, price, quantity, name from the recipe', $items);
    $state = MarketRefresh::getDataState($t0 + 900);
    $check($state === ['time' => $t0 - 3600, 'isStale' => false, 'houseName' => 'Auktionshaus der Horde'] && $status['auctions'] === 13, 'data time: older of both lists', [$state, $status['auctions']]);
    $check(MarketRefresh::getDataState($t0 - 3600 + 3 * 3600)['isStale'] === false && MarketRefresh::getDataState($t0 - 3600 + 3 * 3600 + 1)['isStale'] === true, 'stale after more than three hours');
    $paths();

    // Listen der Werkbank
    $list = static function (bool $onlyWorthwhile): array {
        $list = new WorkbenchRecipeList('eu', $onlyWorthwhile);
        $list->sqlOrderBy = 'value.difference DESC, value.recipeID';
        $list->readObjects();

        return [array_values(array_map(static fn ($r) => $r->recipeID, $list->getObjects())), $list->countObjects()];
    };
    $check($list(true) === [[901, 904], 2], 'worthwhile: positive difference and at least 10 pieces', $list(true));
    $check($list(false)[1] === 6 && array_slice($list(false)[0], 0, 4) === [903, 901, 904, 902], 'all recipes: without difference at the end', $list(false));

    // Grid Views als Administrator und Gast
    $user = new User(1);
    WCF::getSession()->changeUser($user, true);
    $grid = new LootAndOrderWorkbenchGridView('0');
    $html = $grid->render();
    $check($grid->isAccessible() && $grid->countRows() === 6 && str_contains($html, 'Waffe verzaubern') && str_contains($html, 'Tharok') && !str_contains($html, 'Kennt niemand'), 'grid view: all recipes');
    $check($grid->getParameters() === ['onlyWorthwhile' => '0'] && (new LootAndOrderWorkbenchGridView(...(new LootAndOrderWorkbenchGridView(1))->getParameters()))->countRows() === 2, 'grid view: parameters survive reloading');
    foreach ([['search', 'schwert', 1], ['search', 'verzaubern', 1], ['professionID', '171', 1]] as [$filter, $value, $count]) {
        $grid = new LootAndOrderWorkbenchGridView('0');
        $grid->setActiveFilters([$filter => $value]);
        $check($grid->countRows() === $count, "grid view: filter {$filter}={$value}", [$grid->countRows(), array_keys($grid->getAvailableFilters())]);
    }
    foreach (['craftedItemName', 'materialCost', 'marketPrice', 'difference', 'offers'] as $field) {
        $grid = new LootAndOrderWorkbenchGridView('0');
        $grid->setSortField($field);
        $grid->setSortOrder('ASC');
        $check(count($grid->getRows()) === 6, "grid view: sort by {$field}");
    }
    $grid = new LootAndOrderMarketItemGridView();
    $check($grid->countRows() === 4 && str_contains($grid->render(), 'Material 601'), 'grid view: material without goods of the box', $grid->countRows());
    WCF::getSession()->changeUser(new User(null), true);
    $check(!(new LootAndOrderWorkbenchGridView())->isAccessible() && !(new LootAndOrderMarketItemGridView())->isAccessible(), 'grid views: guests have no access');

    // Suche über das ganze Auktionshaus (ab 0.31.0)
    $check(MarketItemNames::getCounts() === ['listed' => 10, 'named' => 4, 'pending' => 0, 'unnamed' => 6], 'names: known from recipes and box, others searched without result', MarketItemNames::getCounts());
    $variant = static fn (int $item, int $buyout, int $quantity): array => array_replace_recursive($auction($item, $buyout, $quantity), ['item' => ['bonus_lists' => [1]]]);
    $setAuctions([...$single, $variant(5001, 4000, 2), $variant(7001, 300, 3), $auction(7002, 77), $auction(7003, 78)], $commodities);
    $api['single']['modified'] = $t0 - 2999;
    $api['names'] = [
        'static-forever-eu' => [601 => ['Kupferbarren', 'COMMON'], 5001 => ['Kupferschwert', 'UNCOMMON'], 5004 => ['Kupfer_trank 100%', 'COMMON'], 7002 => ['', 'COMMON'], 5002 => ['Axt', 'QUATSCH']],
        'static-classic1x-eu' => [5001 => ['falsch', 'EPIC'], 7001 => ['Kupferrüstung des Bären', 'RARE'], 7002 => ['Alter  Kupferhelm', 'POOR']],
    ];
    $searches = static fn (array $list): array => array_values(array_filter($list, static fn (array $r) => $r[0] === '/data/wow/search/item'));
    $status = MarketRefresh::run($client, $t0 + 1000);
    $first = $searches($requests);
    $check(array_column(array_column($first, 1), 'namespace') === ['static-forever-eu', 'static-classic1x-eu'] && $first[0][1]['id'] === '7001||7002||7003'
        && $first[0][1]['_pageSize'] === '3' && $first[1][1]['id'] === $first[0][1]['id'], 'names: only new items, then WoW Classic for the missing ones', $first);
    $paths();
    MarketRefresh::run($client, $t0 + 1001);
    $check($searches($requests) === [], 'names: no second attempt on the same day');
    $paths();
    $status = MarketRefresh::run($client, $t0 + 900 + 86401);
    $check(count($searches($requests)) === 2 && $status['result'] === 'ok', 'names: missing ones again after a day');
    $names = array_column($rows("SELECT itemID, name, quality FROM wcf1_lootandorder_market_item"), null, 'itemID');
    $check($names[601]['name'] === 'Material 601' && $names[5001]['name'] === 'Kupferschwert' && $names[5001]['quality'] === 'UNCOMMON' && $names[7001]['quality'] === 'RARE'
        && $names[7002]['name'] === 'Alter Kupferhelm' && $names[5002]['name'] === 'Axt' && $names[5002]['quality'] === '' && $names[7003]['name'] === '', 'names: recipe before search, Forever before Classic, unknown quality empty', $names);
    $exec("UPDATE wcf1_lootandorder_market_item SET lastNameFetch = ?", [$t0]);
    $paths();
    MarketRefresh::run($client, $t0 + 25 * 86400);
    $check(count(array_unique(explode('||', $searches($requests)[0][1]['id'] ?? ''))) < 13, 'names: 25 days old, only missing ones', $searches($requests));
    $paths();
    MarketRefresh::run($client, $t0 + 25 * 86400 + 1);
    $check(count(explode('||', $searches($requests)[0][1]['id'] ?? '')) >= 10 && $rows("SELECT quality FROM wcf1_lootandorder_market_item WHERE itemID = 601")[0]['quality'] === 'COMMON', 'names: refreshed before 30 days', $searches($requests));
    $paths();

    $search = static function (string $search): array {
        $list = new AuctionItemList('eu', $search);
        $list->sqlOrderBy = 'itemID';
        $list->readObjects();

        return array_keys($list->getObjects());
    };
    $check($search('kupfer') === [5001, 5004, 7001, 7002] && $search('  KUPFER   bären ') === [7001] && $search('bären kupfer') === [7001], 'search: every word, any order and case', $search('kupfer'));
    $check($search('%') === [5004] && $search('_') === [5004] && $search("' OR 1=1 --") === [] && $search('gibtesnicht') === [], 'search: wildcards and quotes are text', [$search('%'), $search('_')]);
    $check(!in_array(7003, $search(''), true) && !in_array(699, $search(''), true) && in_array(601, $search(''), true), 'search: without name or offer not listed', $search(''));
    WCF::getSession()->changeUser($user, true);
    $grid = new LootAndOrderAuctionGridView('kupfer');
    $html = $grid->render();
    $check($grid->countRows() === 4 && $grid->isAccessible() && !$grid->isFilterable() && (new LootAndOrderAuctionGridView(...$grid->getParameters()))->countRows() === 4, 'auction view: parameters survive reloading');
    $check(array_keys(array_map(static fn ($r) => $r->itemID, $grid->getRows())) !== [] && array_values(array_map(static fn ($r) => $r->itemID, $grid->getRows())) === [5004, 5001, 7001, 7002], 'auction view: most pieces first', array_map(static fn ($r) => $r->itemID, $grid->getRows()));
    $text = preg_replace('~\s+~', ' ', html_entity_decode(strip_tags($html)));
    $check(str_contains($text, 'Kupferschwert') && str_contains($text, 'Varianten ab 20S (2 Stück)') && str_contains($text, 'ab 1S') && str_contains($text, 'Tharok Aschenfaust')
        && str_contains($html, 'lootAndOrderRecipe__itemName--rare'), 'auction view: variants, who can craft, quality', $text);
    foreach (['name', 'price', 'quantity'] as $field) {
        $grid = new LootAndOrderAuctionGridView();
        $grid->setSortField($field);
        $grid->setSortOrder('ASC');
        $check(count($grid->getRows()) === $grid->countRows() && $grid->countRows() > 5, "auction view: sort by {$field}");
    }
    $grid = new LootAndOrderAuctionGridView('kupfer');
    $grid->setSortField('price');
    $grid->setSortOrder('ASC');
    $check(array_values(array_map(static fn ($r) => $r->itemID, $grid->getRows())) === [7002, 7001, 5004, 5001], 'auction view: price of variants counts for sorting');
    WCF::getSession()->changeUser(new User(null), true);
    $check(!(new LootAndOrderAuctionGridView())->isAccessible(), 'auction view: guests have no access');

    // Suche gestört: Preise und Symbole laufen weiter
    $exec("UPDATE wcf1_lootandorder_market_item SET lastNameFetch = 0");
    $exec("DELETE FROM wcf1_lootandorder_armory_image");
    $exec("UPDATE wcf1_lootandorder_market_item SET lastIconAttempt = 0");
    $api['search'] = 500;
    $api['single']['modified'] = $t0 - 2998;
    $status = MarketRefresh::run($client, $t0 + 1100);
    $check($status['result'] === 'error' && $status['icons'] > 5 && $status['modified'][0] === $t0 - 2998 && $search('kupferschwert') === [5001], 'search fails: prices, icons and old names stay', $status);
    $api['search'] = 200;
    $check(MarketRefresh::run($client, $t0 + 1200)['result'] === 'ok' && MarketItemNames::getCounts()['pending'] === 0, 'search works again');

    // nicht mehr angeboten: bleibt 30 Tage mit Namen gespeichert, steht aber nicht in der Suche
    $setAuctions($single, $commodities);
    $api['single']['modified'] = $t0 - 3000 + 3;
    $status = MarketRefresh::run($client, $t0 + 1300);
    $check($search('kupferrüstung') === [] && count($rows("SELECT itemID FROM wcf1_lootandorder_market_item WHERE itemID = 7001 AND name <> '' AND price IS NULL AND variantPrice IS NULL")) === 1, 'no longer on offer: name stays, not in the search');
    $exec("UPDATE wcf1_lootandorder_market_item SET lastSeen = ? WHERE itemID = 7001", [$t0 + 1400 - ProfileRefresh::EXPIRE_AGE - 1]);
    $api['single']['modified'] = $t0 - 3000 + 4;
    MarketRefresh::run($client, $t0 + 1400);
    $check($rows("SELECT itemID FROM wcf1_lootandorder_market_item WHERE itemID = 7001") === [], 'no longer on offer for 30 days: deleted');
    $exec("DELETE FROM wcf1_lootandorder_market_item WHERE itemID > 7000");
    $exec("UPDATE wcf1_lootandorder_armory_image SET time = ?", [$t0 + 1400]);
    $api['single']['modified'] = $t0 - 3000 + 5;
    MarketRefresh::run($client, $t0 + 1500);
    $paths();

    // unverändert: zwei Anfragen mit Bedingung, kein Schreiben
    $exec("UPDATE wcf1_lootandorder_market_item SET quantity = 12345 WHERE itemID = 601");
    $status = MarketRefresh::run($client, $t0 + 1800);
    $check($status['result'] === 'ok' && array_column($requests, 2) === [gmdate('D, d M Y H:i:s', $t0 - 2995) . ' GMT', gmdate('D, d M Y H:i:s', $t0 - 3600) . ' GMT']
        && (int)$rows("SELECT quantity FROM wcf1_lootandorder_market_item WHERE itemID = 601")[0]['quantity'] === 12345 && $status['auctions'] === 13, '304 for both: nothing written', $requests);
    $paths();

    // nur eine Liste neu
    foreach (['single', 'commodities'] as $i => $changed) {
        $api[$changed]['modified'] = $t0 + 100 + $i;
        $exec("UPDATE wcf1_lootandorder_market_item SET quantity = 12345 WHERE itemID = 601");
        $status = MarketRefresh::run($client, $t0 + 2000 + $i);
        $check($status['result'] === 'ok' && (int)$rows("SELECT quantity FROM wcf1_lootandorder_market_item WHERE itemID = 601")[0]['quantity'] === 55
            && $rows("SELECT difference FROM wcf1_lootandorder_recipe_value WHERE recipeID = 901")[0]['difference'] == 3300, "only {$changed} new: both read, values complete", $status);
        $check(count($requests) === ($changed === 'single' ? 2 : 3), "only {$changed} new: number of requests", array_column($requests, 0));
        $paths();
    }
    $check(MarketRefresh::getStatus()['dataTime'] === $t0 + 100, 'data time follows');

    // Fehler: der bisherige Stand bleibt
    $before = [$rows("SELECT * FROM wcf1_lootandorder_market_item ORDER BY itemID"), $rows("SELECT * FROM wcf1_lootandorder_recipe_value ORDER BY recipeID"), MarketRefresh::getStatus()['dataTime']];
    $same = static fn (): bool => $before === [$rows("SELECT * FROM wcf1_lootandorder_market_item ORDER BY itemID"), $rows("SELECT * FROM wcf1_lootandorder_recipe_value ORDER BY recipeID"), MarketRefresh::getStatus()['dataTime']];
    $good = $api;
    $api['single']['modified'] = $api['commodities']['modified'] = $t0 + 3000;
    foreach ([
        'aborted' => static function () use (&$api): void { $api['commodities']['body'] = substr($api['commodities']['body'], 0, -40); },
        'empty' => static function () use (&$api): void { $api['single']['body'] = ''; },
        'no auctions at all' => static function () use (&$api): void { $api['single']['body'] = $api['commodities']['body'] = '{"_links":{},"id":114,"name":"x"}'; },
        'HTTP 404' => static function () use (&$api): void { $api['single']['status'] = 404; },
        'HTTP 500' => static function () use (&$api): void { $api['commodities']['status'] = 500; },
    ] as $label => $break) {
        $backup = $api;
        $break();
        $status = MarketRefresh::run($client, $t0 + 3100);
        $check($status['result'] === 'error' && $status['message'] !== '' && !str_contains($status['message'], 'test-token') && $same(), "{$label}: error, old prices stay", $status);
        $api = $backup;
    }
    $status = MarketRefresh::run($client, $t0 + 3200);
    $check($status['result'] === 'ok' && $status['message'] === '' && $status['dataTime'] === $t0 + 3000, 'next run succeeds', $status);

    $api['single']['modified'] = $t0 + 4000;
    $api['commodities']['status'] = 429;
    $status = MarketRefresh::run($client, $t0 + 4100);
    $paths();
    $second = MarketRefresh::run($client, $t0 + 4200);
    $check($status['result'] === 'throttled' && $second['result'] === 'throttled' && $requests === [] && $second['dataTime'] === $t0 + 3000, '429: pause, no further request, old prices stay', [$status, $second]);
    $registry->delete('de.pf90.lootandorder.roster', 'throttledUntil');
    $throttled->setValue(null, null);
    $api = $good;
    $api['single']['modified'] = $t0 + 4000;

    // Symbole: ein Versuch je Tag
    $exec("DELETE FROM wcf1_lootandorder_armory_image");
    $exec("UPDATE wcf1_lootandorder_market_item SET lastIconAttempt = 0");
    $api['media'] = 404;
    $paths();
    MarketRefresh::run($client, $t0 + 5000);
    $media = static fn (array $list): int => count(array_filter($list, static fn (string $p) => str_contains($p, '/media/')));
    $first = $media($paths());
    MarketRefresh::run($client, $t0 + 5900);
    // drei Materialien, fünf Waren der Box, sechs hergestellte Gegenstände und der eine aus dem ersten Lauf
    $check($first === 15 && $media($paths()) === 0, 'icons: missing ones are asked once a day', $first);
    $api['media'] = 200;
    MarketRefresh::run($client, $t0 + 5000 + 86401);
    $check($media($paths()) === 15 && (int)$rows("SELECT COUNT(*) AS c FROM wcf1_lootandorder_armory_image")[0]['c'] === 15, 'icons: next attempt after a day');

    // nach 30 Tagen ohne neue Preise
    $api['single']['status'] = $api['commodities']['status'] = 500;
    $status = MarketRefresh::run($client, $t0 + 5000 + ProfileRefresh::EXPIRE_AGE + 86400);
    $check($status['dataTime'] === 0 && $rows("SELECT * FROM wcf1_lootandorder_recipe_value") === [] && MarketRefresh::getDataState($t0) === null, 'old prices expire', $status);

    // Spielstatus
    $status = RulesetStatus::run($client, $t0);
    $current = RulesetStatus::getCurrent($t0 + 3600);
    $check($status['result'] === 'ok' && $current === ['isKnown' => true, 'isUp' => true, 'name' => 'Normal', 'label' => 'Verfügbar', 'time' => $t0], 'ruleset: available', $current);
    $check(RulesetStatus::getCurrent($t0 + 3601) === ['isKnown' => false, 'isUp' => false, 'name' => 'Normal', 'label' => 'Verfügbar', 'time' => $t0], 'ruleset: unknown after an hour');
    $api['ruleset']['body']['status'] = ['type' => 'DOWN', 'name' => 'Wartung'];
    RulesetStatus::run($client, $t0 + 900);
    $current = RulesetStatus::getCurrent($t0 + 900);
    $check($current['isKnown'] && !$current['isUp'] && $current['label'] === 'Wartung', 'ruleset: other status with the text of Blizzard', $current);
    foreach ([[500, []], [404, []], [200, ['id' => 2]]] as [$code, $body]) {
        $api['ruleset'] = ['status' => $code, 'body' => $body];
        $status = RulesetStatus::run($client, $t0 + 1000);
        $check($status['result'] === 'error' && $status['message'] !== '' && $status['dataTime'] === $t0 + 900 && $status['label'] === 'Wartung', "ruleset: {$code} keeps the last status", $status);
    }
} finally {
    $db->rollBackTransaction();
    foreach ($saved as $field => $value) {
        $value === null
            ? $registry->delete('de.pf90.lootandorder.roster', $field)
            : $registry->set('de.pf90.lootandorder.roster', $field, $value);
    }
    foreach ($caches as $cache) {
        $cache->setValue(null, null);
    }
}

$completed = true;
echo "market-refresh-test: {$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
