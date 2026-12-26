<?php
// Integrationstest für das Rezept-Verzeichnis (Roster 0.11.0): CharacterArmory::storeRecipes(), RecipeRefresh (Namen,
// Gegenstände, Reagenzien, Symbole), GuildRecipeList und ab 0.19.0 CharacterRecipeList mit der Grid View je Charakter,
// gegen eine lokale Testinstanz mit installiertem Roster-Paket und gesetzten API-Optionen. Aufruf (als Webserver-Benutzer, z. B. www-data):
//   php tests/roster/recipe-refresh-test.php /var/www/wsc
// HTTP über einen Guzzle-Handler, der nach URL antwortet (197 echte Rezept-Antworten aus recipes-de.json,
// media-item-3577.json, mit GD erzeugte Bilder): es geht keine Anfrage an Blizzard. Alles läuft in einer Transaktion,
// die am Ende zurückgerollt wird; die Registry-Einträge `appToken` und `recipeRefresh` werden auf den vorherigen Stand
// zurückgesetzt. Nur für lokale Testinstanzen, nie gegen eine Instanz mit echten Daten.
//
// Erwartete Werte unabhängig aus den Fixtures ermittelt (Python, 2026-12-11): m01 und m03 (Gilde) kennen zusammen 196
// Rezepte, davon 191 mit Reagenzien und 171 mit 171 verschiedenen Gegenständen; m07 (hier ohne Gildenrang) kennt
// zusätzlich nur 7425; 1846 („Gold verhütten“) kennt nur m01.
// Ab 0.18.0 auch die Tooltips der hergestellten Gegenstände (/data/wow/item/{id}): echte Antworten für 2679, 2849 und
// 3577 (item-*.json, Rezepte 1535, 1650 und 1846 der Gilde), für die übrigen 168 eine erzeugte Minimalantwort; keine
// zwei Gildenrezepte stellen denselben Gegenstand her (Python, 2026-12-14).
declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use wcf\data\lootandorder\recipe\CharacterRecipeList;
use wcf\data\lootandorder\recipe\GuildRecipeList;
use wcf\system\gridView\user\LootAndOrderRecipeGridView;
use wcf\system\lootandorder\ArmoryImages;
use wcf\system\lootandorder\ApiThrottle;
use wcf\system\lootandorder\ArmoryData;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\CharacterArmory;
use wcf\system\lootandorder\ProfileRefresh;
use wcf\system\lootandorder\RecipeData;
use wcf\system\lootandorder\RecipeRefresh;
use wcf\system\registry\RegistryHandler;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
if ($wscDir === '' || !is_file($wscDir . '/global.php')) {
    fwrite(STDERR, "usage: php tests/roster/recipe-refresh-test.php <wsc-dir>\n");
    exit(2);
}
$fixtures = __DIR__ . '/../fixtures/blizzard-forever/';
chdir($wscDir);
$completed = false;
register_shutdown_function(static function () use (&$completed): void {
    if (!$completed) {
        fwrite(STDERR, "recipe-refresh-test: aborted before the summary\n");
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
if (!BlizzardApiClient::isConfigured() || BlizzardApiClient::getRegion() !== 'eu') {
    fwrite(STDERR, "recipe-refresh-test: needs API options set and region eu on the test instance\n");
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
$load = static fn (string $f): array => json_decode(file_get_contents($fixtures . $f), true, 512, JSON_THROW_ON_ERROR);

$recipes = [];
foreach ($load('recipes-de.json')['recipes'] as $response) {
    $recipes[$response['id']] = $response;
}
$jpeg = (static function (): string {
    ob_start();
    imagejpeg(imagecreatetruecolor(56, 56));

    return (string)ob_get_clean();
})();

// Antworten nach URL. $mode['recipeStatus'] / ['mediaStatus'] erzwingen einen HTTP-Status für alle Rezept- bzw.
// Medienabrufe; ['notFound'] Rezept-IDs mit 404; ['noIcon'] Gegenstände, deren Medien kein Symbol haben.
$requests = [];
$locales = [];
$itemLocales = [];
$mode = ['recipeStatus' => null, 'mediaStatus' => null, 'notFound' => [], 'noIcon' => [], 'itemStatus' => null, 'itemNotFound' => [], 'failing' => [], 'throttle' => ''];
$json = static fn (int $status, mixed $body): Response
    => new Response($status, ['Content-Type' => 'application/json'], is_string($body) ? $body : json_encode($body));
$handler = static function (RequestInterface $request) use (&$requests, &$locales, &$itemLocales, &$mode, $recipes, $load, $json, $jpeg) {
    $uri = $request->getUri();
    $path = $uri->getPath();
    $requests[] = $path;
    if ($mode['throttle'] !== '' && str_starts_with($path, $mode['throttle'])) {
        return Create::promiseFor(new Response(429, ['Retry-After' => '900']));
    }
    if (in_array((int)basename($path), $mode['failing'], true)) {
        return Create::promiseFor($json(500, []));
    }
    if (str_contains($uri->getHost(), 'battle.net') && str_contains($path, 'token')) {
        return Create::promiseFor($json(200, ['access_token' => 'test-token', 'token_type' => 'bearer', 'expires_in' => 86399]));
    }
    if ($uri->getHost() === 'render.worldofwarcraft.com') {
        return Create::promiseFor(new Response(200, ['Content-Type' => 'image/jpeg'], $jpeg));
    }
    if (preg_match('~^/data/wow/recipe/(\d+)$~', $path, $m)) {
        parse_str($uri->getQuery(), $query);
        $locales[] = $query['locale'] ?? null;
        if ($mode['recipeStatus'] !== null) {
            return Create::promiseFor($json($mode['recipeStatus'], ['code' => $mode['recipeStatus']]));
        }
        if (isset($recipes[(int)$m[1]]) && !in_array((int)$m[1], $mode['notFound'], true)) {
            return Create::promiseFor($json(200, $recipes[(int)$m[1]]));
        }
    }
    // ab 0.18.0: Gegenstände; $mode['itemStatus'] erzwingt einen HTTP-Status, ['itemNotFound'] Gegenstände mit 404
    if (preg_match('~^/data/wow/item/(\d+)$~', $path, $m)) {
        parse_str($uri->getQuery(), $query);
        $itemLocales[] = $query['locale'] ?? null;
        $itemID = (int)$m[1];
        if ($mode['itemStatus'] !== null) {
            return Create::promiseFor($json($mode['itemStatus'], ['code' => $mode['itemStatus']]));
        }
        if (!in_array($itemID, $mode['itemNotFound'], true)) {
            if (in_array($itemID, [2679, 2849, 3577], true)) {
                return Create::promiseFor($json(200, $load("item-{$itemID}.json")));
            }

            return Create::promiseFor($json(200, ['id' => $itemID, 'name' => "Item {$itemID}", 'preview_item' => [
                'item' => ['id' => $itemID], 'name' => "Item {$itemID}", 'quality' => ['type' => 'COMMON', 'name' => 'Verbreitet'],
            ]]));
        }
    }
    if (preg_match('~^/data/wow/media/item/(\d+)$~', $path, $m)) {
        if ($mode['mediaStatus'] !== null) {
            return Create::promiseFor($json($mode['mediaStatus'], ['code' => $mode['mediaStatus']]));
        }
        if (in_array((int)$m[1], $mode['noIcon'], true)) {
            return Create::promiseFor($json(200, ['assets' => [], 'id' => (int)$m[1]]));
        }
        if ($m[1] === '3577') {
            return Create::promiseFor($json(200, $load('media-item-3577.json')));
        }

        return Create::promiseFor($json(200, ['assets' => [[
            'key' => 'icon', 'value' => "https://render.worldofwarcraft.com/forever-eu/icons/56/{$m[1]}.jpg",
            'file_data_id' => (int)$m[1],
        ]], 'id' => (int)$m[1]]));
    }

    return Create::promiseFor($json(404, ['code' => 404, 'type' => 'BLZWEBAPI00000404', 'detail' => 'Not Found']));
};
$client = new BlizzardApiClient();
(new ReflectionProperty(BlizzardApiClient::class, 'httpClient'))->setValue($client, new Client(['handler' => HandlerStack::create($handler)]));
$noClock = static fn (): float => 0.0;
$count = static fn (array $paths, string $prefix): int => count(array_filter($paths, static fn (string $p) => str_starts_with($p, $prefix)));

$registry = RegistryHandler::getInstance();
$savedRegistry = [];
foreach (['appToken', 'recipeRefresh', 'throttledUntil'] as $field) {
    $savedRegistry[$field] = $registry->get('de.pf90.lootandorder.roster', $field);
}
$statusCache = new ReflectionProperty(RecipeRefresh::class, 'status');

$db->beginTransaction();
try {
    $now = TIME_NOW;
    $locale = CharacterArmory::getLocale();
    $exec("DELETE FROM wcf1_lootandorder_character");
    $exec("DELETE FROM wcf1_lootandorder_recipe");
    $exec("DELETE FROM wcf1_lootandorder_armory_image");
    $ids = [];
    $known = [];
    // m07 ohne Gildenrang (verknüpfter Charakter außerhalb der Gilde): seine Rezepte zählen nicht
    foreach (['m01' => [900001, 3], 'm03' => [900003, 5], 'm07' => [900007, null]] as $n => [$blizzardID, $rank]) {
        $exec(
            "INSERT INTO wcf1_lootandorder_character (region, blizzardCharacterID, slug, name, level, classID, raceID, faction, guildRank, lastUpdate, time)
             VALUES ('eu', ?, ?, ?, 1, 1, 2, 'HORDE', ?, ?, ?)",
            [$blizzardID, "{$n}-surname", strtoupper($n), $rank, $now, $now]
        );
        $ids[$n] = (int)$scalar("SELECT characterID FROM wcf1_lootandorder_character WHERE blizzardCharacterID = ?", [$blizzardID]);
        $known[$n] = ArmoryData::knownRecipes($load("armory-professions-{$n}.json"));
        CharacterArmory::storeRecipes($ids[$n], $known[$n], $now);
    }
    $guildIDs = array_keys($known['m01'] + $known['m03']);
    sort($guildIDs);
    $row = static fn (int $recipeID): array|false => (function () use ($db, $recipeID) {
        $statement = $db->prepare("SELECT * FROM wcf1_lootandorder_recipe WHERE recipeID = ?");
        $statement->execute([$recipeID]);

        return $statement->fetchArray();
    })();

    // 1) Katalog nach dem Erfassen: alle Rezepte pending mit englischem Namen; Gildenbezug
    $check(count($guildIDs) === 196, 'fixture: m01+m03 know 196 recipes');
    $check((int)$scalar("SELECT COUNT(*) FROM wcf1_lootandorder_recipe") === 197, 'catalog: 197 entries (incl. m07)');
    $check((int)$scalar("SELECT COUNT(*) FROM wcf1_lootandorder_recipe WHERE status = 'pending' AND locale = ''") === 197, 'catalog: all pending');
    $r = $row(1846);
    $check($r && $r['name'] === 'Smelt Gold' && (int)$r['professionID'] === 186 && (int)$r['isCraftable'] === 0, 'catalog: 1846 English name, Mining');
    $check(RecipeRefresh::getCandidates($locale, $now, 500) === $guildIDs, 'candidates: exactly the 196 guild recipes, by ID (7425 of m07 not)');
    $check(RecipeRefresh::getCandidates($locale, $now, 25) === array_slice($guildIDs, 0, 25), 'candidates: limit 25');
    $check(RecipeRefresh::getProgress($locale, $now) === ['total' => 196, 'loaded' => 0, 'pending' => 196, 'iconsMissing' => 0, 'tooltipsMissing' => 0], 'progress before: 0 of 196');
    $check(RecipeRefresh::getTooltipCandidates($locale, $now, 25) === [], 'tooltip candidates before: none (items unknown)');
    $check(RecipeRefresh::getIconCandidates($now, 25) === [], 'icon candidates before: none (items unknown)');
    CharacterArmory::storeRecipes($ids['m01'], $known['m01'], $now);
    $check((int)$scalar("SELECT COUNT(*) FROM wcf1_lootandorder_character_recipe WHERE characterID = ?", [$ids['m01']]) === 87,
        'storeRecipes again: 87 rows, no duplicates');

    // 2) erster Lauf: 25 Rezepte in der Forensprache, danach Symbole der dabei gefundenen Gegenstände
    $requests = $locales = [];
    $status = RecipeRefresh::run($client, $now, $noClock);
    $first = array_slice($guildIDs, 0, 25);
    $itemsFirst = count(array_filter($first, static fn (int $id) => isset($recipes[$id]['crafted_item'])));
    $check($status['result'] === 'ok' && $status['checked'] === 25 && $status['updated'] === 25 && $status['notFound'] === 0,
        'run 1: 25 checked and stored (' . json_encode($status) . ')');
    $check($count($requests, '/data/wow/recipe/') === 25 && array_unique($locales) === [$locale], 'run 1: 25 recipe requests with forum locale');
    $check($status['icons'] === $itemsFirst && $count($requests, '/data/wow/media/item/') === $itemsFirst,
        "run 1: {$itemsFirst} icons of the crafted items fetched and stored");
    $check($status['tooltips'] === $itemsFirst && $count($requests, '/data/wow/item/') === $itemsFirst
        && array_unique($itemLocales) === [$locale], "run 1: {$itemsFirst} item tooltips fetched with forum locale and stored");
    $check(RecipeRefresh::getStatus() === $status, 'run 1: status stored');
    $check(RecipeRefresh::getCandidates($locale, $now, 500) === array_slice($guildIDs, 25), 'run 1: stored ones leave the candidates');

    // 3) weitere Läufe bis alles geladen ist: 196 Rezepte in 8 Läufen, Symbole folgen
    $runs = 1;
    while (RecipeRefresh::getCandidates($locale, $now, 1) !== [] && $runs < 20) {
        RecipeRefresh::run($client, $now, $noClock);
        $runs++;
    }
    $check($runs === 8, "names: 196 recipes in 8 runs of 25 ({$runs})");
    while (RecipeRefresh::getIconCandidates($now, 1) !== [] && $runs < 30) {
        RecipeRefresh::run($client, $now, $noClock);
        $runs++;
    }
    while (RecipeRefresh::getTooltipCandidates($locale, $now, 1) !== [] && $runs < 40) {
        RecipeRefresh::run($client, $now, $noClock);
        $runs++;
    }
    $check(RecipeRefresh::getProgress($locale, $now) === ['total' => 196, 'loaded' => 196, 'pending' => 0, 'iconsMissing' => 0, 'tooltipsMissing' => 0],
        'progress after: 196 of 196, all icons and tooltips');
    $check((int)$scalar("SELECT COUNT(*) FROM wcf1_lootandorder_recipe WHERE craftedItemTooltip IS NOT NULL") === 171
        && (int)$scalar("SELECT COUNT(*) FROM wcf1_lootandorder_recipe WHERE craftedItemTooltip IS NOT NULL AND (craftedItemID = 0 OR lastItemFetch <> ?)", [$now]) === 0,
        '171 tooltips stored, only for recipes with an item');
    $tip = json_decode((string)$row(1650)['craftedItemTooltip'], true);
    $check(($tip['name'] ?? null) === 'Bronzene Axt' && ($tip['quality'] ?? null) === 'UNCOMMON' && ($tip['damage'] ?? null) === '20 - 38 Schaden'
        && ($tip['requirements'] ?? null) === ['Benötigt Stufe 18'], '1650: tooltip of item 2849 (weapon)');
    $tip = json_decode((string)$row(1535)['craftedItemTooltip'], true);
    $check(($tip['quality'] ?? null) === 'COMMON' && count($tip['spells'] ?? []) === 1, '1535: tooltip of item 2679 (use effect)');
    $check((int)$scalar("SELECT COUNT(*) FROM wcf1_lootandorder_armory_image WHERE imageKey LIKE 'item-%'") === 171, '171 item icons stored');
    $check($row(7425)['status'] === 'pending', 'recipe known only outside the guild (m07): not fetched');
    $r = $row(1846);
    $check($r['name'] === 'Gold verhütten' && (int)$r['craftedItemID'] === 3577 && $r['craftedItemName'] === 'Goldbarren'
        && (int)$r['craftedQuantity'] === 1 && (int)$r['isCraftable'] === 1 && $r['locale'] === $locale && $r['status'] === 'ok'
        && json_decode($r['reagents'], true) === [['id' => 2776, 'name' => 'Golderz', 'quantity' => 1]]
        && (int)$r['lastFetch'] === $now, '1846: German name, item 3577, reagents');
    $check((int)$scalar("SELECT COUNT(*) FROM wcf1_lootandorder_recipe WHERE status = 'ok' AND isCraftable = 1") === 191, '191 craftable');
    $check((int)$scalar("SELECT COUNT(*) FROM wcf1_lootandorder_recipe WHERE status = 'ok' AND isCraftable = 1 AND craftedItemID = 0 AND description <> ''") === 20,
        '20 guild enchantments without item, with description (21st is 7425 of m07)');

    // 4) nichts fällig: kein Abruf
    $requests = [];
    $status = RecipeRefresh::run($client, $now + 60, $noClock);
    $check($requests === [] && $status['checked'] === 0 && $status['icons'] === 0 && $status['tooltips'] === 0, 'run: nothing due, no request');

    // 5) Rezeptliste der Seite: herstellbare Rezepte der Gilde, Bekannt bei, Anzahl
    $list = new GuildRecipeList('eu');
    $check($list->countObjects() === 191, 'list: 191 craftable guild recipes (profession spells excluded)');
    $list->getConditionBuilder()->add('lootandorder_recipe.recipeID IN (?)', [[1846, 4344, 7425]]);
    $list->readObjects();
    $objects = $list->getObjects();
    $check(array_keys($objects) === [1846], 'list: 1846 shown, 4344 (Fishing) and 7425 (outside guild) not');
    $known1846 = $objects[1846]->getKnownBy();
    $check((int)$objects[1846]->knownCount === 1 && count($known1846) === 1 && $known1846[0]->characterID === $ids['m01'],
        'list: 1846 known by m01 only');
    // ab 0.12.0: der Gildenrang kommt mit, damit „Bekannt bei“ das Rang-Badge zeigen kann
    $check($known1846[0]->guildRank !== null && (int)$known1846[0]->guildRank === 3, 'list: knownBy carries guildRank (rank badge, 0.12.0)');
    $check($objects[1846]->getIconUrl() !== null && str_contains($objects[1846]->getIconUrl(), 'key=item-3577'),
        'list: 1846 icon from own server');
    // ab 0.18.0: Tooltip und Qualitätsfarbe des Symbols
    $slot1846 = $objects[1846]->getTooltipSlot();
    $check($objects[1846]->getQuality() === 'uncommon' && $slot1846 !== null && $slot1846['quality'] === 'uncommon'
        && $slot1846['item']['tooltip']['name'] === 'Goldbarren' && $slot1846['iconUrl'] === $objects[1846]->getIconUrl(),
        'list: 1846 tooltip slot (Goldbarren, uncommon, own icon)');
    $check($objects[1846]->getProfessionName() === WCF::getLanguage()->get('wcf.lootandorder.profession.186'), 'list: profession name from language');
    $search = new GuildRecipeList('eu');
    $search->getConditionBuilder()->add('(lootandorder_recipe.name LIKE ? OR lootandorder_recipe.craftedItemName LIKE ?)', ['%Goldbarren%', '%Goldbarren%']);
    $search->readObjects();
    $check(array_keys($search->getObjects()) === [1846], 'search condition: "Goldbarren" finds "Gold verhütten"');

    // 5a) ab 0.19.0: Rezepte eines Charakters (CharacterRecipeList, Grid View mit Charakter-ID). Erwartete Werte
    // unabhängig aus den Fixtures (Python, 2026-12-17): m01 kennt 87 Rezepte, davon 84 mit Reagenzien (ohne 1570, 2036
    // und 4344 „Angeln“), nach Beruf 129: 4, 164: 63, 185: 7, 186: 9, 356: 1 („Fischglas“); m03 119 von 121; m07 (ohne
    // Gildenrang) 24 von 25: 23 mit Reagenzien aus Gildenrezepten und 7425, das nur m07 kennt und deshalb nicht
    // abgerufen wird (pending, wird gezeigt); nach Beruf 164: 14, 333: 10
    $mine = new CharacterRecipeList($ids['m01']);
    $check($mine->countObjects() === 84, 'character list: m01 shows 84 of 87 recipes');
    $mine->readObjects();
    $mineIDs = array_keys($mine->getObjects());
    $check(in_array(1846, $mineIDs, true) && !in_array(4344, $mineIDs, true) && !in_array(7425, $mineIDs, true),
        'character list: m01 with 1846, without 4344 (Fishing spell) and 7425 (other character)');
    $check($mine->getObjects()[1846]->getIconUrl() !== null, 'character list: icon of 1846 from own server');
    $byProfession = CharacterRecipeList::countByProfession($ids['m01']);
    ksort($byProfession);
    $check($byProfession === [129 => 4, 164 => 63, 185 => 7, 186 => 9, 356 => 1], 'countByProfession: m01 by profession');
    $check((new CharacterRecipeList($ids['m03']))->countObjects() === 119, 'character list: m03 shows 119 of 121');
    $outside = new CharacterRecipeList($ids['m07']);
    $check($outside->countObjects() === 24, 'character list: m07 outside the guild shows 24 of 25 (no guild restriction)');
    $outside->getConditionBuilder()->add('lootandorder_recipe.recipeID = ?', [7425]);
    $outside->readObjects();
    $check(isset($outside->getObjects()[7425]) && $outside->getObjects()[7425]->isPending(),
        'character list: 7425 (known only outside the guild) shown as pending');
    $byProfession = CharacterRecipeList::countByProfession($ids['m07']);
    ksort($byProfession);
    $check($byProfession === [164 => 14, 333 => 10], 'countByProfession: m07 by profession');
    $check(CharacterRecipeList::countByProfession(999999999) === [], 'countByProfession: unknown character, no rows');

    $guildView = new LootAndOrderRecipeGridView();
    $check($guildView->getParameters() === [] && $guildView->getColumn('knownBy') !== null
        && $guildView->getColumn('knownCount') !== null && $guildView->countRows() === 191,
        'grid view without character: unchanged (no parameters, knownBy/knownCount, 191 rows)');
    // so ruft der Core den Konstruktor beim Nachladen auf (GetRows: new $gridView(...$gridViewParameters), Zeichenkette)
    $characterView = new LootAndOrderRecipeGridView(...['characterID' => (string)$ids['m01']]);
    $check($characterView->getParameters() === ['characterID' => (string)$ids['m01']],
        'grid view with character: characterID passed on to the reload endpoints');
    $check($characterView->getColumn('knownBy') === null && $characterView->getColumn('knownCount') === null
        && $characterView->getColumn('name') !== null && $characterView->getColumn('professionID') !== null,
        'grid view with character: without knownBy/knownCount');
    $check($characterView->countRows() === 84 && $characterView->getCharacter()?->characterID === $ids['m01'],
        'grid view with character: 84 rows of m01');
    $filtered = new LootAndOrderRecipeGridView($ids['m01']);
    $filtered->setActiveFilters(['professionID' => '186']);
    $check($filtered->countRows() === 9, 'grid view with character: filter Mining (186) gives 9 rows');
    // Beruf, den nur ein anderer Charakter hat (197): keine Auswahl, der Core verwirft den Filter (im Debug-Modus Ausnahme)
    $other = new LootAndOrderRecipeGridView($ids['m01']);
    $other->setActiveFilters(['professionID' => '197']);
    try {
        $check(!ENABLE_DEBUG_MODE && $other->countRows() === 84 && $other->getActiveFilters() === [],
            'grid view with character: profession of another character (197) is no option, filter dropped');
    } catch (\wcf\system\view\filter\exception\InvalidFilterValue) {
        $check(ENABLE_DEBUG_MODE, 'grid view with character: profession 197 rejected (debug mode)');
    }
    $check((new LootAndOrderRecipeGridView(999999999))->getCharacter() === null
        && !(new LootAndOrderRecipeGridView(999999999))->isAccessible(), 'grid view: unknown character not accessible');
    // Gast ohne Besitz: m07 steht außerhalb der Gilde, also nur für Besitzer und „alle sehen“
    $check(!(new LootAndOrderRecipeGridView($ids['m07']))->isAccessible(), 'grid view: m07 (outside guild) not accessible for this session');

    // 6) Fehler der API (Ausfall): Daten unverändert, Versuch gezählt (ab 0.22.0), keine Symbole
    $exec("UPDATE wcf1_lootandorder_recipe SET status = 'pending' WHERE recipeID IN (1846, 1847)");
    // Symbol von 3577 abgelaufen (älter als 29 Tage, letzter Versuch ebenso lange her)
    $exec("UPDATE wcf1_lootandorder_armory_image SET time = ? WHERE imageKey = 'item-3577'", [$now - ProfileRefresh::EXPIRE_AGE]);
    $exec("UPDATE wcf1_lootandorder_recipe SET lastIconAttempt = 0 WHERE recipeID = 1846");
    $mode['recipeStatus'] = 503;
    $requests = [];
    $status = RecipeRefresh::run($client, $now + 120, $noClock);
    $check($status['result'] === 'error' && str_contains($status['message'], 'HTTP 503') && $status['checked'] === 2 && $status['updated'] === 0
        && $count($requests, '/data/wow/media/') === 0 && $count($requests, '/data/wow/item/') === 0,
        'API error: aborted, message HTTP 503, no icon or item requests (' . json_encode($status) . ')');
    $check($row(1846)['status'] === 'pending' && $row(1846)['name'] === 'Gold verhütten' && (int)$row(1846)['lastAttempt'] === $now + 120
        && (int)$row(1846)['failures'] === 1, 'API error: data unchanged, attempt counted');
    $check(RecipeRefresh::getCandidates($locale, $now + 120 + RecipeRefresh::ERROR_RETRY_AFTER, 500) === []
        && RecipeRefresh::getCandidates($locale, $now + 121 + RecipeRefresh::ERROR_RETRY_AFTER, 500) === [1846, 1847], 'API error: due again after 10 minutes');
    $exec("UPDATE wcf1_lootandorder_recipe SET failures = 0 WHERE recipeID IN (1846, 1847)");
    $mode['recipeStatus'] = null;

    // 7) nicht gefunden: notFound, Name bleibt; nach 7 Tagen erneut
    $mode['notFound'] = [1847];
    $status = RecipeRefresh::run($client, $now + 180, $noClock);
    $check($status['checked'] === 2 && $status['updated'] === 1 && $status['notFound'] === 1, 'notFound: 1 of 2 (' . json_encode($status) . ')');
    $check($row(1847)['status'] === 'notFound' && $row(1847)['name'] !== '' && (int)$row(1847)['lastAttempt'] === $now + 180, 'notFound: status set, name kept');
    $check(RecipeRefresh::getCandidates($locale, $now + 180 + RecipeRefresh::NOT_FOUND_RETRY - 60, 500) === [], 'notFound: waits 7 days');
    $check(RecipeRefresh::getCandidates($locale, $now + 180 + RecipeRefresh::NOT_FOUND_RETRY + 1, 500) === [1847], 'notFound: due after 7 days');
    $check(RecipeRefresh::getProgress($locale, $now)['loaded'] === 195, 'progress: notFound not counted as loaded');
    $mode['notFound'] = [];
    // das abgelaufene Symbol von 3577 wurde im selben Lauf erneuert
    $check((int)$scalar("SELECT time FROM wcf1_lootandorder_armory_image WHERE imageKey = 'item-3577'") === $now + 180,
        'icons: icon older than 29 days renewed');

    // 8) andere Forensprache: Einträge erneut fällig
    $exec("UPDATE wcf1_lootandorder_recipe SET locale = 'xx_XX' WHERE recipeID = 1984");
    $check(RecipeRefresh::getCandidates($locale, $now + 240, 500) === [1984], 'other locale: due again');
    RecipeRefresh::run($client, $now + 240, $noClock);
    $check($row(1984)['locale'] === $locale, 'other locale: reloaded');
    $check($row(1984)['craftedItemTooltip'] !== null && (int)$row(1984)['lastItemFetch'] === $now + 240,
        'other locale: tooltip discarded with the recipe and fetched again in the same run');

    $item1984 = (int)$row(1984)['craftedItemID'];
    // 8a) ab 0.18.0: Tooltip älter als TOOLTIP_MAX_AGE wieder fällig; Gegenstand unbekannt (404): Versuch vermerkt,
    // nichts gespeichert, höchstens ein Versuch je ICON_RETRY; Fehler der API ändert die Namen nicht
    $item1846 = 3577;
    $check(RecipeRefresh::getTooltipCandidates($locale, $now + RecipeRefresh::TOOLTIP_MAX_AGE - 60, 500) === [],
        'tooltip: not due before TOOLTIP_MAX_AGE');
    $due = RecipeRefresh::getTooltipCandidates($locale, $now + RecipeRefresh::TOOLTIP_MAX_AGE + 1, 500);
    // 3577 (1846, Schritt 7) und der Gegenstand von 1984 (Schritt 8) wurden später neu geholt; 1847 steht seit Schritt 7
    // auf notFound und ist wie bei den Symbolen kein Kandidat (nur Rezepte mit Status ok)
    $item1847 = (int)$row(1847)['craftedItemID'];
    $check(count($due) === 168 && !in_array($item1846, $due, true) && !in_array($item1984, $due, true)
        && !in_array($item1847, $due, true), 'tooltip: due again after TOOLTIP_MAX_AGE (168 items fetched at $now)');
    $check(count(RecipeRefresh::getTooltipCandidates($locale, $now + 240 + RecipeRefresh::TOOLTIP_MAX_AGE + 1, 500)) === 170,
        'tooltip: all 170 with status ok due after the last fetch + TOOLTIP_MAX_AGE');
    $exec("UPDATE wcf1_lootandorder_recipe SET craftedItemTooltip = NULL, lastItemFetch = 0, lastItemAttempt = 0 WHERE craftedItemID = ?", [$item1846]);
    $check(RecipeRefresh::getTooltipCandidates($locale, $now + 250, 25) === [$item1846], 'tooltip: missing one is a candidate');
    $mode['itemNotFound'] = [$item1846];
    $status = RecipeRefresh::run($client, $now + 250, $noClock);
    $check($status['tooltips'] === 0 && $row(1846)['craftedItemTooltip'] === null && (int)$row(1846)['lastItemAttempt'] === $now + 250,
        'tooltip 404: attempt recorded, nothing stored');
    $check(RecipeRefresh::getTooltipCandidates($locale, $now + 260, 25) === [], 'tooltip 404: not retried within ICON_RETRY');
    $check(RecipeRefresh::getProgress($locale, $now)['tooltipsMissing'] === 1, 'progress: 1 item without tooltip');
    $mode['itemNotFound'] = [];
    $mode['itemStatus'] = 503;
    $exec("UPDATE wcf1_lootandorder_recipe SET lastItemAttempt = 0 WHERE craftedItemID = ?", [$item1846]);
    $exec("UPDATE wcf1_lootandorder_recipe SET status = 'pending' WHERE recipeID = 1984");
    $status = RecipeRefresh::run($client, $now + 270, $noClock);
    $check($status['result'] === 'ok' && $status['updated'] === 1 && $status['tooltips'] === 0 && str_contains($status['message'], 'HTTP 503')
        && $row(1984)['status'] === 'ok' && $row(1846)['craftedItemTooltip'] === null, 'tooltip error: names stored, message set (' . json_encode($status) . ')');
    $mode['itemStatus'] = null;
    $exec("UPDATE wcf1_lootandorder_recipe SET lastItemAttempt = 0 WHERE craftedItemID = ?", [$item1846]);
    $status = RecipeRefresh::run($client, $now + 280, $noClock);
    $check($status['tooltips'] >= 1 && json_decode((string)$row(1846)['craftedItemTooltip'], true)['name'] === 'Goldbarren', 'tooltip: stored on the next attempt');
    $check(RecipeData::parseItem(null, 1) === null, 'RecipeData::parseItem reachable');

    // 9) Gegenstand ohne Symbol bei Blizzard: höchstens ein Versuch je ICON_RETRY
    $item1984 = (int)$row(1984)['craftedItemID'];
    $exec("DELETE FROM wcf1_lootandorder_armory_image WHERE imageKey = ?", ["item-{$item1984}"]);
    $exec("UPDATE wcf1_lootandorder_recipe SET lastIconAttempt = 0 WHERE craftedItemID = ?", [$item1984]);
    $mode['noIcon'] = [$item1984];
    $check(RecipeRefresh::getIconCandidates($now + 300, 25) === [$item1984], 'no icon: missing icon is a candidate');
    $status = RecipeRefresh::run($client, $now + 300, $noClock);
    $check($status['icons'] === 0 && (int)$row(1984)['lastIconAttempt'] === $now + 300, 'no icon: attempt recorded, nothing stored');
    $check(RecipeRefresh::getIconCandidates($now + 360, 25) === [], 'no icon: not retried within ICON_RETRY');
    $check(RecipeRefresh::getIconCandidates($now + 301 + RecipeRefresh::ICON_RETRY, 25) === [$item1984], 'no icon: retried after ICON_RETRY');
    $mode['noIcon'] = [];

    // 10) Fehler bei den Symbolen ändert die Namen nicht
    $exec("UPDATE wcf1_lootandorder_recipe SET status = 'pending' WHERE recipeID = 1846");
    $mode['mediaStatus'] = 503;
    $t = $now + 301 + RecipeRefresh::ICON_RETRY;
    $status = RecipeRefresh::run($client, $t, $noClock);
    $check($status['result'] === 'ok' && $status['updated'] === 1 && $status['icons'] === 0 && str_contains($status['message'], 'HTTP 503')
        && $row(1846)['status'] === 'ok', 'icon error: names stored, message set (' . json_encode($status) . ')');
    $mode['mediaStatus'] = null;

    // 11) Zeitbudget erschöpft nach den Namen: keine Symbole in diesem Lauf
    $exec("UPDATE wcf1_lootandorder_recipe SET status = 'pending' WHERE recipeID = 1846");
    $calls = 0;
    $requests = [];
    $status = RecipeRefresh::run($client, $t + 60 + RecipeRefresh::ICON_RETRY, static function () use (&$calls): float {
        return $calls++ < 1 ? 0.0 : (float)RecipeRefresh::TIME_BUDGET;
    });
    $check($status['updated'] === 1 && $count($requests, '/data/wow/media/') === 0 && $count($requests, '/data/wow/item/') === 0,
        'time budget: names only, no icon or item requests');

    // 12) leere Antwort (404) leert; Löschregel: Rezeptzeilen nach 30 Tagen ohne Abruf, Katalog bleibt; mit dem Charakter
    CharacterArmory::storeRecipes($ids['m07'], [], $now);
    $check((int)$scalar("SELECT COUNT(*) FROM wcf1_lootandorder_character_recipe WHERE characterID = ?", [$ids['m07']]) === 0,
        'storeRecipes with no recipes (404): rows removed');
    CharacterArmory::storeRecipes($ids['m03'], $known['m03'], $now + 1000);
    CharacterArmory::deleteExpired($now + 1);
    $check((int)$scalar("SELECT COUNT(*) FROM wcf1_lootandorder_character_recipe WHERE characterID = ?", [$ids['m01']]) === 0
        && (int)$scalar("SELECT COUNT(*) FROM wcf1_lootandorder_character_recipe WHERE characterID = ?", [$ids['m03']]) === 121,
        'deleteExpired: old recipe rows removed, newer kept');
    $check((int)$scalar("SELECT COUNT(*) FROM wcf1_lootandorder_recipe") === 197, 'deleteExpired: catalog kept');
    $exec("DELETE FROM wcf1_lootandorder_character WHERE characterID = ?", [$ids['m03']]);
    $check((int)$scalar("SELECT COUNT(*) FROM wcf1_lootandorder_character_recipe WHERE characterID = ?", [$ids['m03']]) === 0,
        'character deleted: recipe rows removed (foreign key)');

    // 13) ab 0.22.0 (R6): ein Rezept, ein Symbol und ein Tooltip mit dauerhaftem Fehler halten die übrigen nicht auf
    CharacterArmory::storeRecipes($ids['m01'], $known['m01'], $now);
    $some = array_slice(array_keys($known['m01']), 0, 30);
    $some = array_values(array_filter($some, static fn (int $id): bool => isset($recipes[$id]['crafted_item'])));
    $exec("UPDATE wcf1_lootandorder_recipe SET status = 'ok', failures = 0, locale = ?", [$locale]);
    $exec("UPDATE wcf1_lootandorder_recipe SET status = 'pending', lastAttempt = 0, lastIconAttempt = 0, craftedItemTooltip = NULL WHERE recipeID IN (?, ?, ?)", array_slice($some, 0, 3));
    $exec("DELETE FROM wcf1_lootandorder_armory_image WHERE imageKey LIKE 'item-%'");
    [$bad, $good1, $good2] = $some;
    $itemOf = static fn (int $id): int => (int)$recipes[$id]['crafted_item']['id'];
    $exec("UPDATE wcf1_lootandorder_recipe SET lastIconAttempt = ?, lastItemAttempt = ? WHERE recipeID NOT IN (?, ?, ?)", [$t + 900000, $t + 900000, $bad, $good1, $good2]);
    $t3 = $t + 900000;
    $mode['failing'] = [$bad, $itemOf($good1)];
    $status = RecipeRefresh::run($client, $t3, $noClock);
    $check($status['result'] === 'error' && $status['checked'] === 3 && $status['updated'] === 2 && $row($good1)['status'] === 'ok' && $row($good2)['status'] === 'ok'
        && $row($bad)['status'] === 'pending' && (int)$row($bad)['failures'] === 1, 'one failing recipe: the others stored (' . json_encode($status) . ')');
    $check(isset(ArmoryImages::getTimes(['item-' . $itemOf($good2)])['item-' . $itemOf($good2)]) && $row($good2)['craftedItemTooltip'] !== null
        && $row($good1)['craftedItemTooltip'] === null, 'one failing item: icon and tooltip of the other stored');
    $exec("UPDATE wcf1_lootandorder_recipe SET status = 'pending' WHERE recipeID = ?", [$good2]);
    $check(RecipeRefresh::getCandidates($locale, $t3 + 700, 1) === [$good2], 'one failing recipe: queued behind the others');

    // 14) ab 0.22.0 (K2): Drosselung zählt nicht als Versuch und beendet den Lauf auch zwischen den Schritten
    $mode['failing'] = [];
    $exec("UPDATE wcf1_lootandorder_recipe SET failures = 0, lastAttempt = 5 WHERE recipeID = ?", [$bad]);
    $throttled = new ReflectionProperty(ApiThrottle::class, 'end');
    foreach (['/data/wow/recipe/', '/data/wow/media/item/', '/data/wow/item/'] as $step) {
        $throttled->setValue(null, 0);
        $exec("UPDATE wcf1_lootandorder_recipe SET status = 'pending', lastAttempt = 5 WHERE recipeID = ?", [$bad]);
        $exec("UPDATE wcf1_lootandorder_recipe SET lastIconAttempt = 0, lastItemAttempt = 0, craftedItemTooltip = NULL WHERE recipeID IN (?, ?)", [$bad, $good1]);
        $exec("DELETE FROM wcf1_lootandorder_armory_image WHERE imageKey LIKE 'item-%'");
        $mode['throttle'] = $step;
        $requests = [];
        $status = RecipeRefresh::run($client, $t3 + 1000, $noClock);
        $last = array_key_last($requests);
        $check($status['result'] === 'throttled' && str_starts_with($requests[$last], $step), "429 at {$step}: run ends there (" . json_encode($status) . ')');
        $r = $row($bad);
        $check((int)$r['failures'] === 0 && match ($step) {
            '/data/wow/recipe/' => (int)$r['lastAttempt'] === 5,
            '/data/wow/media/item/' => $r['status'] === 'ok' && (int)$r['lastIconAttempt'] === 0,
            default => $r['status'] === 'ok' && (int)$r['lastItemAttempt'] === 0,
        }, "429 at {$step}: no attempt recorded");
        $mode['throttle'] = '';
        $requests = [];
        $status = RecipeRefresh::run($client, $t3 + 1100, $noClock);
        $check($status['result'] === ($step === '/data/wow/recipe/' || RecipeRefresh::getIconCandidates($t3 + 1100, 1) !== [] || RecipeRefresh::getTooltipCandidates($locale, $t3 + 1100, 1) !== [] ? 'throttled' : 'ok') && $requests === [],
            "429 at {$step}: nothing sent before Retry-After");
    }
    $throttled->setValue(null, 0);
} finally {
    $db->rollBackTransaction();
    foreach ($savedRegistry as $field => $value) {
        if ($value === null) {
            $registry->delete('de.pf90.lootandorder.roster', $field);
        } else {
            $registry->set('de.pf90.lootandorder.roster', $field, $value);
        }
    }
    $statusCache->setValue(null, null);
}

$completed = true;
echo "recipe-refresh-test: {$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
