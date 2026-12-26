<?php
// Logiktest für GameData (Spezialisierungen und Rollen, ab Roster 0.9.0), ohne Core. Tabelle gegen die API-Fixtures
// tests/fixtures/blizzard-forever/playable-class-*.json und specializations.json; Berufe (ab 0.10.0) gegen
// profession-index-de.json und -en.json.
// Aufruf: php tests/roster/game-data-test.php [<lib-Verzeichnis>]   (Exit-Code 0 = alle Prüfungen bestanden)
declare(strict_types=1);

$lib = $argv[1] ?? __DIR__ . '/../../packages/roster/files/lib';
require $lib . '/system/lootandorder/GameData.class.php';

use wcf\system\lootandorder\GameData;

$checks = 0;
$failed = 0;
$check = static function (bool $ok, string $label) use (&$checks, &$failed): void {
    $checks++;
    if (!$ok) {
        $failed++;
        echo "FAIL: {$label}\n";
    }
};
$fixtures = __DIR__ . '/../fixtures/blizzard-forever';
$json = static fn (string $file): array => json_decode(file_get_contents("{$fixtures}/{$file}"), true, 512, JSON_THROW_ON_ERROR);

// 1) Tabelle = API: dieselben Klassen, je Klasse dieselben Spezialisierungen in derselben Reihenfolge
$classIDs = array_column($json('classes.json')['classes'], 'id');
$check(array_keys(GameData::SPECIALIZATIONS) === $classIDs, 'classes as in classes.json');
$all = [];
foreach ($classIDs as $classID) {
    $api = array_column($json("playable-class-{$classID}.json")['specializations'], 'id');
    $check(GameData::specializationIDs($classID) === $api, "class {$classID}: specializations as in the API");
    $all = array_merge($all, $api);
}
$index = array_column($json('specializations.json')['character_specializations'], 'id');
sort($index);
sort($all);
$check(count($all) === 27 && $all === $index, '27 specializations, same as the index');

// 2) Rollen je Spezialisierung (Entscheidung des Inhabers 2026-12-11)
$expected = [
    26 => ['damage'], 256 => ['damage'], 257 => ['tank'],
    594 => ['healer'], 267 => ['tank'], 184 => ['damage'],
    50 => ['damage'], 163 => ['damage'], 51 => ['damage'],
    253 => ['damage'], 38 => ['damage'], 39 => ['damage'],
    613 => ['healer'], 56 => ['healer'], 78 => ['damage'],
    375 => ['damage'], 373 => ['damage'], 374 => ['healer'],
    237 => ['damage'], 8 => ['damage'], 6 => ['damage'],
    355 => ['damage'], 354 => ['damage'], 593 => ['damage'],
    574 => ['damage'], 134 => ['tank', 'damage'], 573 => ['healer'],
];
$seen = 0;
foreach (GameData::SPECIALIZATIONS as $classID => $specs) {
    foreach ($specs as $specID => $roles) {
        $check(GameData::roles($classID, $specID) === $expected[$specID], "spec {$specID}: roles");
        $seen++;
    }
}
$check($seen === 27, 'every specialization checked');
$check(GameData::roles(7, 373) === ['damage'], 'Verstärkung is not a tank');
$check(GameData::roles(2) === ['tank', 'healer', 'damage'], 'paladin: all roles');
$check(GameData::roles(1) === ['tank', 'damage'], 'warrior: tank and damage');
$check(GameData::roles(5) === ['healer', 'damage'] && GameData::roles(7) === ['healer', 'damage'], 'priest and shaman: healer and damage');
$check(GameData::roles(8) === ['damage'] && GameData::roles(3) === ['damage'], 'mage and hunter: damage only');
$check(GameData::roles(11) === ['tank', 'healer', 'damage'], 'druid: all roles');
$check(GameData::roles(99) === [] && GameData::roles(2, 26) === [], 'unknown class, foreign specialization: no roles');

// 3) normalize(): gültige Kombinationen, Vervollständigung, Ablehnung
$n = static fn (int $c, ?int $s, ?string $r) => GameData::normalize($c, $s, $r);
$check($n(2, null, null) === ['specializationID' => null, 'role' => null], 'nothing selected');
$check($n(2, 594, null) === ['specializationID' => 594, 'role' => 'healer'], 'Heilig: role set automatically');
$check($n(2, 267, 'tank') === ['specializationID' => 267, 'role' => 'tank'], 'Schutz + Tank');
$check($n(2, 184, 'healer') === null, 'Vergeltung + Heiler rejected');
$check($n(2, 26, null) === null, 'warrior specialization for paladin rejected');
$check($n(11, 134, null) === ['specializationID' => 134, 'role' => null], 'Wilder Kampf without role stays open');
$check($n(11, 134, 'tank') !== null && $n(11, 134, 'damage') !== null && $n(11, 134, 'healer') === null, 'Wilder Kampf: tank or damage');
$check($n(7, 373, 'tank') === null, 'Verstärkung + Tank rejected');
$check($n(8, null, 'tank') === null && $n(8, null, 'damage') !== null, 'role without specialization: only roles of the class');
$check($n(1, null, 'healer') === null, 'warrior cannot heal');
$check($n(2, null, 'dps') === null && $n(2, null, '') === null, 'unknown role key rejected');
$check($n(0, null, null) === ['specializationID' => null, 'role' => null] && $n(0, null, 'damage') === null, 'unknown class: only empty');
foreach ($expected as $specID => $roles) {
    foreach (GameData::ROLES as $role) {
        $classID = null;
        foreach (GameData::SPECIALIZATIONS as $c => $specs) {
            if (isset($specs[$specID])) {
                $classID = $c;
            }
        }
        $ok = $n($classID, $specID, $role) !== null;
        $check($ok === in_array($role, $roles, true), "spec {$specID} + {$role}");
    }
}

// 4) Vorschlag aus den Talentbäumen (ArmoryData::talents(), Fixtures m01/m03/m07)
$check(GameData::suggestSpecialization(2, [['name' => 'Heilig', 'points' => 10, 'id' => 594], ['name' => 'Vergeltung', 'points' => 31, 'id' => 184]]) === 184, 'm01: Vergeltung (most points, by id)');
$check(GameData::suggestSpecialization(5, [['name' => 'Disziplin', 'points' => 27, 'id' => 613]]) === 613, 'm03: Disziplin');
$check(GameData::suggestSpecialization(11, [['name' => 'Gleichgewicht', 'points' => 5, 'id' => 574]]) === 574, 'm07: Gleichgewicht');
$names = [594 => ['Heilig', 'Holy'], 267 => ['Schutz', 'Protection'], 184 => ['Vergeltung', 'Retribution']];
$check(GameData::suggestSpecialization(2, [['name' => 'Heilig', 'points' => 10], ['name' => 'Vergeltung', 'points' => 31]], $names) === 184, 'older data without id: by name');
$check(GameData::suggestSpecialization(2, [['name' => 'Holy', 'points' => 20]], $names) === 594, 'english name');
$check(GameData::suggestSpecialization(2, [['name' => 'Heilig', 'points' => 10], ['name' => 'Schutz', 'points' => 10]], $names) === null, 'tie: no suggestion');
$check(GameData::suggestSpecialization(2, [], $names) === null && GameData::suggestSpecialization(2, [['name' => 'Heilig', 'points' => 0]], $names) === null, 'no points: no suggestion');
$check(GameData::suggestSpecialization(2, [['name' => 'Waffen', 'points' => 31, 'id' => 26]], $names) === null, 'foreign tree ignored');
$check(GameData::suggestSpecialization(5, [['name' => 'Heilig', 'points' => 31]], [56 => ['Heilig']]) === 56, 'same name in another class (priest Heilig)');

// 5) Berufe (ab 0.10.0): Liste wie /data/wow/profession/index (de und en), ohne den Test-Beruf 2933
foreach (['de', 'en'] as $lang) {
    $ids = array_column(array_filter(
        $json("profession-index-{$lang}.json")['professions'],
        static fn (array $p): bool => $p['id'] !== 2933
    ), 'id');
    $check(GameData::PROFESSIONS === array_values($ids), "professions as in profession-index-{$lang}.json");
}
$check(count(GameData::PROFESSIONS) === 12, '12 professions');
$check(GameData::isKnownProfession(186) && GameData::isKnownProfession(129), 'Bergbau, Erste Hilfe known');
$check(!GameData::isKnownProfession(2933) && !GameData::isKnownProfession(0), 'test profession and 0 unknown');

// 5a) Berufs-Symbole (ab 0.25.0): je Beruf ein Symbol in der echten Antwort von /data/wow/media/profession/{id}
$professionMedia = $json('profession-media.json');
$check(array_map('intval', array_keys($professionMedia)) === GameData::PROFESSIONS, 'profession media fixture: the 12 professions');
$professionFiles = [];
foreach ($professionMedia as $id => $response) {
    $icons = array_values(array_filter($response['assets'] ?? [], static fn ($a) => ($a['key'] ?? null) === 'icon'));
    $check((int)$id === ($response['id'] ?? null) && count($icons) === 1
        && preg_match('~^https://render\.worldofwarcraft\.com/forever-eu/icons/56/\d+\.jpg$~', $icons[0]['value']) === 1, "profession media {$id}: one icon on the image server");
    $professionFiles[] = $icons[0]['value'] ?? '';
}
$check(count(array_unique($professionFiles)) === 12, 'profession media: 12 different files');

// 5b) Höchststufe ohne gesetzte Option: Vorgabe
$check(defined('LOOTANDORDER_MAX_LEVEL') || GameData::maxLevel() === GameData::DEFAULT_MAX_LEVEL, 'maxLevel: default without option');

// 6) Spezialisierungs-Symbole (ab 0.20.0): alle IDs, Prüfung, und je Spezialisierung ein Symbol in der echten Antwort
// von /data/wow/media/playable-specialization/{id} (playable-specialization-media.json, Abruf 2026-12-18)
$allSpecs = GameData::allSpecializationIDs();
$sortedSpecs = $allSpecs;
sort($sortedSpecs);
$check(count($allSpecs) === 27 && $sortedSpecs === $index, 'allSpecializationIDs: the 27 of the index');
$check(array_slice($allSpecs, 0, 3) === [26, 256, 257] && array_slice($allSpecs, -3) === [574, 134, 573], 'allSpecializationIDs: ordered by class');
$check(GameData::isSpecialization(26) && GameData::isSpecialization(613) && GameData::isSpecialization(6), 'isSpecialization: known');
$check(!GameData::isSpecialization(0) && !GameData::isSpecialization(1) && !GameData::isSpecialization(62) && !GameData::isSpecialization(-26), 'isSpecialization: unknown');
$media = $json('playable-specialization-media.json');
$mediaIDs = array_map('intval', array_keys($media));
sort($mediaIDs);
$check($mediaIDs === $index, 'media fixture: one response per specialization');
$files = [];
foreach ($media as $id => $response) {
    $icons = array_values(array_filter($response['assets'] ?? [], static fn ($a) => ($a['key'] ?? null) === 'icon'));
    $ok = (int)$id === ($response['id'] ?? null) && count($icons) === 1
        && preg_match('~^https://render\.worldofwarcraft\.com/forever-eu/icons/56/(\d+)\.jpg$~', $icons[0]['value'], $m) === 1
        && (int)$m[1] === $icons[0]['file_data_id'];
    $check($ok, "media {$id}: one icon on the image server");
    $files[$icons[0]['file_data_id'] ?? 0][] = (int)$id;
}
// in WoW Forever teilen sich Waffen/Meucheln und Heilig (Paladin/Priester) dieselbe Datei
$shared = array_map(static function (array $ids): array {
    sort($ids);

    return $ids;
}, array_values(array_filter($files, static fn (array $ids) => count($ids) > 1)));
sort($shared);
$check(count($files) === 25 && $shared === [[26, 253], [56, 594]], 'media: 25 files, 2 shared (Waffen/Meucheln, Heilig/Heilig)');

echo "game-data-test: {$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
