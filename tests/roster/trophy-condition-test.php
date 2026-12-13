<?php
// Logiktest für TrophyConditionSql (Trophäen-Bedingungen ab 0.13.0), ohne Core. Das SQL selbst prüft der Test gegen
// MariaDB auf der lokalen Instanz (docs/roster-package.md, „Tests 0.13.0“).
// Aufruf: php tests/roster/trophy-condition-test.php [<lib-Verzeichnis>]   (Exit-Code 0 = alle Prüfungen bestanden)
declare(strict_types=1);

$lib = $argv[1] ?? __DIR__ . '/../../packages/roster/files/lib';
require $lib . '/system/lootandorder/GameData.class.php';
require $lib . '/system/lootandorder/GuildRankNames.class.php';
require $lib . '/system/lootandorder/TrophyConditionSql.class.php';

use wcf\system\lootandorder\GuildRankNames;
use wcf\system\lootandorder\TrophyConditionSql as Sql;

$checks = 0;
$failed = 0;
$check = static function (bool $ok, string $label) use (&$checks, &$failed): void {
    $checks++;
    if (!$ok) {
        $failed++;
        echo "FAIL: {$label}\n";
    }
};

// Form jeder Unterabfrage: liefert userID, Platzhalter = Parameter, nur Ganzzahlen/Zeichenketten, Gildenregel
$wellFormed = static function (array $queries, string $label, bool $guild = true) use ($check): void {
    $check($queries !== [], "{$label}: at least one subquery");
    foreach ($queries as $i => $q) {
        $check(\is_array($q) && \count($q) === 2 && \is_string($q[0]) && \is_array($q[1]), "{$label}[{$i}]: [sql, params]");
        [$sql, $params] = $q;
        $check(\preg_match('/^SELECT (c2u\.)?userID FROM /', $sql) === 1, "{$label}[{$i}]: selects userID");
        $check(\substr_count($sql, '?') === \count($params), "{$label}[{$i}]: placeholders = params");
        $check(\array_is_list($params), "{$label}[{$i}]: params are a list");
        foreach ($params as $p) {
            $check(\is_int($p) || \is_string($p), "{$label}[{$i}]: scalar param");
        }
        if ($guild) {
            $check(\str_contains($sql, 'c.guildRank IS NOT NULL'), "{$label}[{$i}]: only guild characters");
        }
        $check(!\preg_match('/;|--|\/\*/', $sql), "{$label}[{$i}]: no statement separators or comments");
        \preg_match_all('/\bwcf1_(\w+)/', $sql, $m);
        foreach ($m[1] as $table) {
            $check(\str_starts_with($table, 'lootandorder_'), "{$label}[{$i}]: only package tables ({$table})");
        }
    }
};

$wellFormed(Sql::battleNet(), 'battleNet', false);
$check(Sql::battleNet()[0][1] === [], 'battleNet: no params');

$wellFormed(Sql::guildCharacters(3), 'guildCharacters');
$check(Sql::guildCharacters(3)[0][1] === [3], 'guildCharacters: min 3');
$check(Sql::guildCharacters(0)[0][1] === [1], 'guildCharacters: min at least 1');

$wellFormed(Sql::level(20), 'level');
$check(Sql::level(20)[0][1] === [20, 1], 'level: level 20, one character');
$check(!\str_contains(Sql::level(20)[0][0], 'DISTINCT'), 'level: no class clause without minClasses');
$wellFormed(Sql::level(20, 1, 5), 'level+classes');
$check(Sql::level(20, 1, 5)[0][1] === [20, 1, 5], 'level: 5 classes');
$check(\str_contains(Sql::level(20, 1, 5)[0][0], 'COUNT(DISTINCT NULLIF(c.classID, 0)) >= ?'), 'level: unknown class 0 not counted');
$check(Sql::level(60, 3)[0][1] === [60, 3], 'level: three characters at 60');
$check(Sql::level(0, 0)[0][1] === [1, 1], 'level: lower bounds 1');

$now = 1_800_000_000;
$wellFormed(Sql::levelUp(7, $now), 'levelUp');
$check(Sql::levelUp(7, $now)[0][1] === [$now - 7 * 86400], 'levelUp: cut-off 7 days');
$check(Sql::levelUp(90, $now)[0][1] === [$now - 30 * 86400], 'levelUp: at most 30 days');
$check(Sql::levelUp(0, $now)[0][1] === [$now - 86400], 'levelUp: at least 1 day');

$wellFormed(Sql::roleClass(['tank'], 0), 'role tank');
$check(Sql::roleClass(['tank'], 0)[0][1] === ['tank', 1], 'role: tank, count 1');
$all = Sql::roleClass(['tank', 'healer', 'damage'], 0);
$wellFormed($all, 'roles all');
$check(\count($all) === 1 && $all[0][1] === ['tank', 'healer', 'damage', 3], 'roles: all three must occur');
$check(Sql::roleClass(['tank', 'tank', 'bogus', 'TANK'], 0)[0][1] === ['tank', 1], 'roles: duplicates and unknown roles dropped');
$check(Sql::roleClass(['bogus'], 0) === [], 'roles: only unknown roles -> no subquery (class decides; empty -> condition matches nobody)');
$class = Sql::roleClass([], 7);
$wellFormed($class, 'main class');
$check(\count($class) === 1 && $class[0][1] === [7] && \str_contains($class[0][0], 'c2u.isMain = 1'), 'class: main character of class 7');
$check(\count(Sql::roleClass(['healer'], 11)) === 2, 'role and class: two subqueries (both must hold)');

$wellFormed(Sql::profession(0, 225), 'profession any');
$check(Sql::profession(0, 225)[0][1] === [225] && \str_contains(Sql::profession(0, 225)[0][0], 'isPrimary = 1'), 'profession: any primary 225');
$wellFormed(Sql::profession(185, 150), 'profession cooking');
$check(Sql::profession(185, 150)[0][1] === [150, 185] && !\str_contains(Sql::profession(185, 150)[0][0], 'isPrimary'), 'profession: cooking 150, primary or secondary');

$wellFormed(Sql::recipes(100, false), 'recipes count');
$check(Sql::recipes(100, false)[0][1] === [100], 'recipes: at least 100');
$check(\str_contains(Sql::recipes(100, false)[0][0], 'recipe.isCraftable = 1'), 'recipes: only recipes of the directory');
$wellFormed(Sql::recipes(0, true), 'recipes unique');
$unique = Sql::recipes(0, true)[0][0];
$check(\str_contains($unique, 'NOT EXISTS') && \str_contains($unique, 'other_character.guildRank IS NOT NULL'), 'unique: other guild characters only');
$check(\str_contains($unique, 'other_user.userID IS NULL OR other_user.userID <> c2u.userID'), 'unique: unassigned characters count as others, own characters do not');
$check(\count(Sql::recipes(10, true)) === 2, 'recipes: count and unique -> two subqueries');
$check(Sql::recipes(0, false) === [], 'recipes: nothing set -> no subquery');

$wellFormed(Sql::rank([0]), 'rank 0');
$check(Sql::rank([2, 1, 2])[0][1] === [2, 1], 'rank: duplicates removed');
$check(\str_contains(Sql::rank([])[0][0], '1 = 0'), 'rank: no rank -> nobody');

// Ränge mit Abzeichen (GuildRankNames ab 0.12.0): Vorgabe API 0 = Gildenleitung, sonst keins
$check(Sql::ranksWithBadge([], GuildRankNames::BADGE_LEADERSHIP) === [0], 'badges default: leadership = rank 0');
$check(Sql::ranksWithBadge([], GuildRankNames::BADGE_OFFICER) === [], 'badges default: no officer rank');
$badges = GuildRankNames::parseBadges("badge:1=officer\nbadge:2=officer\nbadge:0=none\nbadge:3=leadership");
$check(Sql::ranksWithBadge($badges, GuildRankNames::BADGE_OFFICER) === [1, 2], 'badges: officer ranks 1, 2');
$check(Sql::ranksWithBadge($badges, GuildRankNames::BADGE_LEADERSHIP) === [3], 'badges: leadership moved from 0 to 3');

echo $failed === 0 ? "trophy-condition-test: {$checks}/{$checks} checks passed\n" : "trophy-condition-test: {$failed} of {$checks} checks FAILED\n";
exit($failed === 0 ? 0 : 1);
