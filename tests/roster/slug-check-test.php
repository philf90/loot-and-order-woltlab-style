<?php
// Logiktest für AccountProfileReport::checkSlugs() (Slug-Prüfung ab 0.1.2, nur Zahlen, ohne Core).
// Aufruf: php tests/roster/slug-check-test.php [<lib-Verzeichnis>]   (Exit-Code 0 = alle Prüfungen bestanden)
declare(strict_types=1);

$lib = $argv[1] ?? __DIR__ . '/../../packages/roster/files/lib';
require $lib . '/system/lootandorder/CharacterData.class.php';
require $lib . '/system/lootandorder/AccountProfileReport.class.php';

use wcf\system\lootandorder\AccountProfileReport;
use wcf\system\lootandorder\CharacterData;

$checks = 0;
$failed = 0;
$check = static function (bool $ok, string $label) use (&$checks, &$failed): void {
    $checks++;
    if (!$ok) {
        $failed++;
        echo "FAIL: {$label}\n";
    }
};
$character = static fn (int $id, string $slug, string $name, string $surname): array => [
    'blizzardCharacterID' => $id, 'slug' => $slug, 'name' => $name, 'surname' => $surname,
];
$zero = ['checked' => 0, 'rule' => 0, 'nameOnly' => 0, 'other' => 0, 'withoutSurname' => 0, 'rosterCompared' => 0, 'rosterMatches' => 0];

// Synthetische Kontoantwort im echten Aufbau (tests/fixtures/blizzard-forever/): alle 6 folgen der Regel
$fixtures = __DIR__ . '/../fixtures/blizzard-forever/';
$synthetic = CharacterData::fromAccountProfile(json_decode(file_get_contents($fixtures . 'account-profile-synthetic.json'), true, 512, JSON_THROW_ON_ERROR));
$result = AccountProfileReport::checkSlugs($synthetic, []);
$check($result === array_replace($zero, ['checked' => 6, 'rule' => 6]), 'synthetic: 6 follow the rule, no roster comparison');

// Vergleich mit dem Slug aus dem Gildenabgleich (Roster-Fixture M01 = 900001)
$roster = CharacterData::fromRoster(json_decode(file_get_contents($fixtures . 'guild-roster.json'), true, 512, JSON_THROW_ON_ERROR));
$rosterSlugs = array_column($roster, 'slug', 'blizzardCharacterID');
$result = AccountProfileReport::checkSlugs($synthetic, $rosterSlugs);
$check($result['rosterCompared'] === 1 && $result['rosterMatches'] === 1, 'synthetic: M01 compared with roster slug, equal');
$result = AccountProfileReport::checkSlugs($synthetic, [900001 => 'm01-anders']);
$check($result['rosterCompared'] === 1 && $result['rosterMatches'] === 0, 'different roster slug counted as mismatch');

// Einordnung je Charakter
$check(AccountProfileReport::checkSlugs([$character(1, 'abc-def', 'Abc', 'Def')], []) === array_replace($zero, ['checked' => 1, 'rule' => 1]), 'rule, case-insensitive name');
$check(AccountProfileReport::checkSlugs([$character(1, 'ätna-ölberg', 'Ätna', 'Ölberg')], []) === array_replace($zero, ['checked' => 1, 'rule' => 1]), 'rule with umlauts (mb_strtolower)');
$check(AccountProfileReport::checkSlugs([$character(1, 'abc', 'Abc', 'Def')], []) === array_replace($zero, ['checked' => 1, 'nameOnly' => 1]), 'name only');
$check(AccountProfileReport::checkSlugs([$character(1, 'abcdef', 'Abc', 'Def')], []) === array_replace($zero, ['checked' => 1, 'other' => 1]), 'other');
$check(AccountProfileReport::checkSlugs([$character(1, 'abc', 'Abc', '')], []) === array_replace($zero, ['checked' => 1, 'withoutSurname' => 1]), 'without surname');
$check(AccountProfileReport::checkSlugs([], [1 => 'x']) === $zero, 'no characters');

// Gemischt; Ergebnis enthält nur Zahlen (keine Namen oder Slugs)
$mixed = AccountProfileReport::checkSlugs([
    $character(1, 'a-b', 'A', 'B'),
    $character(2, 'c', 'C', 'D'),
    $character(3, 'x-y', 'E', 'F'),
    $character(4, 'g', 'G', ''),
], [1 => 'a-b', 3 => 'e-f', 9 => 'z']);
$check($mixed === ['checked' => 4, 'rule' => 1, 'nameOnly' => 1, 'other' => 1, 'withoutSurname' => 1, 'rosterCompared' => 2, 'rosterMatches' => 1], 'mixed');
$check(array_filter($mixed, 'is_int') === $mixed, 'only integers in result');
$check($mixed['rule'] + $mixed['nameOnly'] + $mixed['other'] + $mixed['withoutSurname'] === $mixed['checked'], 'categories add up');

echo "slug-check-test: {$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
