<?php
// Logiktest für AuctionReader und MarketPrices (Roster 0.30.0, ohne Datenbank und Netz; Aufbau der Antworten nach docs/blizzard-api-forever.md
// §13, Werte erfunden):
//   php tests/roster/market-prices-test.php packages/roster/files/lib
declare(strict_types=1);

use wcf\system\lootandorder\AuctionReader;
use wcf\system\lootandorder\MarketPrices;

$lib = rtrim($argv[1] ?? '', '/');
foreach (['AuctionReader', 'MarketPrices'] as $class) {
    require $lib . "/system/lootandorder/{$class}.class.php";
}
$checks = $failed = 0;
$check = static function (bool $ok, string $label) use (&$checks, &$failed): void {
    $checks++;
    if (!$ok) {
        $failed++;
        echo "FAIL: {$label}\n";
    }
};
$read = static function (string $json, array $itemIDs, int $size): AuctionReader {
    $reader = new AuctionReader($itemIDs);
    foreach (str_split($json, $size) as $chunk) {
        $reader->write($chunk);
    }
    $reader->finish();

    return $reader;
};
$fails = static function (string $json, int $size = 7) use ($read): bool {
    try {
        $read($json, [10], $size);
    } catch (UnexpectedValueException) {
        return true;
    }

    return false;
};

$links = '{"_links":{"self":{"href":"https://eu.api.blizzard.com/data/wow/ruleset/2/auctions/114?namespace=dynamic-forever-eu"}},';
$auctions = $links . '"auctions":['
    . '{"id":1,"item":{"id":10},"buyout":1000,"quantity":5,"time_left":"LONG"},'
    . '{"id":2,"item":{"id":10},"bid":50,"buyout":1001,"quantity":5,"time_left":"LONG"},'
    // Variante, reines Gebot, nicht gesucht
    . '{"id":3,"item":{"id":10,"bonus_lists":[1],"modifiers":[{"type":9,"value":20}]},"buyout":1,"quantity":1,"time_left":"SHORT"},'
    . '{"id":4,"item":{"id":10},"bid":3,"quantity":1,"time_left":"SHORT"},'
    . '{"id":5,"item":{"id":99},"buyout":7,"quantity":1,"time_left":"SHORT"},'
    . '{"id":6,"item":{"id":11},"buyout":300,"quantity":1,"time_left":"LONG"}'
    . '],"id":114,"name":"Auktionshaus der Horde"}';
$commodities = $links . '"auctions":[{"id":7,"item":{"id":20},"quantity":3,"unit_price":40,"time_left":"LONG"},'
    . '{"id":8,"item":{"id":20},"quantity":10,"unit_price":25,"time_left":"LONG"},'
    . '{"id":9,"item":{"id":20},"quantity":2,"unit_price":40,"time_left":"LONG"}]}';

// Blockgrenzen an jeder Stelle
$expected = [10 => [200 => 5, 201 => 5], 11 => [300 => 1]];
$same = true;
foreach ([...range(1, 60), strlen($auctions)] as $size) {
    $reader = $read($auctions, [10, 11, 12], $size);
    $same = $same && $reader->getOffers() === $expected && $reader->getCount() === 6 && $reader->getHouseName() === 'Auktionshaus der Horde';
}
$check($same, 'gleiche Angebote bei jeder Blockgröße; Stapelpreis aufgerundet, Varianten und Gebote entfallen');
// ab 0.31.0: Übersicht aller Gegenstände, auch der nicht gesuchten, Varianten getrennt
$check($reader->getListings() === [
    10 => ['price' => 200, 'quantity' => 10, 'variantPrice' => 1, 'variantQuantity' => 1],
    99 => ['price' => 7, 'quantity' => 1, 'variantPrice' => null, 'variantQuantity' => 0],
    11 => ['price' => 300, 'quantity' => 1, 'variantPrice' => null, 'variantQuantity' => 0],
], 'Übersicht: günstigster Preis und Stücke je Gegenstand, Varianten getrennt, reine Gebote nicht');
$variants = $read($links . '"auctions":[{"id":1,"item":{"id":10,"context":14},"buyout":90,"quantity":2,"time_left":"LONG"},{"id":2,"item":{"id":10,"bonus_lists":[1]},"buyout":30,"quantity":1,"time_left":"LONG"}],"id":1}', [10], 9);
$check($variants->getOffers() === [] && $variants->getListings() === [10 => ['price' => null, 'quantity' => 0, 'variantPrice' => 30, 'variantQuantity' => 3]], 'nur Varianten: kein Preis des reinen Gegenstands');
$reader = $read($commodities, [20], 11);
$check($reader->getOffers() === [20 => [40 => 5, 25 => 10]] && $reader->getHouseName() === null, 'Handelswaren mit Stückpreis, ohne Hausnamen');

$empty = $read($links . '"id":112,"name":"Leer"}', [10], 9);
$check($empty->getOffers() === [] && $empty->getCount() === 0 && $empty->getHouseName() === 'Leer', 'Haus ohne Angebote: Feld auctions fehlt');
$check($read($links . '"auctions":[],"id":112,"name":"Leer"}', [10], 9)->getCount() === 0, 'leere Liste');
$one = $read($links . '"auctions":[{"id":1,"item":{"id":10},"buyout":8,"quantity":1,"time_left":"LONG"}],"id":1}', [10], 9);
$check($one->getOffers() === [10 => [8 => 1]], 'ein einziges Angebot');

$aborted = true;
foreach (range(1, strlen($auctions) - 1, 3) as $length) {
    $aborted = $aborted && $fails(substr($auctions, 0, $length), 50);
}
$check($aborted, 'abgebrochene Antwort wird an jeder Stelle verworfen');
$check($fails('') && $fails('<html>Wartung</html>') && $fails('null'), 'leer oder kein JSON');
$check($fails($links . '"auctions":[{"id":1,"thing":10,"cost":1},{"id":2,"thing":10,"cost":1}],"id":1}'), 'anderer Aufbau der Angebote');

// Speicher: große Antwort in Blöcken wie vom Netz, 300.000 Angebote (rund 30 MB)
$reader = new AuctionReader(range(1, 500));
$before = memory_get_usage();
memory_reset_peak_usage();
$reader->write($links . '"auctions":[');
$bytes = 0;
for ($i = 1; $i <= 3000; $i++) {
    $chunk = '';
    for ($j = 0; $j < 100; $j++) {
        $chunk .= ($i + $j > 1 ? ',' : '') . '{"id":' . ($i * 100 + $j) . ',"item":{"id":' . (($i * 7 + $j) % 4000 + 1) . '},"buyout":' . ($i % 400 * 50 + 50)
            . ',"quantity":' . ($j % 5 + 1) . ',"time_left":"VERY_LONG"}';
    }
    $bytes += strlen($chunk);
    $reader->write($chunk);
}
$reader->write('],"id":114,"name":"Groß"}');
$reader->finish();
$peak = memory_get_peak_usage() - $before;
$check($reader->getCount() === 300000 && $bytes > 25_000_000, 'große Antwort vollständig gelesen');
$check($peak < 25_000_000, sprintf('Speicher bei %.0f MB Antwort unter 25 MB (%.1f MB)', $bytes / 1e6, $peak / 1e6));

// ohne erkennbare Grenze bleibt der Puffer begrenzt
$reader = new AuctionReader([10]);
memory_reset_peak_usage();
$before = memory_get_usage();
for ($i = 0; $i < 4000; $i++) {
    $reader->write(str_repeat('x', 8192));
}
$check(memory_get_peak_usage() - $before < 8_000_000, 'Puffer ohne Grenze höchstens rund 1 MB');
$check((static function () use ($reader): bool {
    try {
        $reader->finish();
    } catch (UnexpectedValueException) {
        return true;
    }

    return false;
})(), 'Antwort ohne erkennbare Grenze wird verworfen');

$prices = new MarketPrices([10 => [200 => 5, 201 => 5], 30 => [900 => 12]], [20 => [40 => 5, 25 => 10], 10 => [150 => 1]]);
$check($prices->getPrice(10) === 150 && $prices->getQuantity(10) === 11, 'günstigster Preis und Stücke über beide Listen');
$check($prices->getPrice(77) === null && $prices->getQuantity(77) === 0, 'Gegenstand ohne Angebot');
$check($prices->getCost(20, 10) === 250 && $prices->getCost(20, 12) === 330, 'günstigste Stücke in der benötigten Menge');
$check($prices->getCost(20, 15) === 450 && $prices->getCost(20, 16) === null, 'genau genug bzw. ein Stück zu wenig');
$check($prices->getCost(20, 0) === null && $prices->getCost(77, 1) === null, 'Menge unbekannt oder kein Angebot');

$reagent = static fn (int $id, int $quantity): array => ['id' => $id, 'name' => 'x', 'quantity' => $quantity];
$check($prices->getRecipeValue([$reagent(20, 12), $reagent(10, 2)], 30, 1) === [
    'materialCost' => 680, 'marketPrice' => 900, 'difference' => 220, 'offers' => 12,
], 'Rezept: Material, Marktpreis, Differenz, Angebote');
$check($prices->getRecipeValue([$reagent(20, 1)], 30, 3)['marketPrice'] === 2700, 'mehrere hergestellte Stücke');
$check($prices->getRecipeValue([$reagent(20, 1)], 30, 0)['marketPrice'] === 900, 'Menge ohne Angabe gilt als ein Stück');
$check($prices->getRecipeValue([$reagent(20, 1), $reagent(77, 1)], 30, 1) === [
    'materialCost' => null, 'marketPrice' => 900, 'difference' => null, 'offers' => 12,
], 'ein Material fehlt: keine Kosten, keine Differenz');
$check($prices->getRecipeValue([$reagent(20, 1)], 0, 0) === [
    'materialCost' => 25, 'marketPrice' => null, 'difference' => null, 'offers' => 0,
], 'Verzauberung: nur Materialkosten');
$check($prices->getRecipeValue([], 30, 1)['materialCost'] === null, 'Rezept ohne Reagenzien');

foreach ([
    [0, ['copper' => 0]], [74, ['copper' => 74]], [1374, ['silver' => 13, 'copper' => 74]], [1300, ['silver' => 13]],
    [10000, ['gold' => 1]], [12345, ['gold' => 1, 'silver' => 23]], [19999, ['gold' => 2]], [-1374, ['silver' => 13, 'copper' => 74]],
] as [$amount, $coins]) {
    $check(MarketPrices::getCoins($amount) === $coins, "Münzen für {$amount}");
}

echo $failed ? "market-prices-test: {$failed} of {$checks} FAILED\n" : "market-prices-test: {$checks} checks ok\n";
exit($failed ? 1 : 0);
