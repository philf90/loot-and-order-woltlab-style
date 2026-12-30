<?php
// Testdaten für die Oberflächenprüfung von „Rezepte von <Charakter>“ (Roster 0.19.0) auf einer LOKALEN Testinstanz mit
// installiertem Roster-Paket und gesetzten API-Optionen (Attrappe, Region eu):
//   sudo -u www-data php scripts/testenv/seed-character-recipes.php /var/www/wsc
// Legt m01 (Rang 3), m03 (Rang 5) und m07 (ohne Gildenrang) an wie tests/roster/recipe-refresh-test.php, holt ihre
// Armory und danach alle Rezepte, Symbole und Tooltips aus den bereinigten Fixtures (tests/fixtures/blizzard-forever)
// über einen Guzzle-Handler, der nach URL antwortet (Handler aus armory-refresh-test.php und recipe-refresh-test.php):
// es geht keine Anfrage an Blizzard. Ab Roster 0.27.0 auch die Talentbäume der drei Charaktere aus den Fixtures (die
// übrigen Spezialisierungen antworten 404). Schreibt dauerhaft (keine Transaktion) und LEERT vorher die Charakter-, Rezept-
// und Bildtabellen des Roster-Pakets. Nie gegen eine Instanz mit echten Daten.
declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use wcf\data\lootandorder\character\Character;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\CharacterArmory;
use wcf\system\lootandorder\RecipeRefresh;
use wcf\system\lootandorder\TalentTreeRefresh;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
if ($wscDir === '' || !is_file($wscDir . '/global.php')) {
    fwrite(STDERR, "usage: php scripts/testenv/seed-character-recipes.php <wsc-dir>\n");
    exit(2);
}
$fixtures = __DIR__ . '/../../tests/fixtures/blizzard-forever/';
chdir($wscDir);
require $wscDir . '/global.php';

if (!BlizzardApiClient::isConfigured() || BlizzardApiClient::getRegion() !== 'eu') {
    fwrite(STDERR, "seed-character-recipes: needs API options set and region eu on the test instance\n");
    exit(2);
}

$load = static fn (string $f): array => json_decode(file_get_contents($fixtures . $f), true, 512, JSON_THROW_ON_ERROR);
$recipes = [];
foreach ($load('recipes-de.json')['recipes'] as $response) {
    $recipes[$response['id']] = $response;
}
$image = static function (string $type): string {
    $image = imagecreatetruecolor($type === 'png' ? 160 : 56, $type === 'png' ? 120 : 56);
    if ($type === 'png') {
        // Figur vor durchsichtigem Grund, wird auf 60 × 100 zugeschnitten (Gildenfoto)
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
        imagefilledrectangle($image, 50, 10, 109, 109, imagecolorallocate($image, 150, 60, 40));
    }
    ob_start();
    $type === 'png' ? imagepng($image) : imagejpeg($image);

    return (string)ob_get_clean();
};
$png = $image('png');
$jpeg = $image('jpeg');
$resources = [
    'equipment' => 'equipment', 'character-media' => 'character-media', 'statistics' => 'statistics',
    'pvp-summary' => 'pvp-summary', 'specializations' => 'specializations', 'professions' => 'professions',
    'collections/mounts' => 'collections_mounts',
    // ab 0.38.0
    'reputations' => 'reputations',
];
$json = static fn (int $status, mixed $body): Response
    => new Response($status, ['Content-Type' => 'application/json'], is_string($body) ? $body : json_encode($body));
$handler = static function (RequestInterface $request) use ($fixtures, $recipes, $resources, $load, $json, $png, $jpeg) {
    $uri = $request->getUri();
    $path = $uri->getPath();
    if (str_ends_with($uri->getHost(), 'battle.net') && str_contains($path, 'token')) {
        return Create::promiseFor($json(200, ['access_token' => 'test-token', 'token_type' => 'bearer', 'expires_in' => 86399]));
    }
    if ($uri->getHost() === 'render.worldofwarcraft.com') {
        return Create::promiseFor(str_ends_with($path, '.png')
            ? new Response(200, ['Content-Type' => 'image/png'], $png)
            : new Response(200, ['Content-Type' => 'image/jpeg'], $jpeg));
    }
    if (preg_match('~^/profile/wow/character/(m\d\d)-surname(?:/(.+))?$~', $path, $m)) {
        $file = isset($m[2]) ? ($resources[$m[2]] ?? null) : 'profile';
        if ($file === 'profile') {
            // Login ist in den Fixtures entfernt; ohne ihn fragt CharacterActivity nichts ab (Ruf ab 0.38.0)
            return Create::promiseFor($json(200, ['last_login_timestamp' => (TIME_NOW - 7200) * 1000] + $load("armory-profile-{$m[1]}.json")));
        }
        if ($file !== null && is_file($fixtures . "armory-{$file}-{$m[1]}.json")) {
            return Create::promiseFor($json(200, file_get_contents($fixtures . "armory-{$file}-{$m[1]}.json")));
        }
    }
    if (preg_match('~^/data/wow/recipe/(\d+)$~', $path, $m) && isset($recipes[(int)$m[1]])) {
        return Create::promiseFor($json(200, $recipes[(int)$m[1]]));
    }
    if (preg_match('~^/data/wow/item/(\d+)$~', $path, $m)) {
        $itemID = (int)$m[1];
        if (in_array($itemID, [2679, 2849, 3577], true)) {
            return Create::promiseFor($json(200, $load("item-{$itemID}.json")));
        }

        return Create::promiseFor($json(200, ['id' => $itemID, 'name' => "Item {$itemID}", 'preview_item' => [
            'item' => ['id' => $itemID], 'name' => "Item {$itemID}", 'quality' => ['type' => 'COMMON', 'name' => 'Verbreitet'],
        ]]));
    }
    if ($path === '/data/wow/talent-tree/') {
        return Create::promiseFor($json(200, $load('talent-tree-index.json')));
    }
    if (preg_match('~/playable-specialization/(\d+)$~', $path, $m) && is_file($fixtures . "talent-tree-{$m[1]}.json")) {
        return Create::promiseFor($json(200, $load("talent-tree-{$m[1]}.json")));
    }
    if (preg_match('~^/data/wow/media/(?:item|spell)/(\d+)$~', $path, $m)) {
        return Create::promiseFor($json(200, ['assets' => [[
            'key' => 'icon', 'value' => "https://render.worldofwarcraft.com/forever-eu/icons/56/{$m[1]}.jpg",
            'file_data_id' => (int)$m[1],
        ]], 'id' => (int)$m[1]]));
    }

    return Create::promiseFor($json(404, ['code' => 404, 'type' => 'BLZWEBAPI00000404', 'detail' => 'Not Found']));
};
$client = new BlizzardApiClient();
(new ReflectionProperty(BlizzardApiClient::class, 'httpClient'))->setValue($client, new Client(['handler' => HandlerStack::create($handler)]));

$db = WCF::getDB();
$exec = static fn (string $sql, array $params = []) => $db->prepare($sql)->execute($params);
$exec("DELETE FROM wcf1_lootandorder_character");
$exec("DELETE FROM wcf1_lootandorder_recipe");
$exec("DELETE FROM wcf1_lootandorder_armory_image");

$now = TIME_NOW;
$armory = new CharacterArmory($client);
foreach (['m01' => [900001, 3], 'm03' => [900003, 5], 'm07' => [900007, null]] as $n => [$blizzardID, $rank]) {
    $exec(
        "INSERT INTO wcf1_lootandorder_character (region, blizzardCharacterID, slug, name, level, classID, raceID, faction, guildRank, lastUpdate, time)
         VALUES ('eu', ?, ?, ?, 1, 1, 2, 'HORDE', ?, ?, ?)",
        [$blizzardID, "{$n}-surname", strtoupper($n), $rank, $now, $now]
    );
    $statement = $db->prepare("SELECT characterID FROM wcf1_lootandorder_character WHERE blizzardCharacterID = ?");
    $statement->execute([$blizzardID]);
    $characterID = (int)$statement->fetchSingleColumn();
    $status = $armory->refresh(new Character($characterID), $now);
    echo "{$n}: characterID {$characterID}, armory {$status}\n";
}

for ($run = 1; $run <= 20; $run++) {
    $status = RecipeRefresh::run($client, $now + $run, static fn (): float => 0.0);
    if ($status['checked'] === 0 && $status['icons'] === 0 && $status['tooltips'] === 0) {
        break;
    }
}
$exec("DELETE FROM wcf1_lootandorder_talent_tree");
for ($trees = 1; $trees <= 20; $trees++) {
    $status = TalentTreeRefresh::run($client, $now, static fn (): float => 0.0);
    if ($status['checked'] === 0 && $status['icons'] === 0) {
        break;
    }
}
$progress = TalentTreeRefresh::getProgress(CharacterArmory::getLocale(), $now);
echo "talent trees: {$progress['loaded']} of {$progress['total']} loaded, {$progress['iconsMissing']} icons missing after {$trees} runs\n";
$progress = RecipeRefresh::getProgress(CharacterArmory::getLocale(), $now + $run);
echo "recipes: {$progress['loaded']} of {$progress['total']} loaded after {$run} runs\n";
