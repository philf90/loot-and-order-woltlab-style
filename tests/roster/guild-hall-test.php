<?php
// Integrationstest für Quests und Dungeon-Siege (Roster 0.28.0): CharacterActivity über den Armory-Abruf, QuestRefresh,
// QuestCompanions, Schalter, Löschfristen und Datenexport, gegen eine lokale Testinstanz mit installiertem Roster-Paket und
// gesetzten API-Optionen. Aufruf (als Webserver-Benutzer, z. B. www-data):
//   php tests/roster/guild-hall-test.php /var/www/wsc
// HTTP über einen Guzzle-Handler, der nach URL antwortet (bereinigte Fixtures): es geht keine Anfrage an Blizzard. Alles läuft
// in einer Transaktion, die am Ende zurückgerollt wird. Nur für lokale Testinstanzen, nie gegen eine Instanz mit echten Daten.
declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use wcf\data\lootandorder\character\Character;
use wcf\system\lootandorder\ApiThrottle;
use wcf\system\lootandorder\ArmoryRefresh;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\CharacterArmory;
use wcf\system\lootandorder\CharacterExport;
use wcf\system\lootandorder\CharacterSelection;
use wcf\system\lootandorder\CharacterStore;
use wcf\system\lootandorder\ProfileRefresh;
use wcf\system\lootandorder\QuestCompanions;
use wcf\system\lootandorder\QuestRefresh;
use wcf\system\registry\RegistryHandler;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
if ($wscDir === '' || !is_file($wscDir . '/global.php')) {
    fwrite(STDERR, "usage: php tests/roster/guild-hall-test.php <wsc-dir>\n");
    exit(2);
}
$fixtures = __DIR__ . '/../fixtures/blizzard-forever/';
chdir($wscDir);
$completed = false;
register_shutdown_function(static function () use (&$completed): void {
    if (!$completed) {
        fwrite(STDERR, "guild-hall-test: aborted before the summary\n");
        exit(1);
    }
});
require $wscDir . '/global.php';

$checks = $failed = 0;
$check = static function (bool $ok, string $label) use (&$checks, &$failed): void {
    $checks++;
    if (!$ok) {
        $failed++;
        echo "FAIL: {$label}\n";
    }
};
if (!BlizzardApiClient::isConfigured() || BlizzardApiClient::getRegion() !== 'eu' || CharacterArmory::getLocale() !== 'de_DE') {
    fwrite(STDERR, "guild-hall-test: needs API options set, region eu and German as default language on the test instance\n");
    $completed = true;
    exit(2);
}

$db = WCF::getDB();
$rows = static function (string $sql, array $params = []) use ($db): array {
    $statement = $db->prepare($sql);
    $statement->execute($params);

    return $statement->fetchAll(PDO::FETCH_NUM);
};
$scalar = static fn (string $sql, array $params = []): mixed => $rows($sql, $params)[0][0] ?? null;
$exec = static fn (string $sql, array $params = []) => $db->prepare($sql)->execute($params);
$load = static fn (string $f): array => json_decode(file_get_contents($fixtures . $f), true, 512, JSON_THROW_ON_ERROR);

$now = TIME_NOW;
$catalog = array_column($load('quests-de.json')['quests'], null, 'id');
$requests = [];
// login: Sekunden je Charakter (null = Feld fehlt); respond: Pfadende => HTTP-Status oder Antwort
$mode = ['login' => ['m01' => $now - 3600, 'm03' => $now - 7200, 'm07' => null], 'respond' => [], 'quest' => []];
$json = static fn (int $status, mixed $body): Response => new Response($status, ['Content-Type' => 'application/json'], json_encode($body));
$handler = static function (RequestInterface $request) use (&$requests, &$mode, $load, $fixtures, $catalog, $json) {
    $path = $request->getUri()->getPath();
    if (str_ends_with($path, '/token')) {
        return Create::promiseFor($json(200, ['access_token' => 'test-token', 'token_type' => 'bearer', 'expires_in' => 86399]));
    }
    $answer = 404;
    if (preg_match('~^/data/wow/quest/(\d+)$~', $path, $m)) {
        $requests[] = "quest/{$m[1]}";
        $answer = $mode['quest'][(int)$m[1]] ?? $catalog[(int)$m[1]] ?? 404;
    } elseif (preg_match('~^/profile/wow/character/(m\d\d)-surname(?:/(.+))?$~', $path, $m)) {
        $resource = $m[2] ?? 'profile';
        $requests[] = "{$m[1]}/{$resource}";
        $file = "armory-" . str_replace('/', '_', $resource) . "-{$m[1]}.json";
        if (isset($mode['respond'][$resource])) {
            $answer = $mode['respond'][$resource];
        } elseif (is_file($fixtures . $file)) {
            $answer = $load($file);
            if ($resource === 'profile' && $mode['login'][$m[1]] !== null) {
                $answer['last_login_timestamp'] = $mode['login'][$m[1]] * 1000;
            }
        }
    }

    return Create::promiseFor(is_int($answer) ? $json($answer, ['code' => $answer]) : $json(200, $answer));
};
$client = new BlizzardApiClient();
(new ReflectionProperty(BlizzardApiClient::class, 'httpClient'))->setValue($client, new Client(['handler' => HandlerStack::create($handler)]));
$armory = new CharacterArmory($client);
$activityRequests = static function () use (&$requests): array {
    return array_values(array_filter($requests, static fn (string $r) => preg_match('~/(quests|achievements/statistics)$~', $r) === 1));
};

$registry = RegistryHandler::getInstance();
$savedRegistry = [];
foreach (['appToken', 'armoryRefresh', 'questRefresh', 'throttledUntil'] as $field) {
    $savedRegistry[$field] = $registry->get('de.pf90.lootandorder.roster', $field);
}

$db->beginTransaction();
try {
    $exec("DELETE FROM wcf1_lootandorder_character");
    $exec("DELETE FROM wcf1_lootandorder_quest");
    $ids = [];
    foreach (['m01' => 900001, 'm03' => 900003, 'm07' => 900007] as $n => $blizzardID) {
        $exec(
            "INSERT INTO wcf1_lootandorder_character (region, blizzardCharacterID, slug, name, level, classID, raceID, faction, guildRank, lastUpdate, time)
             VALUES ('eu', ?, ?, ?, 1, 1, 2, 'HORDE', 3, ?, ?)",
            [$blizzardID, "{$n}-surname", strtoupper($n), $now, $now]
        );
        $ids[$n] = (int)$scalar("SELECT characterID FROM wcf1_lootandorder_character WHERE blizzardCharacterID = ?", [$blizzardID]);
    }
    $refresh = static function (string $n, int $time) use ($armory, $ids, &$requests): string {
        $requests = [];

        return $armory->refresh(new Character($ids[$n]), $time);
    };
    $questCount = static fn (string $n): int => (int)$scalar("SELECT COUNT(*) FROM wcf1_lootandorder_character_quest WHERE characterID = ?", [$ids[$n]]);
    $activity = static fn (string $n): array => array_map('intval', $rows("SELECT questLogin, questTime, bossKillLogin, bossKillTime FROM wcf1_lootandorder_character_activity WHERE characterID = ?", [$ids[$n]])[0] ?? []);
    $kills = static fn (string $n): array => $rows("SELECT statisticID, quantity, time FROM wcf1_lootandorder_character_boss_kill WHERE characterID = ? ORDER BY statisticID, quantity", [$ids[$n]]);

    // 1) erster Abruf
    $status = ArmoryRefresh::run($armory, $now, static fn (): float => 0.0);
    $check($status['result'] === 'ok' && $status['updated'] === 3 && $status['message'] === '', 'run 1: ok (' . json_encode($status) . ')');
    $check($questCount('m01') === 24 && $questCount('m03') === 8, 'run 1: 24 and 8 open quests stored');
    $check(count($kills('m01')) === 13 && count($kills('m03')) === 1, 'run 1: 13 and 1 boss kills stored');
    $check(array_sum(array_column($kills('m01'), 1)) === 16 && (int)min(array_column($kills('m01'), 2)) > 1700000000, 'run 1: 16 kills with the time from Blizzard');
    $l1 = $mode['login']['m01'];
    $check($activity('m01') === [$l1, $now, $l1, $now], 'run 1: login and time stored');
    $check($activityRequests() === ['m01/quests', 'm01/achievements/statistics', 'm03/quests', 'm03/achievements/statistics'], 'run 1: two requests per character, none without login (' . json_encode($activityRequests()) . ')');
    $check($activity('m07') === [] && $questCount('m07') === 0, 'run 1: m07 without last login has no quests');
    $check((int)$scalar("SELECT COUNT(*) FROM wcf1_lootandorder_quest WHERE status = 'pending' AND locale = ''") === 32
        && $scalar("SELECT title FROM wcf1_lootandorder_quest WHERE questID = 5726") === 'Hidden Enemies', 'run 1: 32 quests pending with the English title');

    // 2) gleicher Login: kein Abruf, Stand bestätigt
    $check($refresh('m01', $now + 3000) === 'ok' && $activityRequests() === [], 'same login: no request');
    $check($activity('m01') === [$l1, $now + 3000, $l1, $now + 3000] && $questCount('m01') === 24, 'same login: confirmed');

    // 3) neuer Login: Quests ersetzt; Anzahl gestiegen = neuer Eintrag, gleich oder gesunken = keiner
    $mode['login']['m01'] = $l2 = $now + 3100;
    $log = $load('armory-quests-m01.json');
    $log['in_progress'] = [...array_slice($log['in_progress'], 0, 4), ['id' => 870, 'name' => 'The Forgotten Pools', 'key' => ['href' => '']]];
    $stats = $load('armory-achievements_statistics-m01.json');
    foreach ($stats['categories'] as &$category) {
        foreach ($category['id'] === 14807 ? $category['sub_categories'][0]['statistics'] : [] as $i => $s) {
            $category['sub_categories'][0]['statistics'][$i] = match ($s['id']) {
                1093 => ['quantity' => 3.0, 'last_updated_timestamp' => ($now + 3050) * 1000] + $s,
                1094 => ['quantity' => 2.0] + $s,
                1092 => ['quantity' => 2.0, 'last_updated_timestamp' => ($now + 999999) * 1000] + $s,
                default => $s,
            };
        }
    }
    unset($category);
    $mode['respond'] = ['quests' => $log, 'achievements/statistics' => $stats];
    $check($refresh('m01', $now + 6000) === 'ok' && count($activityRequests()) === 2, 'new login: fetched');
    $check($questCount('m01') === 5 && $scalar("SELECT COUNT(*) FROM wcf1_lootandorder_character_quest WHERE characterID = ? AND questID = 870", [$ids['m01']]) == 1, 'new login: quests replaced');
    $byBoss = static fn (int $id): array => array_values(array_map(static fn (array $k) => [(int)$k[1], (int)$k[2]], array_filter($kills('m01'), static fn (array $k) => (int)$k[0] === $id)));
    $check(count($kills('m01')) === 15 && count($byBoss(1093)) === 2 && $byBoss(1093)[1] === [3, $now + 3050] && $byBoss(1093)[0][0] === 1, 'kills: higher quantity adds an entry, the first one stays');
    $check(count($byBoss(1094)) === 1 && $byBoss(1094)[0][0] === 4, 'kills: lower quantity changes nothing');
    $check($byBoss(1092)[1] === [2, $now + 6000], 'kills: time in the future is replaced by the time of the fetch');

    // 4) Fehler bei den Quests halten weder Armory noch Siege auf; der nächste Abruf versucht es erneut
    $mode['login']['m01'] = $l3 = $now + 6100;
    foreach ([500 => 'HTTP 500', 404 => 'HTTP 404'] as $code => $text) {
        $mode['respond'] = ['quests' => $code, 'achievements/statistics' => $stats];
        $status = $refresh('m01', $now + 9000);
        $check($status === 'ok' && str_contains((string)$armory->activityError, $text), "quests {$code}: armory ok, error named ({$armory->activityError})");
        $check($questCount('m01') === 5 && $activity('m01') === [$l2, $now + 6000, $l3, $now + 9000], "quests {$code}: old quests kept, kills confirmed");
    }
    $check($activityRequests() === ['m01/quests'], 'quests 404: second attempt only asks for the quests');
    $mode['respond'] = ['quests' => ['character' => ['id' => 900001]]];
    $check($refresh('m01', $now + 9100) === 'ok' && str_contains((string)$armory->activityError, 'unexpected') && $questCount('m01') === 5, 'quests: unusable response keeps the old quests');
    $mode['respond'] = ['quests' => ['character' => ['id' => 900003], 'in_progress' => []]];
    $check($refresh('m01', $now + 9100) === 'ok' && $questCount('m01') === 5, 'quests: response of another character is ignored');
    $exec("UPDATE wcf1_lootandorder_character_armory SET lastFetch = ?", [$now + 9900]);
    $exec("UPDATE wcf1_lootandorder_character_armory SET lastFetch = 1 WHERE characterID = ?", [$ids['m01']]);
    $mode['respond'] = ['quests' => 500];
    $status = ArmoryRefresh::run($armory, $now + 9900, static fn (): float => 0.0);
    $check($status['result'] === 'ok' && $status['updated'] === 1 && str_contains($status['message'], 'HTTP 500') && !str_contains($status['message'], 'namespace'), 'armory run: ok with the error text (' . json_encode($status) . ')');
    $mode['respond'] = ['quests' => ['character' => ['id' => 900001], 'in_progress' => []]];
    $check($refresh('m01', $now + 10000) === 'ok' && $armory->activityError === null && $questCount('m01') === 0 && $activity('m01')[0] === $l3, 'quests: empty log is stored as empty');

    // 5) Drosselung bei den Quests: Armory gespeichert, nächster Charakter ohne Anfrage
    $throttled = new ReflectionProperty(ApiThrottle::class, 'end');
    $mode['login']['m01'] = $now + 10100;
    $mode['respond'] = ['quests' => 429];
    $check($refresh('m01', $now + 12000) === 'ok' && $armory->activityError !== null && $activity('m01')[0] === $l3, 'throttled: armory ok, login of the quests unchanged');
    $check($refresh('m03', $now + 12000) === 'throttled' && $requests === [], 'throttled: next character without a request');
    $throttled->setValue(null, null);
    $registry->delete('de.pf90.lootandorder.roster', 'throttledUntil');
    $mode['respond'] = [];
    $check($refresh('m01', $now + 13000) === 'ok' && $questCount('m01') === 24 && $activity('m01')[0] === $now + 10100, 'after the throttle: fetched again');

    // 6) Quest-Katalog: 25 je Lauf, Angaben in der Forensprache, 404, Fehler, Alter
    $exec("DELETE FROM wcf1_lootandorder_quest");
    $mode['login']['m03'] = $now + 13000;
    $mode['login']['m07'] = $now - 100;
    $refresh('m03', $now + 13100);
    $refresh('m07', $now + 13100);
    // m01 mit unverändertem Login legt den Katalog nicht neu an: Einträge fehlen nur, weil der Test sie gelöscht hat
    $mode['login']['m01'] = $now + 13050;
    $refresh('m01', $now + 13200);
    $exec("INSERT INTO wcf1_lootandorder_quest (questID, title, status) VALUES (30, 'niemand', 'pending')");
    $t = $now + 13500;
    $check(QuestRefresh::getProgress('de_DE') === ['total' => 41, 'loaded' => 0], 'catalog: 41 open quests (' . json_encode(QuestRefresh::getProgress('de_DE')) . ')');
    $mode['quest'] = [5726 => 404, 870 => 500, 773 => ['id' => 773]];
    $requests = [];
    $status = QuestRefresh::run($client, $t);
    $check($status['checked'] === 25 && count($requests) === 25, 'catalog run 1: 25 quests');
    $status2 = QuestRefresh::run($client, $t);
    $check($status2['checked'] === 16 && !in_array('quest/30', $requests, true), 'catalog run 2: the other 16, not the quest nobody has');
    $check($status['updated'] + $status2['updated'] === 38 && $status['notFound'] + $status2['notFound'] === 1 && $status['result'] === 'error', 'catalog: 38 stored, 1 not found, 2 errors');
    $quest = static fn (int $id): array => $rows("SELECT title, areaName, typeID, typeName, locale, status, failures FROM wcf1_lootandorder_quest WHERE questID = ?", [$id])[0];
    $check(array_slice($quest(5761), 0, 6) == ['Vernichtung der Bestie', 'Ragefireabgrund', 81, 'Dungeon', 'de_DE', 'ok'], 'catalog: German title, area and type');
    $check($quest(5726)[0] === 'Hidden Enemies' && $quest(5726)[5] === 'notFound', 'catalog 404: English title stays');
    $check((int)$quest(870)[6] === 1 && $quest(870)[5] === 'pending' && (int)$quest(773)[6] === 1, 'catalog errors: counted, still pending');
    $check(QuestRefresh::run($client, $t + 60)['checked'] === 0, 'catalog: errors wait');
    $mode['quest'] = [];
    $check(QuestRefresh::run($client, $t + 601)['updated'] === 2, 'catalog: errors again after ERROR_RETRY_AFTER');
    $check(QuestRefresh::getCandidates('de_DE', $t + QuestRefresh::NOT_FOUND_RETRY + 1, 50) === [5726], 'catalog: not found again after NOT_FOUND_RETRY');
    $check(QuestRefresh::run($client, $t + QuestRefresh::NOT_FOUND_RETRY + 1)['updated'] === 1 && QuestRefresh::getProgress('de_DE') === ['total' => 41, 'loaded' => 41], 'catalog: complete');
    $check(count(QuestRefresh::getCandidates('en_US', $t, 50)) === 41 && count(QuestRefresh::getCandidates('de_DE', $t + QuestRefresh::MAX_AGE + 700, 50)) === 40, 'catalog: due in another language and after MAX_AGE');
    $exec("UPDATE wcf1_lootandorder_quest SET locale = 'en_US' WHERE questID = 870");
    $mode['quest'] = [870 => 429];
    $status = QuestRefresh::run($client, $t + 700);
    $check($status['result'] === 'throttled' && $status['checked'] === 0 && (int)$quest(870)[6] === 0, 'catalog throttled: no failure counted');
    $throttled->setValue(null, null);
    $registry->delete('de.pf90.lootandorder.roster', 'throttledUntil');

    // 7) Auswertung aus der Datenbank: m03 und m07 teilen 870 und 5726
    $sharedIDs = static function (int $time, int $userID = 0) : array {
        $r = QuestCompanions::get($userID, false, $time);
        $list = [];
        foreach ([...$r['dungeons'], ...$r['shared']] as $area) {
            array_push($list, ...array_column($area['quests'], 'questID'));
        }
        sort($list);

        return $list;
    };
    $check($sharedIDs($t) === [870, 5726], 'companions: 2 shared quests (' . json_encode($sharedIDs($t)) . ')');
    $check(count(QuestCompanions::get(0, false, $t)['wanted']) > 0, 'companions: dungeon quests of one character');
    $check(QuestCompanions::getLastUpdate() === $now + 13200, 'companions: last update');
    $m07Login = $now - 100;
    $check($sharedIDs($m07Login + QuestCompanions::MAX_LOGIN_AGE) === [870, 5726] && $sharedIDs($m07Login + QuestCompanions::MAX_LOGIN_AGE + 1) === [], 'companions: exactly 14 days since the login');
    $exec("UPDATE wcf1_lootandorder_character SET lastLogin = ? WHERE characterID = ?", [$t, $ids['m07']]);
    $check($sharedIDs($m07Login + QuestCompanions::MAX_LOGIN_AGE + 1) === [], 'companions: the login of the quests counts, not a newer one without quests');
    $exec("UPDATE wcf1_lootandorder_character SET guildRank = NULL WHERE characterID = ?", [$ids['m07']]);
    $check($sharedIDs($t) === [], 'companions: former members do not count');
    $exec("UPDATE wcf1_lootandorder_character SET guildRank = 3, region = 'us' WHERE characterID = ?", [$ids['m07']]);
    $check($sharedIDs($t) === [], 'companions: other region does not count');
    $exec("UPDATE wcf1_lootandorder_character SET region = 'eu' WHERE characterID = ?", [$ids['m07']]);

    // 8) Zuordnung und Schalter
    $link = static fn (string $n, int $userID) => $exec("INSERT INTO wcf1_lootandorder_character_to_user (characterID, userID, verification, time) VALUES (?, ?, 'battlenet', ?)", [$ids[$n], $userID, $now]);
    $link('m03', 1);
    $check($sharedIDs($t) === [870, 5726] && QuestCompanions::get(1, true, $t)['sharedQuests'] === 2, 'linked: still shared with the unlinked character');
    $link('m07', 1);
    $check($sharedIDs($t) === [], 'linked: two characters of one account share nothing');
    $exec("DELETE FROM wcf1_lootandorder_character_to_user WHERE characterID = ?", [$ids['m07']]);
    CharacterSelection::setQuestVisibility(2, $ids['m03'], false);
    $check($sharedIDs($t) === [870, 5726], 'switch: other users cannot hide the quests');
    CharacterSelection::setQuestVisibility(1, $ids['m03'], false);
    $check($sharedIDs($t) === [], 'switch: hidden quests do not count');
    $export = CharacterExport::export(1)['characters'][0];
    $check(count($export['openQuests']) === 8 && count($export['bossKills']) === 1 && $export['assignment']['hideQuests'] === true
        && array_column($export['openQuests'], 'title', 'questID')[870] === 'Die vergessenen Teiche', 'export: quests, kills and switch');
    // erneut verknüpfen: beim selben Benutzer bleibt der Schalter, bei einem anderen gilt die Vorgabe
    $character = static fn (string $n): array => ['blizzardCharacterID' => (int)substr($n, 1) + 900000, 'slug' => "{$n}-surname", 'name' => strtoupper($n), 'surname' => 'Surname',
        'level' => 1, 'classID' => 1, 'raceID' => 2, 'faction' => 'HORDE'];
    $hidden = static fn (): int => (int)$scalar("SELECT hideQuests FROM wcf1_lootandorder_character_to_user WHERE characterID = ?", [$ids['m03']]);
    CharacterStore::linkBattleNetAccount(1, 'eu', 'account-1', [$character('m03')], $now);
    $check($hidden() === 1, 'switch: kept when the same user links again');
    $exec("INSERT INTO wcf1_user (username, email, password, registrationDate) VALUES ('guild-hall-test', 'guild-hall-test@example.org', '', ?)", [$now]);
    $other = (int)$scalar("SELECT userID FROM wcf1_user WHERE username = 'guild-hall-test'");
    $exec("DELETE FROM wcf1_lootandorder_battlenet_account");
    CharacterStore::linkBattleNetAccount($other, 'eu', 'account-2', [$character('m03')], $now);
    $check($hidden() === 0, 'switch: default for another user');

    // 9) Fristen: 30 Tage ohne Bestätigung; danach wird neu abgerufen
    $exec("UPDATE wcf1_lootandorder_character_activity SET questTime = ?, bossKillTime = ? WHERE characterID = ?", [$now - 100, $now + 100, $ids['m01']]);
    CharacterArmory::deleteExpired($now);
    $check($questCount('m01') === 0 && count($kills('m01')) === 15 && $activity('m01')[0] === 0 && $activity('m01')[2] !== 0, 'expired: quests of m01 deleted, kills kept');
    $check($questCount('m03') === 8, 'expired: other characters kept');
    $check($scalar("SELECT COUNT(*) FROM wcf1_lootandorder_quest WHERE questID = 30") == 0
        && $scalar("SELECT COUNT(*) FROM wcf1_lootandorder_quest WHERE questID = 1446") == 1, 'expired: catalog without the quest nobody ever had, recent entries kept');
    $mode['respond'] = $mode['quest'] = [];
    $check($refresh('m01', $now + 14000) === 'ok' && $activityRequests() === ['m01/quests'] && $questCount('m01') === 24, 'expired: fetched again with the same login');
    $exec("DELETE FROM wcf1_lootandorder_character WHERE characterID = ?", [$ids['m01']]);
    $check($questCount('m01') === 0 && $kills('m01') === [] && $activity('m01') === [], 'character deleted: everything gone');
    $check(ProfileRefresh::EXPIRE_AGE > QuestRefresh::MAX_AGE, 'limits: catalog is refreshed before 30 days');
} finally {
    $db->rollBackTransaction();
    foreach ($savedRegistry as $field => $value) {
        $value === null
            ? $registry->delete('de.pf90.lootandorder.roster', $field)
            : $registry->set('de.pf90.lootandorder.roster', $field, $value);
    }
}

$completed = true;
echo "guild-hall-test: " . ($checks - $failed) . " of {$checks} checks passed\n";
exit($failed === 0 ? 0 : 1);
