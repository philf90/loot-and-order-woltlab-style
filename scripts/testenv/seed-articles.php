<?php
// Drei veröffentlichte Artikel für die Druckprüfung der Artikelkarten (tests/style/media-local.cjs) auf einer LOKALEN Testinstanz:
//   sudo -u www-data php scripts/testenv/seed-articles.php /var/www/wsc
// Schreibt dauerhaft. Nie gegen eine Instanz mit echten Daten.
declare(strict_types=1);

use wcf\data\article\Article;
use wcf\data\article\ArticleAction;
use wcf\data\article\category\ArticleCategory;
use wcf\data\user\User;
use wcf\system\category\CategoryHandler;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
if ($wscDir === '' || !is_file($wscDir . '/global.php')) {
    fwrite(STDERR, "usage: php scripts/testenv/seed-articles.php <wsc-dir>\n");
    exit(2);
}
chdir($wscDir);
require $wscDir . '/global.php';

$user = new User(1);
WCF::getSession()->changeUser($user, true);
$category = current(CategoryHandler::getInstance()->getCategories(ArticleCategory::OBJECT_TYPE_NAME));
if ($category === false) {
    fwrite(STDERR, "seed-articles: no article category\n");
    exit(2);
}
for ($i = 1; $i <= 3; $i++) {
    (new ArticleAction([], 'create', [
        'data' => [
            'time' => TIME_NOW - 10 * 86400 - $i,
            'categoryID' => $category->categoryID,
            'publicationStatus' => Article::PUBLISHED,
            'publicationDate' => 0,
            'enableComments' => 1,
            'userID' => $user->userID,
            'username' => $user->username,
            'isMultilingual' => 0,
            'hasLabels' => 0,
        ],
        'content' => [0 => [
            'title' => 'Testartikel ' . $i,
            'teaser' => 'Testtext für die Druckprüfung der Artikelkarten.',
            'content' => '<p>Testinhalt</p>',
            'imageID' => null,
            'teaserImageID' => null,
        ]],
    ]))->executeAction();
}
echo "seed-articles: 3 articles\n";
