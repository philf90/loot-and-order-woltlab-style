<?php
// Logiktest für CharacterData gegen die bereinigten Phase-2-Testdaten (tests/fixtures/blizzard-forever/).
// Aufruf: php tests/roster/character-data-test.php [<lib-Verzeichnis>]   (Exit-Code 0 = alle Prüfungen bestanden)
// Ohne Argument wird packages/roster/files/lib geprüft, scripts/build-roster.sh übergibt den Stand im Staging.
declare(strict_types=1);

$lib = $argv[1] ?? __DIR__ . '/../../packages/roster/files/lib';
require $lib . '/system/lootandorder/CharacterData.class.php';
require $lib . '/system/lootandorder/ResponseShape.class.php';

use wcf\system\lootandorder\CharacterData;
use wcf\system\lootandorder\ResponseShape;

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
    // ab 0.14.0: Profil zusätzlich mit lastLogin; die bereinigten Fixtures haben kein last_login_timestamp (README)
    $expected['lastLogin'] = null;
    $check($profile === $expected, "profile m{$n} equals roster data");
    $check(($status['id'] ?? null) === $member['blizzardCharacterID'] && ($status['is_valid'] ?? null) === true, "status m{$n}");
}

// „Zuletzt online“ (ab 0.14.0): Millisekunden → Sekunden, nur ganze Zahlen im Bereich einer Spalte INT(10)
$profileM01 = $load('character-profile-m01.json');
$check(!array_key_exists('last_login_timestamp', $profileM01), 'fixture m01 has no last_login_timestamp');
$withLogin = CharacterData::fromProfile(['last_login_timestamp' => 1790000000000] + $profileM01);
$check(($withLogin['lastLogin'] ?? null) === 1790000000, 'profile: last_login_timestamp in seconds');
$check(CharacterData::lastLoginFromProfile(['last_login_timestamp' => 1790000000999]) === 1790000000, 'last login: milliseconds truncated');
$check(CharacterData::lastLoginFromProfile([]) === null, 'last login: missing');
$check(CharacterData::lastLoginFromProfile(['last_login_timestamp' => '1790000000000']) === null, 'last login: string rejected');
$check(CharacterData::lastLoginFromProfile(['last_login_timestamp' => 1790000000000.0]) === null, 'last login: float rejected');
$check(CharacterData::lastLoginFromProfile(['last_login_timestamp' => 0]) === null, 'last login: zero rejected');
$check(CharacterData::lastLoginFromProfile(['last_login_timestamp' => -5000]) === null, 'last login: negative rejected');
$check(CharacterData::lastLoginFromProfile(['last_login_timestamp' => 999]) === null, 'last login: below one second rejected');
$check(CharacterData::lastLoginFromProfile(['last_login_timestamp' => 1000]) === 1, 'last login: lower bound');
$check(CharacterData::lastLoginFromProfile(['last_login_timestamp' => 2147483647999]) === 2147483647, 'last login: upper bound INT(10)');
$check(CharacterData::lastLoginFromProfile(['last_login_timestamp' => 2147483648000]) === null, 'last login: beyond INT(10) rejected');
// Roster und Kontoübersicht liefern kein lastLogin (der Speicher behält dann den bekannten Wert)
$check(!array_key_exists('lastLogin', $roster[0]), 'roster member has no lastLogin');

// 404-Antwort ist kein Profil
$check(CharacterData::fromProfile($load('character-not-found.json')) === null, '404 body yields no profile');

// Slug aus Links; ungültige Slugs (Großschreibung, Pfadzeichen) abgelehnt
$check(CharacterData::slugFromHref('https://eu.api.blizzard.com/profile/wow/character/m01-surname?namespace=profile-forever-eu') === 'm01-surname', 'slug from href');
$check(CharacterData::slugFromHref('https://eu.api.blizzard.com/profile/wow/character/M01-Surname') === null, 'uppercase slug rejected');
$check(CharacterData::slugFromHref('https://eu.api.blizzard.com/profile/wow/character/a%2Fb') === null, 'encoded slash rejected');
$check(CharacterData::slugFromHref('https://example.com/other') === null, 'unrelated href');

// Kontoübersicht, vereinfachte Form: Slug aus character.href, fehlerhafte Einträge übersprungen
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

// Kontoübersicht im echten Forever-Aufbau: account-profile-shape.txt ist der Aufbau (ohne Werte), den 0.1.1 auf der
// Testinstanz festgehalten hat (2026-12-09); account-profile-synthetic.json hat genau diesen Aufbau mit erfundenen Werten
$shape = explode("\n", rtrim(file_get_contents($fixtures . 'account-profile-shape.txt'), "\n"));
$synthetic = $load('account-profile-synthetic.json');
$check(ResponseShape::toLines(ResponseShape::describe($synthetic)) === $shape, 'synthetic account profile has the recorded shape');
$fromSynthetic = CharacterData::fromAccountProfile($synthetic);
$check(count($fromSynthetic) === 6, 'synthetic account profile: 6 characters');
$expectedM01 = $roster[0];
unset($expectedM01['guildRank']);
$check(($fromSynthetic[0] ?? null) === $expectedM01, 'synthetic account profile: M01 equals roster data incl. surname');
$check(array_column($fromSynthetic, 'slug') === ['m01-surname', 'x02-surname', 'x03-surname', 'x04-surname', 'x05-surname', 'x06-surname'], 'synthetic account profile: slugs from character.href');
$check(array_unique(array_column($fromSynthetic, 'surname')) === ['Surname'], 'synthetic account profile: surname field read');

// Robustheit: fehlender Rang, falsche Typen
$check(CharacterData::fromRosterMember(['character' => ['id' => 1, 'name' => 'A', 'slug' => 'a-b']]) === null, 'member without rank');
$check(CharacterData::fromRosterMember(['character' => ['id' => '1', 'name' => 'A', 'slug' => 'a-b'], 'rank' => 1]) === null, 'string id rejected');

echo "character-data-test: {$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
