<?php
// Helfer für tests/applications/e2e-local.cjs: liest und schreibt die Datenbank einer LOKALEN Testinstanz.
//   php tests/applications/e2e-helper.php <wsc-dir> <befehl> [argumente …]     Ausgabe JSON
// Befehle:
//   selection <user-agent> <nr> [nr …]   Charakterauswahl in die Sitzung legen, wie nach der Anmeldung mit Battle.net;
//                                    die erste Nummer bestimmt das Battle.net-Konto
//   guild <nr>                       Charakter dieser Nummer als Gildenmitglied im Roster anlegen
//   icons                            Klassen- und Volks-Symbol der Testcharaktere speichern (sonst von Blizzard)
//   token <text>                     sucht den Text in beiden Sitzungstabellen (0 = nirgends)
//   status <id> <status> <alter>     Status und Entscheidung (Sekunden zurück) setzen
//   armoryNotFound <id> <stufe>      Armory-Abruf ohne Profil, Stufe des Charakters setzen
//   avatar <id>                      Porträt des Charakters speichern (84 × 84 wie von Blizzard)
//   row <id>                         Bewerbung
//   jobs                             offene Hintergrundaufgaben des Pakets
//   flood <sekunden …>               Zähler neuer Bewerbungen des lokalen Besuchers (Gast) ersetzen, je Eintrag das Alter
//   floodReply <sekunden …>          ebenso für Antworten auf der Statusseite
//   scalar <sql>
declare(strict_types=1);

use wcf\data\object\type\ObjectTypeCache;
use wcf\system\flood\FloodControl;
use wcf\system\lootandorder\application\ApplicationService;
use wcf\system\lootandorder\BlizzardApiClient;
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
            'characters' => array_map(static fn (string $nr): array => [
                'blizzardCharacterID' => 980000 + (int)$nr, 'slug' => "test-{$nr}", 'name' => "Testtroll{$nr}",
                'surname' => '', 'level' => 20, 'classID' => 1,
                // 54: Himmelsgeborener, Volk ohne bekanntes Symbol
                'raceID' => (int)$nr === 54 ? 96 : 8, 'faction' => 'HORDE',
            ], array_slice($args, 1)),
            'time' => TIME_NOW,
        ];

        return $exec("UPDATE wcf1_user_session SET sessionVariables = ? WHERE sessionID = ?", [serialize($variables), $row['sessionID']]);
    })(),
    'guild' => $exec(
        "INSERT INTO wcf1_lootandorder_character (region, blizzardCharacterID, slug, name, guildRank) VALUES (?, ?, ?, ?, 0)",
        [BlizzardApiClient::getRegion(), 980000 + (int)$args[0], "test-{$args[0]}", "Testtroll{$args[0]}"]
    ),
    'armoryNotFound' => $exec("UPDATE wcf1_lootandorder_application SET level = ? WHERE applicationID = ?", [(int)$args[1], (int)$args[0]])
        + $exec(
            "INSERT INTO wcf1_lootandorder_application_armory (applicationID, data, lastFetch, lastAttempt, status) VALUES (?, '', 0, ?, 'notFound')
             ON DUPLICATE KEY UPDATE data = '', lastFetch = 0, status = 'notFound'",
            [(int)$args[0], TIME_NOW]
        ),
    'avatar' => (static function () use ($args, $exec): int {
        $image = imagecreatetruecolor(84, 84);
        imagefill($image, 0, 0, imagecolorallocate($image, 170, 40, 30));
        ob_start();
        imagepng($image);

        return $exec(
            "INSERT INTO wcf1_lootandorder_application_image (applicationID, imageType, mimeType, data, time) VALUES (?, 'avatar', 'image/png', ?, ?)",
            [(int)$args[0], ob_get_clean(), TIME_NOW]
        );
    })(),
    'icons' => (static function () use ($exec): int {
        $file = tempnam(sys_get_temp_dir(), 'icon');
        $image = imagecreatetruecolor(56, 56);
        imagefill($image, 0, 0, imagecolorallocate($image, 170, 40, 30));
        imagejpeg($image, $file);
        $data = file_get_contents($file);
        unlink($file);
        foreach (['class-1', 'race-8'] as $key) {
            $exec(
                "INSERT INTO wcf1_lootandorder_armory_image (imageKey, mimeType, data, time) VALUES (?, 'image/jpeg', ?, ?)
                 ON DUPLICATE KEY UPDATE time = VALUES(time)",
                [$key, $data, TIME_NOW]
            );
        }

        return 1;
    })(),
    'token' => (int)$query("SELECT COUNT(*) c FROM wcf1_session WHERE requestURI LIKE ?", ["%{$args[0]}%"])[0]['c']
        + (int)$query("SELECT COUNT(*) c FROM wcf1_user_session WHERE sessionVariables LIKE ?", ["%{$args[0]}%"])[0]['c'],
    'status' => $exec(
        "UPDATE wcf1_lootandorder_application SET status = ?, decisionTime = ? WHERE applicationID = ?",
        [$args[1], TIME_NOW - (int)$args[2], (int)$args[0]]
    ),
    'row' => $query("SELECT * FROM wcf1_lootandorder_application WHERE applicationID = ?", [(int)$args[0]])[0] ?? null,
    'jobs' => (int)$query("SELECT COUNT(*) c FROM wcf1_background_job WHERE job LIKE '%LootAndOrderApplicationArmory%'")[0]['c'],
    'flood', 'floodReply' => (static function () use ($args, $exec, $command): int {
        $type = $command === 'flood' ? ApplicationService::FLOOD_CONTROL_APPLICATION : ApplicationService::FLOOD_CONTROL_REPLY;
        $exec(
            "DELETE FROM wcf1_flood_control WHERE objectTypeID = ?",
            [ObjectTypeCache::getInstance()->getObjectTypeIDByName('com.woltlab.wcf.floodControl', $type)]
        );
        foreach ($args as $age) {
            foreach (['127.0.0.1', '::1'] as $ip) {
                FloodControl::getInstance()->registerGuestContent($type, $ip, TIME_NOW - (int)$age);
            }
        }

        return count($args);
    })(),
    'scalar' => array_values($query($args[0])[0] ?? [null])[0],
}), "\n";
