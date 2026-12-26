<?php
// Logiktest für RefreshBackoff (Wartezeit nach Fehlern der Blizzard-API, Roster 0.22.0), ohne Core. Dass der
// SQL-Ausdruck dieselben Werte liefert, prüft tests/roster/armory-refresh-test.php an der Datenbank.
// Aufruf: php tests/roster/refresh-backoff-test.php [<lib-Verzeichnis>]   (Exit-Code 0 = alle Prüfungen bestanden)
declare(strict_types=1);

require ($argv[1] ?? __DIR__ . '/../../packages/roster/files/lib') . '/system/lootandorder/RefreshBackoff.class.php';

use wcf\system\lootandorder\RefreshBackoff;

$checks = 0;
$failed = 0;
$check = static function (bool $ok, string $label) use (&$checks, &$failed): void {
    $checks++;
    if (!$ok) {
        $failed++;
        echo "FAIL: {$label}\n";
    }
};
// erwartete Werte von Hand: 600 s verdoppelt, Obergrenze 3 Stunden (Armory)
foreach ([0 => 600, 1 => 600, 2 => 1200, 3 => 2400, 4 => 4800, 5 => 9600, 6 => 10800, 7 => 10800, 100 => 10800] as $n => $seconds) {
    $check(RefreshBackoff::delay($n, 600, 10800) === $seconds, "{$n} failures: {$seconds} s");
}
$check(RefreshBackoff::delay(1, 1800, 86400) === 1800 && RefreshBackoff::delay(6, 1800, 86400) === 57600
    && RefreshBackoff::delay(7, 1800, 86400) === 86400, 'profiles: 30 minutes up to 1 day');
$check(RefreshBackoff::MAX_FAILURES <= 127, 'counter fits into a signed TINYINT');

echo "refresh-backoff-test: {$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
