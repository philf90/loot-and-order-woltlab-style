<?php
// Testdaten für das Raid-Paket auf einer LOKALEN Testinstanz mit dem Kalender-Stub (tests/raids/stub-calendar/):
// Kategorien „Raids“ und „Allgemein“, je ein Termin mit Datum (Ersteller TestAdmin), Benutzer RaidHealer, RaidMember und
// RaidRecruit
// (Zufallspasswörter in $RAIDS_TESTENV_STATE (Standard /var/lib/wsc-testenv-raids, www-data, 0700), nicht ausgegeben), erfundene Charaktere (keine echten Namen), Teilnahmen.
//   sudo install -d -o www-data -m 0700 /var/lib/wsc-testenv-raids
//   sudo -u www-data php tests/raids/seed-local.php /var/www/wsc
// Gibt die IDs als JSON aus. Schreibt dauerhaft. Nie gegen eine Instanz mit echten Daten.
declare(strict_types=1);

use wcf\data\category\CategoryAction;
use wcf\data\object\type\ObjectTypeCache;
use wcf\data\user\User;
use wcf\data\user\UserAction;
use wcf\data\user\group\UserGroup;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
if ($wscDir === '' || !is_file($wscDir . '/global.php')) {
    fwrite(STDERR, "usage: php tests/raids/seed-local.php <wsc-dir>\n");
    exit(2);
}
$state = getenv('RAIDS_TESTENV_STATE') ?: '/var/lib/wsc-testenv-raids';
if (!is_dir($state) || !is_writable($state)) {
    fwrite(STDERR, "state directory {$state} missing or not writable\n");
    exit(2);
}
chdir($wscDir);
require $wscDir . '/global.php';

$db = WCF::getDB();
$user = static function (string $name) use ($state): int {
    $existing = User::getUserByUsername($name);
    if ($existing->userID) {
        return (int)$existing->userID;
    }
    $file = "{$state}/" . strtolower($name) . '-password';
    $password = bin2hex(random_bytes(12)) . 'aA1!';
    file_put_contents($file, $password);
    chmod($file, 0600);
    $result = (new UserAction([], 'create', [
        'data' => ['username' => $name, 'email' => strtolower($name) . '@example.invalid', 'password' => $password],
        'groups' => UserGroup::getGroupIDsByType([UserGroup::USERS]),
    ]))->executeAction();

    return (int)$result['returnValues']->userID;
};
$admin = (int)User::getUserByUsername('TestAdmin')->userID;
$healer = $user('RaidHealer');
$member = $user('RaidMember');
$recruit = $user('RaidRecruit');

$objectTypeID = ObjectTypeCache::getInstance()->getObjectTypeIDByName('com.woltlab.wcf.category', 'com.woltlab.calendar.stubCategory');
$category = static function (string $title) use ($objectTypeID, $db): int {
    $statement = $db->prepare("SELECT categoryID FROM wcf1_category WHERE objectTypeID = ? AND title = ?");
    $statement->execute([$objectTypeID, $title]);
    if ($id = $statement->fetchSingleColumn()) {
        return (int)$id;
    }
    $result = (new CategoryAction([], 'create', ['data' => [
        'objectTypeID' => $objectTypeID, 'title' => $title, 'description' => '', 'time' => TIME_NOW,
    ]]))->executeAction();

    return (int)$result['returnValues']->categoryID;
};
$raidCategory = $category('Raids');
$otherCategory = $category('Allgemein');

$event = static function (string $subject, int $categoryID) use ($db, $admin): int {
    $statement = $db->prepare("SELECT eventDateID FROM wcf1_stubcal_event_date JOIN wcf1_stubcal_event USING (eventID) WHERE subject = ?");
    $statement->execute([$subject]);
    if ($id = $statement->fetchSingleColumn()) {
        return (int)$id;
    }
    $db->prepare("INSERT INTO wcf1_stubcal_event (subject, categoryID, userID) VALUES (?, ?, ?)")->execute([$subject, $categoryID, $admin]);
    $eventID = (int)$db->getInsertID('wcf1_stubcal_event', 'eventID');
    $db->prepare("INSERT INTO wcf1_stubcal_event_date (eventID, startTime, endTime) VALUES (?, ?, ?)")
        ->execute([$eventID, TIME_NOW + 86400, TIME_NOW + 86400 + 3 * 3600]);

    return (int)$db->getInsertID('wcf1_stubcal_event_date', 'eventDateID');
};
$raidDate = $event('Testraid', $raidCategory);
$otherDate = $event('Stammtisch', $otherCategory);
// Raid-Termin, dessen Kategorie Mitglieder nicht sehen dürfen (K17)
$hiddenDate = $event('Verborgener Raid', $raidCategory);
$db->prepare("UPDATE wcf1_stubcal_event SET isHidden = 1 WHERE subject = 'Verborgener Raid'")->execute();
// Zeiten bei jedem Lauf: Beginn morgen, kein eigener Anmeldeschluss
$db->prepare("UPDATE wcf1_stubcal_event_date SET startTime = ?, endTime = ?, participationEndTime = 0")
    ->execute([TIME_NOW + 86400, TIME_NOW + 86400 + 3 * 3600]);

// erfundene Charaktere (Region „eu“, Blizzard-IDs im Testbereich 900000+); Stufe und Gildenrang (null = nicht in der
// Gilde) werden bei jedem Lauf gesetzt (Berechtigung E20: Gildencharakter ab Mindeststufe)
$character = static function (int $blizzardID, string $name, int $classID, int $userID, bool $isMain, ?int $spec, ?string $role, int $level = 60, ?int $guildRank = 3) use ($db): int {
    $statement = $db->prepare("SELECT characterID FROM wcf1_lootandorder_character WHERE region = 'eu' AND blizzardCharacterID = ?");
    $statement->execute([$blizzardID]);
    if (!($id = $statement->fetchSingleColumn())) {
        $db->prepare("INSERT INTO wcf1_lootandorder_character (region, blizzardCharacterID, slug, name, level, classID, raceID, faction, time)
                      VALUES ('eu', ?, ?, ?, 60, ?, 2, 'HORDE', ?)")->execute([$blizzardID, strtolower($name), $name, $classID, TIME_NOW]);
        $id = $db->getInsertID('wcf1_lootandorder_character', 'characterID');
    }
    // lastUpdate = jetzt: sonst löscht der Roster-Cronjob den Charakter (30-Tage-Regel, CharacterStore::deleteExpired)
    $db->prepare("UPDATE wcf1_lootandorder_character SET lastUpdate = ?, level = ?, guildRank = ? WHERE characterID = ?")
        ->execute([TIME_NOW, $level, $guildRank, $id]);
    $db->prepare("REPLACE INTO wcf1_lootandorder_character_to_user (characterID, userID, verification, isMain, time, specializationID, role)
                  VALUES (?, ?, 'officer', ?, ?, ?, ?)")->execute([$id, $userID, $isMain ? 1 : 0, TIME_NOW, $spec, $role]);

    return (int)$id;
};
$adminWarrior = $character(900001, 'Testkrieger', 1, $admin, true, 257, 'tank');
$adminPriest = $character(900002, 'Testpriester', 5, $admin, false, 56, 'healer');
$healerDruid = $character(900003, 'Testdruide', 11, $healer, true, 573, 'healer');
// RaidMember: kein berechtigter Charakter (Gildencharakter unter Stufe 60, Charakter der Stufe 60 außerhalb der Gilde)
$memberHunter = $character(900004, 'Testjaeger', 3, $member, true, 163, 'damage', 58, 3);
$memberMage = $character(900005, 'Testmagier', 8, $member, false, 8, 'damage', 60, null);
// RaidRecruit: Charakter außerhalb der Gilde, Zusage „ja“ mit gespeicherter Anmeldung (wie aus 0.1.x)
$recruitWarrior = $character(900006, 'Testkaempfer', 1, $recruit, true, 26, 'damage', 60, null);

// Teilnahmen (bei jedem Lauf zurückgesetzt): RaidHealer „ja“ mit 1 Begleiter und gespeicherter Anmeldung,
// RaidMember „vielleicht“ ohne Anmeldung, RaidRecruit „ja“ mit nicht berechtigtem Charakter; keine Kennzeichen, kein
// Raidleiter
foreach (['wcf1_stubcal_participation', 'wcf1_lootandorder_raid_signup', 'wcf1_lootandorder_raid_date'] as $table) {
    $db->prepare("DELETE FROM {$table} WHERE eventDateID IN (?, ?, ?)")->execute([$raidDate, $otherDate, $hiddenDate]);
}
$db->prepare("INSERT INTO wcf1_stubcal_participation (eventDateID, userID, decision, participants) VALUES (?, ?, 'yes', 2)")
    ->execute([$raidDate, $healer]);
$db->prepare("INSERT INTO wcf1_stubcal_participation (eventDateID, userID, decision, participants) VALUES (?, ?, 'maybe', 1)")
    ->execute([$raidDate, $member]);
$db->prepare("INSERT INTO wcf1_lootandorder_raid_signup (eventDateID, userID, characterID, specializationID, role, tankMark, decision, time)
              VALUES (?, ?, ?, 573, 'healer', '', 'yes', ?)")->execute([$raidDate, $healer, $healerDruid, TIME_NOW]);
$db->prepare("INSERT INTO wcf1_stubcal_participation (eventDateID, userID, decision, participants) VALUES (?, ?, 'yes', 1)")
    ->execute([$raidDate, $recruit]);
$db->prepare("INSERT INTO wcf1_lootandorder_raid_signup (eventDateID, userID, characterID, specializationID, role, tankMark, decision, time)
              VALUES (?, ?, ?, 26, 'damage', '', 'yes', ?)")->execute([$raidDate, $recruit, $recruitWarrior, TIME_NOW]);

echo json_encode([
    'admin' => $admin, 'healer' => $healer, 'member' => $member, 'recruit' => $recruit,
    'raidCategory' => $raidCategory, 'otherCategory' => $otherCategory,
    'raidDate' => $raidDate, 'otherDate' => $otherDate, 'hiddenDate' => $hiddenDate,
    'characters' => [
        'adminWarrior' => $adminWarrior, 'adminPriest' => $adminPriest, 'healerDruid' => $healerDruid,
        'memberHunter' => $memberHunter, 'memberMage' => $memberMage, 'recruitWarrior' => $recruitWarrior,
    ],
]), "\n";
