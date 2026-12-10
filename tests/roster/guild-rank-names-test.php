<?php
// Logiktest für GuildRankNames::parse() (Rangnamen ab 0.7.0, ohne Core).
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

echo "guild-rank-names-test: {$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
