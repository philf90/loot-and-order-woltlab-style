<?php
// Integrationstest für das Gildenfoto (Roster 0.27.0): GuildPhoto, Box und die Maße der Figuren in
// ArmoryImages::storeCharacterImages(), gegen eine lokale Testinstanz mit installiertem Roster-Paket. Aufruf als
// Webserver-Benutzer:  php tests/roster/guild-photo-test.php /var/www/wsc
// Läuft in einer Transaktion, die am Ende zurückgerollt wird. Keine Anfrage an Blizzard. Nur für lokale Testinstanzen.
declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use wcf\data\box\Box;
use wcf\system\box\LootAndOrderGuildPhotoBoxController;
use wcf\system\lootandorder\ArmoryImages;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\GuildPhoto;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
if ($wscDir === '' || !is_file($wscDir . '/global.php')) {
    fwrite(STDERR, "usage: php tests/roster/guild-photo-test.php <wsc-dir>\n");
    exit(2);
}
chdir($wscDir);
$completed = false;
register_shutdown_function(static function () use (&$completed): void {
    if (!$completed) {
        fwrite(STDERR, "guild-photo-test: aborted before the summary\n");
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
$db = WCF::getDB();
$exec = static fn (string $sql, array $params = []) => $db->prepare($sql)->execute($params);
$scalar = static function (string $sql, array $params = []) use ($db) {
    $statement = $db->prepare($sql);
    $statement->execute($params);

    return $statement->fetchSingleColumn();
};
$next = 910000;
$add = static function (string $name, ?int $rank, int $level, bool $image = true, ?int $width = 400, string $region = 'eu') use (&$next, $exec, $scalar): int {
    $next++;
    $exec(
        "INSERT INTO wcf1_lootandorder_character (region, blizzardCharacterID, slug, name, level, classID, raceID, faction, guildRank, lastUpdate, time)
         VALUES (?, ?, ?, ?, ?, 1, 2, 'HORDE', ?, ?, ?)",
        [$region, $next, "photo-{$next}", $name, $level, $rank, TIME_NOW, TIME_NOW]
    );
    $id = (int)$scalar("SELECT characterID FROM wcf1_lootandorder_character WHERE blizzardCharacterID = ?", [$next]);
    if ($image) {
        $exec(
            "INSERT INTO wcf1_lootandorder_armory_image (imageKey, characterID, mimeType, data, width, height, time) VALUES (?, ?, 'image/webp', 'x', ?, ?, ?)",
            ["character-{$id}-main", $id, $width, $width === null ? null : 700, TIME_NOW]
        );
    }

    return $id;
};
$names = static fn (array $photo): array => array_map(static fn (array $f) => $f['character']->name, $photo['figures']);
$can = static function (bool $value): void {
    // Gruppenrecht dieser Anfrage
    $session = WCF::getSession();
    $property = new ReflectionProperty($session, 'groupData');
    $session->getPermission('user.lootandorder.canViewRoster');
    $data = $property->getValue($session);
    $data['user.lootandorder.canViewRoster'] = $value ? 1 : 0;
    $property->setValue($session, $data);
};
$box = Box::getBoxByIdentifier('de.pf90.lootandorder.roster.GuildPhoto');
$content = static function () use ($box): string {
    $controller = new LootAndOrderGuildPhotoBoxController();
    $controller->setBox($box);

    return (string)$controller->getContent();
};

$db->beginTransaction();
try {
    $exec("DELETE FROM wcf1_lootandorder_character");
    $exec("DELETE FROM wcf1_lootandorder_armory_image");
    $check($box !== null && $box->boxID > 0 && $box->position === 'contentBottom', 'box installed below the content');
    $pages = $db->prepare("SELECT p.identifier FROM wcf1_box_to_page btp INNER JOIN wcf1_page p ON p.pageID = btp.pageID WHERE btp.boxID = ? AND btp.visible = 1 ORDER BY p.identifier");
    $pages->execute([$box->boxID]);
    $check(!$box->visibleEverywhere && $pages->fetchAll(PDO::FETCH_COLUMN) === ['com.woltlab.wcf.Dashboard', 'de.pf90.lootandorder.roster.Roster'], 'box on dashboard and roster only');

    $can(true);
    $check(GuildPhoto::get('eu') === ['figures' => [], 'more' => 0, 'levels' => 0] && $content() === '', '0 characters: no box');
    $add('Berta', 2, 20);
    $check($content() === '', '1 character: no box');
    $add('Anton', 2, 30);
    $photo = GuildPhoto::get('eu');
    $check($names($photo) === ['Anton', 'Berta'] && $photo['levels'] === 50 && $photo['more'] === 0, '2 characters: same rank, higher level first');
    $html = $content();
    $check(substr_count($html, '<img ') === 2 && substr_count($html, 'alt=""') === 2 && substr_count($html, '<li>') === 2, 'box: two figures, two names');
    $check((bool)preg_match('~style="left: \d+\.\d\d%; bottom: \d+\.\d\d%; width: \d+\.\d\d%; z-index: \d+"~', $html), 'box: places with a decimal point');
    $check(str_contains($html, '50') && !str_contains($html, 'wcf.lootandorder'), 'box: caption, no missing phrase');

    // Auswahl: ohne Bild, Bild ohne Maße, ausgetreten, andere Region
    $leader = $add('Gerda', 0, 10);
    $add('Ohnebild', 0, 60, false);
    $old = $add('Altbild', 0, 60, true, null);
    $add('Weg', null, 60);
    $add('Uebersee', 0, 60, true, 400, 'us');
    $photo = GuildPhoto::get('eu');
    $check($names($photo) === ['Gerda', 'Anton', 'Berta'], 'rank before level; no picture, no size, left the guild, other region: missing');
    $check($photo['more'] === 2, 'members without a figure count as further ones');

    // Mains zuerst
    $userID = (int)$scalar("SELECT MIN(userID) FROM wcf1_user");
    $main = $add('Hauptmann', 7, 5);
    $exec("INSERT INTO wcf1_lootandorder_character_to_user (characterID, userID, verification, isMain, time) VALUES (?, ?, 'battlenet', 1, ?), (?, ?, 'battlenet', 0, ?)", [$main, $userID, TIME_NOW, $leader, $userID, TIME_NOW]);
    $check($names(GuildPhoto::get('eu')) === ['Hauptmann', 'Gerda', 'Anton', 'Berta'], 'mains first');

    // wachsende Gilde: höchstens 15 Figuren
    for ($i = 0; $i < 36; $i++) {
        $add(sprintf('M%02d', $i), 9, 1);
    }
    $photo = GuildPhoto::get('eu');
    $check(count($photo['figures']) === 15 && $names($photo)[0] === 'Hauptmann' && $names($photo)[14] === 'M10', '42 members: 15 figures');
    $check($photo['more'] === 27, '42 members: 27 further ones (' . $photo['more'] . ')');
    $html = $content();
    $check(substr_count($html, '<img ') === 15 && substr_count($html, '<li>') === 16 && str_contains($html, '27'), 'box: 15 figures, link for the others');

    // ohne Recht: nichts
    $can(false);
    $controller = new LootAndOrderGuildPhotoBoxController();
    $controller->setBox($box);
    $check((string)$controller->getContent() === '' && !$controller->hasLink(), 'without permission: no content, no link');
    $can(true);

    // Bild von vor 0.27.0 ohne Maße: der nächste Armory-Abruf lädt es neu, auch wenn es jünger als 24 Stunden ist
    $image = imagecreatetruecolor(160, 120);
    imagealphablending($image, false);
    imagesavealpha($image, true);
    imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
    imagefilledrectangle($image, 60, 20, 99, 99, imagecolorallocate($image, 200, 0, 0));
    ob_start();
    imagepng($image);
    $png = (string)ob_get_clean();
    $loaded = [];
    $client = new BlizzardApiClient();
    (new ReflectionProperty(BlizzardApiClient::class, 'httpClient'))->setValue($client, new Client(['handler' => HandlerStack::create(
        static function ($request) use (&$loaded, $png) {
            $loaded[] = basename($request->getUri()->getPath());

            return Create::promiseFor(new Response(200, ['Content-Type' => 'image/png'], $png));
        }
    )]));
    $media = ['avatar' => null, 'main' => 'https://render.worldofwarcraft.com/forever-eu/character/0000/000/900001-main-raw.png'];
    ArmoryImages::storeCharacterImages($client, $old, $media, TIME_NOW);
    $check($loaded === ['900001-main-raw.png'], 'picture without size: loaded again');
    $check((int)$scalar("SELECT width FROM wcf1_lootandorder_armory_image WHERE imageKey = ?", ["character-{$old}-main"]) > 0
        && (int)$scalar("SELECT height FROM wcf1_lootandorder_armory_image WHERE imageKey = ?", ["character-{$old}-main"]) > (int)$scalar("SELECT width FROM wcf1_lootandorder_armory_image WHERE imageKey = ?", ["character-{$old}-main"]), 'size of the cropped figure stored');
    ArmoryImages::storeCharacterImages($client, $old, $media, TIME_NOW);
    $check(count($loaded) === 1, 'picture with size: not loaded again within 24 hours');
    $check($names(GuildPhoto::get('eu'))[1] === 'Altbild', 'then it is on the photo');
} finally {
    $db->rollBackTransaction();
}

$completed = true;
echo "guild-photo-test: {$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
