<?php
// Testdaten für Gegenstandslinks (Roster 0.32.0) auf einer LOKALEN Testinstanz mit installiertem Roster-Paket:
//   sudo -u www-data php scripts/testenv/seed-items.php /var/www/wsc
// Kleines Verzeichnis (einige echte Nummern, sonst erfunden) mit Werten aus tests/fixtures/blizzard-forever/ und Symbolen als farbigen
// Flächen, dazu ein Artikel mit Gegenständen im Text. Gibt die Adresse des Artikels als JSON aus. Schreibt dauerhaft und LEERT vorher das
// Verzeichnis. Nie gegen eine Instanz mit echten Daten.
declare(strict_types=1);

use wcf\data\article\Article;
use wcf\data\article\ArticleAction;
use wcf\data\article\category\ArticleCategory;
use wcf\data\cronjob\CronjobEditor;
use wcf\data\user\User;
use wcf\system\category\CategoryHandler;
use wcf\system\html\input\HtmlInputProcessor;
use wcf\system\lootandorder\RecipeData;
use wcf\system\registry\RegistryHandler;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
if ($wscDir === '' || !is_file($wscDir . '/global.php')) {
    fwrite(STDERR, "usage: php scripts/testenv/seed-items.php <wsc-dir>\n");
    exit(2);
}
$fixtures = __DIR__ . '/../../tests/fixtures/blizzard-forever/';
$tooltip = static fn (int $id): array => RecipeData::parseItem(json_decode(file_get_contents("{$fixtures}item-{$id}.json"), true, 512, JSON_THROW_ON_ERROR), $id);
chdir($wscDir);
require $wscDir . '/global.php';

$user = new User(1);
WCF::getSession()->changeUser($user, true);
$exec = static fn (string $sql, array $params = []) => WCF::getDB()->prepare($sql)->execute($params);
$exec("DELETE FROM wcf1_lootandorder_item");

// Nummer, Name, Qualität, Quelle, Werte, Symbol
$items = [
    [2849, $tooltip(2849)['name'], 'UNCOMMON', 'forever', $tooltip(2849), true],
    [3577, $tooltip(3577)['name'], 'UNCOMMON', 'forever', $tooltip(3577), true],
    [2679, $tooltip(2679)['name'], 'COMMON', 'forever', $tooltip(2679), true],
    [901, 'Kupferner "Schlägel" & Co.', 'RARE', 'forever', ['name' => 'Kupferner "Schlägel" & Co.', 'quality' => 'RARE', 'qualityName' => 'Rar'], true],
    [902, 'Kupferhelm der alten Welt', 'EPIC', 'classic', null, true],
    [903, 'Kupferkrone', 'LEGENDARY', 'forever', null, false],
    [904, 'Kupferkessel', 'POOR', 'forever', null, false],
    [905, 'Kupfer_100%', 'ARTIFACT', 'forever', null, false],
    [906, 'Kupfer <b>fett</b>', 'HEIRLOOM', 'armory', null, false],
];
for ($i = 1; $i <= 25; $i++) {
    $items[] = [1000 + $i, "Erprobter Stiefel {$i}", 'COMMON', 'classic', null, false];
}
foreach ($items as [$id, $name, $quality, $source, $values, $hasIcon]) {
    $exec(
        "INSERT INTO wcf1_lootandorder_item (itemID, name, quality, source, tooltip, tooltipSource, lastSeen, lastFetch, lastAttempt, lastIconAttempt)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
        [$id, $name, $quality, $source, $values !== null ? json_encode($values, JSON_THROW_ON_ERROR) : null, $values !== null ? 'forever' : '', TIME_NOW, TIME_NOW, TIME_NOW, TIME_NOW]
    );
    $exec("DELETE FROM wcf1_lootandorder_armory_image WHERE imageKey = ?", ["item-{$id}"]);
    if ($hasIcon) {
        $image = imagecreatetruecolor(56, 56);
        imagefill($image, 0, 0, imagecolorallocate($image, 60 + $id * 37 % 180, 60 + $id * 91 % 180, 60 + $id * 53 % 180));
        ob_start();
        imagejpeg($image);
        $exec(
            "INSERT INTO wcf1_lootandorder_armory_image (imageKey, characterID, mimeType, data, width, height, time) VALUES (?, NULL, 'image/jpeg', ?, 56, 56, ?)",
            ["item-{$id}", ob_get_clean(), TIME_NOW]
        );
    }
}
// kein Hintergrundabruf während des Tests
$exec("UPDATE wcf1_cronjob SET isDisabled = 1 WHERE cronjobName = 'de.pf90.lootandorder.roster.itemRefresh'");
CronjobEditor::resetCache();
RegistryHandler::getInstance()->set('de.pf90.lootandorder.roster', 'itemRefresh', json_encode([
    'time' => TIME_NOW, 'result' => 'ok', 'message' => '', 'tooltips' => 3, 'icons' => 5, 'dataTime' => TIME_NOW - 600, 'armoryTime' => TIME_NOW - 600, 'walk' => null,
]));

$processor = new HtmlInputProcessor();
$processor->process(
    '<p>Als Waffe empfehle ich den [item=901]Schlägel[/item], dazu [item=2849]x[/item], [item=3577]x[/item] und [item=902]x[/item].</p>'
    . '<ul><li>[item=903]x[/item]</li><li>[item=904]x[/item]</li><li>[item=905]x[/item]</li><li>[item=906]x[/item]</li></ul>'
    . '<blockquote><p>Unbekannt: [item=999999]Schwert des <em>Nirgendwo</em>[/item]. Falsch: [item=abc]Text[/item] und [item]ohne Nummer[/item].</p></blockquote>',
    'com.woltlab.wcf.article.content',
    0
);
$category = current(CategoryHandler::getInstance()->getCategories(ArticleCategory::OBJECT_TYPE_NAME));
$article = (new ArticleAction([], 'create', [
    'data' => [
        'time' => TIME_NOW - 60, 'categoryID' => $category->categoryID, 'publicationStatus' => Article::PUBLISHED, 'publicationDate' => 0,
        'enableComments' => 1, 'userID' => $user->userID, 'username' => $user->username, 'isMultilingual' => 0, 'hasLabels' => 0,
    ],
    'content' => [0 => [
        'title' => 'Gegenstände im Beitrag', 'teaser' => '', 'content' => '', 'htmlInputProcessor' => $processor, 'imageID' => null, 'teaserImageID' => null,
    ]],
]))->executeAction()['returnValues'];
echo json_encode(['articleID' => $article->articleID, 'url' => (new Article($article->articleID))->getLink()]), "\n";
