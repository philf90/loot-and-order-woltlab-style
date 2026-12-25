<?php
// Test für Benachrichtigungen (A3) und 30-Tage-Regel (A4) des Bewerbungspakets gegen eine lokale Testinstanz mit
// installiertem Roster- und Bewerbungs-Paket: echte Datenbank, echte Core-Klassen. Alles läuft in einer Transaktion,
// die am Ende zurückgerollt wird; es geht keine Anfrage an Blizzard (Abrufe kommen aus dem Test).
// Voraussetzung: Benutzer 1 (TestAdmin) darf Bewerbungen sehen.
// Aufruf (als Webserver-Benutzer, z. B. www-data):
//   php tests/applications/application-store-test.php /var/www/wsc
declare(strict_types=1);

use wcf\data\lootandorder\application\Application;
use wcf\data\user\User;
use wcf\page\LootAndOrderApplicationDetailPage;
use wcf\system\lootandorder\application\ApplicationMaintenance;
use wcf\system\lootandorder\application\ApplicationService;
use wcf\system\user\storage\UserStorageHandler;
use wcf\system\WCF;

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
        [ApplicationService::NOTIFICATION_OBJECT_TYPE, $event, $userID, $applicationID]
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
} finally {
    $db->rollBackTransaction();
    // vorgemerkte Zwischenspeicher der zurückgerollten Testbenutzer verwerfen; der Core schriebe sie sonst am Ende
    UserStorageHandler::getInstance()->clear();
}

$completed = true;
echo "application-store: {$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
