<?php
// Testdaten für die Gildenhalle (Roster 0.28.0) auf einer LOKALEN Testinstanz mit installiertem Roster-Paket (Region eu):
//   sudo -u www-data php scripts/testenv/seed-guild-hall.php /var/www/wsc <kennwort>
// Acht erfundene Charaktere (sieben in der Gilde) mit offenen Quests aus tests/fixtures/blizzard-forever/quests-de.json und
// Dungeon-Siegen und Statistikwerten (ab 0.29.0: dieser und voriger Monat), dazu die Benutzer `HallMember` (Gruppe „Hallentest“ mit canViewGuildHall, zwei Charaktere) und `HallUser`
// (nur Standardgruppen). Gibt die IDs als JSON aus. Schreibt dauerhaft und LEERT vorher Charaktere und Quest-Katalog des
// Roster-Pakets. Nie gegen eine Instanz mit echten Daten.
declare(strict_types=1);

use wcf\data\user\group\UserGroup;
use wcf\data\user\group\UserGroupAction;
use wcf\data\user\UserAction;
use wcf\system\lootandorder\ActivityData;
use wcf\system\lootandorder\CharacterStatistics;
use wcf\system\registry\RegistryHandler;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
$password = $argv[2] ?? '';
if ($password === '' || !is_file($wscDir . '/global.php')) {
    fwrite(STDERR, "usage: php scripts/testenv/seed-guild-hall.php <wsc-dir> <password>\n");
    exit(2);
}
$fixtures = __DIR__ . '/../../tests/fixtures/blizzard-forever/';
$catalog = json_decode(file_get_contents($fixtures . 'quests-de.json'), true, 512, JSON_THROW_ON_ERROR)['quests'];
chdir($wscDir);
require $wscDir . '/global.php';

$db = WCF::getDB();
$exec = static fn (string $sql, array $params = []) => $db->prepare($sql)->execute($params);
$scalar = static function (string $sql, array $params = []) use ($db): mixed {
    $statement = $db->prepare($sql);
    $statement->execute($params);

    return $statement->fetchSingleColumn();
};
$exec("DELETE FROM wcf1_lootandorder_character");
$exec("DELETE FROM wcf1_lootandorder_quest");
$now = TIME_NOW;

$optionID = (int)$scalar("SELECT optionID FROM wcf1_user_group_option WHERE optionName = 'user.lootandorder.canViewGuildHall'");
$groupID = (int)$scalar("SELECT groupID FROM wcf1_user_group WHERE groupName = 'Hallentest'")
    ?: (new UserGroupAction([], 'create', ['data' => ['groupName' => 'Hallentest', 'groupType' => UserGroup::OTHER], 'options' => [$optionID => 1]]))->executeAction()['returnValues']->groupID;
$users = [];
foreach (['HallMember' => [$groupID], 'HallUser' => []] as $name => $groups) {
    $users[$name] = (new UserAction([], 'create', [
        'data' => ['username' => $name, 'email' => strtolower($name) . '@example.invalid', 'password' => $password, 'activationCode' => 0],
        'groups' => [...UserGroup::getGroupIDsByType([UserGroup::EVERYONE, UserGroup::USERS]), ...$groups],
    ]))->executeAction()['returnValues']->userID;
}

foreach ($catalog as $response) {
    $quest = ActivityData::quest($response, $response['id']);
    // Quest 94309 bleibt wie vor dem ersten Abruf: englischer Titel, kein Gebiet
    $exec(
        "INSERT INTO wcf1_lootandorder_quest (questID, title, areaName, typeID, typeName, locale, status, lastFetch) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
        $response['id'] === 94309
            ? [94309, "Craftsman's Writ: Star Belt", '', 0, '', '', 'pending', 0]
            : [$response['id'], $quest['title'], $quest['areaName'], $quest['typeID'], $quest['typeName'], 'de_DE', 'ok', $now]
    );
}

// Name, Nachname, Stufe, Klasse, Volk, Rang (null = nicht in der Gilde), Benutzer, Tage seit dem Login, offene Quests
$characters = [
    ['Tharok', 'Aschenfaust', 24, 1, 2, 2, 'HallMember', 0, [870, 848, 5726, 5728, 5761, 914, 1491, 94309]],
    ['Zinji', 'Knochenlied', 17, 5, 8, 4, 'HallMember', 1, [870, 844, 5722, 899]],
    ['Ysra', 'Nachtfunke', 25, 8, 5, 3, null, 0, [5728, 5761, 5722, 6563, 736, 8368]],
    ['Vela', 'Windschnitt', 19, 3, 8, 4, null, 2, [870, 844, 899, 5726, 914]],
    ['Halka', 'Donnerhuf', 22, 11, 6, 4, null, 13, [749, 756, 5088, 94309]],
    ['Murgan', 'Steinhuf', 23, 7, 6, 5, null, 3, [749, 756, 5088, 848]],
    // zählen nicht: Login zu lange her, nicht mehr in der Gilde
    ['Borok', 'Staubwind', 30, 9, 5, 5, null, 15, [870, 2936]],
    ['Ragna', 'Kupferklinge', 31, 4, 2, null, null, 0, [870, 1446]],
];
$ids = [];
foreach ($characters as $i => [$name, $surname, $level, $classID, $raceID, $rank, $user, $days, $quests]) {
    $login = $now - $days * 86400 - 3600;
    $exec(
        "INSERT INTO wcf1_lootandorder_character (region, blizzardCharacterID, slug, name, surname, level, classID, raceID, faction, guildRank, lastUpdate, time, lastLogin)
         VALUES ('eu', ?, ?, ?, ?, ?, ?, ?, 'HORDE', ?, ?, ?, ?)",
        [990001 + $i, strtolower("{$name}-{$surname}"), $name, $surname, $level, $classID, $raceID, $rank, $now, $now, $login]
    );
    $ids[$name] = $characterID = (int)$scalar("SELECT characterID FROM wcf1_lootandorder_character WHERE blizzardCharacterID = ?", [990001 + $i]);
    $exec(
        "INSERT INTO wcf1_lootandorder_character_activity (characterID, questLogin, questTime, bossKillLogin, bossKillTime) VALUES (?, ?, ?, ?, ?)",
        [$characterID, $login, $now - 600, $login, $now - 600]
    );
    foreach ($quests as $questID) {
        $exec("INSERT INTO wcf1_lootandorder_character_quest (characterID, questID) VALUES (?, ?)", [$characterID, $questID]);
    }
    if ($user !== null) {
        $exec("INSERT INTO wcf1_lootandorder_character_to_user (characterID, userID, verification, time) VALUES (?, ?, 'battlenet', ?)", [$characterID, $users[$user], $now]);
    }
}
$day = static fn (int $days): int => $now - $days * 86400;
foreach ([
    ['Tharok', 15027, 'Siege über Bazzalan (Flammenschlund)', 1, $day(1)],
    ['Ysra', 15027, 'Siege über Bazzalan (Flammenschlund)', 4, $day(2)],
    ['Vela', 1094, 'Ein anders aufgebauter Name', 2, $day(3)],
    ['Ragna', 1093, 'Siege über Edwin van Cleef (Die Todesminen)', 1, $day(0)],
    // älter als die Box, nur für die Chronik (ab 0.29.0): zwei am selben Tag, einer später
    ['Tharok', 900, 'Siege über Mutanus den Verschlinger (Die Höhlen des Wehklagens)', 1, $day(60)],
    ['Zinji', 900, 'Siege über Mutanus den Verschlinger (Die Höhlen des Wehklagens)', 1, $day(60) - 60],
    ['Vela', 900, 'Siege über Mutanus den Verschlinger (Die Höhlen des Wehklagens)', 1, $day(55)],
] as [$name, $statisticID, $title, $quantity, $time]) {
    $exec("INSERT INTO wcf1_lootandorder_character_boss_kill (characterID, statisticID, name, quantity, time) VALUES (?, ?, ?, ?, ?)", [$ids[$name], $statisticID, $title, $quantity, $time]);
}
$exec("INSERT INTO wcf1_lootandorder_character_level_up (characterID, oldLevel, newLevel, time) VALUES (?, 23, 24, ?)", [$ids['Tharok'], $day(1)]);

// Statistikwerte (ab 0.29.0): Name => Schlüssel => [Wert, Zuwachs diesen Monat, Zuwachs vorigen Monat]
$month = CharacterStatistics::month($now);
foreach ([
    'Tharok' => ['creatures' => [9008, 120, 0], 'quests' => [779, 9, 40], 'dungeons' => [19, 2, 0], 'flights' => [162, 0, 0], 'potions' => [35, 0, 0], 'deaths' => [16, 1, 0]],
    'Zinji' => ['creatures' => [804, 300, 10], 'fish' => [55, 5, 0], 'potions' => [35, 4, 0], 'deaths' => [4, 0, 0]],
    'Ysra' => ['creatures' => [2500, 0, 0], 'fish' => [19, 5, 0], 'deaths' => [47, 3, 0]],
    // nicht mehr in der Gilde
    'Ragna' => ['creatures' => [99999, 99999, 0]],
] as $name => $values) {
    foreach ($values as $key => [$value, $gain, $lastGain]) {
        $exec("INSERT INTO wcf1_lootandorder_character_statistic (characterID, statisticID, value) VALUES (?, ?, ?)", [$ids[$name], ActivityData::STATISTICS[$key], $value]);
        foreach ([$month => $gain, CharacterStatistics::previousMonth($month) => $lastGain] as $in => $amount) {
            if ($amount) {
                $exec("INSERT INTO wcf1_lootandorder_character_statistic_gain (characterID, month, statisticID, gain) VALUES (?, ?, ?, ?)", [$ids[$name], $in, ActivityData::STATISTICS[$key], $amount]);
            }
        }
    }
    $exec("UPDATE wcf1_lootandorder_character_activity SET statisticLogin = 1, statisticTime = ? WHERE characterID = ?", [$now - 600, $ids[$name]]);
}
RegistryHandler::getInstance()->set('de.pf90.lootandorder.roster', 'statisticsSince', (string)$day(90));

echo json_encode(['characters' => $ids, 'users' => $users], JSON_THROW_ON_ERROR), "\n";
