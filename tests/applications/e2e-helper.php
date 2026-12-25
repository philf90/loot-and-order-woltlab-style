<?php
// Helfer für tests/applications/e2e-local.cjs: liest und schreibt die Datenbank einer LOKALEN Testinstanz.
//   php tests/applications/e2e-helper.php <wsc-dir> <befehl> [argumente …]     Ausgabe JSON
// Befehle:
//   selection <user-agent> <nr>      Charakterauswahl in die Sitzung legen, wie nach der Anmeldung mit Battle.net
//   token <text>                     sucht den Text in beiden Sitzungstabellen (0 = nirgends)
//   status <id> <status> <alter>     Status und Entscheidung (Sekunden zurück) setzen
//   row <id>                         Bewerbung
//   jobs                             offene Hintergrundaufgaben des Pakets
//   scalar <sql>
declare(strict_types=1);

use wcf\system\lootandorder\application\ApplicationService;
use wcf\system\WCF;

[, $wscDir, $command] = $argv;
$args = array_slice($argv, 3);
chdir($wscDir);
require $wscDir . '/global.php';
$query = static function (string $sql, array $params = []): array {
    $statement = WCF::getDB()->prepare($sql);
    $statement->execute($params);

    return $statement->fetchAll(PDO::FETCH_ASSOC);
};
$exec = static function (string $sql, array $params): int {
    $statement = WCF::getDB()->prepare($sql);
    $statement->execute($params);

    return $statement->getAffectedRows();
};
echo json_encode(match ($command) {
    'selection' => (static function () use ($args, $query, $exec): int {
        $row = $query(
            "SELECT s.sessionID, s.sessionVariables FROM wcf1_user_session s JOIN wcf1_session l ON l.sessionID = s.sessionID
              WHERE l.userAgent = ? ORDER BY s.lastActivityTime DESC LIMIT 1",
            [$args[0]]
        )[0];
        $variables = unserialize((string)$row['sessionVariables']);
        $variables['frontend'][ApplicationService::SESSION_SELECTION] = [
            'accountHash' => hash('sha256', "application-e2e-{$args[1]}"),
            'characters' => [[
                'blizzardCharacterID' => 980000 + (int)$args[1], 'slug' => "test-{$args[1]}", 'name' => "Testtroll{$args[1]}",
                'surname' => '', 'level' => 20, 'classID' => 1, 'raceID' => 8, 'faction' => 'HORDE',
            ]],
            'time' => TIME_NOW,
        ];

        return $exec("UPDATE wcf1_user_session SET sessionVariables = ? WHERE sessionID = ?", [serialize($variables), $row['sessionID']]);
    })(),
    'token' => (int)$query("SELECT COUNT(*) c FROM wcf1_session WHERE requestURI LIKE ?", ["%{$args[0]}%"])[0]['c']
        + (int)$query("SELECT COUNT(*) c FROM wcf1_user_session WHERE sessionVariables LIKE ?", ["%{$args[0]}%"])[0]['c'],
    'status' => $exec(
        "UPDATE wcf1_lootandorder_application SET status = ?, decisionTime = ? WHERE applicationID = ?",
        [$args[1], TIME_NOW - (int)$args[2], (int)$args[0]]
    ),
    'row' => $query("SELECT * FROM wcf1_lootandorder_application WHERE applicationID = ?", [(int)$args[0]])[0] ?? null,
    'jobs' => (int)$query("SELECT COUNT(*) c FROM wcf1_background_job WHERE job LIKE '%LootAndOrderApplicationArmory%'")[0]['c'],
    'scalar' => array_values($query($args[0])[0] ?? [null])[0],
}), "\n";
