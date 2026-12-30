<?php
// Testdaten für die Karte der Gefährten und den BBCode `karte` (Roster 0.37.0) auf einer LOKALEN Testinstanz, nach seed-guild-hall.php,
// seed-items.php und seed-quests.php:
//   sudo -u www-data php scripts/testenv/seed-companion-map.php /var/www/wsc [Ordner mit <Nummer>.webp]
// Orte zu den offenen Quests aus seed-guild-hall.php (teils erfunden), erfundene Karten (Gitter alle 10 %) für alle Zonen außer Tausend
// Nadeln oder die Bilder aus dem Ordner, und ein Artikel mit dem BBCode um ein Bild aus der Mediathek. Gibt die Adresse des Artikels als
// JSON aus. Schreibt dauerhaft. Nie gegen eine Instanz mit echten Daten.
declare(strict_types=1);

use wcf\data\article\Article;
use wcf\data\article\ArticleAction;
use wcf\data\article\category\ArticleCategory;
use wcf\data\media\MediaEditor;
use wcf\data\user\User;
use wcf\system\category\CategoryHandler;
use wcf\system\html\input\HtmlInputProcessor;
use wcf\system\lootandorder\QuestMaps;
use wcf\system\lootandorder\QuestPlaces;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
if ($wscDir === '' || !is_file($wscDir . '/global.php')) {
    fwrite(STDERR, "usage: php scripts/testenv/seed-companion-map.php <wsc-dir> [maps]\n");
    exit(2);
}
$maps = isset($argv[2]) ? realpath($argv[2]) : null;
chdir($wscDir);
require $wscDir . '/global.php';

$user = new User(1);
WCF::getSession()->changeUser($user, true);

$image = static function (string $label): string {
    $gd = imagecreatetruecolor(1002, 668);
    imagefilledrectangle($gd, 0, 0, 1002, 668, imagecolorallocate($gd, 176, 140, 84));
    $line = imagecolorallocate($gd, 120, 88, 48);
    for ($i = 1; $i < 10; $i++) {
        imageline($gd, $i * 100, 0, $i * 100, 668, $line);
        imageline($gd, 0, $i * 67, 1002, $i * 67, $line);
    }
    imagestring($gd, 5, 480, 320, $label, imagecolorallocate($gd, 40, 24, 8));
    ob_start();
    imagewebp($gd, null, 80);

    return (string)ob_get_clean();
};
QuestMaps::deleteAll();
foreach (QuestPlaces::getMapIDs() as $mapID) {
    if ($mapID !== 1441) {
        $data = $maps !== null ? (string)file_get_contents("{$maps}/{$mapID}.webp") : $image((string)$mapID);
        QuestMaps::store($mapID, ['mimeType' => 'image/webp', 'data' => $data, 'width' => 1002, 'height' => 668], TIME_NOW);
    }
}

// Klassensymbole der Charaktere aus seed-guild-hall.php: einfarbige Quadrate
foreach ([1, 3, 5, 7, 8, 11] as $classID) {
    $gd = imagecreatetruecolor(56, 56);
    imagefill($gd, 0, 0, imagecolorallocate($gd, 60 + $classID * 37 % 180, 60 + $classID * 91 % 180, 60 + $classID * 53 % 180));
    ob_start();
    imagejpeg($gd);
    WCF::getDB()->prepare("REPLACE INTO wcf1_lootandorder_armory_image (imageKey, characterID, mimeType, data, width, height, time) VALUES (?, NULL, 'image/jpeg', ?, 56, 56, ?)")
        ->execute(["class-{$classID}", ob_get_clean(), TIME_NOW]);
}

$npc = static fn (int $id, string $name, ?int $map = null, ?array $point = null): array => ['kind' => 'npc', 'id' => $id, 'name' => $name] + ($map === null ? [] : ['map' => $map] + ($point !== null ? ['point' => $point] : ['several' => true]));
$goal = static fn (int $map, array ...$points): array => ['map' => $map, 'points' => $points];
// Nummer => [Name, Gebiet, Art, Beginn, Abgabe, Ziele]
$quests = [
    870 => ['Die vergessenen Teiche', 'Brachland', '', $npc(3448, 'Tonga Runetotem', 1413, [52.2, 31.9]), $npc(3448, 'Tonga Runetotem', 1413, [52.2, 31.9]), [$goal(1413, [45.0, 22.5], [45.1, 22.5])]],
    // teilt sich die Markierung der Abgabe mit 870
    844 => ['Ebenenschreiter-Bedrohung', 'Brachland', '', null, $npc(3338, 'Sergra Darkthorn', 1413, [52.2, 31.0]), []],
    848 => ['Pilzsporen', 'Brachland', '', null, $npc(3390, 'Apothecary Helbrim', 1413), [$goal(1413, [55.0, 42.0], [54.0, 41.0], [45.2, 23.0])]],
    899 => ['Von Hass zerfressen', 'Brachland', '', null, $npc(3432, 'Mankrik', 1413, [52.0, 31.6]), []],
    1491 => ['Klugheitstränke', 'Die Höhlen des Wehklagens', 'Dungeon', null, $npc(3446, 'Mebok Mizzyrix', 1413, [62.4, 37.6]), [$goal(1413, [47.4, 32.7], [47.9, 33.1])]],
    749 => ['Die überfallene Karawane', 'Mulgore', '', null, $npc(3054, 'Zarlman Two-Moons', 1412, [58.3, 30.8]), [$goal(1412, [60.1, 50.1], [61.2, 49.3], [50.0, 62.5])]],
    756 => ['Thunderhorn-Totem', 'Mulgore', '', null, $npc(2948, 'Mull Thunderhorn', 1412, [46.7, 63.4]), []],
    // Abgabe in einer Zone ohne Karte: dann der Beginn
    5088 => ['Arikara', 'Tausend Nadeln', 'Elite', $npc(10378, 'Magatha', 1412, [99.0, 1.0]), $npc(4452, 'Dorn', 1441, [53.9, 41.5]), []],
    5726 => ['Verborgene Feinde', 'Orgrimmar', '', null, $npc(4949, 'Thrall', 1454, [31.9, 37.8]), []],
    5728 => ['Verborgene Feinde', 'Ragefireabgrund', 'Dungeon', null, $npc(4949, 'Thrall', 1454, [31.9, 37.8]), [$goal(1454, [51.8, 49.6])]],
    5761 => ['Vernichtung der Bestie', 'Ragefireabgrund', 'Dungeon', null, $npc(3216, 'Neeru Fireblade', 1454, [49.5, 50.6]), [$goal(1454, [52.0, 49.8])]],
    914 => ['Anführer der Giftzähne', 'Die Höhlen des Wehklagens', 'Dungeon', null, $npc(5769, 'Nara Wildmane', 1456, [75.6, 31.2]), []],
    // Abgabe im Dungeon: der Beginn aus der Liste im Paket
    5722 => ['Die Suche nach dem verloren gegangenen Ranzen', 'Ragefireabgrund', 'Dungeon', null, $npc(11834, 'Maur Grimmtotem'), []],
    6563 => ["Die Essenz von Aku'mai", 'Blackfathom-Tiefe', 'Dungeon', null, $npc(12736, 'Je\'neu Sancrea', 1440, [11.6, 34.3]), []],
    94309 => ['Handwerksverfügung: Sternengürtel', 'Handwerk', '', null, $npc(1, 'Schreiber', 1411, [52.0, 43.0]), []],
];
$statement = WCF::getDB()->prepare("REPLACE INTO wcf1_lootandorder_quest_directory (questID, name, areaName, typeName, details, lastSeen, lastFetch, lastAttempt, places) VALUES (?, ?, ?, ?, NULL, ?, ?, ?, ?)");
foreach ($quests as $questID => [$name, $area, $type, $start, $end, $goals]) {
    $statement->execute([$questID, $name, $area, $type, TIME_NOW, TIME_NOW, TIME_NOW, json_encode(array_filter(['start' => $start, 'end' => $end, 'goals' => $goals]), JSON_THROW_ON_ERROR)]);
}

// Bild der Mediathek wie im Schlafsack-Guide
$png = imagecreatetruecolor(1000, 460);
imagefilledrectangle($png, 0, 0, 1000, 460, imagecolorallocate($png, 12, 10, 9));
ob_start();
imagepng($png);
$data = (string)ob_get_clean();
$media = MediaEditor::create([
    'filename' => 'station.png', 'filesize' => strlen($data), 'fileType' => 'image/png', 'fileHash' => md5($data), 'uploadTime' => TIME_NOW, 'userID' => 1, 'username' => $user->username,
    'isImage' => 1, 'width' => 1000, 'height' => 460, 'isMultilingual' => 0,
]);
@mkdir(dirname($media->getLocation()), 0777, true);
file_put_contents($media->getLocation(), $data);
$figure = "<figure class=\"image\"><img src=\"\" class=\"woltlabSuiteMedia\" data-media-id=\"{$media->mediaID}\" data-media-size=\"original\" alt=\"Station\"></figure>";

$processor = new HtmlInputProcessor();
$processor->process(
    '<h3>Station 3: Steinkrallengebirge</h3><p>Davor.</p>'
    . "<p>[karte=1442,'40.6/52.4 Lager; 50.9/52.3 Einstieg Bergpfad']</p>{$figure}<p>[/karte]</p><p>Danach.</p>"
    . "<p>Im Satz [karte=1424,'87,3/49,6 \"Wagen\" <&gt;']nur Text[/karte] weiter.</p>"
    . "<p>[karte=1441,'50/50 X']</p><p>Zone ohne Karte</p><p>[/karte]</p>"
    . "<p>[karte=1413,'Unsinn']</p><p>falsche Angabe</p><p>[/karte]</p>"
    . '<p>[karte]ohne Angaben[/karte]</p><p>Quest: [quest=870]x[/quest].</p>',
    'com.woltlab.wcf.article.content',
    0
);
$category = current(CategoryHandler::getInstance()->getCategories(ArticleCategory::OBJECT_TYPE_NAME));
$article = (new ArticleAction([], 'create', [
    'data' => [
        'time' => TIME_NOW - 40, 'categoryID' => $category->categoryID, 'publicationStatus' => Article::PUBLISHED, 'publicationDate' => 0,
        'enableComments' => 1, 'userID' => $user->userID, 'username' => $user->username, 'isMultilingual' => 0, 'hasLabels' => 0,
    ],
    'content' => [0 => [
        'title' => 'Karte im Beitrag', 'teaser' => '', 'content' => '', 'htmlInputProcessor' => $processor, 'imageID' => null, 'teaserImageID' => null,
    ]],
]))->executeAction()['returnValues'];
echo json_encode(['articleID' => $article->articleID, 'mediaID' => $media->mediaID, 'url' => (new Article($article->articleID))->getLink(), 'content' => $processor->getHtml()], JSON_UNESCAPED_SLASHES), "\n";
