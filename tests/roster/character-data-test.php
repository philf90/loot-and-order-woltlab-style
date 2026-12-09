<?php
// Logiktest für CharacterData gegen die bereinigten Phase-2-Testdaten (tests/fixtures/blizzard-forever/).
// Aufruf: php tests/roster/character-data-test.php [<lib-Verzeichnis>]   (Exit-Code 0 = alle Prüfungen bestanden)
// Ohne Argument wird packages/roster/files/lib geprüft, scripts/build-roster.sh übergibt den Stand im Staging.
declare(strict_types=1);

$lib = $argv[1] ?? __DIR__ . '/../../packages/roster/files/lib';
require $lib . '/system/lootandorder/CharacterData.class.php';

use wcf\system\lootandorder\CharacterData;

$fixtures = __DIR__ . '/../fixtures/blizzard-forever/';
$load = static fn (string $f): array => json_decode(file_get_contents($fixtures . $f), true, 512, JSON_THROW_ON_ERROR);
$checks = 0;
$failed = 0;
$check = static function (bool $ok, string $label) use (&$checks, &$failed): void {
    $checks++;
    if (!$ok) {
        $failed++;
        echo "FAIL: {$label}\n";
    }
};

// Roster: 8 Mitglieder, alle gültig, Felder wie in docs/blizzard-api-forever.md
$roster = CharacterData::fromRoster($load('guild-roster.json'));
$check(count($roster) === 8, 'roster: 8 members');
$check($roster[0] === [
    'blizzardCharacterID' => 900001, 'slug' => 'm01-surname', 'name' => 'M01', 'surname' => 'Surname',
    'level' => 49, 'classID' => 2, 'raceID' => 5, 'faction' => 'HORDE', 'guildRank' => 0,
], 'roster: first member normalized');
$check(array_column($roster, 'guildRank') === [0, 3, 3, 3, 3, 3, 3, 3], 'roster: ranks');

// Profil und Status: gleiche ID und gleiche Werte wie im Roster (Phase 2: 8/8)
foreach ($roster as $i => $member) {
    $n = sprintf('%02d', $i + 1);
    $profile = CharacterData::fromProfile($load("character-profile-m{$n}.json"));
    $status = $load("character-status-m{$n}.json");
    $expected = $member;
    unset($expected['guildRank']);
    $check($profile === $expected, "profile m{$n} equals roster data");
    $check(($status['id'] ?? null) === $member['blizzardCharacterID'] && ($status['is_valid'] ?? null) === true, "status m{$n}");
}

// 404-Antwort ist kein Profil
$check(CharacterData::fromProfile($load('character-not-found.json')) === null, '404 body yields no profile');

// Slug aus Links; ungültige Slugs (Großschreibung, Pfadzeichen) abgelehnt
$check(CharacterData::slugFromHref('https://eu.api.blizzard.com/profile/wow/character/m01-surname?namespace=profile-forever-eu') === 'm01-surname', 'slug from href');
$check(CharacterData::slugFromHref('https://eu.api.blizzard.com/profile/wow/character/M01-Surname') === null, 'uppercase slug rejected');
$check(CharacterData::slugFromHref('https://eu.api.blizzard.com/profile/wow/character/a%2Fb') === null, 'encoded slash rejected');
$check(CharacterData::slugFromHref('https://example.com/other') === null, 'unrelated href');

// Kontoübersicht (Form wie Retail, Forever noch nicht belegt): Slug aus character.href, fehlerhafte Einträge übersprungen
$account = [
    'wow_accounts' => [[
        'id' => 1,
        'characters' => [
            ['character' => ['href' => 'https://eu.api.blizzard.com/profile/wow/character/m01-surname?namespace=profile-forever-eu'],
             'name' => 'M01', 'id' => 900001, 'level' => 49, 'playable_class' => ['id' => 2], 'playable_race' => ['id' => 5],
             'faction' => ['type' => 'HORDE']],
            ['name' => 'Ohne Link', 'id' => 900099, 'level' => 5],
            ['character' => ['href' => 'https://eu.api.blizzard.com/profile/wow/character/x-y'], 'name' => '', 'id' => 900098],
            'kein Array',
        ],
    ]],
];
$fromAccount = CharacterData::fromAccountProfile($account);
$check(count($fromAccount) === 1 && $fromAccount[0]['slug'] === 'm01-surname' && $fromAccount[0]['surname'] === '', 'account profile parsed');
$check(CharacterData::fromAccountProfile([]) === [], 'empty account profile');

// Robustheit: fehlender Rang, falsche Typen
$check(CharacterData::fromRosterMember(['character' => ['id' => 1, 'name' => 'A', 'slug' => 'a-b']]) === null, 'member without rank');
$check(CharacterData::fromRosterMember(['character' => ['id' => '1', 'name' => 'A', 'slug' => 'a-b'], 'rank' => 1]) === null, 'string id rejected');

echo "character-data-test: {$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
