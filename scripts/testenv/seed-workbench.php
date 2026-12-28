<?php
// Testdaten für Werkbank, „Marktpreise“ und „Spielstatus“ (Roster 0.30.0) auf einer LOKALEN Testinstanz, nach seed-guild-hall.php:
//   sudo -u www-data php scripts/testenv/seed-workbench.php /var/www/wsc
// Ab 0.31.0 dazu Gegenstände, die nur im Auktionshaus stehen: ohne Bezug zur Gilde, als Variante, ohne Namen, nicht mehr angeboten.
// Sieben Rezepte mit erfundenen Preisen, gerechnet mit MarketPrices, bekannt bei Charakteren aus seed-guild-hall.php; Symbole als farbige
// Flächen. Schreibt dauerhaft und LEERT vorher Rezepte und Preise des Roster-Pakets. Nie gegen eine Instanz mit echten Daten.
declare(strict_types=1);

use wcf\system\lootandorder\CharacterArmory;
use wcf\system\lootandorder\MarketPrices;
use wcf\system\registry\RegistryHandler;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
if ($wscDir === '' || !is_file($wscDir . '/global.php')) {
    fwrite(STDERR, "usage: php scripts/testenv/seed-workbench.php <wsc-dir>\n");
    exit(2);
}
chdir($wscDir);
require $wscDir . '/global.php';

$exec = static fn (string $sql, array $params = []) => WCF::getDB()->prepare($sql)->execute($params);
foreach (['recipe_value', 'market_item', 'character_recipe', 'recipe'] as $table) {
    $exec("DELETE FROM wcf1_lootandorder_{$table}");
}
$icon = static function (string $key, int $hue) use ($exec): void {
    $image = imagecreatetruecolor(56, 56);
    imagefill($image, 0, 0, imagecolorallocate($image, 60 + $hue * 37 % 180, 60 + $hue * 91 % 180, 60 + $hue * 53 % 180));
    ob_start();
    imagejpeg($image);
    $exec(
        "REPLACE INTO wcf1_lootandorder_armory_image (imageKey, characterID, mimeType, data, width, height, time) VALUES (?, NULL, 'image/jpeg', ?, 56, 56, ?)",
        [$key, ob_get_clean(), TIME_NOW]
    );
};

// Gegenstand => Stückpreis => Stücke
$offers = [
    601 => [120 => 40, 150 => 5000], 602 => [2050 => 3, 2100 => 900], 603 => [35 => 12000], 2842 => [935 => 400], 3577 => [1480 => 90],
    3859 => [2214 => 60], 4306 => [204 => 8000],
    901 => [19500 => 1, 21000 => 24], 902 => [1374 => 440], 903 => [30000 => 142], 904 => [90000 => 3], 905 => [700 => 30], 907 => [40 => 77],
];
$prices = new MarketPrices($offers);
$names = [
    601 => 'Kupferbarren', 602 => 'Moosachat', 603 => 'Rauer Schleifstein', 604 => 'Seltene Schuppe', 2842 => 'Silberbarren', 3577 => 'Goldbarren', 3859 => 'Stahlbarren',
    4306 => 'Seidenstoff', 2450 => 'Wilddornrose',
];
$useCount = array_fill_keys(array_keys($names), 0);
$characters = [];
$statement = WCF::getDB()->prepare("SELECT name, characterID FROM wcf1_lootandorder_character");
$statement->execute();
while ($row = $statement->fetchArray()) {
    $characters[$row['name']] = $row['characterID'];
}
// ID, Rezept, Gegenstand, Gegenstands-ID, Menge, Qualität, Beruf, Reagenzien, Charaktere
foreach ([
    [9001, 'Schwerer Kupferschlägel', 'Schwerer Kupferschlägel', 901, 1, 'UNCOMMON', 164, [601 => 12, 603 => 2], ['Tharok', 'Zinji']],
    [9002, 'Kräutergebackenes Ei', 'Kräutergebackenes Ei', 902, 1, 'COMMON', 185, [603 => 1], ['Tharok', 'Zinji', 'Vela', 'Ysra', 'Murgan']],
    [9003, 'Veredelter Mithrilzylinder', 'Veredelter Mithrilzylinder', 903, 1, 'RARE', 202, [602 => 5, 3577 => 1], ['Halka']],
    [9004, 'Großer Umhang der wandernden Händler aus Orgrimmar', 'Großer Umhang der wandernden Händler aus Orgrimmar', 904, 1, 'EPIC', 197, [4306 => 20], ['Vela']],
    [9005, 'Goldener Ring', 'Goldener Ring', 905, 1, 'COMMON', 164, [3577 => 2, 2842 => 1], ['Tharok']],
    [9006, 'Waffe - Schwaches Schlagen', '', 0, 0, '', 333, [602 => 2, 604 => 1], ['Ysra']],
    [9007, 'Armschiene - Schwache Ausdauer', '', 0, 0, '', 333, [602 => 1], ['Ysra']],
] as [$id, $name, $item, $itemID, $quantity, $quality, $profession, $materials, $knownBy]) {
    $reagents = [];
    foreach ($materials as $material => $count) {
        $reagents[] = ['id' => $material, 'name' => $names[$material], 'quantity' => $count];
        $useCount[$material]++;
    }
    $exec("INSERT INTO wcf1_lootandorder_recipe (recipeID, professionID, name, craftedItemID, craftedItemName, craftedQuantity, reagents, isCraftable, locale, status, lastFetch, craftedItemTooltip)
           VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, 'ok', ?, ?)", [
        $id, $profession, $name, $itemID, $item, $quantity, json_encode($reagents), CharacterArmory::getLocale(), TIME_NOW,
        $quality !== '' ? json_encode(['name' => $item, 'quality' => $quality]) : null,
    ]);
    foreach ($knownBy as $character) {
        $exec("INSERT INTO wcf1_lootandorder_character_recipe (characterID, recipeID, professionID, time) VALUES (?, ?, ?, ?)", [$characters[$character], $id, $profession, TIME_NOW]);
    }
    $exec(
        "INSERT INTO wcf1_lootandorder_recipe_value (recipeID, materialCost, marketPrice, difference, offers) VALUES (?, ?, ?, ?, ?)",
        [$id, ...array_values($prices->getRecipeValue($reagents, $itemID, $quantity))]
    );
    if ($itemID !== 0) {
        $icon("item-{$itemID}", $itemID);
    }
}
foreach ($names as $itemID => $name) {
    $exec(
        "INSERT INTO wcf1_lootandorder_market_item (itemID, name, quality, recipeCount, price, quantity, lastNameFetch) VALUES (?, ?, 'COMMON', ?, ?, ?, UNIX_TIMESTAMP())",
        [$itemID, $name, $useCount[$itemID], $prices->getPrice($itemID), $prices->getQuantity($itemID)]
    );
    if ($itemID !== 604) {
        $icon("item-{$itemID}", $itemID);
    }
}
// Nummer, Name, Qualität, Preis, Stücke, Preis und Stücke der Varianten, Name gesucht
foreach ([
    [901, 'Schwerer Kupferschlägel', 'UNCOMMON', 19500, 25, 12000, 4, 1],
    [902, 'Kräutergebackenes Ei', 'COMMON', 1374, 440, null, 0, 1],
    [903, 'Veredelter Mithrilzylinder', 'RARE', 30000, 142, null, 0, 1],
    [904, 'Großer Umhang der wandernden Händler aus Orgrimmar', 'EPIC', 90000, 3, null, 0, 1],
    [905, 'Goldener Ring', 'COMMON', 700, 30, null, 0, 1],
    [907, 'Kupferrute', 'COMMON', 40, 77, null, 0, 1],
    [951, 'Kupfererz', 'COMMON', 185, 6112, null, 0, 1],
    [952, 'Kupferne Kettenrüstung', 'UNCOMMON', null, 0, 440, 39, 1],
    [953, 'Bauplan: Kupfermodulator', 'POOR', 400970, 9, null, 0, 1],
    [954, '', '', 500, 2, null, 0, 1],
    [955, '', '', 600, 2, null, 0, 0],
    [956, 'Kupferhelm von gestern', 'COMMON', null, 0, null, 0, 1],
] as [$itemID, $name, $quality, $price, $quantity, $variantPrice, $variantQuantity, $lastNameFetch]) {
    $exec(
        "INSERT INTO wcf1_lootandorder_market_item (itemID, name, quality, price, quantity, variantPrice, variantQuantity, lastNameFetch) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
        [$itemID, $name, $quality, $price, $quantity, $variantPrice, $variantQuantity, $lastNameFetch * TIME_NOW]
    );
    if ($itemID !== 953) {
        $icon("item-{$itemID}", $itemID);
    }
}
foreach ([1, 3, 5, 7, 8, 11] as $classID) {
    $icon("class-{$classID}", $classID);
}

$status = ['time' => TIME_NOW, 'result' => 'ok', 'message' => ''];
$registry = RegistryHandler::getInstance();
$registry->set('de.pf90.lootandorder.roster', 'marketRefresh', json_encode($status + [
    'icons' => 0, 'auctions' => 286749, 'dataTime' => TIME_NOW - 1500, 'houseID' => 114, 'houseName' => 'Auktionshaus der Horde', 'basis' => '', 'modified' => [null, null],
]));
$registry->set('de.pf90.lootandorder.roster', 'rulesetStatus', json_encode($status + [
    'dataTime' => TIME_NOW - 600, 'rulesetID' => 2, 'name' => 'Normal', 'type' => 'UP', 'label' => 'Verfügbar',
]));
echo "seed-workbench: ok\n";
