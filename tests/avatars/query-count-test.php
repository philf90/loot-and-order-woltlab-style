<?php

/**
 * Zahl der Datenbankabfragen für Standard-Avatare auf Profilseiten (Avatar-Paket ab 1.1.1, Befund K21). Die Listen
 * „Besucher“, „Folgt“ und „Follower“ laden Benutzer ohne Optionswerte; bis 1.1.0 las der Listener die Klasse je Benutzer
 * einzeln nach. Alles in einer Transaktion, am Ende zurückgerollt. Nur für lokale Testinstanzen.
 *   php tests/avatars/query-count-test.php /var/www/wsc      (als Webserver-Benutzer)
 */

declare(strict_types=1);

use wcf\data\user\profile\visitor\UserProfileVisitorList;
use wcf\data\user\User;
use wcf\data\user\UserAction;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
if ($wscDir === '' || !is_file($wscDir . '/global.php')) {
    fwrite(STDERR, "usage: php tests/avatars/query-count-test.php <wsc-dir>\n");
    exit(2);
}
chdir($wscDir);
// Der Core beendet eine nicht gefangene Ausnahme mit Exit-Code 0; ohne diese Prüfung gälte ein Abbruch als bestanden
$completed = false;
register_shutdown_function(static function () use (&$completed): void {
    if (!$completed) {
        fwrite(STDERR, "avatar-query-count-test: aborted before the summary\n");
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
$db->beginTransaction();
try {
    $optionID = User::getUserOptionID('lootAndOrderClass');
    $classes = ['mage', 'warrior', 'druid', '0', 'priest', 'shaman', 'hunter', 'rogue', 'paladin', 'warlock', '0', 'mage', 'druid', 'priest'];
    $expected = [];
    $owner = 0;
    foreach ([null, ...$classes] as $i => $class) {
        $user = (new UserAction([], 'create', [
            'data' => ['username' => 'AvatarQuery' . $i, 'email' => "avatar-query-{$i}@example.invalid", 'password' => bin2hex(random_bytes(8))],
            'options' => $class === null ? [] : [$optionID => $class],
        ]))->executeAction()['returnValues'];
        if ($class === null) {
            $owner = $user->userID;
            continue;
        }
        $expected[$user->userID] = $class === '0' ? 'default.png' : "{$class}.png";
        $db->prepare("INSERT INTO wcf1_user_profile_visitor (ownerID, userID, time) VALUES (?, ?, ?)")->execute([$owner, $user->userID, TIME_NOW]);
    }

    $list = new UserProfileVisitorList();
    $list->getConditionBuilder()->add('user_profile_visitor.ownerID = ?', [$owner]);
    $list->readObjects();
    $check(count($list) === 14, 'visitor list: 14 users, found ' . count($list));

    $before = $db->getQueryCount();
    $actual = [];
    foreach ($list as $profile) {
        $check($profile->getUserOption('lootAndOrderClass') === null, 'visitor list has no option values');
        $actual[$profile->userID] = basename($profile->getAvatar()->getURL());
    }
    $queries = $db->getQueryCount() - $before;
    ksort($actual);
    $check($actual === $expected, 'images: ' . json_encode($actual));
    $check($queries <= 1, "14 avatars without option values: {$queries} queries, expected at most 1");
    echo "queries for 14 avatars: {$queries}\n";
} finally {
    $db->rollBackTransaction();
}
$completed = true;
echo "avatar-query-count-test: {$checks} checks, {$failed} failed\n";
exit($failed ? 1 : 0);
