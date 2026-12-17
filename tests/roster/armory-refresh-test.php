<?php
// Integrationstest für den Armory-Hintergrundabruf (ArmoryRefresh, Roster 0.8.1) und den Rückfall der Seite
// (CharacterArmory::get()) gegen eine lokale Testinstanz mit installiertem Roster-Paket und gesetzten API-Optionen.
// Aufruf (als Webserver-Benutzer, z. B. www-data):
//   php tests/roster/armory-refresh-test.php /var/www/wsc
// HTTP über einen Guzzle-Handler, der nach URL antwortet (bereinigte Armory-Fixtures, mit GD erzeugte Bilder): es geht
// keine Anfrage an Blizzard. Alles läuft in einer Transaktion, die am Ende zurückgerollt wird; die Registry-Einträge
// `appToken` und `armoryRefresh` werden auf den vorherigen Stand zurückgesetzt (die Registry schreibt erst beim
// Beenden). Nur für lokale Testinstanzen, nie gegen eine Instanz mit echten Daten.
declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use wcf\data\lootandorder\character\Character;
use wcf\system\lootandorder\ArmoryData;
use wcf\system\lootandorder\ArmoryRefresh;
use wcf\system\lootandorder\ArmoryView;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\CharacterArmory;
use wcf\system\registry\RegistryHandler;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
if ($wscDir === '' || !is_file($wscDir . '/global.php')) {
    fwrite(STDERR, "usage: php tests/roster/armory-refresh-test.php <wsc-dir>\n");
    exit(2);
}
$fixtures = __DIR__ . '/../fixtures/blizzard-forever/';
chdir($wscDir);
$completed = false;
register_shutdown_function(static function () use (&$completed): void {
    if (!$completed) {
        fwrite(STDERR, "armory-refresh-test: aborted before the summary\n");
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
    fwrite(STDERR, "armory-refresh-test: needs API options set and region eu on the test instance\n");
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

// Bilder mit GD: Ganzkörperbild PNG mit transparentem Grund, Avatar und Symbole JPEG
$png = (static function (): string {
    $image = imagecreatetruecolor(160, 120);
    imagealphablending($image, false);
    imagesavealpha($image, true);
    imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
    imagefilledrectangle($image, 60, 30, 99, 99, imagecolorallocatealpha($image, 200, 0, 0, 0));
    ob_start();
    imagepng($image);

    return (string)ob_get_clean();
})();
$jpeg = (static function (): string {
    ob_start();
    imagejpeg(imagecreatetruecolor(56, 56));

    return (string)ob_get_clean();
})();

// Antworten nach URL; $mode['profileStatus'] erzwingt einen HTTP-Status für alle Profilabrufe,
// $mode['professionsStatus'] für alle Berufsabrufe (Roster 0.10.0)
$requests = [];
$mode = ['profileStatus' => null, 'professionsStatus' => null];
$resources = [
    'equipment' => 'equipment', 'character-media' => 'character-media', 'statistics' => 'statistics',
    'pvp-summary' => 'pvp-summary', 'specializations' => 'specializations', 'professions' => 'professions',
    'collections/mounts' => 'collections_mounts',
];
$json = static fn (int $status, mixed $body): Response
    => new Response($status, ['Content-Type' => 'application/json'], is_string($body) ? $body : json_encode($body));
$handler = static function (RequestInterface $request) use (&$requests, &$mode, $fixtures, $resources, $json, $png, $jpeg) {
    $uri = $request->getUri();
    $requests[] = $uri->getHost() . $uri->getPath();
    $path = $uri->getPath();
    if ($uri->getHost() === 'oauth.battle.net' || str_ends_with($uri->getHost(), '.battle.net') && str_contains($path, 'token')) {
        return Create::promiseFor($json(200, ['access_token' => 'test-token', 'token_type' => 'bearer', 'expires_in' => 86399]));
    }
    if ($uri->getHost() === 'render.worldofwarcraft.com') {
        return Create::promiseFor(str_ends_with($path, '.png')
            ? new Response(200, ['Content-Type' => 'image/png'], $png)
            : new Response(200, ['Content-Type' => 'image/jpeg'], $jpeg));
    }
    if (preg_match('~^/data/wow/media/item/(\d+)$~', $path, $m)) {
        return Create::promiseFor($json(200, ['assets' => [[
            'key' => 'icon', 'value' => "https://render.worldofwarcraft.com/forever-eu/icons/56/{$m[1]}.jpg",
            'file_data_id' => (int)$m[1],
        ]]]));
    }
    if (preg_match('~^/profile/wow/character/(m\d\d)-surname(?:/(.+))?$~', $path, $m)) {
        $file = isset($m[2]) ? ($resources[$m[2]] ?? null) : 'profile';
        if ($file === 'profile' && $mode['profileStatus'] !== null) {
            return Create::promiseFor($json($mode['profileStatus'], ['code' => $mode['profileStatus']]));
        }
        if ($file === 'professions' && $mode['professionsStatus'] !== null) {
            return Create::promiseFor($json($mode['professionsStatus'], ['code' => $mode['professionsStatus']]));
        }
        // ab 0.14.0: Profil von m01 mit (erfundenem) last_login_timestamp; die bereinigten Fixtures haben das Feld nicht
        if ($file === 'profile' && $m[1] === 'm01') {
            $profile = json_decode(file_get_contents($fixtures . 'armory-profile-m01.json'), true, 512, JSON_THROW_ON_ERROR);

            return Create::promiseFor($json(200, ['last_login_timestamp' => 1790000000000] + $profile));
        }
        if ($file !== null && is_file($fixtures . "armory-{$file}-{$m[1]}.json")) {
            return Create::promiseFor($json(200, file_get_contents($fixtures . "armory-{$file}-{$m[1]}.json")));
        }
    }

    return Create::promiseFor($json(404, ['code' => 404, 'type' => 'BLZWEBAPI00000404', 'detail' => 'Not Found']));
};
$client = new BlizzardApiClient();
(new ReflectionProperty(BlizzardApiClient::class, 'httpClient'))->setValue($client, new Client(['handler' => HandlerStack::create($handler)]));
$armory = new CharacterArmory($client);

$registry = RegistryHandler::getInstance();
$savedRegistry = [];
foreach (['appToken', 'armoryRefresh'] as $field) {
    $savedRegistry[$field] = $registry->get('de.pf90.lootandorder.roster', $field);
}
$statusCache = new ReflectionProperty(ArmoryRefresh::class, 'status');

$db->beginTransaction();
try {
    $now = TIME_NOW;
    // nur die Testcharaktere in der Tabelle (Fremdschlüssel löschen Armory-Daten und Bilder mit)
    $exec("DELETE FROM wcf1_lootandorder_character");
    $exec("DELETE FROM wcf1_lootandorder_armory_image");
    $exec("DELETE FROM wcf1_lootandorder_recipe");
    $ids = [];
    foreach (['m01' => 900001, 'm03' => 900003, 'm07' => 900007, 'm99' => 900099] as $n => $blizzardID) {
        $exec(
            "INSERT INTO wcf1_lootandorder_character (region, blizzardCharacterID, slug, name, level, classID, raceID, faction, guildRank, lastUpdate, time)
             VALUES ('eu', ?, ?, ?, 1, 1, 2, 'HORDE', 3, ?, ?)",
            [$blizzardID, "{$n}-surname", strtoupper($n), $now, $now]
        );
        $ids[$n] = (int)$scalar("SELECT characterID FROM wcf1_lootandorder_character WHERE blizzardCharacterID = ?", [$blizzardID]);
    }
    $rowOf = static fn (int $id): array|false => (function () use ($db, $id) {
        $statement = $db->prepare("SELECT data, lastFetch, lastAttempt, status FROM wcf1_lootandorder_character_armory WHERE characterID = ?");
        $statement->execute([$id]);

        return $statement->fetchArray();
    })();
    // Berufszeilen des Berufe-Verzeichnisses (0.10.0): [Beruf-ID, Name, Fertigkeit, Höchstwert, Hauptberuf, Zeit]
    $professionRows = static fn (int $id): array => (function () use ($db, $id) {
        $statement = $db->prepare("SELECT professionID, name, skill, maxSkill, isPrimary, time FROM wcf1_lootandorder_character_profession
            WHERE characterID = ? ORDER BY professionID");
        $statement->execute([$id]);
        $rows = [];
        while ($row = $statement->fetchArray()) {
            $rows[] = [(int)$row['professionID'], $row['name'], (int)$row['skill'], (int)$row['maxSkill'], (int)$row['isPrimary'], (int)$row['time']];
        }

        return $rows;
    })();
    // Rezeptzeilen des Rezept-Verzeichnisses (0.11.0): Anzahl und jüngste Zeit; erwartet laut armory-professions-*.json
    // m01 87, m03 121, m07 25 Rezepte (zusammen 197 verschiedene)
    $recipeRows = static fn (int $id): array => (function () use ($db, $id) {
        $statement = $db->prepare("SELECT COUNT(*) AS n, COALESCE(MIN(time), 0) AS minTime, COALESCE(MAX(time), 0) AS maxTime
            FROM wcf1_lootandorder_character_recipe WHERE characterID = ?");
        $statement->execute([$id]);
        $row = $statement->fetchArray();

        return [(int)$row['n'], (int)$row['minTime'], (int)$row['maxTime']];
    })();
    // erwartet laut armory-professions-m01/m03/m07.json (jeweils letzte Stufe), nach Beruf-ID sortiert
    $expectedProfessions = static fn (string $n, int $time): array => array_map(
        static fn (array $r): array => [...$r, $time],
        [
            'm01' => [[129, 'First Aid', 50, 150, 0], [164, 'Blacksmithing', 150, 225, 1], [185, 'Cooking', 30, 75, 0], [186, 'Mining', 192, 225, 1], [356, 'Fishing', 20, 75, 0]],
            'm03' => [[129, 'First Aid', 84, 150, 0], [185, 'Cooking', 225, 225, 0], [197, 'Tailoring', 134, 225, 1], [333, 'Enchanting', 120, 150, 1], [356, 'Fishing', 159, 225, 0]],
            'm07' => [[164, 'Blacksmithing', 150, 150, 1], [333, 'Enchanting', 150, 150, 1]],
        ][$n]
    );

    // 1) ohne Stand: alle fällig, Reihenfolge nach ID; Obergrenze greift
    $check(ArmoryRefresh::getCandidates('eu', $now, 10) === array_values($ids), 'candidates: all 4 without data, by ID');
    $check(ArmoryRefresh::getCandidates('eu', $now, 2) === [$ids['m01'], $ids['m03']], 'candidates: limit 2');
    $check(ArmoryRefresh::getCandidates('us', $now, 10) === [], 'candidates: other region none');
    $check(ArmoryRefresh::getBacklog('eu', $now) === 4, 'backlog: 4');

    // 2) erster Lauf: 3 aktualisiert, m99 nicht gefunden (404)
    $requests = [];
    $status = ArmoryRefresh::run($armory, $now, static fn (): float => 0.0);
    $check($status['result'] === 'ok' && $status['checked'] === 4 && $status['updated'] === 3 && $status['notFound'] === 1,
        'run 1: ok, 4 checked, 3 updated, 1 not found (' . json_encode($status) . ')');
    $check(ArmoryRefresh::getStatus() === $status, 'run 1: status stored');
    foreach (['m01', 'm03', 'm07'] as $n) {
        $row = $rowOf($ids[$n]);
        $data = $row ? json_decode((string)$row['data'], true) : null;
        $check($row && $row['status'] === 'ok' && (int)$row['lastFetch'] === $now && ($data['version'] ?? null) === ArmoryData::VERSION
            && ($data['locale'] ?? null) === CharacterArmory::getLocale(), "run 1: {$n} stored with version and locale");
        $check((int)$scalar("SELECT COUNT(*) FROM wcf1_lootandorder_armory_image WHERE imageKey IN (?, ?)",
            ["character-{$ids[$n]}-avatar", "character-{$ids[$n]}-main"]) === 2, "run 1: {$n} avatar and figure stored locally");
    }
    $row = $rowOf($ids['m99']);
    $check($row && $row['status'] === 'notFound' && (int)$row['lastFetch'] === 0, 'run 1: m99 notFound, no data');
    $check((int)$scalar("SELECT COUNT(*) FROM wcf1_lootandorder_armory_image WHERE imageKey LIKE 'item-%'") > 0, 'run 1: item icons stored');
    $check(ArmoryRefresh::getBacklog('eu', $now) === 1, 'backlog after run 1: 1 (m99 without data)');
    // „Zuletzt online“ (0.14.0): der Armory-Abruf übernimmt last_login_timestamp über ProfileRefresh::applyProfile()
    $lastLogin = static fn (string $n): mixed => $scalar("SELECT lastLogin FROM wcf1_lootandorder_character WHERE characterID = ?", [$ids[$n]]);
    $check((int)$lastLogin('m01') === 1790000000 && $lastLogin('m03') === null && $lastLogin('m99') === null, 'run 1: last login stored for m01 only (m03 without field, m99 not found)');
    foreach (['m01', 'm03', 'm07'] as $n) {
        $check($professionRows($ids[$n]) === $expectedProfessions($n, $now), "run 1: {$n} profession rows stored");
    }
    $check($professionRows($ids['m99']) === [], 'run 1: m99 (not found) no profession rows');
    $check($recipeRows($ids['m01']) === [87, $now, $now] && $recipeRows($ids['m03']) === [121, $now, $now]
        && $recipeRows($ids['m07']) === [25, $now, $now] && $recipeRows($ids['m99']) === [0, 0, 0], 'run 1: recipe rows 87/121/25, m99 none');
    $check((int)$scalar("SELECT COUNT(*) FROM wcf1_lootandorder_recipe WHERE status = 'pending'") === 197
        && $scalar("SELECT name FROM wcf1_lootandorder_recipe WHERE recipeID = 1846") === 'Smelt Gold', 'run 1: 197 catalog entries pending with English name');

    // 3) Seite: gespeicherter Stand ohne Abruf
    $requests = [];
    $result = $armory->get(new Character($ids['m01']), $now + 60);
    $check($requests === [] && $result['refreshed'] === false && $result['data'] !== null, 'page: stored data, no request');
    // ab 0.19.0: geteiltes Template __lootAndOrderArmoryPanels so, wie es das Bewerbungspaket rendert (nur
    // ArmoryView::variables, ohne Verweis-Variablen): Berufe unverändert, keine Verweise auf die Rezepte
    $panels = WCF::getTPL()->render('wcf', '__lootAndOrderArmoryPanels', ['armory' => $result['data']]
        + ArmoryView::variables($result['data'], []));
    $check(substr_count($panels, 'lootAndOrderArmory__professionName') === 5
        && !str_contains($panels, 'lootAndOrderArmory__professionLink') && !str_contains($panels, 'lootAndOrderArmory__professionsLink'),
        'panels template without recipe link variables (applications package): 5 professions, no recipe links');

    // 4) gleich danach: nichts fällig (m99 wartet RETRY_AFTER)
    $requests = [];
    $status = ArmoryRefresh::run($armory, $now + 60, static fn (): float => 0.0);
    $check($status['checked'] === 0 && $requests === [], 'run 2: nothing due, no request');

    // 5) nach REFRESH_AGE: die 3 Stände fällig, m99 noch nicht; Seite holt weiterhin nicht selbst
    $t = $now + ArmoryRefresh::REFRESH_AGE + 1;
    $check(ArmoryRefresh::getCandidates('eu', $t, 10) === [$ids['m01'], $ids['m03'], $ids['m07']], 'candidates after REFRESH_AGE: 3 stored');
    $requests = [];
    $result = $armory->get(new Character($ids['m03']), $t);
    $check($requests === [] && $result['refreshed'] === false, 'page: data older than REFRESH_AGE, below MAX_AGE: no request');

    // 6) Zeitbudget: nach dem ersten Charakter erschöpft
    $calls = 0;
    $status = ArmoryRefresh::run($armory, $t, static function () use (&$calls): float {
        return $calls++ < 2 ? 0.0 : (float)ArmoryRefresh::TIME_BUDGET;
    });
    $check($status['checked'] === 1 && $status['updated'] === 1, 'time budget: stops after 1 character (' . json_encode($status) . ')');
    $check(ArmoryRefresh::getCandidates('eu', $t, 10) === [$ids['m03'], $ids['m07']], 'time budget: refreshed one leaves the list');
    $check($professionRows($ids['m01']) === $expectedProfessions('m01', $t), 'time budget: m01 profession rows replaced (new time, no duplicates)');
    $check($recipeRows($ids['m01']) === [87, $t, $t], 'time budget: m01 recipe rows replaced (new time, no duplicates)');

    // 7) Fehler der API: Lauf bricht beim ersten ab, alter Stand bleibt, kurze Wartezeit
    $mode['profileStatus'] = 503;
    $requests = [];
    $status = ArmoryRefresh::run($armory, $t, static fn (): float => 0.0);
    $check($status['result'] === 'error' && $status['checked'] === 1 && str_contains($status['message'], 'HTTP 503')
        && !str_contains($status['message'], 'namespace'), 'API error: aborted after 1, message HTTP 503 without query (' . json_encode($status) . ')');
    $row = $rowOf($ids['m03']);
    $check($row && $row['status'] === 'error' && (int)$row['lastFetch'] === $now && json_decode((string)$row['data'], true) !== null,
        'API error: m03 keeps old data, status error');
    $check(ArmoryRefresh::getCandidates('eu', $t + 60, 10) === [$ids['m07']], 'API error: m03 waits');
    $check($professionRows($ids['m03']) === $expectedProfessions('m03', $now), 'API error: m03 keeps old profession rows');
    $check($recipeRows($ids['m03']) === [121, $now, $now], 'API error: m03 keeps old recipe rows');
    $check(in_array($ids['m03'], ArmoryRefresh::getCandidates('eu', $t + CharacterArmory::RETRY_AFTER + 1, 10), true),
        'API error: m03 due again after CharacterArmory::RETRY_AFTER');
    $mode['profileStatus'] = null;

    // 8) nicht gefunden: erst nach ArmoryRefresh::RETRY_AFTER erneut
    $check(!in_array($ids['m99'], ArmoryRefresh::getCandidates('eu', $now + ArmoryRefresh::RETRY_AFTER - 60, 10), true), 'notFound: waits RETRY_AFTER');
    $check(in_array($ids['m99'], ArmoryRefresh::getCandidates('eu', $now + ArmoryRefresh::RETRY_AFTER + 1, 10), true), 'notFound: due after RETRY_AFTER');

    // 9) Rückfall der Seite: Stand älter als MAX_AGE bzw. in anderer Sprache wird beim Aufruf geholt
    $requests = [];
    $result = $armory->get(new Character($ids['m07']), $now + CharacterArmory::MAX_AGE + 1);
    $check($requests !== [] && $result['refreshed'] === true && $result['status'] === 'ok', 'page: data older than MAX_AGE fetched on view');
    $exec("UPDATE wcf1_lootandorder_character_armory SET data = REPLACE(data, ?, ?) WHERE characterID = ?",
        ['"locale":"' . CharacterArmory::getLocale() . '"', '"locale":"xx_XX"', $ids['m01']]);
    $requests = [];
    $result = $armory->get(new Character($ids['m01']), $t);
    $check($requests !== [] && $result['refreshed'] === true, 'page: other locale fetched on view');

    // 10) Berufe-Verzeichnis (0.10.0): Antwort 404 = keine Berufe, die Zeilen verschwinden; die Löschregel greift
    // nach der Zeit des letzten erfolgreichen Abrufs
    $mode['professionsStatus'] = 404;
    $check($armory->refresh(new Character($ids['m07']), $t + 120) === CharacterArmory::STATUS_OK && $professionRows($ids['m07']) === [],
        'professions 404: refresh ok, m07 profession rows removed');
    $check($recipeRows($ids['m07']) === [0, 0, 0] && (int)$scalar("SELECT COUNT(*) FROM wcf1_lootandorder_recipe") === 197,
        'professions 404: m07 recipe rows removed, catalog kept');
    $mode['professionsStatus'] = null;
    $check($armory->refresh(new Character($ids['m07']), $t + 180) === CharacterArmory::STATUS_OK
        && $professionRows($ids['m07']) === $expectedProfessions('m07', $t + 180), 'professions again: m07 rows back');
    CharacterArmory::deleteExpired($t);
    $check($professionRows($ids['m03']) === [] && $professionRows($ids['m01']) === $expectedProfessions('m01', $t)
        && count($professionRows($ids['m07'])) === 2, 'deleteExpired: rows older than the limit removed, newer kept');
    $check($recipeRows($ids['m03']) === [0, 0, 0] && $recipeRows($ids['m01']) === [87, $t, $t] && $recipeRows($ids['m07']) === [25, $t + 180, $t + 180],
        'deleteExpired: recipe rows older than the limit removed, newer kept');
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
echo "armory-refresh-test: {$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
