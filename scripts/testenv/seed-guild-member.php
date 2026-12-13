<?php
// Testdaten für die Oberflächenprüfung der Gruppe für Gildenmitglieder (Roster 0.15.0) auf einer LOKALEN Testinstanz:
// wendet das bereinigte Roster-Fixture an (8 Gildencharaktere mit Rang, GuildRosterSync::applyResponse) und legt den
// Benutzer `TestMember` (Standardgruppen, Zufallspasswort, nicht ausgegeben) an, falls er fehlt.
//   sudo -u www-data php scripts/testenv/seed-guild-member.php /var/www/wsc
// Schreibt dauerhaft (keine Transaktion). Nie gegen eine Instanz mit echten Daten.
declare(strict_types=1);

use wcf\data\user\User;
use wcf\data\user\UserAction;
use wcf\data\user\group\UserGroup;
use wcf\system\lootandorder\GuildRosterSync;

$wscDir = rtrim($argv[1] ?? '', '/');
if ($wscDir === '' || !is_file($wscDir . '/global.php')) {
    fwrite(STDERR, "usage: php scripts/testenv/seed-guild-member.php <wsc-dir>\n");
    exit(2);
}
$roster = json_decode(
    file_get_contents(__DIR__ . '/../../tests/fixtures/blizzard-forever/guild-roster.json'),
    true,
    512,
    JSON_THROW_ON_ERROR
);
chdir($wscDir);
require $wscDir . '/global.php';

$status = GuildRosterSync::applyResponse($roster, 'eu', TIME_NOW);
echo "roster: {$status['result']}, {$status['members']} members\n";

if (User::getUserByUsername('TestMember')->userID) {
    echo "TestMember exists\n";
} else {
    (new UserAction([], 'create', [
        'data' => [
            'username' => 'TestMember',
            'email' => 'member@example.invalid',
            'password' => bin2hex(random_bytes(16)),
        ],
        'groups' => UserGroup::getGroupIDsByType([UserGroup::USERS]),
    ]))->executeAction();
    echo "TestMember created\n";
}
