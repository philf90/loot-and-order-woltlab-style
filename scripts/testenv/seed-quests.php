<?php
// Testdaten für Questlinks (Roster 0.33.0) auf einer LOKALEN Testinstanz mit installiertem Roster-Paket, nach seed-items.php:
//   sudo -u www-data php scripts/testenv/seed-quests.php /var/www/wsc
// Kleines Verzeichnis (einige echte Nummern und Namen, Texte erfunden) mit Belohnungen aus seed-items.php, dazu ein Artikel mit Quests im
// Text. Gibt die Adresse des Artikels als JSON aus. Schreibt dauerhaft und LEERT vorher das Verzeichnis der Quests. Nie gegen eine Instanz
// mit echten Daten.
declare(strict_types=1);

use wcf\data\article\Article;
use wcf\data\article\ArticleAction;
use wcf\data\article\category\ArticleCategory;
use wcf\data\cronjob\CronjobEditor;
use wcf\data\user\User;
use wcf\system\category\CategoryHandler;
use wcf\system\html\input\HtmlInputProcessor;
use wcf\system\registry\RegistryHandler;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
if ($wscDir === '' || !is_file($wscDir . '/global.php')) {
    fwrite(STDERR, "usage: php scripts/testenv/seed-quests.php <wsc-dir>\n");
    exit(2);
}
chdir($wscDir);
require $wscDir . '/global.php';

$user = new User(1);
WCF::getSession()->changeUser($user, true);
$exec = static fn (string $sql, array $params = []) => WCF::getDB()->prepare($sql)->execute($params);
$exec("DELETE FROM wcf1_lootandorder_quest_directory");

// Nummer, Name, Gebiet, Art, Angaben
$quests = [
    [801, 'Der "lange" Weg & zurück', 'Steinkrallengebirge', '', [
        'text' => 'Gut, dass Ihr da seid, {name}! Ein {class} vom Volk der {race} kommt mir <räuspert sich> gerade recht. Folgt dem Pfad nach Norden, bis Ihr an …',
        'items' => [['id' => 3577, 'name' => 'Goldbarren'], ['id' => 999001, 'name' => 'Trank ohne Eintrag']],
        'choices' => [['id' => 901, 'name' => 'Kupferner "Schlägel" & Co.'], ['id' => 2849, 'name' => 'Bronzene Axt'], ['id' => 902, 'name' => 'Kupferhelm der alten Welt']],
        'experience' => 1750, 'money' => 24305, 'reputations' => [['name' => 'Orgrimmar', 'value' => 1500]], 'faction' => 'Horde', 'classes' => ['Jäger'],
    ]],
    // offene Quests aus seed-guild-hall.php; 844 fehlt absichtlich im Verzeichnis
    [870, 'Die vergessenen Teiche', 'Brachland', '', ['text' => 'Seht nach den Teichen.', 'experience' => 420], [
        'start' => ['kind' => 'npc', 'id' => 3448, 'name' => 'Tonga Runetotem', 'map' => 1413, 'point' => [52.2, 31.9]],
        'end' => ['kind' => 'npc', 'id' => 3448, 'name' => 'Tonga Runetotem', 'map' => 1413, 'point' => [52.2, 31.9]],
    ]],
    [5728, 'Verborgene Feinde', 'Orgrimmar', 'Dungeon', ['experience' => 900, 'items' => [['id' => 2849, 'name' => 'Bronzene Axt']]]],
    [811, 'Das Geheimnis', 'Winterspring', '', null],
    [812, 'Das Geheimnis', 'Winterspring', '', ['experience' => 725, 'money' => 9000, 'items' => [['id' => 901, 'name' => 'Brosche']]]],
    [813, 'Das Geheimnis', 'Tanaris', 'Elite', null],
    [814, 'Geheim_100%', 'Tanaris', '', null],
    [815, 'Geheim <b>fett</b>', '', 'Schlachtzug', []],
    // aus QuestPlaces, ab 0.35.1 mit geladenen Orten: nur Liste; Abgabe umherlaufend; Beginn je Fraktion verschieden; Abgabe im Dungeon
    [4941, 'Eitriggs Weisheit', 'Orgrimmar', '', ['text' => 'Fragt den Weisen.', 'experience' => 550]],
    [6567, 'Der Champion der Horde', 'Orgrimmar', '', null, [
        'start' => ['kind' => 'npc', 'id' => 4949, 'name' => 'Thrall', 'map' => 1454, 'point' => [31.9, 37.7]],
        'end' => ['kind' => 'npc', 'id' => 10182, 'name' => 'Rexxar', 'map' => 1443, 'point' => [49.0, 75.8]],
    ]],
    [79192, 'Trittsteine', 'Brachland', '', ['experience' => 1950], [
        'start' => ['kind' => 'object', 'id' => 417072, 'name' => 'Nailed Plank', 'map' => 1413, 'point' => [46.4, 73.8]],
        'end' => ['kind' => 'object', 'id' => 424005, 'name' => 'Pocket Litter', 'map' => 1442, 'point' => [40.8, 52.6]],
    ]],
    [3446, 'In die Tiefen', 'Versunkener Tempel', 'Dungeon', null, [
        'start' => ['kind' => 'npc', 'id' => 7771, 'name' => 'Marvon Rivetseeker', 'map' => 1446, 'point' => [52.8, 46.0]],
        'end' => ['kind' => 'object', 'id' => 148836, 'name' => 'Altar of Hakkar', 'classic' => true],
    ]],
    // geladene Orte (ab 0.35.0): Gegenstand als Beginn; zweite Person mit langem Namen
    [883, 'Lakota\'mani', 'Brachland', '', ['experience' => 875], [
        'start' => ['kind' => 'item', 'id' => 2849, 'name' => 'Bronze Axe'],
        'end' => ['kind' => 'npc', 'id' => 3387, 'name' => 'Jorn Skyseer', 'map' => 1413, 'point' => [44.9, 59.1]],
    ]],
    [95183, 'Ein Fluss, zwei Ufer', 'Flusslande', '', ['experience' => 1200], [
        'start' => ['kind' => 'npc', 'id' => 259988, 'name' => 'Gorgegut', 'map' => 2548, 'point' => [69.6, 25.9], 'also' => 'Leonid Barthalomew the Revered'],
        'end' => ['kind' => 'npc', 'id' => 263440, 'name' => 'Hamur', 'map' => 2548, 'point' => [67.2, 21.7], 'classic' => true],
    ]],
];
for ($i = 1; $i <= 25; $i++) {
    $quests[] = [1000 + $i, "Erprobter Botengang {$i}", 'Durotar', '', null];
}
foreach ($quests as $quest) {
    [$id, $name, $area, $type, $details] = $quest;
    $places = isset($quest[5]) ? json_encode($quest[5], JSON_THROW_ON_ERROR) : null;
    $exec(
        "INSERT INTO wcf1_lootandorder_quest_directory (questID, name, areaName, typeName, details, lastSeen, lastFetch, lastAttempt, places) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
        [$id, $name, $area, $type, $details !== null ? json_encode($details, JSON_THROW_ON_ERROR) : null, TIME_NOW, TIME_NOW, TIME_NOW, $places]
    );
}
// kein Hintergrundabruf während des Tests
$exec("UPDATE wcf1_cronjob SET isDisabled = 1 WHERE cronjobName = 'de.pf90.lootandorder.roster.questLinkRefresh'");
CronjobEditor::resetCache();
RegistryHandler::getInstance()->set('de.pf90.lootandorder.roster', 'questLinkRefresh', json_encode([
    'time' => TIME_NOW, 'result' => 'ok', 'message' => '', 'details' => 3, 'icons' => 2, 'dataTime' => TIME_NOW - 600, 'walk' => null,
]));
RegistryHandler::getInstance()->set('de.pf90.lootandorder.roster', 'questPlaceRefresh', json_encode([
    'time' => TIME_NOW, 'result' => 'paused', 'message' => 'HTTP 429 for /downloads/addon-manifest.json', 'pausedUntil' => TIME_NOW + 3600,
    'version' => '2026-12-29.test', 'hash' => '', 'quests' => 39, 'loaded' => 2,
]));

$processor = new HtmlInputProcessor();
$processor->process(
    '<p>Sprecht zuerst über [quest=801]Umweg[/quest], danach folgt [quest=5728]x[/quest].</p>'
    . '<ul><li>[quest=811]x[/quest]</li><li>[quest=814]x[/quest]</li><li>[quest=815]x[/quest]</li></ul>'
    . '<p>Orte: [quest=4941]x[/quest], [quest=6567]x[/quest], [quest=79192]x[/quest], [quest=3446]x[/quest], [quest=883]x[/quest], [quest=95183]x[/quest].</p>'
    . '<blockquote><p>Unbekannt: [quest=999999]Suche nach dem <em>Nirgendwo</em>[/quest]. Falsch: [quest=abc]Text[/quest]. Dazu [item=2849]x[/item].</p></blockquote>',
    'com.woltlab.wcf.article.content',
    0
);
$category = current(CategoryHandler::getInstance()->getCategories(ArticleCategory::OBJECT_TYPE_NAME));
$article = (new ArticleAction([], 'create', [
    'data' => [
        'time' => TIME_NOW - 50, 'categoryID' => $category->categoryID, 'publicationStatus' => Article::PUBLISHED, 'publicationDate' => 0,
        'enableComments' => 1, 'userID' => $user->userID, 'username' => $user->username, 'isMultilingual' => 0, 'hasLabels' => 0,
    ],
    'content' => [0 => [
        'title' => 'Quests im Beitrag', 'teaser' => '', 'content' => '', 'htmlInputProcessor' => $processor, 'imageID' => null, 'teaserImageID' => null,
    ]],
]))->executeAction()['returnValues'];
echo json_encode(['articleID' => $article->articleID, 'url' => (new Article($article->articleID))->getLink()]), "\n";
