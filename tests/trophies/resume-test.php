<?php

/**
 * Abbruch der Trophäen-Installation und nächster Lauf (Trophäen-Paket ab 0.1.1, Befund K20), gegen eine lokale Instanz mit
 * dem Paket. Erzwingt einen echten Abbruch: Liegt am Zielpfad des Bildes ein Verzeichnis, scheitert copy() mitten in
 * createTrophy(). Ändert Trophäen der Instanz; nur für lokale Testinstanzen.
 *   php tests/trophies/resume-test.php /var/www/wsc      (als Webserver-Benutzer)
 */

declare(strict_types=1);

use wcf\system\lootandorder\trophy\TrophyCatalog;
use wcf\system\lootandorder\trophy\TrophyInstaller;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
if ($wscDir === '' || !is_file($wscDir . '/global.php')) {
    fwrite(STDERR, "usage: php tests/trophies/resume-test.php <wsc-dir>\n");
    exit(2);
}
chdir($wscDir);
// Der Core beendet eine nicht gefangene Ausnahme mit Exit-Code 0; ohne diese Prüfung gälte ein Abbruch als bestanden
$completed = false;
register_shutdown_function(static function () use (&$completed): void {
    if (!$completed) {
        fwrite(STDERR, "trophy-resume-test: aborted before the summary\n");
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
$rows = static function (string $sql, array $params = []) use ($db): array {
    $statement = $db->prepare($sql);
    $statement->execute($params);

    return $statement->fetchAll(\PDO::FETCH_ASSOC);
};
$registry = static fn (): array => json_decode((string)$rows('SELECT fieldValue FROM wcf1_registry WHERE field = ?', [TrophyInstaller::REGISTRY_FIELD])[0]['fieldValue'], true);
$trophy = static fn (int $id): ?array => $rows('SELECT * FROM wcf1_trophy WHERE trophyID = ?', [$id])[0] ?? null;
$conditions = static fn (int $id): array => $rows("SELECT ot.objectType, c.conditionData FROM wcf1_condition c
    INNER JOIN wcf1_object_type ot ON ot.objectTypeID = c.objectTypeID
    INNER JOIN wcf1_object_type_definition d ON d.definitionID = ot.definitionID
    WHERE d.definitionName = 'com.woltlab.wcf.condition.trophy' AND c.objectID = ? ORDER BY c.conditionID", [$id]);
$count = static fn (): int => (int)$rows('SELECT COUNT(*) AS n FROM wcf1_trophy')[0]['n'];

$catalog = TrophyCatalog::trophies();
$key = 'schildwall';
$disabled = 'heerschar';
$renamed = 'rezeptbuch';
$total = $count();
$before = $trophy($registry()['trophies'][$key]);
$beforeConditions = $conditions((int)$before['trophyID']);
$check($before['title'] !== '' && $beforeConditions !== [], 'starting point: complete trophy');

// Entscheidungen eines Administrators, die ein Lauf nicht anfassen darf
$db->prepare('UPDATE wcf1_trophy SET isDisabled = 1 WHERE trophyID = ?')->execute([$registry()['trophies'][$disabled]]);
$db->prepare('UPDATE wcf1_trophy SET title = ?, isDisabled = 1 WHERE trophyID = ?')->execute(['Eigener Titel', $registry()['trophies'][$renamed]]);

// Trophäe wie nie angelegt: aus Registry und Datenbank entfernen
$created = $registry();
unset($created['trophies'][$key]);
$db->prepare('UPDATE wcf1_registry SET fieldValue = ? WHERE field = ?')->execute([json_encode($created), TrophyInstaller::REGISTRY_FIELD]);
$db->prepare('DELETE FROM wcf1_trophy WHERE trophyID = ?')->execute([$before['trophyID']]);

// Abbruch: Das nächste Bild lässt sich nicht schreiben
$next = (int)$rows("SELECT AUTO_INCREMENT AS n FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'wcf1_trophy'")[0]['n'];
$obstacle = WCF_DIR . "images/trophy/trophyImage-{$next}.png";
mkdir($obstacle);
$error = null;
try {
    (new TrophyInstaller())->install();
} catch (\Throwable $e) {
    $error = $e->getMessage();
}
rmdir($obstacle);
$check($error !== null, 'first run is interrupted');
$check(($registry()['trophies'][$key] ?? null) === $next, 'interrupted trophy is remembered');
$half = $trophy($next);
$check($half !== null && (int)$half['isDisabled'] === 1 && $half['title'] === '', 'interrupted trophy is disabled and has no title');

// ein weiterer Abbruch nach der ersten Bedingung: halbe Bedingungen dürfen sich nicht verdoppeln
$typeID = $rows("SELECT ot.objectTypeID FROM wcf1_object_type ot INNER JOIN wcf1_object_type_definition d ON d.definitionID = ot.definitionID
    WHERE d.definitionName = 'com.woltlab.wcf.condition.trophy' AND ot.objectType = ?", [array_key_first($catalog[$key]['conditions'])])[0]['objectTypeID'];
$db->prepare('INSERT INTO wcf1_condition (objectTypeID, objectID, conditionData) VALUES (?, ?, ?)')->execute([$typeID, $next, serialize([])]);

$result = (new TrophyInstaller())->install();
$check(($result['completed'] ?? 0) === 1 && $result['trophies'] === 0, 'next run completes one trophy: ' . json_encode($result));
$after = $trophy($next);
foreach (['type', 'awardAutomatically', 'revokeAutomatically', 'categoryID', 'isDisabled'] as $column) {
    $check((string)$after[$column] === (string)$before[$column], "completed trophy: {$column}");
}
$check($after['title'] === "wcf.user.trophy.title{$next}" && $after['description'] === "wcf.user.trophy.description{$next}", 'completed trophy: texts');
$check($after['iconFile'] === "trophyImage-{$next}.png" && is_file($obstacle)
    && sha1_file($obstacle) === sha1_file(WCF_DIR . TrophyInstaller::IMAGE_DIR . $key . '.png'), 'completed trophy: image');
$check($conditions($next) === $beforeConditions, 'completed trophy: conditions as before the interruption');
$titles = array_column($rows('SELECT languageItemValue FROM wcf1_language_item WHERE languageItem = ? ORDER BY languageItemValue', ["wcf.user.trophy.title{$next}"]), 'languageItemValue');
$expected = $catalog[$key]['title'];
sort($expected);
$check(array_values(array_unique($titles)) === array_values(array_unique($expected)), 'completed trophy: titles ' . json_encode($titles));
$check($count() === $total, 'no trophy created twice');

// Änderungen des Administrators bleiben
$check((int)$trophy($registry()['trophies'][$disabled])['isDisabled'] === 1, 'disabled by the administrator: still disabled');
$check($trophy($registry()['trophies'][$renamed])['title'] === 'Eigener Titel', 'renamed by the administrator: unchanged');
$result = (new TrophyInstaller())->install();
$check(array_filter($result) === [], 'third run: nothing to do ' . json_encode($result));

$completed = true;
echo "trophy-resume-test: {$checks} checks, {$failed} failed\n";
exit($failed ? 1 : 0);
