<?php

/**
 * Winter-Effekt, wenn der Stil im ACP zum Bearbeiten freigegeben ist (Winter-Paket ab 0.1.4, Befund K22): echte Aktion des
 * Core, danach die Startseite als Gast. Lässt den Stil freigegeben; nur für lokale Testinstanzen mit Schnappschuss.
 *   php tests/winter/tainted-style-test.php /var/www/wsc      (als Webserver-Benutzer)
 */

declare(strict_types=1);

use wcf\data\option\OptionEditor;
use wcf\data\style\StyleAction;
use wcf\data\style\StyleEditor;
use wcf\data\user\User;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
if ($wscDir === '' || !is_file($wscDir . '/global.php')) {
    fwrite(STDERR, "usage: php tests/winter/tainted-style-test.php <wsc-dir>\n");
    exit(2);
}
chdir($wscDir);
// Der Core beendet eine nicht gefangene Ausnahme mit Exit-Code 0; ohne diese Prüfung gälte ein Abbruch als bestanden
$completed = false;
register_shutdown_function(static function () use (&$completed): void {
    if (!$completed) {
        fwrite(STDERR, "winter-tainted-style-test: aborted before the summary\n");
        exit(1);
    }
});
require $wscDir . '/global.php';

$checks = $failed = 0;
$check = static function (bool $ok, string $label) use (&$checks, &$failed): void {
    $checks++;
    if (!$ok) {
        $failed++;
        echo "FAIL: {$label}\n";
    }
};
$db = WCF::getDB();
$one = static function (string $sql, array $params = []) use ($db): mixed {
    $statement = $db->prepare($sql);
    $statement->execute($params);

    return $statement->fetchSingleColumn();
};
$winter = static fn (): bool => str_contains((string)file_get_contents('http://localhost/'), 'js/lootandorder/winter.js');

// unabhängig vom heutigen Datum
$zone = new DateTimeZone(TIMEZONE);
$option = static fn (string $name): int => (int)$one('SELECT optionID FROM wcf1_option WHERE optionName = ?', [$name]);
OptionEditor::updateAll([
    $option('lootandorder_winter_from') => (new DateTimeImmutable('-1 day', $zone))->format('d.m.'),
    $option('lootandorder_winter_to') => (new DateTimeImmutable('+1 day', $zone))->format('d.m.'),
]);

$styleID = (int)$one('SELECT styleID FROM wcf1_style WHERE packageName = ?', ['de.pf90.lootandorder.style']);
$check($styleID > 0 && $winter(), 'original style: effect active');
// wie der Knopf im ACP: angemeldeter Administrator, Prüfung und Ausführung der Aktion
WCF::getSession()->changeUser(new User((int)$one('SELECT userID FROM wcf1_user_to_group WHERE groupID = 4 ORDER BY userID LIMIT 1')), true);
$action = new StyleAction([$styleID], 'markAsTainted');
$action->validateMarkAsTainted();
$action->executeAction();
// den Zwischenspeicher leert der Core erst beim nächsten Speichern des Stils
StyleEditor::resetCache();
$check((string)$one('SELECT packageName FROM wcf1_style WHERE styleID = ?', [$styleID]) === '', 'released for editing: core removed the package name');
$check($winter(), 'released for editing: effect still active');
$db->prepare('UPDATE wcf1_style SET isDefault = 0')->execute();
$db->prepare('UPDATE wcf1_style SET isDefault = 1 WHERE packageName = ?')->execute(['com.woltlab.wcf']);
StyleEditor::resetCache();
$check(!$winter(), 'core style: no effect');

$completed = true;
echo "winter-tainted-style-test: {$checks} checks, {$failed} failed\n";
exit($failed ? 1 : 0);
