<?php
// Testdaten für die Raid-Bereitschaft (Roster 0.39.0) auf einer LOKALEN Testinstanz, nach scripts/testenv/seed-guild-hall.php (erfundene
// Charaktere, Benutzer HallMember und HallUser):
//   sudo -u www-data php scripts/testenv/seed-raid.php /var/www/wsc [none]
// Hebt sieben der acht Charaktere auf Stufe 55 und mehr, legt Einstimmung und nachgebaute Ausrüstung an und trägt die 15 Quests ins Verzeichnis
// ein. Mit `none` bleiben alle unter Stufe 55 (Leerzustand). Schreibt dauerhaft. Nie gegen eine Instanz mit echten Daten.
declare(strict_types=1);

use wcf\system\lootandorder\ArmoryData;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
if ($wscDir === '' || !is_file($wscDir . '/global.php')) {
    fwrite(STDERR, "usage: php scripts/testenv/seed-raid.php <wsc-dir> [none]\n");
    exit(2);
}
chdir($wscDir);
require $wscDir . '/global.php';

$exec = static fn (string $sql, array $params = []) => WCF::getDB()->prepare($sql)->execute($params);
// Namen, Gebiete und Typen aus Blizzards Quest-Schnittstelle (de_DE, abgerufen 2026-12-30)
foreach ([
    [98325, 'Blut und Donner', 'Blackrockspitze', 'Dungeon'],
    [4903, 'Befehl des Kriegsherrn', 'Blackrockspitze', 'Dungeon'],
    [4941, 'Eitriggs Weisheit', 'Orgrimmar', ''],
    [4974, 'Für die Horde!', 'Blackrockspitze', 'Dungeon'],
    [6566, 'Was der Wind erzählt', 'Orgrimmar', ''],
    [6567, 'Der Champion der Horde', 'Orgrimmar', ''],
    [6568, 'Nachricht von Rexxar', 'Desolace', ''],
    [6569, 'Oculus-Illusionen', 'Blackrockspitze', 'Dungeon'],
    [6570, 'Aschenschwinge', 'Marschen von Dustwallow', 'Elite'],
    [6582, 'Die Prüfung der Schädel, Scryer', 'Marschen von Dustwallow', 'Schlachtzug'],
    [6583, 'Die Prüfung der Schädel, Somnus', 'Marschen von Dustwallow', 'Schlachtzug'],
    [6584, 'Die Prüfung der Schädel, Chronalis', 'Marschen von Dustwallow', 'Schlachtzug'],
    [6585, 'Die Prüfung der Schädel, Axtroz', 'Marschen von Dustwallow', 'Schlachtzug'],
    [6601, 'Aufstieg...', 'Marschen von Dustwallow', ''],
    [6602, 'Blut des schwarzen Großdrachen-Helden', 'Blackrockspitze', 'Dungeon'],
] as [$questID, $name, $area, $type]) {
    $exec("REPLACE INTO wcf1_lootandorder_quest_directory (questID, name, areaName, typeName, details, lastSeen, lastFetch, lastAttempt) VALUES (?, ?, ?, ?, '[]', ?, ?, ?)", [$questID, $name, $area, $type, ...array_fill(0, 3, TIME_NOW)]);
}
// Klassensymbole: einfarbige Flächen
foreach ([1, 2, 3, 4, 5, 7, 8, 9, 11] as $classID) {
    $image = imagecreatetruecolor(56, 56);
    imagefill($image, 0, 0, imagecolorallocate($image, 40 + $classID * 15, 60, 200 - $classID * 12));
    ob_start();
    imagejpeg($image);
    $exec("REPLACE INTO wcf1_lootandorder_armory_image (imageKey, characterID, mimeType, data, width, height, time) VALUES (?, NULL, 'image/jpeg', ?, 56, 56, ?)", ["class-{$classID}", ob_get_clean(), TIME_NOW]);
}
if (($argv[2] ?? '') === 'none') {
    exit;
}

$slots = ['HEAD' => 'HEAD', 'NECK' => 'NECK', 'SHOULDER' => 'SHOULDER', 'BACK' => 'CLOAK', 'CHEST' => 'CHEST', 'WRIST' => 'WRIST', 'HANDS' => 'HAND', 'WAIST' => 'WAIST',
    'LEGS' => 'LEGS', 'FEET' => 'FEET', 'FINGER_1' => 'FINGER', 'FINGER_2' => 'FINGER', 'TRINKET_1' => 'TRINKET', 'TRINKET_2' => 'TRINKET', 'MAIN_HAND' => 'WEAPON', 'OFF_HAND' => 'SHIELD', 'RANGED' => 'RANGED'];
$withDurability = ['HEAD', 'SHOULDER', 'CHEST', 'WRIST', 'HANDS', 'WAIST', 'LEGS', 'FEET', 'MAIN_HAND', 'OFF_HAND'];
// Name => Stufe, erledigte Quests (null = noch nicht abgerufen), nicht verzaubert, leer, Haltbarkeit in Prozent je Platz ('' = übrige), Feuerresistenz
foreach ([
    'Tharok' => [60, [6570, 6583], ['BACK', 'HEAD', 'SHOULDER', 'NECK', 'RANGED'], [], ['' => 88, 'LEGS' => 61], 48],
    'Zinji' => [57, [98325, 4903], ['CHEST', 'LEGS', 'HANDS', 'FEET', 'WRIST', 'BACK', 'MAIN_HAND', 'HEAD', 'SHOULDER', 'NECK'], ['TRINKET_2', 'OFF_HAND'], ['' => 31, 'HANDS' => 12], 10],
    'Ysra' => [60, [6602], [], [], ['' => 97, 'WAIST' => 90], 85],
    'Vela' => [58, [6570], ['WRIST', 'MAIN_HAND'], ['FINGER_2'], ['' => 74, 'FEET' => 0], 22],
    'Halka' => [56, null, ['CHEST'], ['RANGED'], ['' => 100], 0],
    'Murgan' => [60, [4974, 98325, 4903, 4941], ['BACK', 'OFF_HAND'], [], ['' => 66, 'CHEST' => 52], 35],
    'Borok' => [55, [], ['LEGS'], [], ['' => 80], 5],
] as $name => [$level, $quests, $plain, $empty, $durability, $fire]) {
    $statement = WCF::getDB()->prepare("SELECT characterID, lastLogin FROM wcf1_lootandorder_character WHERE name = ?");
    $statement->execute([$name]);
    ['characterID' => $characterID, 'lastLogin' => $login] = $statement->fetchArray();
    $exec("UPDATE wcf1_lootandorder_character SET level = ? WHERE characterID = ?", [$level, $characterID]);
    $equipped = [];
    foreach (array_diff_key($slots, array_flip($empty)) as $slot => $type) {
        $equipped[] = [
            'slot' => ['type' => $slot, 'name' => $slot], 'item' => ['id' => 900000], 'name' => 'Testgegenstand', 'quality' => ['type' => 'RARE', 'name' => 'Selten'],
            'inventory_type' => ['type' => $type], 'enchantments' => in_array($slot, $plain, true) ? [] : [['enchantment_slot' => ['type' => 'PERMANENT']]],
            'durability' => in_array($slot, $withDurability, true) ? ['value' => $v = $durability[$slot] ?? $durability[''], 'display_string' => "Haltbarkeit {$v} / 100"] : null,
        ];
    }
    $data = ArmoryData::fromResponses(['equipment' => ['equipped_items' => $equipped], 'statistics' => ['fire_resistance' => ['effective' => $fire]]]);
    $exec("REPLACE INTO wcf1_lootandorder_character_armory (characterID, data, lastFetch, lastAttempt, status) VALUES (?, ?, ?, ?, 'ok')", [$characterID, json_encode($data, JSON_THROW_ON_ERROR), TIME_NOW, TIME_NOW]);
    if ($quests !== null) {
        $exec("UPDATE wcf1_lootandorder_character_activity SET attunementLogin = ?, attunementTime = ? WHERE characterID = ?", [$login, TIME_NOW, $characterID]);
        foreach ($quests as $questID) {
            $exec("INSERT INTO wcf1_lootandorder_character_attunement (characterID, questID) VALUES (?, ?)", [$characterID, $questID]);
        }
    }
}
