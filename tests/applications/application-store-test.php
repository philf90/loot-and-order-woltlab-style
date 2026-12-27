<?php
// Test für Benachrichtigungen (A3), 30-Tage-Regel (A4), Zugriff (A1), Wartezeit nach Ablehnung (A2), gleichzeitige
// Entscheidungen (K9), Hintergrundabruf (K10), Kommentare und Löschungen (K11) des Bewerbungspakets gegen eine lokale Testinstanz mit
// installiertem Roster- und Bewerbungs-Paket: echte Datenbank, echte Core-Klassen. Alles läuft in einer Transaktion,
// die am Ende zurückgerollt wird; es geht keine Anfrage an Blizzard (Abrufe kommen aus dem Test).
// Voraussetzung: Benutzer 1 (TestAdmin) darf Bewerbungen sehen.
// Aufruf (als Webserver-Benutzer, z. B. www-data):
//   php tests/applications/application-store-test.php /var/www/wsc
declare(strict_types=1);

use wcf\data\lootandorder\application\Application;
use wcf\data\user\User;
use wcf\action\LootAndOrderApplicationAuthAction;
use wcf\event\session\PreserveVariablesCollecting;
use wcf\page\LootAndOrderApplicationDetailPage;
use wcf\system\background\job\LootAndOrderApplicationArmoryBackgroundJob;
use wcf\system\comment\manager\LootAndOrderApplicationCommentManager;
use wcf\system\event\EventHandler;
use wcf\system\exception\NamedUserException;
use wcf\system\flood\FloodControl;
use wcf\system\lootandorder\application\ApplicationNotifications;
use wcf\system\lootandorder\application\ApplicationDeletion;
use wcf\system\lootandorder\application\ApplicationAccess;
use wcf\system\lootandorder\application\ApplicationArmory;
use wcf\system\lootandorder\application\ApplicationMaintenance;
use wcf\system\lootandorder\application\ApplicationService;
use wcf\system\user\storage\UserStorageHandler;
use wcf\system\user\authentication\oauth\User as OauthUser;
use wcf\system\WCF;
use wcf\util\UserUtil;

$wscDir = rtrim($argv[1] ?? '', '/');
if ($wscDir === '' || !is_file($wscDir . '/global.php')) {
    fwrite(STDERR, "usage: php tests/applications/application-store-test.php <wsc-dir>\n");
    exit(2);
}
chdir($wscDir);
$completed = false;
register_shutdown_function(static function () use (&$completed): void {
    if (!$completed) {
        fwrite(STDERR, "application-store-test: aborted before the summary\n");
        exit(1);
    }
});
require $wscDir . '/global.php';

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
$exec = static function (string $sql, array $params = []) use ($db): void {
    $db->prepare($sql)->execute($params);
};
$scalar = static function (string $sql, array $params = []) use ($db): mixed {
    $statement = $db->prepare($sql);
    $statement->execute($params);

    return $statement->fetchSingleColumn();
};
$as = static function (int $userID): void {
    WCF::getSession()->changeUser(new User($userID ?: null), true);
};
$character = static fn (int $id): array => [
    'blizzardCharacterID' => $id, 'slug' => "test-{$id}", 'name' => 'Testname', 'surname' => '', 'level' => 20,
    'classID' => 1, 'raceID' => 2,
];
$fields = ['roles' => ['tank'], 'playDays' => ['mon'], 'onlineTime' => '', 'experience' => '', 'motivation' => 'Test'];
$create = static function (int $n) use ($character, $fields): Application {
    [$application] = ApplicationService::create(hash('sha256', "application-store-test-{$n}"), $character(990000 + $n), $fields);

    return new Application($application->applicationID);
};

$db->beginTransaction();
try {
    // zweiter Empfänger: darf Bewerbungen sehen wie Benutzer 1, öffnet die Bewerbung aber nicht
    $exec(
        "INSERT INTO wcf1_user (username, email, password, registrationDate) VALUES (?, ?, ?, ?)",
        ['lo-application-test', 'application-test@example.invalid', 'invalid:', TIME_NOW]
    );
    $otherID = (int)$db->getInsertID('wcf1_user', 'userID');
    $exec(
        "INSERT INTO wcf1_user_to_group (userID, groupID) SELECT ?, groupID FROM wcf1_user_to_group WHERE userID = 1",
        [$otherID]
    );
    // legt sonst UserAction beim Anlegen des Kontos an
    $exec(
        "INSERT INTO wcf1_user_notification_event_to_user (userID, eventID, mailNotificationType)
         SELECT ?, eventID, 'none' FROM wcf1_user_notification_event WHERE preset = 1",
        [$otherID]
    );

    // ---- A3: Benachrichtigungen beim Öffnen bestätigen ----
    $as(0);
    $application = $create(1);
    $second = $create(2);
    $count = static fn (int $userID, int $applicationID, string $event, bool $openOnly): int => (int)$scalar(
        "SELECT COUNT(*) FROM wcf1_user_notification n
           JOIN wcf1_user_notification_event e ON e.eventID = n.eventID
           JOIN wcf1_object_type t ON t.objectTypeID = e.objectTypeID
          WHERE t.objectType = ? AND e.eventName = ? AND n.userID = ? AND n.objectID = ?"
            . ($openOnly ? ' AND n.confirmTime = 0' : ''),
        [ApplicationNotifications::OBJECT_TYPE, $event, $userID, $applicationID]
    );
    $open = static function (int $userID, Application $application) use ($as): void {
        $as($userID);
        $_REQUEST['id'] = $application->applicationID;
        $page = new LootAndOrderApplicationDetailPage();
        $page->readParameters();
        $page->checkPermissions();
        $page->readData();
        $as(0);
    };
    $id = $application->applicationID;
    $check($count(1, $id, 'application', true) === 1 && $count($otherID, $id, 'application', true) === 1, 'A3: new application notifies both');
    ApplicationService::addMessage($application, 'Antwort 1', true);
    $check($count(1, $id, 'reply', true) === 1, 'A3: first reply notifies');

    $open(1, $application);
    $check($count(1, $id, 'application', true) === 0 && $count(1, $id, 'reply', true) === 0, 'A3: opening the application confirms its notifications');
    $check($count($otherID, $id, 'application', true) === 1 && $count($otherID, $id, 'reply', true) === 1, 'A3: notifications of the other officer stay open');
    $check($count(1, $second->applicationID, 'application', true) === 1, 'A3: notifications of other applications stay open');

    ApplicationService::addMessage($application, 'Antwort 2', true);
    $check($count(1, $id, 'reply', false) === 2 && $count(1, $id, 'reply', true) === 1, 'A3: a reply after opening creates a second notification');

    // ---- A4: 30-Tage-Regel nach der Entscheidung ----
    $day = 86400;
    $expired = [];
    foreach (['new', 'review', 'accepted', 'rejected'] as $n => $status) {
        $a = $create(10 + $n);
        $exec(
            "UPDATE wcf1_lootandorder_application SET status = ?, characterUpdated = ?, decisionTime = ? WHERE applicationID = ?",
            [$status, TIME_NOW - 31 * $day, in_array($status, ['accepted', 'rejected'], true) ? TIME_NOW - 5 * $day : 0, $a->applicationID]
        );
        $expired[$status] = $a->applicationID;
    }
    $requests = [];
    $fetch = static function (string $slug) use (&$requests): ?array {
        $requests[] = $slug;

        return null;
    };
    ApplicationMaintenance::run($fetch);
    foreach ($expired as $status => $applicationID) {
        $a = new Application($applicationID);
        $check(
            (int)$a->characterExpired === 1 && $a->characterSlug === '' && $a->blizzardCharacterID === null
                && (int)$a->level === 0 && (int)$a->classID === 0 && (int)$a->raceID === 0,
            "A4: character data removed in status {$status}"
        );
        $check($a->status === $status && $a->characterName === 'Testname' && $a->motivation === 'Test', "A4: status, name and text kept in status {$status}");
    }
    $kept = new Application($id);
    $check((int)$kept->characterExpired === 0 && (int)$kept->level === 20, 'A4: current character data untouched');
    $check($requests === [], 'A4: no request for expired data');

    // ---- A1: Zugriff über die Sitzung ----
    $as(0);
    [$created, $token] = ApplicationService::create(hash('sha256', 'application-store-test-access'), $character(990100), $fields);
    $app = new Application($created->applicationID);
    $foreign = $create(101);
    $denied = static function (int $applicationID): string {
        try {
            return 'granted ' . ApplicationAccess::getApplication($applicationID)->applicationID;
        } catch (NamedUserException $e) {
            return $e->getMessage();
        }
    };
    WCF::getSession()->unregister(ApplicationAccess::SESSION_ACCESS);
    $check(!ApplicationAccess::isGranted($app) && !str_starts_with($denied($app->applicationID), 'granted'), 'A1: no access without the link');
    $check($denied($app->applicationID) === $denied(999999999) && $denied(0) === $denied(999999999), 'A1: same message for existing and unknown applications');
    ApplicationAccess::grant($app);
    $check(ApplicationAccess::getApplication($app->applicationID)->applicationID === $app->applicationID, 'A1: access after the link was checked');
    $check(ApplicationAccess::getApplication(0)->applicationID === $app->applicationID, 'A1: without a number the last opened application');
    $check(!ApplicationAccess::isGranted($foreign), 'A1: no access to other applications');
    $check(!str_contains(serialize(WCF::getSession()->getVar(ApplicationAccess::SESSION_ACCESS)), $token), 'A1: the session does not contain the key');
    $newToken = ApplicationService::renewToken($app);
    $check(!ApplicationAccess::isGranted(new Application($app->applicationID)), 'A1: a new link ends the old access');
    ApplicationService::issueAccess($app->applicationID, $newToken);
    $check(ApplicationAccess::isGranted(new Application($app->applicationID)), 'A1: access with the new link');
    $preserved = new PreserveVariablesCollecting();
    EventHandler::getInstance()->fire($preserved);
    $check(in_array(ApplicationAccess::SESSION_ACCESS, $preserved->keys, true) && !in_array(ApplicationService::SESSION_ISSUED, $preserved->keys, true), 'A1: access survives login, the shown link does not');
    $server = $_SERVER;
    foreach ([
        ['/index.php?loot-and-order-application-status/&key=' . $token, '/index.php?loot-and-order-application-status/&'],
        ['/status/?key=' . $token . '&t=1', '/status/?t=1'],
        ['/status/?a=1&key=' . $token . '#x', '/status/?a=1&#x'],
        ['/status/?monkey=1', '/status/?monkey=1'],
    ] as [$uri, $expected]) {
        $_SERVER['REQUEST_URI'] = $uri;
        $_SERVER['QUERY_STRING'] = explode('#', explode('?', $uri, 2)[1])[0];
        ApplicationAccess::removeKeyFromRequest();
        $check($_SERVER['REQUEST_URI'] === $expected && !str_contains($_SERVER['QUERY_STRING'], $token), "A1: address without the key: {$_SERVER['REQUEST_URI']}");
    }
    $_SERVER = $server;
    // Konto des Bewerbers
    $exec("UPDATE wcf1_lootandorder_application SET userID = ? WHERE applicationID = ?", [$otherID, $foreign->applicationID]);
    $as($otherID);
    $check(ApplicationAccess::getApplication(0)->applicationID === $foreign->applicationID, 'A1: own application of the account');
    $as(0);
    $check(!ApplicationAccess::isGranted(new Application($foreign->applicationID)), 'A1: application of an account not for guests');

    // ---- A2: Wartezeit nach einer Ablehnung (F4) ----
    $setStatus = static function (Application $a, string $status, int $decisionTime) use ($exec): Application {
        $exec("UPDATE wcf1_lootandorder_application SET status = ?, decisionTime = ? WHERE applicationID = ?", [$status, $decisionTime, $a->applicationID]);

        return new Application($a->applicationID);
    };
    foreach (['new' => 0, 'review' => 0, 'accepted' => TIME_NOW - $day] as $status => $decisionTime) {
        $a = $setStatus($create(110), $status, $decisionTime);
        $check($a->getReapplyTime() === 0 && ApplicationDeletion::delete([$a->applicationID]) === 1, "A2: {$status} deleted");
        $check(ApplicationDeletion::getReapplyTime($a->accountHash) === 0, "A2: no waiting period after {$status}");
    }
    $a = $setStatus($create(110), 'rejected', TIME_NOW - 10 * $day);
    $hash = $a->accountHash;
    $check($a->getReapplyTime() === TIME_NOW + 20 * $day, 'A2: date shown before withdrawing');
    // veraltetes Objekt: Beim Laden war die Bewerbung noch offen
    ApplicationDeletion::delete([$a->applicationID]);
    $check(ApplicationService::findByAccountHash($hash) === null && ApplicationDeletion::getReapplyTime($hash) === TIME_NOW + 20 * $day, 'A2: rejected and withdrawn: 30 days after the rejection');
    $columns = $db->prepare("SELECT * FROM wcf1_lootandorder_application_block WHERE accountHash = ?");
    $columns->execute([$hash]);
    $check($columns->fetchSingleRow() == ['accountHash' => $hash, 'rejectedTime' => TIME_NOW - 10 * $day], 'A2: only the hash and the date remain');
    ApplicationMaintenance::run($fetch, TIME_NOW + 20 * $day - 1);
    $check((int)$scalar("SELECT COUNT(*) FROM wcf1_lootandorder_application_block WHERE accountHash = ?", [$hash]) === 1, 'A2: kept until the end of the waiting period');
    ApplicationMaintenance::run($fetch, TIME_NOW + 20 * $day);
    $check((int)$scalar("SELECT COUNT(*) FROM wcf1_lootandorder_application_block WHERE accountHash = ?", [$hash]) === 0, 'A2: removed after the waiting period');
    $a = $setStatus($create(111), 'rejected', TIME_NOW - 31 * $day);
    ApplicationMaintenance::run($fetch);
    $check(!(new Application($a->applicationID))->applicationID && ApplicationDeletion::getReapplyTime($a->accountHash) === 0, 'A2: no waiting period after the regular deletion');

    // ---- A1/A2: Rückkehr von Battle.net (processUser() ohne Anfrage an Blizzard) ----
    $as(0);
    $return = static function (string $hash): string {
        $user = new OauthUser(['__id' => $hash, '__username' => 'Battle.net', 'characters' => [['name' => 'Test']]]);
        try {
            return (new ReflectionMethod(LootAndOrderApplicationAuthAction::class, 'processUser'))
                ->invoke(new LootAndOrderApplicationAuthAction(), $user)->getHeaderLine('location');
        } catch (NamedUserException $e) {
            return $e->getMessage();
        }
    };
    [$created, $oldToken] = ApplicationService::create(hash('sha256', 'application-store-test-return'), $character(990115), $fields);
    $a = new Application($created->applicationID);
    WCF::getSession()->unregister(ApplicationAccess::SESSION_ACCESS);
    $location = $return($a->accountHash);
    $issued = WCF::getSession()->getVar(ApplicationService::SESSION_ISSUED);
    $check(!str_contains($location, 'key=') && str_contains($location, (string)$a->applicationID), "A1: lost link: back to the application without the key: {$location}");
    $check($issued['applicationID'] === $a->applicationID && ApplicationService::findByToken($issued['token'])?->applicationID === $a->applicationID, 'A1: lost link: new link is shown');
    $check(ApplicationService::findByToken($oldToken) === null && ApplicationAccess::isGranted(new Application($a->applicationID)), 'A1: lost link: old link invalid, access granted');
    $a = $setStatus($a, 'rejected', TIME_NOW - 5 * $day);
    ApplicationDeletion::delete([$a->applicationID]);
    WCF::getSession()->unregister(ApplicationService::SESSION_SELECTION);
    $message = $return($a->accountHash);
    $check(str_contains($message, 'woltlab-core-date-time') && WCF::getSession()->getVar(ApplicationService::SESSION_SELECTION) === null, 'A2: no character selection during the waiting period');
    $return(hash('sha256', 'application-store-test-fresh'));
    $check(WCF::getSession()->getVar(ApplicationService::SESSION_SELECTION) !== null, 'A2: selection for everyone else');

    // ---- K9: gleichzeitige Entscheidungen ----
    $a = $create(120);
    $first = new Application($a->applicationID);
    $late = new Application($a->applicationID);
    $as(1);
    $check(ApplicationService::changeStatus($first, 'accepted') === true, 'K9: first decision');
    $as($otherID);
    $check(ApplicationService::changeStatus($late, 'rejected') === false, 'K9: second decision detected');
    $a = new Application($a->applicationID);
    $check($a->status === 'accepted' && (int)$scalar("SELECT COUNT(*) FROM wcf1_lootandorder_application_log WHERE applicationID = ? AND action = 'rejected'", [$a->applicationID]) === 0, 'K9: nothing overwritten, no entry');
    $change = ApplicationService::getLastStatusChange($a->applicationID);
    $check($change !== null && $change->action === 'accepted' && (int)$change->userID === 1, 'K9: the notice names the first decision');
    $check(ApplicationService::changeStatus($a, 'review') === true && (int)(new Application($a->applicationID))->decisionTime === 0, 'K9: later change with the current status');

    // ---- K10: Armory im Hintergrund ----
    $a = $create(130);
    $check(ApplicationArmory::getTemplateVariables($a)['armoryPending'] === true, 'K10: retrieval announced');
    $exec("INSERT INTO wcf1_lootandorder_application_armory (applicationID, data, lastFetch, lastAttempt, status) VALUES (?, '', 0, 5, 'notFound')", [$a->applicationID]);
    (new LootAndOrderApplicationArmoryBackgroundJob($a->applicationID))->perform();
    $check((int)$scalar("SELECT lastAttempt FROM wcf1_lootandorder_application_armory WHERE applicationID = ?", [$a->applicationID]) === 5, 'K10: no second retrieval');
    $check(ApplicationArmory::getTemplateVariables($a)['armoryPending'] === false, 'K10: result shown');
    (new LootAndOrderApplicationArmoryBackgroundJob(999999999))->perform();
    $check((int)$scalar("SELECT COUNT(*) FROM wcf1_lootandorder_application_armory WHERE applicationID = 999999999") === 0, 'K10: application already deleted');

    // ---- K11: Kommentare und Löschungen ----
    $a = $create(140);
    $exec("UPDATE wcf1_lootandorder_application SET lastActivity = ? WHERE applicationID = ?", [TIME_NOW - 89 * $day, $a->applicationID]);
    $as(1);
    $manager = new LootAndOrderApplicationCommentManager();
    $manager->updateCounter($a->applicationID, 1);
    $a = new Application($a->applicationID);
    $check((int)$a->lastActivity === TIME_NOW && (int)$a->comments === 1, 'K11: a comment counts as activity');
    $check($count($otherID, $a->applicationID, 'comment', true) === 1 && $count(1, $a->applicationID, 'comment', false) === 0, 'K11: the others are notified, not the author');
    $author = $scalar("SELECT na.authorID FROM wcf1_user_notification_author na JOIN wcf1_user_notification n ON n.notificationID = na.notificationID JOIN wcf1_user_notification_event e ON e.eventID = n.eventID WHERE e.eventName = 'comment' AND n.objectID = ? AND n.userID = ?", [$a->applicationID, $otherID]);
    $check((int)$author === 1, 'K11: author is the commenting person');
    $open($otherID, $a);
    $check($count($otherID, $a->applicationID, 'comment', true) === 0, 'K11: opening confirms the notification');
    $exec("UPDATE wcf1_lootandorder_application SET lastActivity = 5 WHERE applicationID = ?", [$a->applicationID]);
    $as(1);
    $manager->updateCounter($a->applicationID, -1);
    $check((int)(new Application($a->applicationID))->lastActivity === 5 && $count($otherID, $a->applicationID, 'comment', false) === 1, 'K11: deleting a comment is no activity');

    ApplicationDeletion::log($a);
    $entry = ApplicationDeletion::getLog()[0];
    $check(
        (int)$entry['applicationID'] === $a->applicationID && $entry['status'] === 'new' && (int)$entry['userID'] === 1
            && $entry['username'] === 'TestAdmin' && (int)$entry['time'] === TIME_NOW,
        'K11: deletion with person and time'
    );
    ApplicationDeletion::deleteExpiredRecords(TIME_NOW + 90 * $day);
    $check(count(ApplicationDeletion::getLog()) === 1, 'K11: deletion visible for 90 days');
    ApplicationDeletion::deleteExpiredRecords(TIME_NOW + 90 * $day + 1);
    $check(ApplicationDeletion::getLog() === [], 'K11: entry deleted after 90 days');

    // ---- Grenze von 3 Bewerbungen in 24 Stunden (0.8.1) ----
    $flood = static function (int ...$ages): int {
        WCF::getDB()->prepare("DELETE FROM wcf1_flood_control")->execute();
        foreach ($ages as $age) {
            if (WCF::getUser()->userID) {
                FloodControl::getInstance()->registerUserContent(ApplicationService::FLOOD_CONTROL_APPLICATION, WCF::getUser()->userID, TIME_NOW - $age);
            } else {
                FloodControl::getInstance()->registerGuestContent(ApplicationService::FLOOD_CONTROL_APPLICATION, UserUtil::getIpAddress(), TIME_NOW - $age);
            }
        }

        return ApplicationService::getNextApplicationTime();
    };
    $minute = static fn (int $time): int => (int)ceil($time / 60) * 60;
    $check($flood() === 0 && $flood(10, 20) === 0, 'limit: two applications are fine');
    $check($flood(10, 20, 30) === $minute(TIME_NOW - 30 + $day), 'limit: three: 24 hours after the oldest, full minute');
    $check($flood(10, 20, $day) === 0 && $flood(10, 20, $day - 1) === $minute(TIME_NOW + 1), 'limit: free after exactly 24 hours');
    $check($flood(10, 20, 30, 40, 50) === $minute(TIME_NOW - 30 + $day), 'limit: five: the third newest counts');
    $check($flood(10, 10, 10, 10) === $minute(TIME_NOW - 10 + $day), 'limit: several in the same second');
    $check(ApplicationService::getNextReplyTime() === 0, 'reply limit: applications do not count as replies');
    foreach ([10, 20, 30, 40, 3600] as $age) {
        if (WCF::getUser()->userID) {
            FloodControl::getInstance()->registerUserContent(ApplicationService::FLOOD_CONTROL_REPLY, WCF::getUser()->userID, TIME_NOW - $age);
        } else {
            FloodControl::getInstance()->registerGuestContent(ApplicationService::FLOOD_CONTROL_REPLY, UserUtil::getIpAddress(), TIME_NOW - $age);
        }
    }
    $check(ApplicationService::getNextReplyTime() === 0, 'reply limit: free after exactly one hour');
    FloodControl::getInstance()->registerContent(ApplicationService::FLOOD_CONTROL_REPLY);
    $check(ApplicationService::getNextReplyTime() === $minute(TIME_NOW - 40 + 3600), 'reply limit: one hour after the oldest of five');
} finally {
    $db->rollBackTransaction();
    // vorgemerkte Zwischenspeicher der zurückgerollten Testbenutzer verwerfen; der Core schriebe sie sonst am Ende
    UserStorageHandler::getInstance()->clear();
}

$completed = true;
echo "application-store: {$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
