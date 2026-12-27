<?php
// Integrationstest für Talentbäume und Talentsymbole (Roster 0.27.0): TalentTreeRefresh, ArmoryImages::storeSpellIcons()
// und ArmoryView::talentTrees(), gegen eine lokale Testinstanz mit installiertem Roster-Paket und gesetzten API-Optionen.
// Aufruf (als Webserver-Benutzer, z. B. www-data):
//   php tests/roster/talent-tree-refresh-test.php /var/www/wsc
// HTTP über einen Guzzle-Handler, der nach URL antwortet (6 echte Bäume, die übrigen 21 aus dem Vergeltungsbaum mit
// eigenen IDs erzeugt): es geht keine Anfrage an Blizzard. Alles läuft in einer Transaktion, die am Ende zurückgerollt
// wird; die Registry-Einträge werden zurückgesetzt. Nur für lokale Testinstanzen, nie gegen eine Instanz mit echten Daten.
declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use wcf\system\lootandorder\ApiThrottle;
use wcf\system\lootandorder\ArmoryData;
use wcf\system\lootandorder\ArmoryImages;
use wcf\system\lootandorder\ArmoryView;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\CharacterArmory;
use wcf\system\lootandorder\GameData;
use wcf\system\lootandorder\TalentTreeRefresh;
use wcf\system\registry\RegistryHandler;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
if ($wscDir === '' || !is_file($wscDir . '/global.php')) {
    fwrite(STDERR, "usage: php tests/roster/talent-tree-refresh-test.php <wsc-dir>\n");
    exit(2);
}
$fixtures = __DIR__ . '/../fixtures/blizzard-forever/';
chdir($wscDir);
$completed = false;
register_shutdown_function(static function () use (&$completed): void {
    if (!$completed) {
        fwrite(STDERR, "talent-tree-refresh-test: aborted before the summary\n");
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
if (!BlizzardApiClient::isConfigured() || BlizzardApiClient::getRegion() !== 'eu') {
    fwrite(STDERR, "talent-tree-refresh-test: needs API options set and region eu on the test instance\n");
    $completed = true;
    exit(2);
}

$db = WCF::getDB();
$scalar = static function (string $sql, array $params = []) use ($db) {
    $statement = $db->prepare($sql);
    $statement->execute($params);

    return $statement->fetchSingleColumn();
};
$exec = static fn (string $sql, array $params = []) => $db->prepare($sql)->execute($params);
$load = static fn (string $f): array => json_decode(file_get_contents($fixtures . $f), true, 512, JSON_THROW_ON_ERROR);

// echte Bäume; für die übrigen eine Kopie von Vergeltung mit eigenen Talent- und Zauber-IDs
$tree = static function (int $id) use ($fixtures, $load): array {
    if (is_file($fixtures . "talent-tree-{$id}.json")) {
        return $load("talent-tree-{$id}.json");
    }
    $copy = $load('talent-tree-184.json');
    $copy['playable_specialization']['id'] = $id;
    $copy['name'] = "Baum {$id}";
    foreach ($copy['spec_talent_nodes'] as &$node) {
        foreach ($node['ranks'] as &$rank) {
            $rank['tooltip']['talent']['id'] += $id * 1000000;
            $rank['tooltip']['spell_tooltip']['spell']['id'] += $id * 10000000 - 9000000;
        }
        unset($rank);
    }

    return $copy;
};
ob_start();
imagejpeg(imagecreatetruecolor(56, 56));
$jpeg = (string)ob_get_clean();

$requests = [];
$locales = [];
$mode = ['throttle' => '', 'failing' => '', 'broken' => [], 'noIcon' => [], 'indexStatus' => 200];
$json = static fn (int $status, mixed $body): Response
    => new Response($status, ['Content-Type' => 'application/json'], json_encode($body));
$handler = static function (RequestInterface $request) use (&$requests, &$locales, &$mode, $tree, $load, $json, $jpeg) {
    $uri = $request->getUri();
    $path = $uri->getPath();
    $requests[] = $path;
    if ($mode['throttle'] !== '' && str_starts_with($path, $mode['throttle'])) {
        return Create::promiseFor(new Response(429, ['Retry-After' => '900']));
    }
    if ($mode['failing'] !== '' && preg_match($mode['failing'], $path)) {
        return Create::promiseFor($json(500, []));
    }
    if (str_contains($uri->getHost(), 'battle.net') && str_contains($path, 'token')) {
        return Create::promiseFor($json(200, ['access_token' => 'test-token', 'token_type' => 'bearer', 'expires_in' => 86399]));
    }
    if ($uri->getHost() === 'render.worldofwarcraft.com') {
        return Create::promiseFor(new Response(200, ['Content-Type' => 'image/jpeg'], $jpeg));
    }
    if ($path === '/data/wow/talent-tree/') {
        return Create::promiseFor($json($mode['indexStatus'], $mode['indexStatus'] === 200 ? $load('talent-tree-index.json') : []));
    }
    if (preg_match('~^/data/wow/talent-tree/\d+/playable-specialization/(\d+)$~', $path, $m)) {
        parse_str($uri->getQuery(), $query);
        $locales[] = $query['locale'] ?? null;

        return Create::promiseFor($json(200, in_array((int)$m[1], $mode['broken'], true) ? ['id' => 1] : $tree((int)$m[1])));
    }
    if (preg_match('~^/data/wow/media/spell/(\d+)$~', $path, $m)) {
        if (in_array((int)$m[1], $mode['noIcon'], true)) {
            return Create::promiseFor($json(200, ['assets' => [], 'id' => (int)$m[1]]));
        }

        return Create::promiseFor($json(200, ['assets' => [[
            'key' => 'icon', 'value' => "https://render.worldofwarcraft.com/forever-eu/icons/56/{$m[1]}.jpg", 'file_data_id' => 1,
        ]], 'id' => (int)$m[1]]));
    }

    return Create::promiseFor($json(404, ['code' => 404]));
};
$client = new BlizzardApiClient();
(new ReflectionProperty(BlizzardApiClient::class, 'httpClient'))->setValue($client, new Client(['handler' => HandlerStack::create($handler)]));
$noClock = static fn (): float => 0.0;
// keine Pfeilfunktionen: die kopieren $requests beim Anlegen
$count = static function (string $prefix) use (&$requests): int {
    return count(array_filter($requests, static fn (string $p) => str_starts_with($p, $prefix)));
};
$treeCount = static function () use (&$requests): int {
    return count(preg_grep('~/playable-specialization/~', $requests));
};

$registry = RegistryHandler::getInstance();
$fields = ['appToken', 'talentTreeRefresh', 'throttledUntil'];
$savedRegistry = [];
foreach ($fields as $field) {
    $savedRegistry[$field] = $registry->get('de.pf90.lootandorder.roster', $field);
}
$unthrottle = static function () use ($registry): void {
    $registry->delete('de.pf90.lootandorder.roster', 'throttledUntil');
    foreach ((new ReflectionClass(ApiThrottle::class))->getProperties(ReflectionProperty::IS_STATIC) as $property) {
        $property->setValue(null, null);
    }
};

$db->beginTransaction();
try {
    $now = TIME_NOW;
    $locale = CharacterArmory::getLocale();
    $exec("DELETE FROM wcf1_lootandorder_character");
    $exec("DELETE FROM wcf1_lootandorder_talent_tree");
    $exec("DELETE FROM wcf1_lootandorder_armory_image");
    // Gilde: ein Paladin und ein Druide; ein Magier außerhalb der Gilde zählt nicht
    foreach ([[900001, 2, 3], [900007, 11, 5], [900003, 8, null]] as [$blizzardID, $classID, $rank]) {
        $exec(
            "INSERT INTO wcf1_lootandorder_character (region, blizzardCharacterID, slug, name, level, classID, raceID, faction, guildRank, lastUpdate, time)
             VALUES ('eu', ?, ?, 'X', 1, ?, 2, 'HORDE', ?, ?, ?)",
            [$blizzardID, "x{$blizzardID}-surname", $classID, $rank, $now, $now]
        );
    }

    // 1) leer: Klassen der Gilde zuerst
    $all = TalentTreeRefresh::getCandidates($locale, $now, 99);
    $check(count($all) === 27, 'candidates: all 27 trees');
    $check(array_slice($all, 0, 6) === [594, 267, 184, 574, 134, 573], 'candidates: classes of the guild first');
    $check(TalentTreeRefresh::getProgress($locale, $now) === ['total' => 27, 'loaded' => 0, 'iconsMissing' => 0], 'progress before');
    $check(TalentTreeRefresh::getIconCandidates($now, 2) === [], 'icons before: none');
    $talentsM01 = ArmoryData::talents($load('armory-specializations-m01.json'));
    $view = ArmoryView::talentTrees($talentsM01);
    $check(array_column($view, 'name') === ['Heilig', 'Vergeltung'] && array_filter(array_column($view, 'grid')) === [], 'view without trees: points only, order of the API');

    // 2) erster Lauf: 9 Bäume in der Forensprache und die Symbole von zwei Bäumen
    $status = TalentTreeRefresh::run($client, $now, $noClock);
    $check($status === ['time' => $now, 'result' => 'ok', 'checked' => 9, 'updated' => 9, 'icons' => 34, 'message' => ''], 'run 1: ' . json_encode($status));
    $check(TalentTreeRefresh::getStatus() === $status, 'run 1: status stored');
    $check($count('/data/wow/talent-tree/') === 10 && $treeCount() === 9, 'run 1: index and 9 trees requested');
    $check(array_unique($locales) === [$locale], 'run 1: forum locale');
    $check($count('/data/wow/media/spell/') === 34, 'run 1: media of 17 + 17 talents');
    $check((int)$scalar("SELECT COUNT(*) FROM wcf1_lootandorder_armory_image WHERE imageKey LIKE 'spell-%' AND characterID IS NULL AND width = 56 AND height = 56") === 34, 'run 1: icons stored with size');
    $check((int)$scalar("SELECT treeID FROM wcf1_lootandorder_talent_tree WHERE specializationID = 184") === 1100, 'run 1: tree ID stored');

    // 3) bis alles geladen ist: 27 Bäume in 3 Läufen, Symbole von 2 Bäumen je Lauf in 14 Läufen
    $requests = [];
    $runs = 1;
    while (TalentTreeRefresh::getProgress($locale, $now)['loaded'] < 27 && $runs < 20) {
        TalentTreeRefresh::run($client, $now, $noClock);
        $runs++;
    }
    $check($runs === 3, "27 trees in 3 runs ({$runs})");
    while (TalentTreeRefresh::getProgress($locale, $now)['iconsMissing'] > 0 && $runs < 40) {
        TalentTreeRefresh::run($client, $now, $noClock);
        $runs++;
    }
    $check($runs === 14, "all icons after 14 runs ({$runs})");
    $requests = [];
    $status = TalentTreeRefresh::run($client, $now, $noClock);
    $check($requests === [] && $status['checked'] === 0 && $status['result'] === 'ok', 'nothing due: no request');

    // 4) Anzeige: m01 (Paladin 10/0/31), m07 (Druide)
    ArmoryView::resetSpecializationIconTimes();
    $view = ArmoryView::talentTrees($talentsM01);
    $check(array_map(static fn (array $t) => [$t['name'], $t['points']], $view) === [['Vergeltung', 31], ['Heilig', 10], ['Schutz', 0]], 'view: most points first, empty tree last');
    $grid = $view[0]['grid'];
    $check(count($grid['talents']) === 17 && array_sum(array_column($grid['talents'], 'rank')) === 31, 'view: 17 talents, 31 points');
    $byName = array_column($grid['talents'], null, 'name');
    $check($byName['Abwehr']['state'] === 'full' && $byName['Abwehr']['rank'] === 5 && $byName['Abwehr']['next'] === null
        && $byName['Abwehr']['current'] === 'Erhöht Eure Parierchance um 5%.' && $byName['Abwehr']['area'] === '1 / 2', 'view: full talent');
    $check($byName['Segnung']['state'] === 'empty' && $byName['Segnung']['current'] === null && $byName['Segnung']['next'] !== null, 'view: empty talent shows the first rank');
    $check(in_array('partial', array_column($grid['talents'], 'state'), true), 'view: partial talent');
    $check(str_contains((string)$byName['Abwehr']['iconUrl'], 'key=spell-20060'), 'view: icon URL');
    $check($byName['Entfesselter Zorn']['requires'] === 'Buße', 'view: requirement by name');
    $check(count($grid['links']) === 2 && array_unique(array_column($grid['links'], 'vertical')) === [true], 'view: two vertical links');
    $holy = array_column($view, null, 'name')['Heilig']['grid']['links'];
    $check(count(array_filter($holy, static fn (array $l) => !$l['vertical'])) === 1, 'view: horizontal link in Holy');
    $check(array_sum(array_column($view[2]['grid']['talents'], 'rank')) === 0, 'view: empty tree without ranks');

    // Bausteine rendern: Panels wie auf der Charakterseite und in der Bewerbung
    $data = ArmoryData::fromResponses(['profile' => $load('armory-profile-m01.json'), 'specializations' => $load('armory-specializations-m01.json')]);
    $html = WCF::getTPL()->render('wcf', '__lootAndOrderArmoryPanels', ['armory' => $data] + ArmoryView::variables($data, []));
    $check(substr_count($html, 'class="lootAndOrderTalentTree"') === 3 && substr_count($html, '<details') === 1, 'template: three trees, one collapsed');
    $check(substr_count($html, 'data-armory-tooltip="lootAndOrderTalentTip-') === 51 && substr_count($html, '<template id="lootAndOrderTalentTip-') === 51, 'template: 51 talents with tooltip');
    preg_match_all('~<template id="([^"]+)"~', $html, $m);
    $check(count(array_unique($m[1])) === count($m[1]), 'template: tooltip IDs unique');
    $check(str_contains($html, '5/5') && !str_contains($html, 'dataList lootAndOrderArmory__talents'), 'template: ranks instead of the old list');

    // Stand von vor 0.27.0 (ohne Ränge): bisherige Liste, kein Baum
    $old = $data;
    foreach ($old['talents'] as &$t) {
        unset($t['ranks']);
    }
    unset($t);
    $html = WCF::getTPL()->render('wcf', '__lootAndOrderArmoryPanels', ['armory' => $old] + ArmoryView::variables($old, []));
    $check(!str_contains($html, 'lootAndOrderTalentTree') && str_contains($html, 'dataList lootAndOrderArmory__talents'), 'template: data before 0.27.0 keeps the list');

    // 5) Patch: Baum passt nicht mehr → nur Punkte, vorgemerkt, aber höchstens einmal je Tag
    $changed = $talentsM01;
    $changed[1]['ranks'][1] = 1;
    $changed[1]['points'] = 32;
    $view = ArmoryView::talentTrees($changed);
    $check($view[0]['name'] === 'Vergeltung' && $view[0]['grid'] === null && $view[1]['grid'] !== null, 'mismatch: points only for this tree');
    $check(TalentTreeRefresh::getCandidates($locale, $now, 9) === [], 'mismatch: fetched today, not marked again');
    $exec("UPDATE wcf1_lootandorder_talent_tree SET lastAttempt = ? WHERE specializationID = 184", [$now - TalentTreeRefresh::OUTDATED_RETRY - 1]);
    ArmoryView::talentTrees($changed);
    $check(TalentTreeRefresh::getCandidates($locale, $now, 9) === [184], 'mismatch: marked for the next run');
    $check(TalentTreeRefresh::getTrees([184]) !== [], 'mismatch: stored tree stays until then');
    TalentTreeRefresh::run($client, $now, $noClock);
    $check(TalentTreeRefresh::getCandidates($locale, $now, 9) === [], 'mismatch: fetched again');

    // 6) Fehler: unbrauchbare Antwort, HTTP 500, Drosselung
    $later = $now + TalentTreeRefresh::MAX_AGE + 1;
    $check(count(TalentTreeRefresh::getCandidates($locale, $later, 99)) === 27, 'after 29 days: all trees due');
    // 101 Talente in den sechs echten Bäumen, 21 Kopien mit je 17
    $check(TalentTreeRefresh::getProgress($locale, $later)['iconsMissing'] === 101 + 21 * 17, 'after 29 days: all icons due (' . TalentTreeRefresh::getProgress($locale, $later)['iconsMissing'] . ')');
    $mode['broken'] = [594];
    $mode['failing'] = '~/playable-specialization/267$~';
    $status = TalentTreeRefresh::run($client, $later, $noClock);
    $check($status['result'] === 'error' && $status['checked'] === 9 && $status['updated'] === 7 && $status['message'] !== '', 'errors: 7 of 9 stored (' . json_encode($status) . ')');
    $check(count(TalentTreeRefresh::getTrees([594, 267])) === 2, 'errors: old trees stay');
    $next = TalentTreeRefresh::getCandidates($locale, $later, 99);
    $check(!in_array(594, $next, true) && !in_array(267, $next, true) && count($next) === 18, 'errors: failed trees wait');
    $next = TalentTreeRefresh::getCandidates($locale, $later + TalentTreeRefresh::ERROR_RETRY_AFTER + 1, 99);
    $check(array_slice($next, -2) === [594, 267], 'errors: again after 10 minutes, behind the others');
    $mode['broken'] = [];
    $mode['failing'] = '';
    $mode['throttle'] = '/data/wow/talent-tree/';
    $requests = [];
    $status = TalentTreeRefresh::run($client, $later, $noClock);
    $check($status['result'] === 'throttled' && $status['checked'] === 0 && $count('/data/wow/media/') === 0, 'throttled at the index: run ends');
    $check(count(TalentTreeRefresh::getCandidates($locale, $later, 99)) === 18, 'throttled: no failed attempt counted');
    $unthrottle();
    $mode['throttle'] = '';
    $mode['indexStatus'] = 404;
    $status = TalentTreeRefresh::run($client, $later, $noClock);
    $check($status['result'] === 'error' && $status['updated'] === 0 && $status['checked'] === 9, 'index missing: counted as failures, no exception');
    $mode['indexStatus'] = 200;

    // 7) Symbole: ohne Symbol höchstens ein Versuch je Tag; nach HTTP 500 nach einer Stunde; Drosselung zählt nicht
    $exec("DELETE FROM wcf1_lootandorder_armory_image");
    $exec("UPDATE wcf1_lootandorder_talent_tree SET lastIconAttempt = 0, lastFetch = ?, failures = 0", [$later]);
    $mode['noIcon'] = [20060];
    TalentTreeRefresh::run($client, $later, $noClock);
    TalentTreeRefresh::run($client, $later, $noClock);
    $check(!isset(TalentTreeRefresh::getIconCandidates($later, 99)[184]), 'icon missing at Blizzard: tree not asked again today');
    $check(TalentTreeRefresh::getIconCandidates($later + TalentTreeRefresh::ICON_RETRY, 99)[184] === [20060], 'icon missing at Blizzard: only this one tomorrow');
    $mode['failing'] = '~/media/spell/~';
    $status = TalentTreeRefresh::run($client, $later, $noClock);
    $check($status['result'] === 'error' && $status['icons'] === 0, 'icons: HTTP 500 reported');
    $check(!isset(TalentTreeRefresh::getIconCandidates($later, 99)[134]) && isset(TalentTreeRefresh::getIconCandidates($later + TalentTreeRefresh::ICON_ERROR_RETRY, 99)[134]), 'icons: again after an hour');
    $mode['failing'] = '';
    $mode['throttle'] = '/data/wow/media/spell/';
    $before = TalentTreeRefresh::getIconCandidates($later, 99);
    $status = TalentTreeRefresh::run($client, $later, $noClock);
    $check($status['result'] === 'throttled' && TalentTreeRefresh::getIconCandidates($later, 99) === $before, 'icons: throttling does not count');
    $unthrottle();
    $mode['throttle'] = '';

    // 8) Zeitbudget und Sprachwechsel
    $ticks = [0.0, 25.0];
    $requests = [];
    $exec("UPDATE wcf1_lootandorder_talent_tree SET lastFetch = 0, lastAttempt = 0 WHERE specializationID = 184");
    $status = TalentTreeRefresh::run($client, $later, static function () use (&$ticks): float { return array_shift($ticks) ?? 25.0; });
    $check($status['updated'] === 1 && $count('/data/wow/media/') === 0, 'time budget spent: no icons');
    $check(count(TalentTreeRefresh::getCandidates('en_US', $later, 99)) === 27, 'forum language changed: all trees due');
    $check(TalentTreeRefresh::getProgress('en_US', $later)['loaded'] === 0, 'forum language changed: progress');

    // 9) Bildschlüssel
    $check(ArmoryImages::isValidKey('spell-1311074') && !ArmoryImages::isValidKey('spell-0') && !ArmoryImages::isValidKey('spell-1-x') && !ArmoryImages::isValidKey('spells-1'), 'image keys');
    $check(GameData::classOfSpecialization(184) === 2 && GameData::classOfSpecialization(1) === null, 'class of a specialization');
} finally {
    $db->rollBackTransaction();
    foreach ($savedRegistry as $field => $value) {
        $value === null
            ? $registry->delete('de.pf90.lootandorder.roster', $field)
            : $registry->set('de.pf90.lootandorder.roster', $field, $value);
    }
}

$completed = true;
echo "talent-tree-refresh-test: {$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
