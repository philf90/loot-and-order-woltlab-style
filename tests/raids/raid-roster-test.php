<?php
// Logiktest für RaidRoster und RaidBuffs (Raid-Paket 0.3.0), ohne Core: Plätze und Gruppen (E7, E8), Begleiter (E12),
// Raidleiter (E15), Main/Off Tank (E16), Anmeldeschluss und Einträge der Raidleitung (F6), Rechteprüfung für Kennzeichen
// (E13), Berechtigung nach Gilde und Mindeststufe (E19, E20), Buffs und Werkzeuge (E21–E25).
// Aufruf: php tests/raids/raid-roster-test.php [<lib-Verzeichnis>]   (Exit-Code 0 = alle Prüfungen bestanden)
declare(strict_types=1);

$lib = $argv[1] ?? __DIR__ . '/../../packages/raids/files/lib';
require $lib . '/system/lootandorder/raid/RaidRoster.class.php';
require $lib . '/system/lootandorder/raid/RaidBuffs.class.php';

use wcf\system\lootandorder\raid\RaidBuffs;
use wcf\system\lootandorder\raid\RaidRoster;

$checks = 0;
$failed = 0;
$check = static function (bool $ok, string $label) use (&$checks, &$failed): void {
    $checks++;
    if (!$ok) {
        $failed++;
        echo "FAIL: {$label}\n";
    }
};
$p = static fn (int $userID, string $decision, int $participants = 1): array
    => ['userID' => $userID, 'decision' => $decision, 'participants' => $participants];
$s = static fn (string $role, string $tankMark = '', bool $eligible = true): array
    => ['role' => $role, 'tankMark' => $tankMark, 'eligible' => $eligible];
$ids = static fn (array $entries): array => array_column($entries, 'userID');

// 1) Leerer Termin (Tiefengrabhügel 10, 2/2/6): alles offen, keine Warnungen
$r = RaidRoster::build(['tank' => 2, 'healer' => 2, 'damage' => 6], 10, [], [], null);
$check($r['roles']['tank']['open'] === 2 && $r['roles']['healer']['open'] === 2 && $r['roles']['damage']['open'] === 6, 'empty: all open');
$check($r['confirmed'] === 0 && $r['occupied'] === 0 && $r['warnings'] === [], 'empty: nothing occupied, no warnings');
$check(array_keys($r['roles']) === ['tank', 'healer', 'damage'], 'role order tank, healer, damage');

// 2) Zusagen, „vielleicht“, „nein“, eingeladen; Rolle aus der Anmeldung; ohne Anmeldung → ohne Rolle (E8)
$participants = [
    $p(1, 'yes'), $p(2, 'yes'), $p(3, 'maybe'), $p(4, 'no'), $p(5, 'invited'), $p(6, 'yes'), $p(7, 'yes'),
];
$signups = [1 => $s('tank', 'off'), 2 => $s('tank', 'main'), 3 => $s('healer'), 4 => $s('damage'), 6 => $s('damage')];
$r = RaidRoster::build(['tank' => 2, 'healer' => 2, 'damage' => 6], 10, $participants, $signups, 2);
$check($ids($r['roles']['tank']['entries']) === [2, 1], 'tanks: main tank first, then off tank');
$check($r['roles']['tank']['entries'][0]['tankMark'] === 'main' && $r['roles']['tank']['entries'][1]['tankMark'] === 'off', 'tank marks kept');
$check($r['mainTank'] === 2 && $r['offTanks'] === [1], 'main tank 2, off tanks [1]');
$check($ids($r['roles']['damage']['entries']) === [6] && $r['roles']['damage']['open'] === 5, 'damage: 1 of 6');
$check($ids($r['roles']['healer']['entries']) === [] && $r['roles']['healer']['open'] === 2, 'maybe takes no healer slot');
$check($ids($r['maybe']) === [3] && $r['maybe'][0]['role'] === 'healer', 'maybe listed separately with role');
$check($ids($r['ineligible']) === [7], 'yes without sign-up → not eligible');
$check($r['confirmed'] === 4 && $r['occupied'] === 4, '4 confirmed (no, invited not counted)');
$check($r['leader'] === ['userID' => 2, 'confirmed' => true], 'leader 2 confirmed');
$check($r['roles']['tank']['entries'][0]['isLeader'] === true, 'leader flag on entry');
$check(array_column($r['warnings'], 'key') === ['ineligible'], 'only warning: not eligible');
$check($r['warnings'][0]['count'] === 1, 'ineligible warning counts 1');

// 3) Rolle über Soll (E7): weich, Warnung mit Anzahl; Größe überschritten
$participants = [];
$signups = [];
for ($i = 1; $i <= 12; $i++) {
    $participants[] = $p($i, 'yes');
    $signups[$i] = $s($i <= 4 ? 'tank' : 'damage');
}
$r = RaidRoster::build(['tank' => 2, 'healer' => 2, 'damage' => 6], 10, $participants, $signups, null);
$check($r['roles']['tank']['count'] === 4 && $r['roles']['tank']['over'] === 2 && $r['roles']['tank']['open'] === 0, 'tank 4/2: over 2');
$check($r['roles']['damage']['count'] === 8 && $r['roles']['damage']['over'] === 2, 'damage 8/6: over 2');
$check(in_array(['key' => 'roleOver', 'role' => 'tank', 'count' => 2], $r['warnings'], true), 'warning roleOver tank 2');
$check(in_array(['key' => 'overSize', 'count' => 2], $r['warnings'], true), 'warning overSize 2 (12 of 10)');

// 4) Begleiter (E12): belegen Plätze, keine Rolle; „vielleicht“-Begleiter nur in der Warnung
$r = RaidRoster::build(['tank' => 2, 'healer' => 2, 'damage' => 6], 10, [$p(1, 'yes', 3), $p(2, 'maybe', 2)], [1 => $s('healer')], null);
$check($r['confirmed'] === 1 && $r['companions'] === 2 && $r['occupied'] === 3, 'companions occupy slots');
$check($r['roles']['healer']['count'] === 1, 'companions get no role slot');
$check(in_array(['key' => 'companions', 'count' => 3], $r['warnings'], true), 'warning companions 3 (2 yes + 1 maybe)');
$check($r['roles']['healer']['entries'][0]['companions'] === 2, 'entry shows +2');

// 5) Raidleiter ohne Zusage (E15): bleibt gesetzt, Warnung
$r = RaidRoster::build(['tank' => 2, 'healer' => 2, 'damage' => 6], 10, [$p(1, 'no'), $p(2, 'yes')], [2 => $s('damage')], 1);
$check($r['leader'] === ['userID' => 1, 'confirmed' => false], 'leader kept, not confirmed');
$check(in_array(['key' => 'leaderNotConfirmed'], $r['warnings'], true), 'warning leaderNotConfirmed');
$r = RaidRoster::build(['tank' => 2, 'healer' => 2, 'damage' => 6], 10, [$p(2, 'maybe')], [2 => $s('damage')], 2);
$check($r['leader']['confirmed'] === false, 'leader with „maybe“ is not confirmed');

// 6) Tank-Kennzeichen nur bei Rolle Tank und „ja“; höchstens ein Main Tank (E16)
$r = RaidRoster::build(
    ['tank' => 3, 'healer' => 0, 'damage' => 0],
    10,
    [$p(1, 'yes'), $p(2, 'yes'), $p(3, 'maybe'), $p(4, 'yes')],
    [1 => $s('tank', 'main'), 2 => $s('tank', 'main'), 3 => $s('tank', 'off'), 4 => $s('damage', 'main')],
    null
);
$check($r['mainTank'] === 1 && $r['offTanks'] === [2], 'second stored main counts as off tank');
$check($r['maybe'][0]['tankMark'] === '', 'no mark for „maybe“');
$check($r['roles']['damage']['entries'][0]['tankMark'] === '', 'no mark for role damage');

// 7) Doppelte Teilnehmer, Gäste (userID 0), unbekannte Rolle
$r = RaidRoster::build(['tank' => 1, 'healer' => 1, 'damage' => 1], 3, [$p(1, 'yes'), $p(1, 'yes'), $p(0, 'yes'), $p(2, 'yes')], [1 => $s('tank'), 2 => $s('bard')], null);
$check($r['confirmed'] === 2 && $ids($r['ineligible']) === [2], 'duplicate and guest skipped, unknown role → not eligible');

// 8) Anmeldeschluss (F6): Frist des Kalenders, spätestens Ende des Termins; ohne Angabe geschlossen; Nachlauf
$check(RaidRoster::closingTime(100, 200) === 100, 'closing: deadline before end');
$check(RaidRoster::closingTime(300, 200) === 200, 'closing: never after the end');
$check(RaidRoster::closingTime(100, 0) === 100, 'closing: end unknown');
$check(RaidRoster::closingTime(0, 200) === 200 && RaidRoster::closingTime(0, 0) === 0, 'closing: deadline unknown');
$keep = 90 * 86400;
$check(!RaidRoster::isExpired(100, 100 + $keep) && RaidRoster::isExpired(100, 101 + $keep), 'expired one second after 90 days');
$check(!RaidRoster::isExpired(0, PHP_INT_MAX), 'never expired without a time');
$check(!RaidRoster::isClosed(100, 100) && RaidRoster::isClosed(100, 101), 'closed one second after the deadline');
$check(!RaidRoster::isClosed(100, 130, 30) && RaidRoster::isClosed(100, 131, 30), 'grace period');
$check(RaidRoster::isClosed(0, 1), 'without time: closed');

// 8a) Einträge der Raidleitung (F6): gelten, bis sich der Benutzer im Kalender neu entscheidet; ergänzen Fehlende
$pt = static fn (int $userID, string $decision, int $decisionTime, int $participants = 1): array
    => ['userID' => $userID, 'decision' => $decision, 'participants' => $participants, 'decisionTime' => $decisionTime];
$o = static fn (string $decision, int $time, bool $isOverride = true): array
    => ['role' => 'damage', 'tankMark' => '', 'eligible' => true, 'decision' => $decision, 'time' => $time, 'isOverride' => $isOverride];
$merged = RaidRoster::applyOverrides(
    [$pt(1, 'yes', 50), $pt(2, 'yes', 50), $pt(3, 'no', 50, 2), $pt(4, 'yes', 90), $pt(5, 'maybe', 60)],
    [2 => $o('no', 60), 3 => $o('yes', 50), 4 => $o('no', 60), 5 => $o('yes', 60, false), 6 => $o('maybe', 10), 7 => $o('yes', 10, false)]
);
$decisions = array_column($merged, 'decision', 'userID');
$flags = array_column($merged, 'isOverride', 'userID');
$check($decisions[1] === 'yes' && !$flags[1], 'no override: calendar decision');
$check($decisions[2] === 'no' && $flags[2], 'override replaces decision');
$check($decisions[3] === 'yes' && $flags[3] && $merged[2]['participants'] === 2, 'override of the same second applies, companions kept');
$check($decisions[4] === 'yes' && !$flags[4], 'newer calendar decision wins');
$check($decisions[5] === 'maybe' && !$flags[5], 'own sign-up is no override');
$check($decisions[6] === 'maybe' && $flags[6], 'missing member added');
$check(!isset($decisions[7]) && count($merged) === 6, 'own sign-up without calendar entry not added');
$r = RaidRoster::build(['tank' => 2, 'healer' => 2, 'damage' => 6], 10, $merged, [
    1 => $s('damage'), 2 => $s('damage'), 3 => $s('damage'), 4 => $s('damage'), 5 => $s('damage'), 6 => $s('damage'),
], 3);
$check($ids($r['roles']['damage']['entries']) === [1, 3, 4] && $ids($r['maybe']) === [5, 6], 'roster follows the overrides');
$check(array_column($r['roles']['damage']['entries'], 'isOverride', 'userID') === [1 => false, 3 => true, 4 => false], 'override flag on entries');
$check($r['leader']['confirmed'] === true, 'leader confirmed by override');

// 9) checkMark (E13, E15, E16)
$yesTank = ['role' => 'tank', 'decision' => 'yes'];
$maybeTank = ['role' => 'tank', 'decision' => 'maybe'];
$yesHealer = ['role' => 'healer', 'decision' => 'yes'];
$check(RaidRoster::checkMark('leader', 5, $yesHealer, true, false) === null, 'manager sets leader (yes)');
$check(RaidRoster::checkMark('leader', 5, $maybeTank, true, false) === 'notConfirmed', 'leader needs yes');
$check(RaidRoster::checkMark('leader', 5, null, true, false) === 'notConfirmed', 'leader needs sign-up');
$check(RaidRoster::checkMark('leader', 0, null, true, false) === null, 'manager removes leader');
$check(RaidRoster::checkMark('leader', 5, $yesHealer, false, true) === 'permission', 'leader cannot set leader');
$check(RaidRoster::checkMark('main', 5, $yesTank, false, true) === null, 'leader sets main tank');
$check(RaidRoster::checkMark('off', 5, $yesTank, true, false) === null, 'manager sets off tank');
$check(RaidRoster::checkMark('main', 5, $yesTank, false, false) === 'permission', 'others may not');
$check(RaidRoster::checkMark('main', 5, $yesHealer, true, false) === 'notTank', 'main tank needs role tank');
$check(RaidRoster::checkMark('off', 5, $maybeTank, true, false) === 'notConfirmed', 'off tank needs yes');
$check(RaidRoster::checkMark('none', 5, $maybeTank, true, false) === null, 'remove mark always possible');
$check(RaidRoster::checkMark('none', 5, null, true, false) === 'notConfirmed', 'remove needs sign-up');
$check(RaidRoster::checkMark('boss', 5, $yesTank, true, false) === 'mark', 'unknown mark');

// 10) Berechtigung (E19, E20): Gildencharakter ab Mindeststufe; nicht berechtigte Zusagen zählen, ohne Rollenplatz
$check(RaidRoster::isEligibleCharacter(60, 3, 60) === true, 'guild character level 60, min 60');
$check(RaidRoster::isEligibleCharacter(59, 3, 60) === false, 'level 59 below min 60');
$check(RaidRoster::isEligibleCharacter(60, null, 60) === false, 'no guild rank → not eligible');
$check(RaidRoster::isEligibleCharacter(60, 0, 60) === true, 'guild rank 0 (guild master) is a guild character');
$check(RaidRoster::isEligibleCharacter(1, 5, 0) === true, 'min level below 1 counts as 1');
$r = RaidRoster::build(
    ['tank' => 1, 'healer' => 1, 'damage' => 1],
    3,
    [$p(1, 'yes'), $p(2, 'yes'), $p(3, 'maybe'), $p(4, 'maybe')],
    [1 => $s('tank', 'main', false), 2 => $s('healer'), 3 => $s('damage', '', false), 4 => $s('damage')],
    1
);
$check($ids($r['ineligible']) === [1] && $r['roles']['tank']['count'] === 0 && $r['roles']['tank']['open'] === 1, 'ineligible yes takes no tank slot');
$check($r['mainTank'] === null, 'ineligible tank gets no main tank mark');
$check($r['confirmed'] === 2 && $r['occupied'] === 2, 'ineligible yes still counts as confirmed (calendar)');
$check($r['leader']['confirmed'] === true, 'leader confirmed by calendar even if ineligible');
$check($r['maybe'][0]['eligible'] === false && $r['maybe'][1]['eligible'] === true, 'maybe entries carry eligibility');
$check(in_array(['key' => 'ineligible', 'count' => 1], $r['warnings'], true), 'warning ineligible 1 (maybe not counted)');

// 11) Buffs und Werkzeuge (E21–E25); Spezialisierungs-IDs wie GameData::SPECIALIZATIONS des Roster-Pakets
$check(count(RaidBuffs::EFFECTS) === 14, '14 effects (E22)');
$blizzard = array_keys(array_filter(RaidBuffs::EFFECTS, static fn (array $e): bool => $e[1] === RaidBuffs::SOURCE_BLIZZARD));
$check($blizzard === ['divineSpirit', 'blessingOfKings', 'markOfTheWild'], 'only the 3 Blizzard-verified effects have source blizzard');
$tools = array_keys(array_filter(RaidBuffs::EFFECTS, static fn (array $e): bool => $e[0] === RaidBuffs::KIND_TOOL));
$check($tools === ['removeCurse', 'curePoison', 'rebirthInnervate', 'soulstoneSummon'], 'tools are their own kind (E25)');
$check(RaidBuffs::contribution('trueshotAura', 3, 163) === 'yes', 'hunter marksmanship brings trueshot aura');
$check(RaidBuffs::contribution('trueshotAura', 3, 50) === 'no', 'beast mastery hunter does not');
$check(RaidBuffs::contribution('trueshotAura', 3, null) === 'unclear', 'hunter without spec → unclear');
$check(RaidBuffs::contribution('packOrMoonkin', 11, 574) === 'yes' && RaidBuffs::contribution('packOrMoonkin', 11, 134) === 'yes', 'balance or feral druid → A or B');
$check(RaidBuffs::contribution('packOrMoonkin', 11, 573) === 'no', 'restoration druid brings neither');
$check(RaidBuffs::contribution('markOfTheWild', 11, null) === 'yes', 'class-wide buff needs no spec');
$check(RaidBuffs::contribution('battleShout', 5, null) === 'no', 'priest brings no battle shout');
$check(RaidBuffs::provides(5, 613) === ['divineSpirit', 'fortitude'], 'priest provides divine spirit and fortitude');
$check(RaidBuffs::providerList('packOrMoonkin') === '11:134,11:574', 'provider list with specs');
$check(RaidBuffs::providerList('curePoison') === '11:0,7:0,2:0', 'provider list any spec = 0');
$state = static function (array $evaluated): array {
    $map = [];
    foreach ($evaluated as $e) {
        $map[$e['key']] = [$e['state'], $e['count'], $e['unclear']];
    }

    return $map;
};
$e = $state(RaidBuffs::evaluate([]));
$check(count($e) === 14 && $e['divineSpirit'] === ['missing', 0, 0], 'empty raid: all missing');
$e = $state(RaidBuffs::evaluate([
    ['classID' => 5, 'specializationID' => 613],
    ['classID' => 5, 'specializationID' => null],
    ['classID' => 3, 'specializationID' => null],
    ['classID' => 11, 'specializationID' => 573],
]));
$check($e['fortitude'] === ['covered', 2, 0], 'two priests cover fortitude');
$check($e['trueshotAura'] === ['unclear', 0, 1], 'hunter without spec → trueshot unclear');
$check($e['packOrMoonkin'] === ['missing', 0, 0], 'restoration druid: pack/moonkin missing');
$check($e['markOfTheWild'] === ['covered', 1, 0] && $e['removeCurse'] === ['covered', 1, 0], 'druid covers mark and remove curse');
$check($e['battleShout'] === ['missing', 0, 0], 'no warrior: battle shout missing');

echo "raid-roster-test: {$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
