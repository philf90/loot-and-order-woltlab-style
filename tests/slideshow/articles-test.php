<?php
// Box „Artikel-Slideshow“ auf einer LOKALEN Testinstanz (Stub oder Plugin installiert): neue Artikel erscheinen ohne weiteres Zutun,
// nichts Unveröffentlichtes, nur lesbare Kategorien, Ausgabe maskiert.
//   sudo -u www-data php tests/slideshow/articles-test.php /var/www/wsc
// Schreibt dauerhaft (Artikel, Kategorie, Medien). Nie gegen eine Instanz mit echten Daten.
declare(strict_types=1);

use wcf\data\article\Article;
use wcf\data\article\ArticleAction;
use wcf\data\article\ArticleEditor;
use wcf\data\article\category\ArticleCategory;
use wcf\data\box\Box;
use wcf\data\category\CategoryAction;
use wcf\data\media\MediaEditor;
use wcf\data\object\type\ObjectTypeCache;
use wcf\data\user\User;
use wcf\system\cache\builder\CategoryACLOptionCacheBuilder;
use wcf\system\category\CategoryHandler;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
if ($wscDir === '' || !is_file($wscDir . '/global.php')) {
    fwrite(STDERR, "usage: php tests/slideshow/articles-test.php <wsc-dir>\n");
    exit(2);
}
chdir($wscDir);
require $wscDir . '/global.php';

// Bei einem Fehler gibt der Core eine Fehlerseite aus und beendet den Prozess mit 0
$completed = false;
register_shutdown_function(static function () use (&$completed): void {
    if (!$completed) {
        echo "\nslideshow: FAILED (abgebrochen)\n";
        exit(1);
    }
});

$failed = $count = 0;
$ok = static function (string $label, bool $good, string $detail = '') use (&$failed, &$count): void {
    $count++;
    if (!$good) {
        $failed++;
        echo "FAIL {$label}" . ($detail === '' ? '' : ": {$detail}") . "\n";
    }
};

$admin = new User(1);
WCF::getSession()->changeUser($admin, true);
$category = current(CategoryHandler::getInstance()->getCategories(ArticleCategory::OBJECT_TYPE_NAME));
$minute = 0;
$create = static function (string $title, array $data = [], array $content = []) use ($admin, $category, &$minute): int {
    $result = (new ArticleAction([], 'create', [
        'data' => $data + [
            'time' => TIME_NOW - 86400 + 60 * ++$minute,
            'categoryID' => $category->categoryID,
            'publicationStatus' => Article::PUBLISHED,
            'publicationDate' => 0,
            'enableComments' => 1,
            'userID' => $admin->userID,
            'username' => $admin->username,
            'isMultilingual' => 0,
            'hasLabels' => 0,
        ],
        'content' => [0 => $content + [
            'title' => $title,
            'teaser' => 'Text zu ' . $title,
            'content' => '<p>Inhalt</p>',
            'imageID' => null,
            'teaserImageID' => null,
        ]],
    ]))->executeAction();

    return $result['returnValues']->articleID;
};
$media = static fn (string $name): int => MediaEditor::create([
    'filename' => $name, 'filesize' => 1, 'fileType' => 'image/jpeg', 'fileHash' => sha1($name), 'uploadTime' => TIME_NOW,
    'userID' => 1, 'username' => 'x', 'isImage' => 1, 'width' => 2172, 'height' => 724,
    'largeThumbnailType' => 'image/jpeg', 'largeThumbnailWidth' => 1200, 'largeThumbnailHeight' => 400, 'largeThumbnailSize' => 1,
])->mediaID;

/** Dashboard als Gast über HTTP, also ohne Caches dieses Prozesses. */
$guest = static function (): array {
    $html = (string)file_get_contents('http://localhost/');
    preg_match('~data-box-identifier="de\.pf90\.lootandorder\.slideshow\.Articles">.*?</ul>~s', $html, $box);
    $box = $box[0] ?? '';
    preg_match_all('~data-id="(\d+)"~', $box, $ids);

    return [array_map('intval', $ids[1]), $box];
};

[$ids, $box] = $guest();
$ok('ohne Artikel keine leere Box', $ids === [] && $box === '', substr($box, 0, 200));

$first = $create('Erster Artikel');
[$ids, $box] = $guest();
$ok('erster Artikel erscheint', $ids === [$first], json_encode($ids));
$ok('Box im gestalteten Rahmen', str_contains((string)file_get_contents('http://localhost/'), 'class="box loSlideshow"'));
$ok('ohne Bild: Titelbild des Stils', (bool)preg_match("~url\('http://localhost/images/[^']+/coverPhoto\.\w+'\)~", $box), substr($box, 0, 1500));
$ok('Text und Knopf', str_contains($box, '<p>Text zu Erster Artikel</p>') && preg_match('~>\s*(Artikel lesen|Read article)\s*</a>~', $box) === 1);

$ok('Skript für die Höhe: Datei erreichbar, Bezug zur Liste', (static function (): bool {
    $html = (string)file_get_contents('http://localhost/');

    return preg_match('~<script defer src="([^"]+/js/lootandorder/slideshow\.js\?v=\d+)" data-slideshow="(\w+)">~', $html, $m) === 1
        && str_contains($html, '<ul id="' . $m[2] . '"') && str_contains((string)file_get_contents($m[1]), 'MutationObserver');
})());

$xss = $create('<img src=x onerror=alert(1)> "A" & \'B\'', [], [
    'teaser' => '', 'content' => '<p>Eins</p><p>Zwei &lt;script&gt;alert(1)&lt;/script&gt; ' . str_repeat('Wort ', 100) . '</p>',
    'imageID' => $media('artikel.jpg'), 'teaserImageID' => $media('teaser.jpg'),
]);
[$ids, $box] = $guest();
$ok('neuer Artikel steht vorn', $ids === [$xss, $first], json_encode($ids));
$ok('Titel und Text maskiert', !str_contains($box, '<img src=x') && !str_contains($box, '<script>alert') && str_contains($box, '&lt;img src=x onerror=alert(1)&gt; &quot;A&quot; &amp;'));
$ok('Text aus dem Inhalt, gekürzt', preg_match('~<p>Eins Zwei &lt;script&gt;.{50,300}Wort…</p>~u', $box) === 1);
$ok('Artikelbild vor Teaserbild, Vorschaugröße', preg_match("~url\('[^']*artikel[^']*thumbnail=large'\)~", $box) === 1 && !str_contains($box, 'teaser-jpg'));
$ok('Link zum Artikel', preg_match('~<a href="[^"]*article/' . $xss . '-~', $box) === 1);

$draft = $create('Entwurf', ['publicationStatus' => Article::UNPUBLISHED]);
$delayed = $create('Geplant', ['publicationStatus' => Article::DELAYED_PUBLICATION, 'publicationDate' => TIME_NOW + 86400]);
$deleted = $create('Gelöscht', ['isDeleted' => 1]);

// zweite Kategorie, für Gäste gesperrt
$internal = (new CategoryAction([], 'create', ['data' => [
    'objectTypeID' => CategoryHandler::getInstance()->getObjectTypeByName(ArticleCategory::OBJECT_TYPE_NAME)->objectTypeID,
    'title' => 'Intern', 'description' => '', 'parentCategoryID' => 0, 'showOrder' => 99, 'time' => TIME_NOW, 'isDisabled' => 0,
]]))->executeAction()['returnValues'];
$aclType = ObjectTypeCache::getInstance()->getObjectTypeByName('com.woltlab.wcf.acl', 'com.woltlab.wcf.article.category');
$statement = WCF::getDB()->prepare("INSERT INTO wcf1_acl_option_to_group (optionID, objectID, groupID, optionValue)
    SELECT optionID, ?, ?, 0 FROM wcf1_acl_option WHERE objectTypeID = ? AND optionName = 'canReadArticle'");
$statement->execute([$internal->categoryID, 1, $aclType->objectTypeID]);
$ok('Sperre angelegt', $statement->getAffectedRows() === 1);
CategoryACLOptionCacheBuilder::getInstance()->reset();
// erst danach verschieben: dieser Prozess kennt die neue Kategorie noch nicht
(new ArticleEditor(new Article($create('Internes'))))->update(['categoryID' => $internal->categoryID]);
[$ids] = $guest();
$ok('Gast: kein Entwurf, nichts Geplantes, Gelöschtes, Gesperrtes', $ids === [$xss, $first], json_encode($ids));

$news = [];
foreach (range(1, 5) as $i) {
    $news[] = $create('News ' . $i);
}
[$ids] = $guest();
$ok('die fünf neuesten, neueste zuerst', $ids === array_reverse($news), json_encode($ids));

(new ArticleAction([new ArticleEditor(new Article(end($news)))], 'trash'))->executeAction();
[$ids] = $guest();
$ok('gelöschter Artikel verschwindet, der nächste rückt nach', $ids === [$news[3], $news[2], $news[1], $news[0], $xss], json_encode($ids));

// als Administrator: dieselbe Box im Prozess
WCF::getSession()->changeUser(new User(1), true);
$content = Box::getBoxByIdentifier('de.pf90.lootandorder.slideshow.Articles')->getContent();
preg_match_all('~data-id="(\d+)"~', $content, $m);
$ids = array_map('intval', $m[1]);
$ok('Administrator: fünf Slides', count($ids) === 5, json_encode($ids));
$ok('Administrator: keine Entwürfe, Geplanten, Gelöschten', array_intersect($ids, [$draft, $delayed, $deleted, end($news)]) === [], json_encode($ids));

$completed = true;
echo $failed ? "slideshow: {$failed} of {$count} FAILED\n" : "slideshow: {$count} of {$count} OK\n";
exit($failed ? 1 : 0);
