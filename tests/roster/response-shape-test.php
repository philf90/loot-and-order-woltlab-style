<?php
// Logiktest für ResponseShape (Aufbau einer JSON-Antwort ohne Werte).
// Aufruf: php tests/roster/response-shape-test.php [<lib-Verzeichnis>]   (Exit-Code 0 = alle Prüfungen bestanden)
declare(strict_types=1);

$lib = $argv[1] ?? __DIR__ . '/../../packages/roster/files/lib';
require $lib . '/system/lootandorder/ResponseShape.class.php';

use wcf\system\lootandorder\ResponseShape;

$checks = 0;
$failed = 0;
$check = static function (bool $ok, string $label) use (&$checks, &$failed): void {
    $checks++;
    if (!$ok) {
        $failed++;
        echo "FAIL: {$label}\n";
    }
};

// Kontoantwort im Aufbau der WoW-Profil-API, mit erfundenen Werten
$profile = [
    '_links' => ['self' => ['href' => 'https://example.invalid/profile/user/wow?namespace=x']],
    'id' => 123456,
    'wow_accounts' => [
        ['id' => 1, 'characters' => [
            ['name' => 'Geheimname', 'id' => 900001, 'level' => 49, 'playable_class' => ['id' => 2]],
            ['name' => 'Zweitname', 'id' => 900002, 'level' => 3, 'playable_class' => ['id' => 8], 'protected_character' => ['href' => 'x']],
        ]],
        ['id' => 2, 'characters' => [
            ['name' => 'Drittname', 'id' => 900003, 'level' => '7'],
        ]],
    ],
];
$shape = ResponseShape::describe($profile);
$json = json_encode($shape, JSON_THROW_ON_ERROR);

$check($shape['type'] === 'object', 'root is object');
$check(array_keys($shape['keys']) === ['_links', 'id', 'wow_accounts'], 'root keys sorted');
$accounts = $shape['keys']['wow_accounts'];
$check($accounts['type'] === 'list' && $accounts['count'] === 2, 'wow_accounts: list of 2');
$characters = $accounts['items']['keys']['characters'];
$check($characters['type'] === 'list' && $characters['count'] === 3, 'characters: counts summed over accounts (3)');
$check(isset($characters['items']['keys']['protected_character']), 'characters: union of keys');
$check($characters['items']['keys']['level']['type'] === 'int|string', 'level: mixed types merged');
$check($characters['items']['keys']['playable_class']['keys']['id']['type'] === 'int', 'nested object');
foreach (['Geheimname', 'Zweitname', 'Drittname', '900001', '123456', 'example.invalid'] as $value) {
    $check(!str_contains($json, $value), "no value in shape: {$value}");
}

// Feldnamen, die keine Bezeichner sind (z. B. IDs als Schlüssel), werden nicht übernommen
$odd = ResponseShape::describe(['900001' => ['a' => 1], 'Name mit Leerzeichen' => true, 'ok_key' => null]);
$check(array_keys($odd['keys']) === ['?', 'ok_key'], 'non-identifier keys collapsed to ?');
$check(!str_contains(json_encode($odd), '900001'), 'numeric key not stored');

// leere Liste, Tiefe begrenzt
$check(ResponseShape::describe([]) === ['type' => 'list', 'count' => 0, 'items' => null], 'empty list');
$deep = [];
$ref = &$deep;
for ($i = 0; $i < 12; $i++) {
    $ref['x'] = [];
    $ref = &$ref['x'];
}
unset($ref);
$check(str_contains(json_encode(ResponseShape::describe($deep)), 'truncated'), 'depth limited');

// Textdarstellung
$lines = ResponseShape::toLines($shape);
$check($lines[0] === '(Antwort): object', 'lines: root');
$check(in_array('  wow_accounts: list (2)', $lines, true), 'lines: list count');
$check(in_array('          level: int|string', $lines, true), 'lines: nested indent');

echo "response-shape-test: {$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
