<?php
// Logiktest für AvatarSuggestion (Volk und Klasse aus der API als Vorschlag, O6, Roster 0.17.0,
// docs/avatar-suggestion-plan.md), ohne Core. Prüft gegen CharacterRules und userOption.xml des Avatar-Pakets und
// gegen die Sprachvariablen wcf.lootandorder.class.* / race.* des Rosters.
// Aufruf: php tests/roster/avatar-suggestion-test.php [<lib-Verzeichnis>]   (Exit-Code 0 = alle Prüfungen bestanden)
declare(strict_types=1);

$root = __DIR__ . '/../..';
$lib = $argv[1] ?? $root . '/packages/roster/files/lib';
require $lib . '/system/lootandorder/AvatarSuggestion.class.php';
require $root . '/packages/avatars/files/lib/system/lootandorder/CharacterRules.class.php';

use wcf\system\lootandorder\AvatarSuggestion;
use wcf\system\lootandorder\CharacterRules;

$checks = 0;
$failed = 0;
$check = static function (bool $ok, string $label) use (&$checks, &$failed): void {
    $checks++;
    if (!$ok) {
        $failed++;
        echo "FAIL: {$label}\n";
    }
};
$rules = [CharacterRules::class, 'isAllowed'];

// Zuordnung gegen Sprachvariablen (englische Namen der API-IDs) und Werte des Avatar-Pakets
$en = (string)file_get_contents($root . '/packages/roster/language/en.xml');
$label = static function (string $type, int $id) use ($en): string {
    return preg_match('#name="wcf\.lootandorder\.' . $type . '\.' . $id . '"><!\[CDATA\[([^\]]*)\]\]>#', $en, $m) === 1
        ? $m[1]
        : '';
};
$expectedClasses = [1 => 'Warrior', 2 => 'Paladin', 3 => 'Hunter', 4 => 'Rogue', 5 => 'Priest', 7 => 'Shaman', 8 => 'Mage', 9 => 'Warlock', 11 => 'Druid'];
foreach (AvatarSuggestion::CLASSES as $id => $value) {
    $check($label('class', $id) === $expectedClasses[$id] && strtolower($expectedClasses[$id]) === $value, "class {$id} maps to {$value}");
}
$check(array_keys(AvatarSuggestion::CLASSES) === array_keys($expectedClasses), 'all nine classes mapped');
$expectedRaces = [2 => 'Orc', 5 => 'Undead', 6 => 'Tauren', 8 => 'Troll', 96 => 'Skyborne'];
foreach (AvatarSuggestion::RACES as $id => $value) {
    $check($label('race', $id) === $expectedRaces[$id] && strtolower($expectedRaces[$id]) === $value, "race {$id} maps to {$value}");
}
foreach ([1, 3, 4, 7, 95] as $id) {
    $check(!isset(AvatarSuggestion::RACES[$id]) && $label('race', $id) !== '', "race {$id} known but not mapped (A4)");
}
$check(
    array_values(AvatarSuggestion::CLASSES) !== [] && array_diff(AvatarSuggestion::CLASSES, CharacterRules::CLASSES) === []
    && count(AvatarSuggestion::CLASSES) === count(CharacterRules::CLASSES),
    'class values = CharacterRules::CLASSES'
);
$raceValues = array_values(AvatarSuggestion::RACES);
sort($raceValues);
$check($raceValues === array_keys(CharacterRules::RACE_CLASSES), 'race values = CharacterRules races');
$userOption = (string)file_get_contents($root . '/packages/avatars/userOption.xml');
foreach (AvatarSuggestion::RACES as $value) {
    $check(str_contains($userOption, "\n{$value}:wcf.user.option.lootAndOrderRace.{$value}"), "race {$value} is a select option");
}
foreach (AvatarSuggestion::CLASSES as $value) {
    $check(str_contains($userOption, "\n{$value}:wcf.user.option.lootAndOrderClass.{$value}"), "class {$value} is a select option");
}
$check(str_contains($userOption, '<defaultvalue>' . AvatarSuggestion::NONE . '</defaultvalue>'), 'NONE = default value of the options');

// fromIDs(): Regeln aus §3 des Plans
$check(AvatarSuggestion::fromIDs(8, 5, $rules) === ['race' => 'troll', 'class' => 'priest'], 'troll priest');
$check(AvatarSuggestion::fromIDs(6, 8, $rules) === ['race' => 'tauren', 'class' => ''], 'tauren mage not allowed: race only');
$check(AvatarSuggestion::fromIDs(2, 2, $rules) === ['race' => 'orc', 'class' => ''], 'orc paladin not allowed: race only');
$check(AvatarSuggestion::fromIDs(95, 1, $rules) === ['race' => '', 'class' => ''], 'race 95 unmapped: no suggestion (0.17.1)');
$check(AvatarSuggestion::fromIDs(1, 2, $rules) === ['race' => '', 'class' => ''], 'human paladin: no suggestion (0.17.1)');
$check(AvatarSuggestion::fromIDs(1, 2, null) === ['race' => '', 'class' => ''], 'unmapped race without CharacterRules: no suggestion');
$check(AvatarSuggestion::fromIDs(5, 6, $rules) === ['race' => 'undead', 'class' => ''], 'unmapped class 6: race only');
$check(AvatarSuggestion::fromIDs(0, 0, $rules) === ['race' => '', 'class' => ''], 'unknown character data: nothing');
$check(AvatarSuggestion::fromIDs(6, 8, null) === ['race' => 'tauren', 'class' => 'mage'], 'without CharacterRules every combination');
// jede erlaubte Kombination wird vollständig vorgeschlagen, jede andere nur mit Volk
$all = 0;
foreach (AvatarSuggestion::RACES as $raceID => $race) {
    foreach (AvatarSuggestion::CLASSES as $classID => $class) {
        $s = AvatarSuggestion::fromIDs($raceID, $classID, $rules);
        $allowed = CharacterRules::isAllowed($race, $class);
        $all += $allowed ? 1 : 0;
        $check($s === ['race' => $race, 'class' => $allowed ? $class : ''], "combination {$race}/{$class}");
    }
}
$check($all === 28, '28 allowed combinations');
// ab 0.17.1: nie nur die Klasse (Völker ohne Zuordnung: kein Vorschlag)
foreach ([0, 1, 3, 4, 7, 95, 2, 5, 6, 8, 96] as $raceID) {
    foreach ([0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 11, 12] as $classID) {
        $s = AvatarSuggestion::fromIDs($raceID, $classID, $rules);
        $check(!($s['race'] === '' && $s['class'] !== ''), "never class only ({$raceID}/{$classID})");
    }
}

// pickCharacter(): A2
$c = static fn (string $name, int $level, bool $main = false, bool $guild = true): array => ['name' => $name, 'level' => $level, 'isMain' => $main, 'inGuild' => $guild];
$check(AvatarSuggestion::pickCharacter([]) === null, 'no characters: no suggestion');
$check(AvatarSuggestion::pickCharacter([$c('Aa', 60), $c('Bb', 20, true, false)]) === 1, 'main wins, even outside the guild and lower');
$check(AvatarSuggestion::pickCharacter([$c('Aa', 20), $c('Bb', 60), $c('Cc', 70, false, false)]) === 1, 'highest-level guild character');
$check(AvatarSuggestion::pickCharacter([$c('Dd', 60), $c('Bb', 60)]) === 1, 'same level: alphabetically first name');
$check(AvatarSuggestion::pickCharacter([$c('Aa', 60, false, false)]) === null, 'no guild character and no main: none');

// target(): Hinweis auf „Meine Charaktere“ (A3)
$none = ['race' => '0', 'class' => '0'];
$check(AvatarSuggestion::target(['race' => 'troll', 'class' => 'priest'], $none, $rules) === ['race' => 'troll', 'class' => 'priest'], 'empty profile: both');
$check(AvatarSuggestion::target(['race' => 'troll', 'class' => 'priest'], ['race' => 'troll', 'class' => 'priest'], $rules) === null, 'equal: no notice');
$check(AvatarSuggestion::target(['race' => 'troll', 'class' => 'priest'], ['race' => '', 'class' => ''], $rules) === ['race' => 'troll', 'class' => 'priest'], 'empty strings count as none');
$check(AvatarSuggestion::target(['race' => '', 'class' => ''], $none, $rules) === null, 'no suggestion: no notice');
$check(AvatarSuggestion::target(['race' => 'tauren', 'class' => ''], ['race' => 'orc', 'class' => 'warrior'], $rules) === ['race' => 'tauren', 'class' => 'warrior'], 'race only: class kept if allowed');
$check(AvatarSuggestion::target(['race' => 'tauren', 'class' => ''], ['race' => 'orc', 'class' => 'mage'], $rules) === ['race' => 'tauren', 'class' => '0'], 'race only: class reset if not allowed');
$check(AvatarSuggestion::target(['race' => 'tauren', 'class' => ''], ['race' => 'tauren', 'class' => 'druid'], $rules) === null, 'race only and equal: no notice');
$check(AvatarSuggestion::target(['race' => '', 'class' => 'mage'], ['race' => 'troll', 'class' => 'priest'], $rules) === ['race' => 'troll', 'class' => 'mage'], 'class only: race kept if allowed');
$check(AvatarSuggestion::target(['race' => '', 'class' => 'paladin'], ['race' => 'troll', 'class' => 'priest'], $rules) === ['race' => '0', 'class' => 'paladin'], 'class only: race reset if not allowed');
$check(AvatarSuggestion::target(['race' => '', 'class' => 'warrior'], $none, $rules) === ['race' => '0', 'class' => 'warrior'], 'class only on empty profile');
foreach ([$none, ['race' => 'orc', 'class' => 'mage'], ['race' => 'tauren', 'class' => 'druid']] as $current) {
    foreach (AvatarSuggestion::RACES + [1 => 'human'] as $raceID => $_) {
        foreach (AvatarSuggestion::CLASSES as $classID => $__) {
            $t = AvatarSuggestion::target(AvatarSuggestion::fromIDs($raceID, $classID, $rules), $current, $rules);
            $check($t === null || CharacterRules::isAllowed($t['race'], $t['class']), "target always allowed ({$raceID}/{$classID})");
        }
    }
}

// prefill(): Registrierung, nur leere Felder (A3)
$check(AvatarSuggestion::prefill(['race' => 'troll', 'class' => 'priest'], $none, $rules) === ['race' => 'troll', 'class' => 'priest'], 'prefill both');
$check(AvatarSuggestion::prefill(['race' => 'troll', 'class' => 'priest'], ['race' => 'troll', 'class' => '0'], $rules) === ['race' => 'troll', 'class' => 'priest'], 'prefill empty class only');
$check(AvatarSuggestion::prefill(['race' => 'troll', 'class' => 'priest'], ['race' => 'orc', 'class' => '0'], $rules) === ['race' => 'orc', 'class' => '0'], 'filled race kept; class not allowed with it: dropped');
$check(AvatarSuggestion::prefill(['race' => 'troll', 'class' => 'priest'], ['race' => 'undead', 'class' => '0'], $rules) === ['race' => 'undead', 'class' => 'priest'], 'filled race kept; allowed class prefilled');
$check(AvatarSuggestion::prefill(['race' => 'tauren', 'class' => ''], ['race' => '0', 'class' => 'mage'], $rules) === ['race' => '0', 'class' => 'mage'], 'filled class kept; race not allowed with it: dropped');
$check(AvatarSuggestion::prefill(['race' => '', 'class' => ''], $none, $rules) === $none, 'nothing to prefill');
$check(AvatarSuggestion::prefill(['race' => 'orc', 'class' => 'warrior'], ['race' => 'troll', 'class' => 'mage'], $rules) === ['race' => 'troll', 'class' => 'mage'], 'filled fields never overwritten');

echo "{$checks} checks, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
