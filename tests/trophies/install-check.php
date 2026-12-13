<?php
// Integrationstest für das Trophäen-Paket 0.1.0 und die Trophäen-Bedingungen des Roster-Pakets 0.13.0, gegen eine lokale
// Testinstanz mit beiden Paketen. Aufruf (als Webserver-Benutzer, z. B. www-data):
//   php tests/trophies/install-check.php /var/www/wsc
//
// Teil 1 (nur lesend): Kategorien und Trophäen wie im Katalog angelegt (Registry, Sprachvariablen je Sprache, Bild
// unter images/trophy/, Schalter, Bedingungen). Jede gespeicherte Bedingung läuft durch die echte Bedingungsklasse:
// setData() → getData() liefert dieselben Daten (erneutes Speichern im ACP ändert nichts), validate() ohne Fehler.
// Teil 2 (in einer Transaktion, am Ende zurückgerollt): Testbenutzer und Roster-Daten anlegen, Vergabe und Entzug des
// Core (TrophyConditionHandler::assignTrophies()/revokeTrophies(), wie AssignTrophiesCronjob) laufen lassen und die
// Trophäen je Benutzer mit den von Hand hergeleiteten Erwartungen vergleichen (Kommentare an den Daten). Nur für lokale
// Testinstanzen, nie gegen eine Instanz mit echten Daten.
declare(strict_types=1);

use wcf\data\object\type\ObjectTypeCache;
use wcf\data\trophy\Trophy;
use wcf\data\user\UserAction;
use wcf\system\condition\ConditionHandler;
use wcf\system\exception\UserInputException;
use wcf\system\lootandorder\GuildRankNames;
use wcf\system\lootandorder\trophy\TrophyCatalog;
use wcf\system\lootandorder\trophy\TrophyInstaller;
use wcf\system\trophy\condition\TrophyConditionHandler;
use wcf\system\WCF;

$wscDir = rtrim($argv[1] ?? '', '/');
if ($wscDir === '' || !is_file($wscDir . '/global.php')) {
    fwrite(STDERR, "usage: php tests/trophies/install-check.php <wsc-dir>\n");
    exit(2);
}
chdir($wscDir);
$completed = false;
register_shutdown_function(static function () use (&$completed): void {
    if (!$completed) {
        fwrite(STDERR, "install-check: aborted before the summary\n");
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
$rows = static function (string $sql, array $params = []) use ($db): array {
    $statement = $db->prepare($sql);
    $statement->execute($params);

    return $statement->fetchAll(\PDO::FETCH_ASSOC);
};
$exec = static function (string $sql, array $params = []) use ($db): void {
    $db->prepare($sql)->execute($params);
};

// ---------------------------------------------------------------- Teil 1: Anlage
$catalog = TrophyCatalog::trophies();
// Markierung des Installers: Paket com.woltlab.wcf, damit sie eine Deinstallation des Trophäen-Pakets übersteht
$created = json_decode((string)($rows("SELECT r.fieldValue FROM wcf1_registry r INNER JOIN wcf1_package p ON p.packageID = r.packageID
    WHERE p.package = 'com.woltlab.wcf' AND r.field = ?", [TrophyInstaller::REGISTRY_FIELD])[0]['fieldValue'] ?? ''), true);
$check(is_array($created), 'registry entry exists');
$check(array_keys($created['categories'] ?? []) === array_keys(TrophyCatalog::CATEGORIES), 'registry: all 7 categories');
$check(array_keys($created['trophies'] ?? []) === array_keys($catalog), 'registry: all 44 trophies in catalog order');

$languages = [];
foreach ($rows("SELECT languageID, languageCode FROM wcf1_language") as $row) {
    $languages[(int)$row['languageID']] = str_starts_with($row['languageCode'], 'de') ? 0 : 1;
}
$item = static function (string $name) use ($rows): array {
    $values = [];
    foreach ($rows("SELECT languageID, languageItemValue FROM wcf1_language_item WHERE languageItem = ?", [$name]) as $row) {
        $values[(int)$row['languageID']] = $row['languageItemValue'];
    }

    return $values;
};
$expect = static function (array $texts) use ($languages): array {
    $values = [];
    foreach ($languages as $languageID => $index) {
        $values[$languageID] = $texts[$index];
    }

    return $values;
};

$categoryType = ObjectTypeCache::getInstance()->getObjectTypeByName('com.woltlab.wcf.category', 'com.woltlab.wcf.trophy.category');
$lastShowOrder = 0;
foreach (TrophyCatalog::CATEGORIES as $key => $texts) {
    $categoryID = (int)($created['categories'][$key] ?? 0);
    $category = $rows("SELECT * FROM wcf1_category WHERE categoryID = ?", [$categoryID])[0] ?? null;
    $check($category !== null && (int)$category['objectTypeID'] === (int)$categoryType->objectTypeID, "category {$key}: exists as trophy category");
    $check(($category['title'] ?? '') === 'wcf.category.category.title.category' . $categoryID
        && $item('wcf.category.category.title.category' . $categoryID) == $expect($texts), "category {$key}: title per language");
    $check((int)($category['showOrder'] ?? 0) > $lastShowOrder && (int)($category['isDisabled'] ?? 1) === 0, "category {$key}: enabled, in catalog order");
    $lastShowOrder = (int)($category['showOrder'] ?? 0);
}

$trophyObjects = [];
$lastShowOrder = 0;
foreach ($catalog as $key => $entry) {
    $trophyID = (int)($created['trophies'][$key] ?? 0);
    $trophy = new Trophy($trophyID);
    $trophyObjects[$key] = $trophy;
    $check($trophy->trophyID === $trophyID && $trophyID > 0, "{$key}: exists");
    $check((int)$trophy->categoryID === (int)$created['categories'][$entry['category']], "{$key}: category");
    $check((int)$trophy->type === Trophy::TYPE_IMAGE && (int)$trophy->isDisabled === 0, "{$key}: image trophy, enabled");
    $check((int)$trophy->awardAutomatically === (int)$entry['auto'] && (int)$trophy->revokeAutomatically === (int)($entry['auto'] && $entry['revoke']),
        "{$key}: award/revoke flags");
    $check((int)$trophy->showOrder > $lastShowOrder, "{$key}: show order follows catalog");
    $lastShowOrder = (int)$trophy->showOrder;
    $check($trophy->title === 'wcf.user.trophy.title' . $trophyID && $item($trophy->title) == $expect($entry['title']), "{$key}: title per language");
    $check($trophy->description === 'wcf.user.trophy.description' . $trophyID && $item($trophy->description) == $expect($entry['description']),
        "{$key}: description per language");
    $file = WCF_DIR . 'images/trophy/' . $trophy->iconFile;
    $size = is_file($file) ? getimagesize($file) : false;
    $check($trophy->iconFile === "trophyImage-{$trophyID}.png" && $size !== false && $size[0] === 128 && $size[1] === 128
        && hash_file('sha256', $file) === hash_file('sha256', WCF_DIR . TrophyInstaller::IMAGE_DIR . $key . '.png'), "{$key}: image");

    $conditions = $trophy->getConditions();
    $stored = [];
    foreach ($conditions as $condition) {
        $stored[$condition->getObjectType()->objectType] = $condition->conditionData;
        $processor = $condition->getObjectType()->getProcessor();
        $processor->setData($condition);
        $check(serialize($processor->getData()) === serialize($condition->conditionData), "{$key}: {$condition->getObjectType()->objectType} re-saves unchanged");
        try {
            $processor->validate();
            $valid = true;
        } catch (UserInputException) {
            $valid = false;
        }
        $check($valid, "{$key}: {$condition->getObjectType()->objectType} validates");
        $processor->reset();
    }
    ksort($stored);
    $expected = $entry['conditions'];
    ksort($expected);
    $check(serialize($stored) === serialize($expected), "{$key}: conditions as in catalog");
}

// ---------------------------------------------------------------- Teil 2: Vergabe und Entzug
$badges = new ReflectionProperty(GuildRankNames::class, 'configuredBadges');
$savedBadges = $badges->getValue();
$now = TIME_NOW;
$db->beginTransaction();
try {
    // Offiziersabzeichen für Rang 1 wie über die ACP-Option „badge:1=officer“ (Rang 0 ist ohne Angabe Gildenleitung)
    $badges->setValue(null, [0 => GuildRankNames::BADGE_LEADERSHIP, 1 => GuildRankNames::BADGE_OFFICER]);
    $maxLevel = defined('LOOTANDORDER_MAX_LEVEL') ? (int)LOOTANDORDER_MAX_LEVEL : 60;

    $users = [];
    foreach (['a' => [5, 0, 0], 'b' => [0, 0, 0], 'c' => [0, 0, 0], 'd' => [0, 0, 0], 'e' => [300, 30, 400]] as $u => [$points, $likes, $days]) {
        // wie eine Registrierung: Standardgruppen (Jeder, Registrierte Benutzer), sonst fehlen Gruppenrechte
        $user = (new UserAction([], 'create', ['data' => [
            'username' => 'trophytest-' . $u . '-' . $now,
            'email' => 'trophytest-' . $u . '-' . $now . '@example.invalid',
            'password' => '',
            'registrationDate' => $now - $days * 86400,
        ]]))->executeAction()['returnValues'];
        $exec("UPDATE wcf1_user SET activityPoints = ?, likesReceived = ? WHERE userID = ?", [$points, $likes, $user->userID]);
        $users[$u] = (int)$user->userID;
    }
    $chars = [];
    $character = static function (string $name, string $user, int $level, int $classID, ?int $rank, bool $main, ?string $role)
        use (&$chars, $users, $exec, $db, $now): void {
        static $n = 0;
        $n++;
        $exec("INSERT INTO wcf1_lootandorder_character (region, blizzardCharacterID, slug, name, level, classID, guildRank, time)
               VALUES ('eu', ?, ?, ?, ?, ?, ?, ?)", [990000 + $n, 'trophytest-' . $name, 'Trophytest' . $name, $level, $classID, $rank, $now]);
        $chars[$name] = (int)$db->getInsertID('wcf1_lootandorder_character', 'characterID');
        $exec("INSERT INTO wcf1_lootandorder_character_to_user (characterID, userID, isMain, role, time) VALUES (?, ?, ?, ?, ?)",
            [$chars[$name], $users[$user], $main ? 1 : 0, $role, $now]);
    };
    $profession = static function (string $char, int $professionID, int $skill, bool $primary) use (&$chars, $exec, $now): void {
        $exec("INSERT INTO wcf1_lootandorder_character_profession (characterID, professionID, skill, maxSkill, isPrimary, time)
               VALUES (?, ?, ?, 300, ?, ?)", [$chars[$char], $professionID, $skill, $primary ? 1 : 0, $now]);
    };
    $learn = static function (string $char, array $recipeIDs) use (&$chars, $exec, $now): void {
        foreach ($recipeIDs as $recipeID) {
            $exec("INSERT INTO wcf1_lootandorder_character_recipe (characterID, recipeID, professionID, time) VALUES (?, ?, 164, ?)",
                [$chars[$char], $recipeID, $now]);
        }
    };
    // Rezepte 990001–990100 herstellbar, 990200 nicht herstellbar (zählt nie)
    foreach ([...range(990001, 990100), 990200] as $recipeID) {
        $exec("INSERT INTO wcf1_lootandorder_recipe (recipeID, professionID, name, isCraftable, status) VALUES (?, 164, ?, ?, 'ok')",
            [$recipeID, 'Trophytest ' . $recipeID, $recipeID === 990200 ? 0 : 1]);
    }

    // A: Battle.net, 5 Gildencharaktere (3 auf Höchststufe, 5 Klassen ab Stufe 20), Hauptcharakter Krieger als Tank in
    //    Rang 0 (Gildenleitung), a4 Rang 1 (Offizier) mit Aufstieg vor 2 Tagen und allen 100 Rezepten (990001 kennt
    //    sonst kein Gildencharakter), Bergbau 300 als Hauptberuf, Kochkunst 150; 5 Aktivitätspunkte
    $exec("INSERT INTO wcf1_lootandorder_battlenet_account (userID, region, accountID, time) VALUES (?, 'eu', ?, ?)", [$users['a'], 'trophytest-a', $now]);
    $character('a1', 'a', $maxLevel, 1, 0, true, 'tank');
    $character('a2', 'a', $maxLevel, 2, 5, false, 'healer');
    $character('a3', 'a', $maxLevel, 3, 5, false, 'damage');
    $character('a4', 'a', 25, 8, 1, false, null);
    $character('a5', 'a', 20, 5, 5, false, null);
    $profession('a1', 186, 300, true);
    $profession('a2', 185, 150, false);
    $exec("INSERT INTO wcf1_lootandorder_character_level_up (characterID, oldLevel, newLevel, time) VALUES (?, 24, 25, ?)", [$chars['a4'], $now - 2 * 86400]);
    $learn('a4', range(990001, 990100));
    // B: b1 Druide Stufe 12 als Heiler (Rang 5), Erste Hilfe 160, Angeln 100, 99 Rezepte (990002–990100) und das nicht
    //    herstellbare 990200; b2 ist kein Gildencharakter (Rang leer): Stufe 60, Tank, Bergbau 300, kennt 990001 –
    //    darf nichts bewirken
    $character('b1', 'b', 12, 11, 5, true, 'healer');
    $character('b2', 'b', $maxLevel, 9, null, false, 'tank');
    $profession('b1', 129, 160, false);
    $profession('b1', 356, 100, false);
    $profession('b2', 186, 300, true);
    $learn('b1', [...range(990002, 990100), 990200]);
    $learn('b2', [990001]);
    // C: Battle.net, ein Charakter außerhalb der Gilde; D: nichts; E: 300 Aktivitätspunkte, 30 Reaktionen, seit 400 Tagen
    $exec("INSERT INTO wcf1_lootandorder_battlenet_account (userID, region, accountID, time) VALUES (?, 'eu', ?, ?)", [$users['c'], 'trophytest-c', $now]);
    $character('c1', 'c', $maxLevel, 9, null, true, 'tank');
    $profession('c1', 186, 300, true);

    $trophiesOf = static function (string $u) use ($rows, $users, $created): array {
        $keys = array_flip($created['trophies']);
        $result = [];
        foreach ($rows("SELECT trophyID FROM wcf1_user_trophy WHERE userID = ?", [$users[$u]]) as $row) {
            $result[] = $keys[(int)$row['trophyID']] ?? ('#' . $row['trophyID']);
        }
        sort($result);

        return $result;
    };
    $sorted = static function (array $keys): array {
        sort($keys);

        return $keys;
    };
    $trophyPoints = static fn (string $u): int => (int)$rows("SELECT trophyPoints FROM wcf1_user WHERE userID = ?", [$users[$u]])[0]['trophyPoints'];
    $handler = TrophyConditionHandler::getInstance();

    // Lauf 1 und 2 (Trophäensammler zählt die Trophäen, die beim ersten Lauf schon vergeben sind)
    $handler->assignTrophies();
    $handler->assignTrophies();
    $expectA = ['erster-funke', 'trophaeensammler', 'blut-und-ehre', 'unter-dem-banner', 'grossfamilie', 'erste-narben',
        'kampferprobt', 'veteran-der-steppe', 'sturmerprobt', 'eisenhart', 'gipfel-der-macht', 'heerschar',
        'frisch-aufgestiegen', 'schildwall', 'heilende-haende', 'vielseitig', 'klassenwappen-warrior', 'klassensammler',
        'geselle', 'experte', 'meister-seines-fachs', 'feldkoch', 'rezeptbuch', 'einziger-seiner-art', 'gildenleitung', 'offizier'];
    $expectB = ['unter-dem-banner', 'erste-narben', 'heilende-haende', 'klassenwappen-druid', 'feldscher'];
    $expectE = ['erster-funke', 'stimme-im-kriegsrat', 'gehoert-am-lagerfeuer', 'ein-mond-im-lager', 'ein-jahr-unter-dem-banner'];
    $check($trophiesOf('a') === $sorted($expectA), 'award A: ' . implode(', ', array_diff($trophiesOf('a'), $expectA)) . ' / missing ' . implode(', ', array_diff($expectA, $trophiesOf('a'))));
    $check($trophiesOf('b') === $sorted($expectB), 'award B: ' . implode(', ', $trophiesOf('b')));
    $check($trophiesOf('c') === ['blut-und-ehre'], 'award C: ' . implode(', ', $trophiesOf('c')));
    $check($trophiesOf('d') === [], 'award D: ' . implode(', ', $trophiesOf('d')));
    $check($trophiesOf('e') === $sorted($expectE), 'award E: ' . implode(', ', $trophiesOf('e')));
    $check($trophyPoints('a') === count($expectA) && $trophyPoints('b') === count($expectB), 'trophy points = number of trophies');
    $check((int)$rows("SELECT COUNT(*) AS n FROM wcf1_user_trophy ut INNER JOIN wcf1_trophy t ON t.trophyID = ut.trophyID WHERE t.awardAutomatically = 0 AND ut.userID IN (?, ?, ?, ?, ?)",
        array_values($users))[0]['n'] === 0, 'manual trophies are never awarded automatically');

    // Zustand ändert sich: a1–a3 verlassen die Gilde, a1 wird Schaden, Battle.net getrennt, Aufstieg vor 10 Tagen,
    // a4 auf Rang 5, b1 lernt 990001 (A hat kein eigenes Rezept mehr; B kennt jetzt 100)
    $exec("UPDATE wcf1_lootandorder_character_to_user SET role = 'damage' WHERE characterID = ?", [$chars['a1']]);
    $exec("UPDATE wcf1_lootandorder_character SET guildRank = NULL WHERE characterID IN (?, ?, ?)", [$chars['a1'], $chars['a2'], $chars['a3']]);
    $exec("DELETE FROM wcf1_lootandorder_battlenet_account WHERE userID = ?", [$users['a']]);
    $exec("UPDATE wcf1_lootandorder_character_level_up SET time = ? WHERE characterID = ?", [$now - 10 * 86400, $chars['a4']]);
    $exec("UPDATE wcf1_lootandorder_character SET guildRank = 5 WHERE characterID = ?", [$chars['a4']]);
    $learn('b1', [990001]);
    $handler->revokeTrophies();
    $handler->assignTrophies();

    // entzogen: Zustand (Verknüpfung, Mitgliedschaft, Rolle, Klasse, Rang, Aufstieg, eigenes Rezept); bleiben: Erfolge
    $revoked = ['blut-und-ehre', 'grossfamilie', 'frisch-aufgestiegen', 'schildwall', 'heilende-haende', 'vielseitig',
        'klassenwappen-warrior', 'einziger-seiner-art', 'gildenleitung', 'offizier'];
    $expectA2 = array_values(array_diff($expectA, $revoked));
    $check($trophiesOf('a') === $sorted($expectA2), 'revoke A: kept ' . implode(', ', $trophiesOf('a')));
    $check(in_array('heerschar', $trophiesOf('a'), true) && in_array('meister-seines-fachs', $trophiesOf('a'), true)
        && in_array('unter-dem-banner', $trophiesOf('a'), true), 'revoke A: achievements and remaining membership kept');
    $check($trophiesOf('b') === $sorted([...$expectB, 'rezeptbuch']), 'B: recipe book after learning the 100th recipe, nothing revoked');
    $check($trophiesOf('c') === ['blut-und-ehre'] && $trophiesOf('e') === $sorted($expectE), 'C and E unchanged');
    $check($trophyPoints('a') === count($expectA2), 'trophy points after revoke');
    $handler->assignTrophies();
    $check($trophiesOf('a') === $sorted($expectA2), 'revoked trophies are not awarded again');
} finally {
    $db->rollBackTransaction();
    $badges->setValue(null, $savedBadges);
}

$completed = true;
echo "install-check: {$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
