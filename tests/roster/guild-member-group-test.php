<?php
// Integrationstest für GuildMemberGroupSync (ab 0.15.0, docs/roster-0.15.0-plan.md) gegen eine lokale Testinstanz mit
// installiertem Roster-Paket.
// Aufruf (als Webserver-Benutzer, z. B. www-data):
//   php tests/roster/guild-member-group-test.php /var/www/wsc
// Alles läuft in einer äußeren Transaktion, die am Ende zurückgerollt wird; Gruppen und Benutzer werden per SQL
// angelegt (nicht über die Editoren), damit kein Cache mit Testdaten zurückbleibt. Der Registry-Status wird
// wiederhergestellt. Nur für lokale Testinstanzen, nie gegen eine Instanz mit echten Daten.
declare(strict_types=1);

use wcf\data\user\group\UserGroup;
use wcf\system\lootandorder\OfficerAssignment;
use wcf\system\lootandorder\CharacterData;
use wcf\system\lootandorder\CharacterStore;
use wcf\system\lootandorder\GuildMemberGroupSync;
use wcf\system\lootandorder\GuildRosterSync;
use wcf\system\lootandorder\TrophyConditionSql;
use wcf\system\registry\RegistryHandler;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
if ($wscDir === '' || !is_file($wscDir . '/global.php')) {
    fwrite(STDERR, "usage: php tests/roster/guild-member-group-test.php <wsc-dir>\n");
    exit(2);
}
$fixtures = __DIR__ . '/../fixtures/blizzard-forever/';
chdir($wscDir);
$completed = false;
register_shutdown_function(static function () use (&$completed): void {
    if (!$completed) {
        fwrite(STDERR, "guild-member-group-test: aborted before the summary\n");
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
$column = static function (string $sql, array $params = []) use ($db): array {
    $statement = $db->prepare($sql);
    $statement->execute($params);

    return array_map('intval', $statement->fetchAll(\PDO::FETCH_COLUMN));
};
$exec = static function (string $sql, array $params = []) use ($db): void {
    $db->prepare($sql)->execute($params);
};
// Menge der Trophäen-Bedingung „Gildencharaktere ≥ 1“ (Entscheidung 3: identisch)
$trophySet = static function () use ($column): array {
    [[$sql, $params]] = TrophyConditionSql::guildCharacters(1);
    $ids = $column($sql, $params);
    sort($ids);

    return $ids;
};

$rosterResponse = $load('guild-roster.json');
$roster = $rosterResponse['members'];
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
$check(count($roster) === 8 && count($accountA) === 3, 'fixtures: roster 8, account A 3 characters');

$present = (int)$scalar(
    "SELECT COUNT(*) FROM wcf1_lootandorder_character_to_user",
);
if ($present > 0) {
    fwrite(STDERR, "precondition failed: {$present} character assignments already stored on this instance\n");
    $completed = true;
    exit(2);
}

$registryKeys = ['guildSync', 'guildMemberGroup'];
$registryBefore = [];
foreach ($registryKeys as $key) {
    $registryBefore[$key] = RegistryHandler::getInstance()->get('de.pf90.lootandorder.roster', $key);
}

$db->beginTransaction();
try {
    // Benutzer A (Battle.net), B (Offizier-Zuordnung), D (von Hand in der Gruppe, ohne Charakter)
    $users = [];
    foreach (['a', 'b', 'd'] as $u) {
        $exec(
            "INSERT INTO wcf1_user (username, email, password, registrationDate) VALUES (?, ?, ?, ?)",
            ["lo-group-test-{$u}", "{$u}@example.invalid", 'invalid:', TIME_NOW]
        );
        $users[$u] = (int)$scalar("SELECT userID FROM wcf1_user WHERE username = ?", ["lo-group-test-{$u}"]);
        // wie echte Benutzer: Standardgruppen „Jeder“ und „Registrierte Benutzer“ (der Core ergänzt sie sonst selbst,
        // UserProfileAction::updateUserOnlineMarking())
        foreach (UserGroup::getGroupIDsByType([UserGroup::EVERYONE, UserGroup::USERS]) as $defaultGroupID) {
            $exec("INSERT INTO wcf1_user_to_group (userID, groupID) VALUES (?, ?)", [$users[$u], $defaultGroupID]);
        }
    }
    $defaultGroupIDs = array_map('intval', UserGroup::getGroupIDsByType([UserGroup::EVERYONE, UserGroup::USERS]));
    sort($defaultGroupIDs);
    ['a' => $userA, 'b' => $userB, 'd' => $userD] = $users;

    // Gruppen: geeignet, mit Moderationsrecht, mit ACP-Recht, mit „Nie“ beim Moderationsrecht
    $groupIDs = [];
    foreach (['ok', 'mod', 'acp', 'never'] as $g) {
        $exec("INSERT INTO wcf1_user_group (groupName, groupType) VALUES (?, ?)", ["lo-group-test-{$g}", UserGroup::OTHER]);
        $groupIDs[$g] = (int)$scalar("SELECT groupID FROM wcf1_user_group WHERE groupName = ?", ["lo-group-test-{$g}"]);
    }
    $optionID = static fn (string $name): int => (int)$scalar("SELECT optionID FROM wcf1_user_group_option WHERE optionName = ?", [$name]);
    $setOption = static function (int $groupID, string $name, string $value) use ($exec, $optionID): void {
        $exec(
            "INSERT INTO wcf1_user_group_option_value (groupID, optionID, optionValue) VALUES (?, ?, ?)",
            [$groupID, $optionID($name), $value]
        );
    };
    $check($optionID('mod.general.canUseModeration') > 0 && $optionID('admin.general.canUseAcp') > 0, 'core options present');
    $setOption($groupIDs['ok'], 'user.profile.canChangeEmail', '1');
    $setOption($groupIDs['ok'], 'mod.general.canUseModeration', '0');
    $setOption($groupIDs['mod'], 'mod.general.canUseModeration', '1');
    $setOption($groupIDs['acp'], 'admin.general.canUseAcp', '1');
    $setOption($groupIDs['never'], 'mod.general.canUseModeration', '-1');

    // 1) Eignung
    $eligibility = static fn (int $groupID): string => GuildMemberGroupSync::getEligibility(new UserGroup($groupID));
    $check($eligibility($groupIDs['ok']) === GuildMemberGroupSync::ELIGIBLE, 'eligible: OTHER, no admin/mod rights (0 and user.* ignored)');
    $check($eligibility($groupIDs['never']) === GuildMemberGroupSync::ELIGIBLE, 'eligible: mod right set to -1 (never)');
    $check($eligibility($groupIDs['mod']) === GuildMemberGroupSync::NOT_ELIGIBLE_RIGHTS, 'not eligible: mod.general.canUseModeration');
    $check($eligibility($groupIDs['acp']) === GuildMemberGroupSync::NOT_ELIGIBLE_RIGHTS, 'not eligible: admin.general.canUseAcp');
    $check(GuildMemberGroupSync::getGrantedPrivilegedOptions($groupIDs['acp']) === ['admin.general.canUseAcp'], 'granted list names the right');
    foreach ([UserGroup::EVERYONE, UserGroup::GUESTS, UserGroup::USERS] as $type) {
        foreach (UserGroup::getGroupIDsByType([$type]) as $id) {
            $check($eligibility((int)$id) === GuildMemberGroupSync::NOT_ELIGIBLE_TYPE, "not eligible: special type {$type}");
        }
    }
    $adminGroups = array_filter(UserGroup::getGroupsByType(), static fn (UserGroup $g): bool => $g->isAdminGroup());
    $check($adminGroups !== [], 'instance has an administrator group');
    foreach ($adminGroups as $g) {
        $check($eligibility((int)$g->groupID) !== GuildMemberGroupSync::ELIGIBLE, "not eligible: administrator group {$g->groupID}");
    }

    // 2) aus, fehlend, ungeeignet: nichts ändern
    $exec("INSERT INTO wcf1_user_to_group (userID, groupID) VALUES (?, ?)", [$userD, $groupIDs['mod']]);
    $check(GuildMemberGroupSync::run(0, 100)['result'] === GuildMemberGroupSync::RESULT_DISABLED, 'groupID 0: disabled');
    $check(GuildMemberGroupSync::run(2147483000, 100)['result'] === GuildMemberGroupSync::RESULT_GROUP_MISSING, 'unknown group: groupMissing');
    $status = GuildMemberGroupSync::run($groupIDs['mod'], 100);
    $check($status['result'] === GuildMemberGroupSync::RESULT_GROUP_NOT_ELIGIBLE, 'mod group: groupNotEligible');
    $check(GuildMemberGroupSync::getMemberIDs($groupIDs['mod']) === [$userD], 'mod group: members unchanged');

    // 3) Roster anwenden (Ränge), A verknüpft Battle.net (3 Gildencharaktere), D steht von Hand in der Gruppe
    $check(GuildRosterSync::applyResponse($rosterResponse, 'eu', 5000)['result'] === GuildRosterSync::RESULT_OK, 'roster applied');
    CharacterStore::linkBattleNetAccount($userA, 'eu', 'acct-a', $accountA, 5100);
    $exec("INSERT INTO wcf1_user_to_group (userID, groupID) VALUES (?, ?)", [$userD, $groupIDs['ok']]);
    $check(GuildMemberGroupSync::getQualifiedUserIDs() === [$userA], 'qualified: only A');
    $check(GuildMemberGroupSync::getQualifiedUserIDs() === $trophySet(), 'qualified = trophy condition guildCharacters(1)');

    $status = GuildMemberGroupSync::run($groupIDs['ok'], 5200);
    $check($status['result'] === 'ok' && $status['added'] === 1 && $status['removed'] === 1 && $status['members'] === 1, 'run: A added, manual D removed');
    $check(GuildMemberGroupSync::getMemberIDs($groupIDs['ok']) === [$userA], 'group members: A');
    $groupsOfA = $column("SELECT groupID FROM wcf1_user_to_group WHERE userID = ? ORDER BY groupID", [$userA]);
    $check($groupsOfA === array_merge($defaultGroupIDs, [$groupIDs['ok']]), 'A: default groups kept, guild group added, nothing else');
    $check(GuildMemberGroupSync::getMemberIDs($groupIDs['mod']) === [$userD], 'other groups untouched');
    $saved = GuildMemberGroupSync::getStatus();
    $check($saved !== null && $saved['groupID'] === $groupIDs['ok'] && $saved['time'] === 5200 && !isset($saved['userIDs']), 'status saved without user data');

    $status = GuildMemberGroupSync::run($groupIDs['ok'], 5300);
    $check($status['added'] === 0 && $status['removed'] === 0 && $status['members'] === 1, 'second run: no change');

    // 4) Offiziers-Zuordnung zählt (Entscheidung 3), Entfernen der Zuordnung entzieht
    $officerCharacter = (int)$scalar(
        "SELECT characterID FROM wcf1_lootandorder_character WHERE region = 'eu' AND blizzardCharacterID = ?",
        [$roster[4]['character']['id']]
    );
    $check(OfficerAssignment::assign('eu', $officerCharacter, $userB, $userA, 5400), 'officer assigns a guild character to B');
    $status = GuildMemberGroupSync::run($groupIDs['ok'], 5500);
    $check($status['added'] === 1 && GuildMemberGroupSync::getMemberIDs($groupIDs['ok']) === [$userA, $userB], 'officer assignment: B added');
    $check(GuildMemberGroupSync::getQualifiedUserIDs() === $trophySet(), 'qualified = trophy set (with officer)');
    $check(OfficerAssignment::remove($officerCharacter), 'officer assignment removed');
    $status = GuildMemberGroupSync::run($groupIDs['ok'], 5600);
    $check($status['removed'] === 1 && GuildMemberGroupSync::getMemberIDs($groupIDs['ok']) === [$userA], 'removed assignment: B removed');

    // 5) Rangverlust: A's Charaktere fehlen in zwei Abrufen mit sechs Stunden Abstand
    $reduced = $rosterResponse;
    $reduced['members'] = array_slice($roster, 3);
    GuildRosterSync::applyResponse($reduced, 'eu', 6000);
    GuildMemberGroupSync::run($groupIDs['ok'], 6050);
    $check(GuildMemberGroupSync::getMemberIDs($groupIDs['ok']) === [$userA], 'one missing fetch: A stays');
    GuildRosterSync::applyResponse($reduced, 'eu', 6000 + CharacterStore::LEAVE_AFTER);
    $status = GuildMemberGroupSync::run($groupIDs['ok'], 6150);
    $check($status['removed'] === 1 && GuildMemberGroupSync::getMemberIDs($groupIDs['ok']) === [], 'two missing fetches: A removed');
    $check($trophySet() === [], 'trophy set empty as well');
    GuildRosterSync::applyResponse($rosterResponse, 'eu', 6200);
    $status = GuildMemberGroupSync::run($groupIDs['ok'], 6250);
    $check($status['added'] === 1 && GuildMemberGroupSync::getMemberIDs($groupIDs['ok']) === [$userA], 'back in the roster: A added again');

    // 6) Trennen von Battle.net
    CharacterStore::unlinkBattleNetAccount($userA);
    $status = GuildMemberGroupSync::run($groupIDs['ok'], 6300);
    $check($status['removed'] === 1 && GuildMemberGroupSync::getMemberIDs($groupIDs['ok']) === [], 'unlink: A removed');
    $check($column("SELECT groupID FROM wcf1_user_to_group WHERE userID = ? ORDER BY groupID", [$userA]) === $defaultGroupIDs, 'A after removal: only the default groups');

    // 7) Gruppe wird ungeeignet: Abgleich ruht, Mitglieder bleiben
    CharacterStore::linkBattleNetAccount($userA, 'eu', 'acct-a', $accountA, 6400);
    GuildMemberGroupSync::run($groupIDs['ok'], 6450);
    $setOption($groupIDs['ok'], 'admin.general.canUseAcp', '1');
    CharacterStore::unlinkBattleNetAccount($userA);
    $status = GuildMemberGroupSync::run($groupIDs['ok'], 6500);
    $check($status['result'] === GuildMemberGroupSync::RESULT_GROUP_NOT_ELIGIBLE && GuildMemberGroupSync::getMemberIDs($groupIDs['ok']) === [$userA], 'group became privileged: paused, nothing changed');
} catch (\Throwable $e) {
    $failed++;
    echo 'FAIL: exception ' . get_class($e) . ': ' . $e->getMessage() . "\n";
    if ($e->getPrevious() !== null) {
        echo '  caused by: ' . $e->getPrevious()->getMessage() . "\n";
    }
} finally {
    $db->rollBackTransaction();
    foreach ($registryBefore as $key => $value) {
        if ($value === null) {
            RegistryHandler::getInstance()->delete('de.pf90.lootandorder.roster', $key);
        } else {
            RegistryHandler::getInstance()->set('de.pf90.lootandorder.roster', $key, $value);
        }
    }
}
$check((int)$scalar("SELECT COUNT(*) FROM wcf1_user_group WHERE groupName LIKE 'lo-group-test-%'") === 0
    && (int)$scalar("SELECT COUNT(*) FROM wcf1_user WHERE username LIKE 'lo-group-test-%'") === 0, 'rollback: instance unchanged');

$completed = true;
echo "guild-member-group-test: {$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
