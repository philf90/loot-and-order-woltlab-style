<?php
// Konten zusammenführen (Q1): mehrere alte Konten auf einmal, Regeln für Konflikte. Der echte Weg über das ACP steht in
// privacy-local.cjs. Nur für LOKALE Testinstanzen mit Kalender-Stub, nach tests/raids/seed-local.php.
//   sudo -u www-data php tests/privacy/merge-store-test.php /var/www/wsc '<JSON-Ausgabe von seed-local.php>'
// Alles läuft in Transaktionen und wird zurückgenommen.
declare(strict_types=1);

use wcf\system\lootandorder\application\ApplicationService;
use wcf\system\lootandorder\CharacterStore;
use wcf\system\lootandorder\raid\RaidStore;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
$seed = json_decode($argv[2] ?? '', true);
if ($wscDir === '' || !is_file($wscDir . '/global.php') || !is_array($seed)) {
    fwrite(STDERR, "usage: php tests/privacy/merge-store-test.php <wsc-dir> '<seed json>'\n");
    exit(2);
}
chdir($wscDir);
$completed = false;
register_shutdown_function(static function () use (&$completed): void {
    if (!$completed) {
        fwrite(STDERR, "merge-store-test: aborted before the summary\n");
        exit(1);
    }
});
require $wscDir . '/global.php';

$db = WCF::getDB();
$exec = static function (string $sql, array $params = []) use ($db): void {
    $db->prepare($sql)->execute($params);
};
$value = static function (string $sql, array $params = []) use ($db): string {
    $statement = $db->prepare($sql);
    $statement->execute($params);

    return implode(',', array_map(static fn (array $row): string => implode(' ', array_map(strval(...), $row)), $statement->fetchAll(PDO::FETCH_NUM)));
};
$checks = $failed = 0;
$check = static function (string $label, string $actual, string $expected) use (&$checks, &$failed): void {
    $checks++;
    $ok = $actual === $expected;
    $failed += $ok ? 0 : 1;
    echo ($ok ? 'ok   ' : 'FAIL ') . $label . ($ok ? '' : " (got '{$actual}', expected '{$expected}')") . "\n";
};
['admin' => $admin, 'healer' => $healer, 'member' => $member, 'recruit' => $recruit, 'characters' => $c] = $seed;
[$dateA, $dateB] = [$seed['raidDate'], $seed['hiddenDate']];
$account = static fn (int $userID, string $id, int $time) => $exec(
    "REPLACE INTO wcf1_lootandorder_battlenet_account (userID, region, accountID, time, lastUpdate) VALUES (?, 'eu', ?, ?, ?)",
    [$userID, $id, $time, $time]
);
$signup = static fn (int $dateID, int $userID, string $role, int $time) => $exec(
    "REPLACE INTO wcf1_lootandorder_raid_signup (eventDateID, userID, role, tankMark, decision, time) VALUES (?, ?, ?, '', 'yes', ?)",
    [$dateID, $userID, $role, $time]
);
$rollback = static function (callable $test) use ($db): void {
    $db->beginTransaction();
    try {
        $test();
    } finally {
        $db->rollBackTransaction();
    }
};

// zwei alte Konten auf einmal, Zielkonto ohne Battle.net und ohne Main
$rollback(static function () use ($exec, $value, $check, $account, $healer, $member, $recruit, $admin, $c): void {
    $exec("UPDATE wcf1_lootandorder_character_to_user SET isMain = 0 WHERE userID = ?", [$healer]);
    $exec("UPDATE wcf1_lootandorder_character_to_user SET verification = 'battlenet'");
    $exec("UPDATE wcf1_lootandorder_character_to_user SET time = 100 WHERE userID = ?", [$member]);
    $exec("UPDATE wcf1_lootandorder_character_to_user SET time = 200 WHERE userID = ?", [$recruit]);
    $exec("UPDATE wcf1_lootandorder_character SET guildRank = 3 WHERE characterID = ?", [$c['recruitWarrior']]);
    $account($member, 'alt', 100);
    $account($recruit, 'neu', 200);
    CharacterStore::mergeUsers([$member, $recruit], $healer, $admin);
    $check('newest Battle.net account wins', $value("SELECT accountID FROM wcf1_lootandorder_battlenet_account WHERE userID = ?", [$healer]), 'neu');
    $check('newest main character wins, only one', $value("SELECT characterID FROM wcf1_lootandorder_character_to_user WHERE userID = ? AND isMain = 1", [$healer]), (string)$c['recruitWarrior']);
    $check('no assignment left behind', $value("SELECT COUNT(*) FROM wcf1_lootandorder_character_to_user WHERE userID IN (?, ?)", [$member, $recruit]), '0');
    $check('all four characters belong to the destination', $value("SELECT COUNT(*) FROM wcf1_lootandorder_character_to_user WHERE userID = ?", [$healer]), '4');
    $verification = static fn (int $id): string => $value("SELECT verification, IFNULL(assignedBy, 0) FROM wcf1_lootandorder_character_to_user WHERE characterID = ?", [$id]);
    $check('proof of the kept account stays', $verification($c['recruitWarrior']), 'battlenet 0');
    $check('guild character of the dropped account: assigned by the merging admin', $verification($c['memberHunter']), "officer {$admin}");
    $check('character outside the guild keeps its proof', $verification($c['memberMage']), 'battlenet 0');
    $check('characters of others unchanged', $verification($c['adminWarrior']), 'battlenet 0');

    // das behaltene Konto erneut verknüpfen: Der Charakter des weggefallenen Kontos bleibt
    CharacterStore::linkBattleNetAccount($healer, 'eu', 'neu', [[
        'blizzardCharacterID' => 900006, 'slug' => 'testkaempfer', 'name' => 'Testkaempfer', 'surname' => '', 'level' => 60,
        'classID' => 1, 'raceID' => 2, 'faction' => 'HORDE',
    ]], TIME_NOW);
    $check('guild character survives the next link', $value("SELECT userID FROM wcf1_lootandorder_character_to_user WHERE characterID = ?", [$c['memberHunter']]), (string)$healer);
});

$rollback(static function () use ($value, $check, $signup, $healer, $member, $recruit, $dateA, $dateB): void {
    $signup($dateA, $healer, 'healer', 100);
    $signup($dateA, $member, 'tank', 300);
    $signup($dateA, $recruit, 'damage', 200);
    $signup($dateB, $member, 'tank', 100);
    $signup($dateB, $recruit, 'damage', 200);
    RaidStore::mergeUsers([$member, $recruit], $healer);
    $role = static fn (int $dateID): string => $value("SELECT role FROM wcf1_lootandorder_raid_signup WHERE eventDateID = ? AND userID = ?", [$dateID, $healer]);
    $check('sign-up of the destination wins', $role($dateA), 'healer');
    $check('otherwise the newest sign-up wins', $role($dateB), 'damage');
});

$rollback(static function () use ($exec, $value, $check, $healer, $member, $admin): void {
    $before = $value("SELECT characterID, userID, isMain, verification FROM wcf1_lootandorder_character_to_user ORDER BY characterID");
    CharacterStore::mergeUsers([], $healer, $admin);
    RaidStore::mergeUsers([], $healer);
    ApplicationService::mergeUsers([], $healer, 'x');
    $check('nothing to merge: nothing changes', $value("SELECT characterID, userID, isMain, verification FROM wcf1_lootandorder_character_to_user ORDER BY characterID"), $before);
});

$completed = true;
echo "merge-store-test: {$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
