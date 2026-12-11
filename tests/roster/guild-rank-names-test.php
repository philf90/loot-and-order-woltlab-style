<?php
// Logiktest für GuildRankNames::parse() (Rangnamen ab 0.7.0) sowie formRanks(), fromFormInput() (ab 0.7.1), displayNumber() (ab 0.7.2) und Rang-Badges (ab 0.12.0), ohne Core.
// Aufruf: php tests/roster/guild-rank-names-test.php [<lib-Verzeichnis>]   (Exit-Code 0 = alle Prüfungen bestanden)
declare(strict_types=1);

$lib = $argv[1] ?? __DIR__ . '/../../packages/roster/files/lib';
require $lib . '/system/lootandorder/GuildRankNames.class.php';

use wcf\system\lootandorder\GuildRankNames;

$checks = 0;
$failed = 0;
$check = static function (bool $ok, string $label) use (&$checks, &$failed): void {
    $checks++;
    if (!$ok) {
        $failed++;
        echo "FAIL: {$label}\n";
    }
};
$parse = static fn (string $raw): array => GuildRankNames::parse($raw);

$check($parse('') === ['names' => [], 'invalid' => 0], 'empty option');
$check($parse("\n  \n# Kommentar\n") === ['names' => [], 'invalid' => 0], 'blank lines and comments ignored');
$check($parse("0=Gildenmeister\n1=Offizier\n3=Mitglied") === ['names' => [0 => 'Gildenmeister', 1 => 'Offizier', 3 => 'Mitglied'], 'invalid' => 0], 'basic lines');
$check($parse("3 = Mitglied\r\n0: Gildenmeister") === ['names' => [0 => 'Gildenmeister', 3 => 'Mitglied'], 'invalid' => 0], 'spaces, colon, CRLF, sorted by rank');
$check($parse("  2=  Veteran   der  Gilde  ") === ['names' => [2 => 'Veteran der Gilde'], 'invalid' => 0], 'name trimmed, inner whitespace collapsed');
$check($parse("1=Erster\n1=Zweiter") === ['names' => [1 => 'Erster'], 'invalid' => 1], 'duplicate rank: first wins, second invalid');
$check($parse("Offizier\n=Name\nx=Name\n-1=Name") === ['names' => [], 'invalid' => 4], 'lines without number invalid');
$check($parse("4=\n5=   ") === ['names' => [], 'invalid' => 2], 'empty names invalid');
$check($parse("99=Letzter\n100=Zu hoch\n1000=Zu lang") === ['names' => [99 => 'Letzter'], 'invalid' => 2], 'rank limit 99');
$check($parse('7=Name=mit=Gleich') === ['names' => [7 => 'Name=mit=Gleich'], 'invalid' => 0], 'only first separator splits');
$check($parse('01=Führend') === ['names' => [1 => 'Führend'], 'invalid' => 0], 'leading zero, umlaut');
$long = str_repeat('ä', 60);
$result = $parse("6={$long}");
$check(mb_strlen($result['names'][6] ?? '') === GuildRankNames::MAX_NAME_LENGTH, 'name cut to 50 characters (multibyte)');
$check($parse('8=<b>Fett</b>') === ['names' => [8 => '<b>Fett</b>'], 'invalid' => 0], 'HTML kept as text (encoded on output)');
$check(array_keys($parse("9=a\n0=b\n5=c")['names']) === [0, 5, 9], 'keys are integers, ascending');

// displayNumber(): API zählt ab 0, das Spiel ab 1 (ab 0.7.2)
$check(GuildRankNames::displayNumber(0) === 1 && GuildRankNames::displayNumber(3) === 4 && GuildRankNames::displayNumber(9) === 10, 'displayNumber: API 0/3/9 -> game 1/4/10');

// formRanks(): immer GAME_RANKS Felder (API 0-9), mehr nur bei höheren Nummern aus Roster oder Namen (ab 0.7.2)
$check(GuildRankNames::GAME_RANKS === 10, 'GAME_RANKS is 10');
$ranks = GuildRankNames::formRanks([], []);
$check(array_column($ranks, 'rank') === range(0, 9), 'formRanks: no roster, no names -> 10 fields (API 0..9)');
$check(array_column($ranks, 'number') === range(1, 10), 'formRanks: display numbers 1..10 like the game');
$ranks = GuildRankNames::formRanks([], [0 => 1, 3 => 7]);
$check(array_column($ranks, 'rank') === range(0, 9), 'formRanks: roster 0 and 3 -> still 10 fields (unoccupied ranks above 3 included)');
$check(array_column($ranks, 'members') === [1, 0, 0, 7, 0, 0, 0, 0, 0, 0], 'formRanks: member counts, 0 for unoccupied ranks');
$check(array_column($ranks, 'name') === array_fill(0, 10, ''), 'formRanks: names empty without option');
$ranks = GuildRankNames::formRanks([0 => 'Leitung', 5 => 'Alt'], [0 => 1, 3 => 7]);
$check($ranks[0]['name'] === 'Leitung' && $ranks[5]['name'] === 'Alt' && $ranks[5]['members'] === 0 && $ranks[3]['members'] === 7, 'formRanks: names and counts mapped by API number');
$check(array_column(GuildRankNames::formRanks([12 => 'X'], []), 'rank') === range(0, 12), 'formRanks: named rank above 9 keeps its field');
$check(array_column(GuildRankNames::formRanks([], [11 => 2]), 'rank') === range(0, 11), 'formRanks: roster rank above 9 gets a field');
$check(count(GuildRankNames::formRanks([], [150 => 1])) === GuildRankNames::MAX_RANK + 1, 'formRanks: capped at MAX_RANK');

// fromFormInput(): Felder -> gespeicherter Text
$check(GuildRankNames::fromFormInput([]) === '', 'fromFormInput: no fields');
$check(GuildRankNames::fromFormInput(['0' => '', '1' => '  ', '3' => '']) === '', 'fromFormInput: all empty -> empty option');
$check(GuildRankNames::fromFormInput(['3' => 'Mitglied', '0' => ' Leitung ', '1' => '']) === "0=Leitung\n3=Mitglied", 'fromFormInput: sorted, trimmed, empty dropped');
$check(GuildRankNames::fromFormInput(['2' => "Zwei\nZeilen\t hier"]) === '2=Zwei Zeilen hier', 'fromFormInput: line breaks cannot create extra lines');
$check(GuildRankNames::fromFormInput(['x' => 'a', '-1' => 'b', '100' => 'c', '4' => ['d'], '5' => 'ok']) === '5=ok', 'fromFormInput: invalid keys and non-strings ignored');
$check(mb_strlen(GuildRankNames::fromFormInput(['6' => str_repeat('ö', 70)])) === 2 + GuildRankNames::MAX_NAME_LENGTH, 'fromFormInput: name cut to 50 characters');
$check(GuildRankNames::fromFormInput(['7' => 'a=b']) === '7=a=b' && GuildRankNames::parse('7=a=b')['names'] === [7 => 'a=b'], 'fromFormInput: "=" in name survives the round trip');
$input = ['0' => 'Gildenleitung', '1' => 'Offizier', '3' => '<b>Mitglied</b>', '9' => 'Anwärter'];
$check(GuildRankNames::parse(GuildRankNames::fromFormInput($input)) === ['names' => [0 => 'Gildenleitung', 1 => 'Offizier', 3 => '<b>Mitglied</b>', 9 => 'Anwärter'], 'invalid' => 0], 'round trip form -> option -> parse');

// Rang-Badges (ab 0.12.0): Zeilen „badge:Nummer=leadership|officer|none“ im selben Optionswert
$check(GuildRankNames::BADGES === ['none', 'leadership', 'officer'], 'BADGES: none, leadership, officer');
$check($parse("0=Leitung\nbadge:1=officer\nbadge : 2 = officer") === ['names' => [0 => 'Leitung'], 'invalid' => 0], 'parse: badge lines skipped, not invalid');
$check(GuildRankNames::parseBadges('') === [], 'parseBadges: empty option');
$check(GuildRankNames::parseBadges("badge:2=officer\n0=Leitung\nbadge:1=officer\r\n badge : 0 = none ") === [0 => 'none', 1 => 'officer', 2 => 'officer'], 'parseBadges: names ignored, spaces/CRLF, sorted');
$check(GuildRankNames::parseBadges("badge:1=officer\nbadge:1=leadership") === [1 => 'officer'], 'parseBadges: duplicate rank, first wins');
$check(GuildRankNames::parseBadges("badge:1=admin\nbadge:100=officer\nbadge:x=officer\nbadge:3=Officer") === [], 'parseBadges: unknown value, rank > 99, no number, case-sensitive');
$check(GuildRankNames::badgeFor([], 0) === 'leadership', 'badgeFor: default rank 0 = leadership');
$check(GuildRankNames::badgeFor([], 1) === null && GuildRankNames::badgeFor([], 9) === null, 'badgeFor: default other ranks = none');
$check(GuildRankNames::badgeFor([0 => 'none', 1 => 'officer', 2 => 'leadership'], 0) === null, 'badgeFor: rank 0 explicitly none');
$check(GuildRankNames::badgeFor([0 => 'none', 1 => 'officer', 2 => 'leadership'], 1) === 'officer' && GuildRankNames::badgeFor([0 => 'none', 1 => 'officer', 2 => 'leadership'], 2) === 'leadership', 'badgeFor: explicit officer and leadership');
$check(array_column(GuildRankNames::formRanks([], []), 'badge') === ['leadership', 'none', 'none', 'none', 'none', 'none', 'none', 'none', 'none', 'none'], 'formRanks: default badges');
$check(array_column(GuildRankNames::formRanks([], [], [0 => 'none', 1 => 'officer', 2 => 'officer']), 'badge') === ['none', 'officer', 'officer', 'none', 'none', 'none', 'none', 'none', 'none', 'none'], 'formRanks: configured badges');
$check(GuildRankNames::fromFormInput(['0' => 'Leitung', 'badge' => ['0' => 'leadership', '1' => 'none', '2' => 'none']]) === '0=Leitung', 'fromFormInput: defaults not stored');
$check(GuildRankNames::fromFormInput(['1' => 'Offizier', 'badge' => ['2' => 'officer', '0' => 'none', '1' => 'officer']]) === "1=Offizier\nbadge:0=none\nbadge:1=officer\nbadge:2=officer", 'fromFormInput: deviations after names, sorted');
$check(GuildRankNames::fromFormInput(['badge' => ['1' => 'officer']]) === 'badge:1=officer', 'fromFormInput: badge without name');
$check(GuildRankNames::fromFormInput(['badge' => ['1' => 'admin', 'x' => 'officer', '100' => 'officer', '2' => ['officer'], '3' => 'leadership']]) === 'badge:3=leadership', 'fromFormInput: invalid badge entries ignored');
$check(GuildRankNames::fromFormInput(['badge' => 'officer', '4' => 'Vier']) === '4=Vier', 'fromFormInput: non-array badge ignored, never stored as name');
$stored = GuildRankNames::fromFormInput(['0' => 'Leitung', '1' => 'Offizier', 'badge' => ['0' => 'leadership', '1' => 'officer', '5' => 'officer']]);
$check(GuildRankNames::parse($stored) === ['names' => [0 => 'Leitung', 1 => 'Offizier'], 'invalid' => 0] && GuildRankNames::parseBadges($stored) === [1 => 'officer', 5 => 'officer'], 'round trip with badges');

echo "guild-rank-names-test: {$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
