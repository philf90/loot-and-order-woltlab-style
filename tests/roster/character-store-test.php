<?php
// Integrationstest für CharacterStore gegen eine lokale Testinstanz mit installiertem Roster-Paket.
// Aufruf (als Webserver-Benutzer, z. B. www-data):
//   php tests/roster/character-store-test.php /var/www/wsc
// Alles läuft in einer äußeren Transaktion, die am Ende zurückgerollt wird (WoltLab schachtelt über Savepoints):
// die Instanz bleibt unverändert. Testdaten: bereinigte Phase-2-Fixtures (tests/fixtures/blizzard-forever/).
// Nur für lokale Testinstanzen, nie gegen eine Instanz mit echten Daten.
declare(strict_types=1);

use wcf\data\lootandorder\character\RosterCharacterList;
use wcf\system\lootandorder\OfficerAssignment;
use wcf\system\lootandorder\CharacterSelection;
use wcf\system\lootandorder\CharacterLevelUps;
use wcf\system\lootandorder\CharacterData;
use wcf\system\lootandorder\CharacterStore;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\BlizzardApiException;
use wcf\system\lootandorder\GuildRosterSync;
use wcf\system\lootandorder\ProfileRefresh;
use wcf\system\registry\RegistryHandler;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
if ($wscDir === '' || !is_file($wscDir . '/global.php')) {
    fwrite(STDERR, "usage: php tests/roster/character-store-test.php <wsc-dir>\n");
    exit(2);
}
$fixtures = __DIR__ . '/../fixtures/blizzard-forever/';
chdir($wscDir);
// Fehler beim Laden von WoltLab (z. B. keine Datenbank) beendet der Fehlerhandler des Core mit Exit-Code 0:
// ohne erreichte Zusammenfassung als Fehlschlag werten
$completed = false;
register_shutdown_function(static function () use (&$completed): void {
    if (!$completed) {
        fwrite(STDERR, "character-store-test: aborted before the summary\n");
        exit(1);
    }
});
require $wscDir . '/global.php';

$load = static fn (string $f): array => json_decode(file_get_contents($fixtures . $f), true, 512, JSON_THROW_ON_ERROR);
$checks = 0;
$failed = 0;
$check = static function (bool $ok, string $label) use (&$checks, &$failed): void {
    $checks++;
    if (!$ok) {
        $failed++;
        echo "FAIL: {$label}\n";
    }
};
$db = WCF::getDB();
$scalar = static function (string $sql, array $params = []) use ($db) {
    $statement = $db->prepare($sql);
    $statement->execute($params);

    return $statement->fetchSingleColumn();
};
$fetchAll = static function (string $sql, array $params = []) use ($db): array {
    $statement = $db->prepare($sql);
    $statement->execute($params);

    return $statement->fetchAll(\PDO::FETCH_ASSOC);
};
$exec = static function (string $sql, array $params = []) use ($db): void {
    $db->prepare($sql)->execute($params);
};
$owner = static fn (int $blizzardID) => $scalar(
    "SELECT ctu.userID FROM wcf1_lootandorder_character_to_user ctu
     JOIN wcf1_lootandorder_character c ON c.characterID = ctu.characterID
     WHERE c.region = 'eu' AND c.blizzardCharacterID = ?",
    [$blizzardID]
);
$exists = static fn (int $blizzardID): bool => (int)$scalar(
    "SELECT COUNT(*) FROM wcf1_lootandorder_character WHERE region = 'eu' AND blizzardCharacterID = ?",
    [$blizzardID]
) === 1;

$col0 = static fn (int $blizzardID) => $scalar(
    "SELECT level FROM wcf1_lootandorder_character WHERE region = 'eu' AND blizzardCharacterID = ?",
    [$blizzardID]
);

// Aufstiege ohne Datenbank (0.10.0): nur bekannte Charaktere mit 0 < alt < neu
$known = [100 => ['characterID' => 1, 'level' => 10], 200 => ['characterID' => 2, 'level' => 0], 300 => ['characterID' => 3, 'level' => 20]];
$detected = CharacterLevelUps::detect($known, [
    ['blizzardCharacterID' => 100, 'level' => 12],
    ['blizzardCharacterID' => 200, 'level' => 5],
    ['blizzardCharacterID' => 300, 'level' => 19],
    ['blizzardCharacterID' => 400, 'level' => 30],
    ['blizzardCharacterID' => 300, 'level' => 20],
]);
$check($detected === [['characterID' => 1, 'oldLevel' => 10, 'newLevel' => 12]], 'detectLevelUps: only known, 0 < old < new');
$check(CharacterLevelUps::detect([], [['blizzardCharacterID' => 1, 'level' => 2]]) === [], 'detectLevelUps: new character, no entry');

// Kontoprofil wie /profile/user/wow aus den Roster-Fixtures (Feldstruktur laut WoW-Profil-API: wow_accounts[].characters[])
$roster = $load('guild-roster.json')['members'];
$asAccountCharacter = static fn (array $m): array => [
    'character' => ['href' => "https://eu.api.blizzard.com/profile/wow/character/{$m['character']['slug']}?namespace=profile-forever-eu"],
    'id' => $m['character']['id'],
    'name' => $m['character']['name'],
    'level' => $m['character']['level'],
    'playable_class' => ['id' => $m['character']['playable_class']['id']],
    'playable_race' => ['id' => $m['character']['playable_race']['id']],
    'faction' => ['type' => $m['character']['faction']['type']],
];
$accountA = CharacterData::fromAccountProfile(['wow_accounts' => [
    ['id' => 1, 'characters' => array_map($asAccountCharacter, array_slice($roster, 0, 3))],
]]);
$accountB = CharacterData::fromAccountProfile(['wow_accounts' => [
    ['id' => 2, 'characters' => array_map($asAccountCharacter, array_slice($roster, 2, 2))],
]]);
$check(count($accountA) === 3 && count($accountB) === 2, 'account fixtures: 3 + 2 characters');
[$c1, $c2, $c3, $c4] = array_column(array_slice($roster, 0, 4), 'character');

// Vorbedingung: keine Charaktere mit den Fixture-IDs auf der Instanz (sonst wären die Erwartungen falsch)
$present = (int)$scalar(
    "SELECT COUNT(*) FROM wcf1_lootandorder_character WHERE region = 'eu' AND blizzardCharacterID IN (?, ?, ?, ?, ?, ?, ?, ?)",
    array_column(array_column($roster, 'character'), 'id')
);
if ($present > 0) {
    fwrite(STDERR, "precondition failed: {$present} fixture characters already stored on this instance\n");
    $completed = true; // eigener Exit-Code 2, nicht vom Abbruch-Wächter überschreiben
    exit(2);
}

// Registry-Status des Gildenabgleichs: wird am Ende wiederhergestellt (Registry schreibt erst beim Beenden)
$registryBefore = RegistryHandler::getInstance()->get('de.pf90.lootandorder.roster', 'guildSync');
$refreshRegistryBefore = RegistryHandler::getInstance()->get('de.pf90.lootandorder.roster', 'profileRefresh');
// ab 0.15.0: ProfileRefresh gleicht nach gelöschten Charakteren die Gruppe für Gildenmitglieder ab (Status in der Registry)
$memberGroupRegistryBefore = RegistryHandler::getInstance()->get('de.pf90.lootandorder.roster', 'guildMemberGroup');

$db->beginTransaction();
try {
    $exec(
        "INSERT INTO wcf1_user (username, email, password, registrationDate) VALUES (?, ?, ?, ?), (?, ?, ?, ?)",
        ['lo-store-test-a', 'a@example.invalid', 'invalid:', TIME_NOW, 'lo-store-test-b', 'b@example.invalid', 'invalid:', TIME_NOW]
    );
    $userA = (int)$scalar("SELECT userID FROM wcf1_user WHERE username = 'lo-store-test-a'");
    $userB = (int)$scalar("SELECT userID FROM wcf1_user WHERE username = 'lo-store-test-b'");

    // 1) Verknüpfen: 3 Charaktere, Konto gespeichert
    $count = CharacterStore::linkBattleNetAccount($userA, 'eu', 'acct-a', $accountA, 1000);
    $check($count === 3, 'link A: 3 characters');
    $check(CharacterStore::getUserIDByAccount('eu', 'acct-a') === $userA, 'link A: account → user');
    $check(CharacterStore::hasAccount($userA) && !CharacterStore::hasAccount($userB), 'hasAccount');
    $check((int)$owner($c1['id']) === $userA && (int)$owner($c3['id']) === $userA, 'link A: owner of c1, c3');
    $check($scalar("SELECT name FROM wcf1_lootandorder_character WHERE blizzardCharacterID = ?", [$c1['id']]) === $c1['name'], 'link A: name stored');

    // Main-Auswahl (0.3.0): höchstens ein Main je Benutzer, nur eigene Charaktere, 0 entfernt
    $characterID = static fn (int $blizzardID): int => (int)$scalar(
        "SELECT characterID FROM wcf1_lootandorder_character WHERE region = 'eu' AND blizzardCharacterID = ?",
        [$blizzardID]
    );
    $mains = static fn (int $userID): array => array_map('intval', array_column(
        $fetchAll("SELECT c.blizzardCharacterID FROM wcf1_lootandorder_character_to_user ctu JOIN wcf1_lootandorder_character c USING (characterID) WHERE ctu.userID = ? AND ctu.isMain = 1", [$userID]),
        'blizzardCharacterID'
    ));
    $check(CharacterSelection::setMainCharacter($userA, $characterID($c3['id'])) && $mains($userA) === [$c3['id']], 'main: c3 set');
    // Profil-Sidebar (0.4.0): getMainCharacter liefert genau den Main
    $mainOf = static fn (int $userID): ?int => ($m = CharacterSelection::getMainCharacter($userID)) === null ? null : (int)$m->blizzardCharacterID;
    $check($mainOf($userA) === $c3['id'] && CharacterSelection::getMainCharacter($userA)->getTitle() !== '', 'sidebar: main of A is c3');
    $check($mainOf($userB) === null && $mainOf(0) === null, 'sidebar: no main for B and user 0');
    $check(CharacterSelection::setMainCharacter($userA, $characterID($c2['id'])) && $mains($userA) === [$c2['id']], 'main: switch to c2, only one main');
    $check(!CharacterSelection::setMainCharacter($userB, $characterID($c2['id'])) && $mains($userA) === [$c2['id']] && $mains($userB) === [], 'main: foreign character rejected, nothing changed');
    $check(!CharacterSelection::setMainCharacter($userA, 999999999) && $mains($userA) === [$c2['id']], 'main: unknown character rejected');
    $check(CharacterSelection::setMainCharacter($userA, 0) && $mains($userA) === [], 'main: removed with 0');
    $check($mainOf($userA) === null, 'sidebar: no main after removal');
    $check(CharacterSelection::setMainCharacter($userB, 0) && $mains($userB) === [], 'main: removing without characters is harmless');

    // 2) Main-Kennzeichen bleibt beim erneuten Einlesen desselben Benutzers erhalten
    CharacterSelection::setMainCharacter($userA, $characterID($c3['id']));
    CharacterStore::linkBattleNetAccount($userA, 'eu', 'acct-a', $accountA, 2000);
    $check((int)$scalar("SELECT ctu.isMain FROM wcf1_lootandorder_character_to_user ctu JOIN wcf1_lootandorder_character c USING (characterID) WHERE c.blizzardCharacterID = ?", [$c3['id']]) === 1, 'refresh A: isMain kept');
    $check((int)$scalar("SELECT ctu.time FROM wcf1_lootandorder_character_to_user ctu JOIN wcf1_lootandorder_character c USING (characterID) WHERE c.blizzardCharacterID = ?", [$c3['id']]) === 1000, 'refresh A: link time kept');

    // 3) Offiziers-Zuordnung von c4 an A (mit der Stufe aus den Fixtures, sonst wäre der Battle.net-Abgleich ein Aufstieg); Battle.net-Nachweis von B übernimmt c3 und c4 (Vorrang), Main geht verloren
    $exec(
        "INSERT INTO wcf1_lootandorder_character (region, blizzardCharacterID, slug, name, level, classID, raceID, faction, guildRank, lastUpdate, time) VALUES ('eu', ?, ?, ?, ?, 1, 2, 'HORDE', 3, 0, 0)
         ON DUPLICATE KEY UPDATE guildRank = 3",
        [$c4['id'], $c4['slug'], $c4['name'], $c4['level']]
    );
    $exec(
        "INSERT INTO wcf1_lootandorder_character_to_user (characterID, userID, verification, isMain, time, assignedBy) SELECT characterID, ?, ?, 0, 1500, ? FROM wcf1_lootandorder_character WHERE blizzardCharacterID = ?",
        [$userA, CharacterStore::VERIFICATION_OFFICER, $userB, $c4['id']]
    );
    $count = CharacterStore::linkBattleNetAccount($userB, 'eu', 'acct-b', $accountB, 3000);
    $check($count === 2, 'link B: 2 characters');
    $check((int)$owner($c3['id']) === $userB && (int)$owner($c4['id']) === $userB, 'link B: c3, c4 moved to B');
    $check($scalar("SELECT ctu.verification FROM wcf1_lootandorder_character_to_user ctu JOIN wcf1_lootandorder_character c USING (characterID) WHERE c.blizzardCharacterID = ?", [$c4['id']]) === 'battlenet', 'link B: officer link replaced by proof');
    $check($scalar("SELECT ctu.assignedBy FROM wcf1_lootandorder_character_to_user ctu JOIN wcf1_lootandorder_character c USING (characterID) WHERE c.blizzardCharacterID = ?", [$c4['id']]) === null, 'link B: assignedBy cleared by proof');
    $check((int)$scalar("SELECT ctu.isMain FROM wcf1_lootandorder_character_to_user ctu JOIN wcf1_lootandorder_character c USING (characterID) WHERE c.blizzardCharacterID = ?", [$c3['id']]) === 0, 'link B: isMain reset on owner change');
    $check($mainOf($userA) === null && $mainOf($userB) === null, 'sidebar: no main after owner change');
    $check((int)$scalar("SELECT ctu.time FROM wcf1_lootandorder_character_to_user ctu JOIN wcf1_lootandorder_character c USING (characterID) WHERE c.blizzardCharacterID = ?", [$c3['id']]) === 3000, 'link B: link time reset on owner change');
    $check((int)$owner($c1['id']) === $userA, 'link B: c1 stays with A');

    // 4) Charakter verschwindet aus Konto A → Zuordnung weg, Datensatz (nicht in der Gilde) gelöscht
    CharacterStore::linkBattleNetAccount($userA, 'eu', 'acct-a', array_slice($accountA, 1, 1), 4000);
    $check($owner($c1['id']) === false && !$exists($c1['id']), 'refresh A without c1: c1 deleted (orphan)');
    $check((int)$owner($c2['id']) === $userA, 'refresh A without c1: c2 kept');

    // 5) Trennen: B verliert Nachweise; c4 (in der Gilde) bleibt als Datensatz, c3 (nicht in der Gilde) wird gelöscht
    CharacterStore::unlinkBattleNetAccount($userB);
    $check(CharacterStore::getUserIDByAccount('eu', 'acct-b') === null, 'unlink B: account removed');
    $check($owner($c4['id']) === false && $exists($c4['id']), 'unlink B: guild character kept without owner');
    $check(!$exists($c3['id']), 'unlink B: non-guild character deleted');

    // 6) Gildenabgleich (GuildRosterSync::applyResponse mit dem Roster-Fixture: 8 Mitglieder, M01 Rang 0)
    $rosterResponse = $load('guild-roster.json');
    $guildRank = static fn (int $blizzardID) => $scalar(
        "SELECT guildRank FROM wcf1_lootandorder_character WHERE region = 'eu' AND blizzardCharacterID = ?",
        [$blizzardID]
    );
    $missing = static fn (int $blizzardID) => (int)$scalar(
        "SELECT rosterMissingCount FROM wcf1_lootandorder_character WHERE region = 'eu' AND blizzardCharacterID = ?",
        [$blizzardID]
    );
    // Ausgangslage: c2 gehört A (nicht in der Gilde), c4 liegt ohne Besitzer mit Rang 3 vor
    $check($guildRank($c2['id']) === null, 'sync: c2 not in guild before');
    // Slug-Prüfung (0.1.2): vor dem ersten Abgleich stammt kein Slug aus dem Roster
    $allIDs = array_column(array_column($roster, 'character'), 'id');
    $check(CharacterStore::getRosterSlugs('eu', $allIDs) === [], 'roster slugs: none before first sync');
    $status = GuildRosterSync::applyResponse($rosterResponse, 'eu', 5000);
    $check($status['result'] === 'ok' && $status['members'] === 8 && $status['lastSuccess'] === 5000, 'sync 1: ok, 8 members');
    $check($guildRank($c1['id']) === 0, 'sync 1: guild master (rank 0) stored');
    $check($guildRank($c2['id']) === 3 && (int)$owner($c2['id']) === $userA, 'sync 1: linked c2 gets rank, owner kept');
    $check((int)$scalar("SELECT COUNT(*) FROM wcf1_lootandorder_character WHERE region = 'eu' AND guildRank IS NOT NULL") === 8, 'sync 1: 8 guild characters');
    $check(GuildRosterSync::hasSucceeded(), 'sync 1: hasSucceeded');

    // Roster-Seite (0.2.0): RosterCharacterList zeigt die 8 Gildenmitglieder der Region mit Besitzer, falls verknüpft
    $rosterList = new RosterCharacterList('eu');
    $rosterList->getConditionBuilder()->add('lootandorder_character.blizzardCharacterID IN (?)', [$allIDs]);
    $rosterList->sqlOrderBy = 'lootandorder_character.blizzardCharacterID';
    $rosterList->readObjects();
    $rosterRows = array_values($rosterList->getObjects());
    $check($rosterList->countObjects() === 8 && count($rosterRows) === 8, 'roster list: 8 guild members');
    $owned = array_values(array_filter($rosterRows, static fn ($c) => $c->userID !== null));
    $check(count($owned) === 1 && (int)$owned[0]->blizzardCharacterID === $c2['id'] && (int)$owned[0]->userID === $userA && $owned[0]->username === 'lo-store-test-a', 'roster list: c2 with owner A');
    $check($rosterRows[0]->getGuildRankLabel() !== '' && (int)$rosterRows[0]->guildRank === 0, 'roster list: guild master rank label');
    $otherRegion = new RosterCharacterList('us');
    $otherRegion->getConditionBuilder()->add('lootandorder_character.blizzardCharacterID IN (?)', [$allIDs]);
    $check($otherRegion->countObjects() === 0, 'roster list: other region excluded');

    // Aufstiege (0.10.0): der erste Abgleich legt keine an (neue Charaktere, c2 mit unveränderter Stufe); ein Sprung
    // über zwei Stufen ergibt einen Eintrag; dieselbe oder eine niedrigere Stufe ergibt keinen
    $levelUps = static fn (): array => $fetchAll(
        "SELECT c.blizzardCharacterID, l.oldLevel, l.newLevel, l.time FROM wcf1_lootandorder_character_level_up l
         JOIN wcf1_lootandorder_character c ON c.characterID = l.characterID
         WHERE c.region = 'eu' AND c.blizzardCharacterID IN (?, ?, ?, ?, ?, ?, ?, ?) ORDER BY l.levelUpID",
        $allIDs
    );
    $check($levelUps() === [], 'level-ups: none after the first sync');
    $c8 = $roster[7]['character'];
    $bumped = $rosterResponse;
    foreach ($bumped['members'] as &$member) {
        if ($member['character']['id'] === $c8['id']) {
            $member['character']['level'] += 2;
        }
    }
    unset($member);
    GuildRosterSync::applyResponse($bumped, 'eu', 5500);
    $rows = $levelUps();
    $check(count($rows) === 1 && (int)$rows[0]['blizzardCharacterID'] === $c8['id'] && (int)$rows[0]['oldLevel'] === $c8['level'] && (int)$rows[0]['newLevel'] === $c8['level'] + 2 && (int)$rows[0]['time'] === 5500, 'level-ups: guild sync, two levels at once = one entry');
    GuildRosterSync::applyResponse($bumped, 'eu', 5600);
    $check(count($levelUps()) === 1, 'level-ups: same level again, no new entry');
    // ab 0.29.2: Eine ältere Gildenliste senkt die Stufe nicht (Blizzard erneuert sie nur in größeren Abständen); Rang und
    // übrige Daten gelten weiter. Der nächste Aufstieg beginnt bei der wirklichen Stufe.
    $status = GuildRosterSync::applyResponse($rosterResponse, 'eu', 5700, dataTime: 4000);
    $check(count($levelUps()) === 1 && (int)$col0($c8['id']) === $c8['level'] + 2, 'level-ups: older guild list keeps the higher level, no entry');
    $check($status['dataTime'] === 4000 && GuildRosterSync::getStatus()['dataTime'] === 4000, 'data time: stored with the status');
    $next = $bumped;
    foreach ($next['members'] as &$member) {
        if ($member['character']['id'] === $c8['id']) {
            $member['character']['level']++;
            $member['rank'] = 5;
        }
    }
    unset($member);
    GuildRosterSync::applyResponse($next, 'eu', 5800, dataTime: 5750);
    $rows = $levelUps();
    $check(count($rows) === 2 && (int)$rows[1]['oldLevel'] === $c8['level'] + 2 && (int)$rows[1]['newLevel'] === $c8['level'] + 3, 'level-ups: next one starts at the real level');
    $check($guildRank($c8['id']) === 5, 'sync: new rank taken over');
    GuildRosterSync::applyResponse($rosterResponse, 'eu', 5900, dataTime: 5850);
    $check($guildRank($c8['id']) === 3 && (int)$col0($c8['id']) === $c8['level'] + 3, 'sync: rank goes both ways, level only up');

    // c1 (ohne Besitzer) und c2 (Besitzer A) verlassen die Gilde: erstes Fehlen zählt nur
    $reduced = $rosterResponse;
    $reduced['members'] = array_values(array_filter(
        $rosterResponse['members'],
        static fn (array $m): bool => !in_array($m['character']['id'], [$c1['id'], $c2['id']], true)
    ));
    $status = GuildRosterSync::applyResponse($reduced, 'eu', 6000, dataTime: 5950);
    $check($status['members'] === 6 && $status['removed'] === 0, 'sync 2: 6 members, nobody removed yet');
    $check($guildRank($c1['id']) === 0 && $missing($c1['id']) === 1, 'sync 2: c1 still in guild, missing 1');

    // ein kaputter Abruf ändert nichts (zählt nicht als Fehlen)
    $status = GuildRosterSync::applyResponse(['members' => []], 'eu', 6500);
    $check($status['result'] === 'invalidResponse' && $status['lastSuccess'] === 6000, 'invalid response: status, lastSuccess kept');
    $check($status['dataTime'] === 5950, 'invalid response: data time kept');
    $status = GuildRosterSync::applyResponse(['members' => [['character' => ['name' => 'x']]]], 'eu', 6600);
    $check($status['result'] === 'invalidResponse' && $missing($c1['id']) === 1, 'unreadable members: nothing counted');

    // ab 0.21.0: zweites Fehlen erst nach sechs Stunden: Rang weg; c1 ohne Besitzer gelöscht, c2 bleibt (Besitzer A)
    $status = GuildRosterSync::applyResponse($reduced, 'eu', 7000);
    $check($status['removed'] === 0 && $guildRank($c1['id']) === 0, 'sync 3: too soon, nobody removed');
    $status = GuildRosterSync::applyResponse($reduced, 'eu', 6000 + CharacterStore::LEAVE_AFTER);
    $check($status['removed'] === 2, 'sync 3: 2 characters left the guild');
    $check(!$exists($c1['id']), 'sync 3: c1 without owner deleted');
    $check($exists($c2['id']) && $guildRank($c2['id']) === null && (int)$owner($c2['id']) === $userA, 'sync 3: linked c2 kept, no rank');

    // Rückkehr: Rang wieder da, Fehlzähler zurückgesetzt
    $status = GuildRosterSync::applyResponse($rosterResponse, 'eu', 8000);
    $check($status['dataTime'] === 0, 'sync 4: no data time given = unknown');
    $check($guildRank($c2['id']) === 3 && $missing($c2['id']) === 0 && $exists($c1['id']), 'sync 4: members back, counters reset');

    // ACP-Zuordnung durch Offiziere (0.5.0): nur Gildenmitglieder ohne Battle.net-Nachweis
    $link = static fn (int $blizzardID) => $fetchAll(
        "SELECT ctu.userID, ctu.verification, ctu.isMain, ctu.time, ctu.assignedBy FROM wcf1_lootandorder_character_to_user ctu JOIN wcf1_lootandorder_character c USING (characterID) WHERE c.region = 'eu' AND c.blizzardCharacterID = ?",
        [$blizzardID]
    )[0] ?? null;
    $id4 = $characterID($c4['id']);
    $check(OfficerAssignment::isAssignable('eu', $id4), 'officer: guild character without owner assignable');
    $check(!OfficerAssignment::isAssignable('eu', $characterID($c2['id'])), 'officer: Battle.net character not assignable');
    $check(!OfficerAssignment::isAssignable('us', $id4) && !OfficerAssignment::isAssignable('eu', 999999999), 'officer: other region and unknown ID not assignable');
    $check(OfficerAssignment::assign('eu', $id4, $userB, $userA, 8100), 'officer: c4 assigned to B');
    $l = $link($c4['id']);
    $check((int)$l['userID'] === $userB && $l['verification'] === 'officer' && (int)$l['assignedBy'] === $userA && (int)$l['time'] === 8100, 'officer: owner B, verification officer, assignedBy A, time');
    $check(OfficerAssignment::isAssignable('eu', $id4), 'officer: officer-assigned character stays assignable');
    $check(OfficerAssignment::assign('eu', $id4, $userB, $userB, 8200) && (int)$link($c4['id'])['assignedBy'] === $userA && (int)$link($c4['id'])['time'] === 8100, 'officer: same user again keeps assignedBy and time');
    $check(CharacterSelection::setMainCharacter($userB, $id4) && $mainOf($userB) === $c4['id'], 'officer: B can pick officer-assigned main');
    $check(OfficerAssignment::assign('eu', $id4, $userA, $userB, 8300), 'officer: c4 reassigned to A');
    $l = $link($c4['id']);
    $check((int)$l['userID'] === $userA && (int)$l['isMain'] === 0 && (int)$l['assignedBy'] === $userB && (int)$l['time'] === 8300 && $mainOf($userB) === null, 'officer: reassign resets main, time, assignedBy');
    $check(!OfficerAssignment::assign('eu', $characterID($c2['id']), $userB, $userA, 8400) && $link($c2['id'])['verification'] === 'battlenet' && (int)$owner($c2['id']) === $userA, 'officer: Battle.net character rejected, unchanged');
    $check(!OfficerAssignment::assign('eu', $id4, 999999999, $userA, 8400) && (int)$owner($c4['id']) === $userA, 'officer: unknown user rejected, unchanged');
    $check(!OfficerAssignment::remove($characterID($c2['id'])) && (int)$owner($c2['id']) === $userA, 'officer: Battle.net link cannot be removed');
    $check(OfficerAssignment::remove($id4) && $owner($c4['id']) === false && $exists($c4['id']), 'officer: removed, guild character kept');
    $check(!OfficerAssignment::remove($id4), 'officer: removing twice reports false');

    // Gilde verlassen (ab 0.21.0): Offiziers-Zuordnung ruht (Einzelheiten in incomplete-responses-test.php);
    // Battle.net-Zuordnung (c2) bleibt
    OfficerAssignment::assign('eu', $characterID($c3['id']), $userB, $userA, 8500);
    $withoutC3 = $rosterResponse;
    $withoutC3['members'] = array_values(array_filter(
        $rosterResponse['members'],
        static fn (array $m): bool => !in_array($m['character']['id'], [$c2['id'], $c3['id']], true)
    ));
    GuildRosterSync::applyResponse($withoutC3, 'eu', 8600);
    $check((int)$owner($c3['id']) === $userB, 'leave guild: first miss keeps officer link');
    GuildRosterSync::applyResponse($withoutC3, 'eu', 8600 + CharacterStore::LEAVE_AFTER);
    $check($guildRank($c3['id']) === null && (int)$owner($c3['id']) === $userB, 'leave guild: officer link suspended, character kept');
    $check(OfficerAssignment::remove($characterID($c3['id'])) && !$exists($c3['id']), 'leave guild: removing the suspended link deletes the character');
    $check((int)$owner($c2['id']) === $userA && $exists($c2['id']), 'leave guild: Battle.net link kept');
    GuildRosterSync::applyResponse($rosterResponse, 'eu', 8800);

    // für Schritt 7: Offizier A ordnet c4 an B zu
    OfficerAssignment::assign('eu', $id4, $userB, $userA, 8900);

    // Neu einlesen aus einer Quelle ohne Nachnamen: der Nachname aus dem Roster bleibt
    $withoutSurname = array_map(static fn (array $c): array => ['surname' => ''] + $c, CharacterData::fromRoster($rosterResponse));
    CharacterStore::upsertCharacters('eu', array_slice($withoutSurname, 0, 1), 9000);
    $check($scalar("SELECT surname FROM wcf1_lootandorder_character WHERE blizzardCharacterID = ?", [$c1['id']]) === $c1['surname'], 'empty surname does not overwrite known surname');

    // „Zuletzt online“ (0.14.0): nur das Profil liefert lastLogin; Quellen ohne den Wert (Kontoübersicht, Profil ohne
    // Feld) behalten den bekannten Wert, ein neuer Wert ersetzt ihn. Der Gildenabgleich schreibt die Spalte nicht
    // (eigene Abfrage ohne lastLogin) und wird unten mit dem Profillauf geprüft
    $lastLoginOf = static fn (int $blizzardID): mixed => $scalar("SELECT lastLogin FROM wcf1_lootandorder_character WHERE blizzardCharacterID = ?", [$blizzardID]);
    $check($lastLoginOf($c1['id']) === null, 'last login: NULL before any profile');
    $c1Data = CharacterData::fromRoster($rosterResponse)[0];
    unset($c1Data['guildRank']);
    CharacterStore::upsertCharacters('eu', [['lastLogin' => 1790000000] + $c1Data], 9001);
    $check((int)$lastLoginOf($c1['id']) === 1790000000, 'last login: stored from profile data');
    CharacterStore::upsertCharacters('eu', [$c1Data], 9002);
    $check((int)$lastLoginOf($c1['id']) === 1790000000, 'last login: source without value keeps it');
    CharacterStore::upsertCharacters('eu', [['lastLogin' => null] + $c1Data], 9003);
    $check((int)$lastLoginOf($c1['id']) === 1790000000, 'last login: NULL keeps it');
    CharacterStore::upsertCharacters('eu', [['lastLogin' => 1790003600] + $c1Data], 9005);
    $check((int)$lastLoginOf($c1['id']) === 1790003600, 'last login: newer value replaces it');
    // Stand vor diesem Block wiederherstellen (lastUpdate 9000), auf den die folgenden Schritte rechnen
    CharacterStore::upsertCharacters('eu', array_slice($withoutSurname, 0, 1), 9000);
    $check((int)$scalar("SELECT lastUpdate FROM wcf1_lootandorder_character WHERE blizzardCharacterID = ?", [$c1['id']]) === 9000, 'last login block: lastUpdate restored');

    // Slug-Prüfung (0.1.2): nach dem Abgleich (8000) Roster-Slugs; c1 wurde danach (9000) aus anderer Quelle
    // geschrieben und zählt nicht mehr; unbekannte IDs werden ignoriert
    $expectedSlugs = array_column(array_column($roster, 'character'), 'slug', 'id');
    unset($expectedSlugs[$c1['id']]);
    $rosterSlugs = CharacterStore::getRosterSlugs('eu', [...$allIDs, 999999999]);
    ksort($rosterSlugs);
    ksort($expectedSlugs);
    $check($rosterSlugs === $expectedSlugs, 'roster slugs: 7 from guild sync, c1 excluded after later write');
    $check(CharacterStore::getRosterSlugs('eu', []) === [] && CharacterStore::getRosterSlugs('us', $allIDs) === [], 'roster slugs: empty input, other region');

    // 30-Tage-Aktualisierung (0.6.0) mit den Profil-Fixtures; Zeiten klein gewählt, damit echte Datensätze der
    // Instanz (aktuelle Zeitstempel) weder fällig noch abgelaufen sind
    $check(BlizzardApiClient::getRegion() === 'eu', 'refresh: instance region is eu (precondition)');
    $col = static fn (int $blizzardID, string $column) => $scalar(
        "SELECT {$column} FROM wcf1_lootandorder_character WHERE region = 'eu' AND blizzardCharacterID = ?",
        [$blizzardID]
    );
    $profiles = [];
    foreach (range(1, 8) as $n) {
        $profile = $load(sprintf('character-profile-m%02d.json', $n));
        $profiles[$profile['_links']['self']['href']] = $profile;
    }
    $bySlug = [];
    foreach ($profiles as $href => $profile) {
        $bySlug[CharacterData::slugFromHref($href)] = $profile;
    }
    [$m2, $m5, $m6, $m7] = [$roster[1]['character'], $roster[4]['character'], $roster[5]['character'], $roster[6]['character']];
    $bySlug[$m2['slug']]['level'] = $m2['level'] + 1;                 // geänderte Stufe wird übernommen
    $bySlug[$m2['slug']]['last_login_timestamp'] = 1790007200000;      // ab 0.14.0: „zuletzt online“ übernommen
    $bySlug[$m6['slug']]['last_login_timestamp'] = 1790007200000;      // … aber nicht bei anderer ID
    $bySlug[$m5['slug']] = null;                                       // 404
    $bySlug[$m6['slug']]['id'] = 999999;                               // Name inzwischen vergeben
    $bySlug[$m7['slug']] = ['code' => 'unexpected'];                   // unlesbar
    $calls = [];
    $fetch = static function (string $slug) use (&$bySlug, &$calls): ?array {
        $calls[] = $slug;

        return array_key_exists($slug, $bySlug) ? $bySlug[$slug] : null;
    };
    $t1 = 9000 + ProfileRefresh::REFRESH_AGE + 1;
    $fixtureCandidates = array_values(array_filter(
        CharacterStore::getRefreshCandidates('eu', $t1, 100),
        static fn (array $c): bool => in_array($c['blizzardCharacterID'], $allIDs, true)
    ));
    $check(count($fixtureCandidates) === 8, 'refresh: 8 fixture characters due after 7 days');
    $check(count(CharacterStore::getRefreshCandidates('eu', $t1, 3)) === 3, 'refresh: batch limit respected');
    $rank2 = $guildRank($m2['id']);
    $status = ProfileRefresh::run($fetch, $t1);
    $check($status['result'] === 'ok' && $status['checked'] === 8 && $status['updated'] === 5 && $status['notFound'] === 1 && $status['idMismatch'] === 1 && $status['invalid'] === 1 && $status['expired'] === 0, 'refresh 1: 8 checked, 5 updated, 1 each 404/mismatch/invalid, none expired');
    $check(count($calls) === 8 && ProfileRefresh::getStatus() === $status, 'refresh 1: 8 calls, status stored');
    $check((int)$col($m2['id'], 'level') === $m2['level'] + 1 && (int)$col($m2['id'], 'lastUpdate') === $t1 && $col($m2['id'], 'profileStatus') === 'ok', 'refresh 1: m2 updated (level, lastUpdate, status)');
    $check($guildRank($m2['id']) === $rank2 && (int)$owner($m2['id']) === $userA, 'refresh 1: rank and owner untouched');
    $m2Up = array_values(array_filter($levelUps(), static fn (array $r): bool => (int)$r['blizzardCharacterID'] === $m2['id']));
    $check(count($m2Up) === 1 && (int)$m2Up[0]['oldLevel'] === $m2['level'] && (int)$m2Up[0]['newLevel'] === $m2['level'] + 1 && (int)$m2Up[0]['time'] === $t1, 'level-ups: profile refresh (upsertCharacters) records m2');
    $check((int)$col($m5['id'], 'lastUpdate') === 8800 && (int)$col($m5['id'], 'lastProfileAttempt') === $t1 && $col($m5['id'], 'profileStatus') === 'notFound', 'refresh 1: 404 keeps data, records attempt');
    $check($col($m6['id'], 'profileStatus') === 'idMismatch' && $col($m6['id'], 'name') === $m6['name'] && (int)$col($m6['id'], 'lastUpdate') === 8800, 'refresh 1: ID mismatch changes nothing');
    $check((int)$col($m2['id'], 'lastLogin') === 1790007200 && $col($m6['id'], 'lastLogin') === null && $col($m5['id'], 'lastLogin') === null, 'refresh 1: last login from profile stored (m2), not on ID mismatch (m6) or 404 (m5)');
    $check($col($m7['id'], 'profileStatus') === 'invalid', 'refresh 1: unreadable profile marked invalid');
    $calls = [];
    $status = ProfileRefresh::run($fetch, $t1 + 3600);
    $check($status['checked'] === 0 && $calls === [], 'refresh 2 (1 h later): nothing due, failures wait for retry');
    $status = ProfileRefresh::run($fetch, $t1 + ProfileRefresh::RETRY_AFTER + 1);
    $check($status['checked'] === 3 && $status['updated'] === 0, 'refresh 3 (1 day later): 3 failures retried');
    $failing = static function (string $slug): ?array {
        throw new BlizzardApiException('HTTP 503 for GET https://eu.api.blizzard.com/profile/wow/character/x');
    };
    $attempt5 = (int)$col($m5['id'], 'lastProfileAttempt');
    $status = ProfileRefresh::run($failing, $t1 + 2 * ProfileRefresh::RETRY_AFTER + 2);
    $check($status['result'] === 'error' && $status['checked'] === 3 && str_contains($status['message'], 'HTTP 503') && (int)$col($m5['id'], 'lastProfileAttempt') === $attempt5 + ProfileRefresh::RETRY_AFTER + 1 && $col($m5['id'], 'profileStatus') === 'error' && (int)$col($m5['id'], 'lastUpdate') === 8800, 'refresh error: 3 due characters tried, attempt recorded, data unchanged, message stored');
    // ab 0.22.0 (R6, K2): Reihenfolge nach dem letzten Versuch, wachsende Wartezeit, Drosselung zählt nicht als Versuch
    $tError = $t1 + 2 * ProfileRefresh::RETRY_AFTER + 2;
    $due = static fn (int $time): array => array_map(static fn (array $c): int => $c['blizzardCharacterID'], CharacterStore::getRefreshCandidates('eu', $time, 100));
    $check(!in_array($m5['id'], $due($tError + 1800), true) && in_array($m5['id'], $due($tError + 1801), true), 'refresh error: next attempt after 30 minutes');
    $calls = [];
    $oneFailing = static function (string $slug) use ($m5, &$calls): ?array {
        $calls[] = $slug;
        if ($slug === $m5['slug']) {
            throw new BlizzardApiException('HTTP 500 for GET x');
        }

        return null;
    };
    $status = ProfileRefresh::run($oneFailing, $tError + 1801);
    $check(count($calls) === 3 && $status['checked'] === 3 && $status['notFound'] === 2, 'refresh error: a failing character does not stop the others');
    $check((int)$col($m5['id'], 'profileFailures') === 2 && !in_array($m5['id'], $due($tError + 1801 + 3600), true) && in_array($m5['id'], $due($tError + 1801 + 3601), true), 'refresh error: waiting time doubles (1 hour)');
    $exec("UPDATE wcf1_lootandorder_character SET lastProfileAttempt = 0 WHERE blizzardCharacterID = ?", [$m7['id']]);
    $exec("UPDATE wcf1_lootandorder_character SET lastProfileAttempt = 0 WHERE blizzardCharacterID = ?", [$m6['id']]);
    $exec("UPDATE wcf1_lootandorder_character SET lastProfileAttempt = 1 WHERE blizzardCharacterID = ?", [$m6['id']]);
    $order = array_values(array_intersect($due($tError + 90000), [$m5['id'], $m6['id'], $m7['id']]));
    $check($order === [$m7['id'], $m6['id'], $m5['id']], 'refresh: oldest attempt first');
    $attempt7 = (int)$col($m7['id'], 'lastProfileAttempt');
    $calls = [];
    $status = ProfileRefresh::run(static function (string $slug) use (&$calls): ?array {
        $calls[] = $slug;
        throw new BlizzardApiException('HTTP 429 for GET x', 0, null, time() + 60);
    }, $tError + 90000);
    $check($status['result'] === 'throttled' && count($calls) === 1 && $status['checked'] === 0 && (int)$col($m7['id'], 'lastProfileAttempt') === $attempt7, 'refresh throttled: run ends, no attempt recorded');
    if (!BlizzardApiClient::isConfigured()) {
        $status = ProfileRefresh::run(null, $t1 + 2 * ProfileRefresh::RETRY_AFTER + 3);
        $check($status['result'] === 'notConfigured' && $status['checked'] === 0, 'refresh without credentials: notConfigured');
    }
    // 30 Tage ohne Erfolg: m5, m6, m7 (lastUpdate 8800) samt Zuordnung gelöscht; aufgefrischte bleiben
    OfficerAssignment::assign('eu', $characterID($m5['id']), $userB, $userA, 9100);
    $tExpire = 8800 + ProfileRefresh::EXPIRE_AGE + 1;
    $oldOther = (int)$scalar(
        "SELECT COUNT(*) FROM wcf1_lootandorder_character WHERE lastUpdate < ? AND NOT (region = 'eu' AND blizzardCharacterID IN (?, ?, ?, ?, ?, ?, ?, ?))",
        [$tExpire - ProfileRefresh::EXPIRE_AGE, ...$allIDs]
    );
    $backlog = ProfileRefresh::getBacklog($tExpire - 1);
    $check($backlog['expiringSoon'] >= 3 && $backlog['due'] >= $backlog['expiringSoon'], 'backlog: 3 fixture characters about to expire');
    $status = ProfileRefresh::run(static fn (string $slug): ?array => null, $tExpire);
    $check($status['expired'] === 3 + $oldOther, 'expire: 3 fixture characters (plus pre-existing old rows) deleted');
    $check(!$exists($m5['id']) && !$exists($m6['id']) && !$exists($m7['id']), 'expire: m5, m6, m7 deleted');
    $check((int)$scalar("SELECT COUNT(*) FROM wcf1_lootandorder_character_to_user ctu LEFT JOIN wcf1_lootandorder_character c USING (characterID) WHERE c.characterID IS NULL") === 0 && $owner($m5['id']) === false, 'expire: assignment of m5 removed with it');
    $check($exists($m2['id']) && (int)$owner($m2['id']) === $userA && $exists($c4['id']), 'expire: refreshed characters kept');
    $remaining = array_map(static fn (array $r): int => (int)$r['blizzardCharacterID'], $levelUps());
    $check(!in_array($c8['id'], $remaining, true) && in_array($m2['id'], $remaining, true), 'level-ups: entry older than 30 days deleted, newer kept');

    // 7) Benutzer löschen → Fremdschlüssel entfernen Konto und Zuordnungen
    $exec("DELETE FROM wcf1_user WHERE userID = ?", [$userA]);
    $check(CharacterStore::getUserIDByAccount('eu', 'acct-a') === null && $owner($c2['id']) === false, 'user deleted: account and links cascade');
    $check((int)$owner($c4['id']) === $userB && $link($c4['id'])['assignedBy'] === null, 'officer deleted: assignment kept, assignedBy NULL');
} catch (\Throwable $e) {
    // WoltLabs Exception-Handler gibt HTML aus und beendet mit Exit-Code 0; hier ausdrücklich als Fehlschlag werten
    $failed++;
    echo 'FAIL: exception ' . get_class($e) . ': ' . $e->getMessage() . "\n";
    if ($e->getPrevious() !== null) {
        echo '  caused by: ' . $e->getPrevious()->getMessage() . "\n";
    }
} finally {
    $db->rollBackTransaction();
    if ($registryBefore === null) {
        RegistryHandler::getInstance()->delete('de.pf90.lootandorder.roster', 'guildSync');
    } else {
        RegistryHandler::getInstance()->set('de.pf90.lootandorder.roster', 'guildSync', $registryBefore);
    }
    if ($refreshRegistryBefore === null) {
        RegistryHandler::getInstance()->delete('de.pf90.lootandorder.roster', 'profileRefresh');
    } else {
        RegistryHandler::getInstance()->set('de.pf90.lootandorder.roster', 'profileRefresh', $refreshRegistryBefore);
    }
    if ($memberGroupRegistryBefore === null) {
        RegistryHandler::getInstance()->delete('de.pf90.lootandorder.roster', 'guildMemberGroup');
    } else {
        RegistryHandler::getInstance()->set('de.pf90.lootandorder.roster', 'guildMemberGroup', $memberGroupRegistryBefore);
    }
}
$check(CharacterStore::getUserIDByAccount('eu', 'acct-a') === null && !$exists($c2['id']), 'rollback: instance unchanged');

$completed = true;
echo "character-store-test: {$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
