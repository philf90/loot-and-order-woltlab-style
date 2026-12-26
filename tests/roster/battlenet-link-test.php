<?php
// Integrationstest für die Verknüpfung mit Battle.net (Roster 0.22.0, R3): Kennwort vor dem Speichern, Benachrichtigung.
// Aufruf (als Webserver-Benutzer, z. B. www-data):
//   php tests/roster/battlenet-link-test.php /var/www/wsc            Prüfungen, alles in Transaktionen
//   php tests/roster/battlenet-link-test.php /var/www/wsc e2e <befehl> [argumente …]
//                                                                    Helfer für battlenet-link-local.cjs, Ausgabe JSON
// Es geht keine Anfrage an Blizzard: processUser() bekommt die Antwort als Objekt. Nur für lokale Testinstanzen.
declare(strict_types=1);

use wcf\action\LootAndOrderBattleNetAction;
use wcf\data\user\notification\UserNotification;
use wcf\data\user\User;
use wcf\data\user\UserAction;
use wcf\system\exception\NamedUserException;
use wcf\system\language\LanguageFactory;
use wcf\system\lootandorder\CharacterStore;
use wcf\system\user\authentication\oauth\User as OauthUser;
use wcf\system\user\notification\event\LootAndOrderBattleNetLinkedUserNotificationEvent;
use wcf\system\user\notification\object\LootAndOrderBattleNetAccountUserNotificationObject;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
if ($wscDir === '' || !is_file($wscDir . '/global.php')) {
    fwrite(STDERR, "usage: php tests/roster/battlenet-link-test.php <wsc-dir>\n");
    exit(2);
}
chdir($wscDir);
$completed = false;
$mode = $argv[2] ?? '';
register_shutdown_function(static function () use (&$completed, $mode): void {
    if (!$completed && $mode !== 'blocked') {
        fwrite(STDERR, "battlenet-link-test: aborted before the summary\n");
        exit(1);
    }
});
require $wscDir . '/global.php';

$db = WCF::getDB();
$query = static function (string $sql, array $params = []) use ($db): array {
    $statement = $db->prepare($sql);
    $statement->execute($params);

    return $statement->fetchAll(PDO::FETCH_ASSOC);
};
$exec = static function (string $sql, array $params = []) use ($db): void {
    $db->prepare($sql)->execute($params);
};
$createUser = static function (string $name, string $password, string $authData = '') use ($exec): User {
    $user = (new UserAction([], 'create', ['data' => [
        'username' => $name, 'email' => $name . '@example.org', 'password' => $password, 'activationCode' => 0,
    ]]))->executeAction()['returnValues'];
    $exec("UPDATE wcf1_user SET authData = ? WHERE userID = ?", [$authData, $user->userID]);

    return new User($user->userID);
};
$character = static fn (int $id): array => [
    'blizzardCharacterID' => 970000 + $id, 'slug' => "linktest-{$id}", 'name' => "Linktest{$id}", 'surname' => '', 'level' => 20,
    'classID' => 1, 'raceID' => 8, 'faction' => 'HORDE',
];
$oauthUser = static fn (string $accountID, array $characters): OauthUser => new OauthUser([
    '__id' => $accountID, '__username' => 'Battle.net', 'characters' => $characters, 'charactersComplete' => true, 'wowAccountCount' => 1,
]);
$process = static fn (OauthUser $user) => (new ReflectionMethod(LootAndOrderBattleNetAction::class, 'processUser'))
    ->invoke(new LootAndOrderBattleNetAction(), $user);
$accounts = static fn (User $user): array => array_column($query("SELECT accountID FROM wcf1_lootandorder_battlenet_account WHERE userID = ?", [$user->userID]), 'accountID');
$notifications = static fn (User $user): array => $query(
    "SELECT n.* FROM wcf1_user_notification n JOIN wcf1_user_notification_event e ON e.eventID = n.eventID
      WHERE n.userID = ? AND e.eventName = 'linked' ORDER BY n.notificationID",
    [$user->userID]
);

// Helfer für den Browsertest: schreibt wirklich in die Datenbank der lokalen Instanz
if ($mode === 'e2e') {
    $args = array_slice($argv, 4);
    echo json_encode(match ($argv[3]) {
        'user' => $createUser($args[0], $args[1], $args[2] ?? '')->userID,
        'link' => CharacterStore::linkBattleNetAccount((int)$args[0], 'eu', "e2e-{$args[0]}", [$character((int)$args[0] + 100)], TIME_NOW),
        'notify' => LootAndOrderBattleNetAction::notify(new User((int)$args[0])),
        'accounts' => $accounts(new User((int)$args[0])),
    });
    $completed = true;
    exit(0);
}

// Eigener Prozess: Ohne Kennwort leitet processUser() zur Abfrage um und beendet sich (HeaderUtil::redirect() + exit)
if ($mode === 'blocked') {
    $db->beginTransaction();
    $user = $createUser('LinkBlocked', 'test-Kennwort-1');
    if ($argv[3] === 'change') {
        CharacterStore::linkBattleNetAccount($user->userID, 'eu', 'link-old', [$character(1)], TIME_NOW);
    }
    WCF::getSession()->changeUser($user, true);
    $returned = false;
    register_shutdown_function(static function () use (&$returned, $user, $accounts, $notifications, $db): void {
        echo json_encode(['returned' => $returned, 'accounts' => $accounts($user), 'notifications' => count($notifications($user))]);
        $db->rollBackTransaction();
    });
    $process($oauthUser('link-new', [$character(2)]));
    $returned = true;
    exit(0);
}

$checks = 0;
$failed = 0;
$check = static function (bool $ok, string $label) use (&$checks, &$failed): void {
    $checks++;
    if (!$ok) {
        $failed++;
        echo "FAIL: {$label}\n";
    }
};

// 1) ohne bestätigtes Kennwort: nichts gespeichert, keine Benachrichtigung
foreach (['new' => [], 'change' => ['link-old']] as $case => $expected) {
    $child = proc_open([PHP_BINARY, __FILE__, $wscDir, 'blocked', $case], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    $out = stream_get_contents($pipes[1]);
    $error = stream_get_contents($pipes[2]);
    proc_close($child);
    $check(json_decode($out, true) === ['returned' => false, 'accounts' => $expected, 'notifications' => 0],
        "no password ({$case}): stops before saving ({$out} {$error})");
}

$db->beginTransaction();
try {
    // 2) mit bestätigtem Kennwort: verknüpft, eine Benachrichtigung
    $user = $createUser('LinkMember', 'test-Kennwort-1');
    WCF::getSession()->changeUser($user, true);
    $check(WCF::getSession()->needsReauthentication(), 'member with password needs it');
    WCF::getSession()->registerReauthentication();
    $response = $process($oauthUser('link-a', [$character(1), $character(2)]));
    $check($response->getStatusCode() === 302 && $accounts($user) === ['link-a'], 'password confirmed: linked');
    $rows = $notifications($user);
    $check(count($rows) === 1 && $rows[0]['authorID'] === null && (int)$rows[0]['confirmTime'] === 0, 'linked: 1 notification without author');

    // 3) „Charaktere neu einlesen“ mit demselben Konto: ohne Kennwort, keine weitere Benachrichtigung
    WCF::getSession()->clearReauthentication();
    $response = $process($oauthUser('link-a', [$character(1)]));
    $check($response->getStatusCode() === 302 && count($notifications($user)) === 1, 'same account again: no password, no notification');

    // 4) anderes Konto: neue Benachrichtigung, auch solange die erste ungelesen ist
    WCF::getSession()->registerReauthentication();
    $exec("UPDATE wcf1_user_notification SET eventHash = ? WHERE notificationID = ?", [sha1('earlier'), $rows[0]['notificationID']]);
    $process($oauthUser('link-b', [$character(3)]));
    $check($accounts($user) === ['link-b'] && count($notifications($user)) === 2, 'other account: linked and reported');
    $hash = static function (int $time) use ($user): string {
        $event = new LootAndOrderBattleNetLinkedUserNotificationEvent(new \wcf\data\user\notification\event\UserNotificationEvent(null, ['eventID' => 1]));
        $event->setObject(new UserNotification(null, []), new LootAndOrderBattleNetAccountUserNotificationObject($user), new \wcf\data\user\UserProfile($user), ['time' => $time]);

        return $event->getEventHash();
    };
    $check($hash(1) !== $hash(2) && $hash(1) === $hash(1), 'event hash differs per link');

    // 5) Konto eines anderen Mitglieds: abgelehnt
    $other = $createUser('LinkOther', 'test-Kennwort-1');
    WCF::getSession()->changeUser($other, true);
    WCF::getSession()->registerReauthentication();
    try {
        $process($oauthUser('link-b', [$character(3)]));
        $check(false, 'account in use: rejected');
    } catch (NamedUserException) {
        $check($accounts($other) === [] && $notifications($other) === [], 'account in use: rejected, nothing stored or reported');
    }

    // 6) Konto ohne Kennwort (authData): nicht ausgesperrt
    $external = $createUser('LinkExternal', '', 'google:12345');
    WCF::getSession()->changeUser($external, true);
    $check(!WCF::getSession()->needsReauthentication(), 'account without password: no password requested');
    $process($oauthUser('link-c', [$character(4)]));
    $check($accounts($external) === ['link-c'] && count($notifications($external)) === 1, 'account without password: linked and reported');

    // 7) Texte in beiden Sprachen, ohne Kontokennung
    foreach (['de' => 'Battle.net-Konto', 'en' => 'Battle.net account'] as $code => $expected) {
        $language = LanguageFactory::getInstance()->getLanguageByCode($code);
        if ($language === null) {
            continue;
        }
        foreach (['title', 'message'] as $part) {
            $name = "wcf.user.notification.de.pf90.lootandorder.roster.battleNetAccount.linked.{$part}";
            $text = $language->getDynamicVariable($name);
            $check($text !== $name && ($part === 'title' || str_contains($text, $expected)), "notification {$part} in {$code} ({$text})");
        }
    }
} finally {
    $db->rollBackTransaction();
}
$completed = true;
echo "battlenet-link-test: {$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
