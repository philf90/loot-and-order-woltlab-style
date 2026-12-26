<?php
// Logiktest für ApplicationRules (Bewerbungspaket 0.1.0, ab 0.2.0 mit E13–E17; docs/application-concept.md E5, E10, E11,
// E13–E17), ohne Core.
// Aufruf: php tests/applications/application-rules-test.php [<lib-Verzeichnis>]   (Exit-Code 0 = alle Prüfungen bestanden)
declare(strict_types=1);

$lib = $argv[1] ?? __DIR__ . '/../../packages/applications/files/lib';
require $lib . '/system/lootandorder/application/ApplicationRules.class.php';

use wcf\system\lootandorder\application\ApplicationRules as R;

$checks = 0;
$failed = 0;
$check = static function (bool $ok, string $label) use (&$checks, &$failed): void {
    $checks++;
    if (!$ok) {
        $failed++;
        echo "FAIL: {$label}\n";
    }
};
$day = 86400;
$now = 1_800_000_000;

// Zugangslink: mindestens 128 Bit, Kleinbuchstaben-Hex, jedes Mal anders; gespeichert nur der SHA-256
$token = R::generateToken();
$check(strlen($token) === 40 && R::TOKEN_BYTES * 8 >= 128, 'token: 40 hex chars = 160 bit (>= 128)');
$check(R::isTokenFormat($token), 'token: own format accepted');
$check($token !== R::generateToken(), 'token: random per call');
$check(!R::isTokenFormat(strtoupper($token)) && !R::isTokenFormat(substr($token, 1)) && !R::isTokenFormat($token . '0')
    && !R::isTokenFormat(str_repeat('g', 40)) && !R::isTokenFormat(''), 'token: wrong case, length or characters rejected');
$check(R::hashToken($token) === hash('sha256', $token) && R::hashToken($token) !== $token, 'token hash: sha256, not the token');

// Konto-ID: HMAC mit Schlüssel, abhängig von Region, ID und Schlüssel
$h = R::hashAccount('eu', '12345', 'secret-a');
$check(strlen($h) === 64 && ctype_xdigit($h), 'account hash: 64 hex chars');
$check($h === hash_hmac('sha256', 'lootandorder.application.account|eu|12345', 'secret-a'), 'account hash: HMAC-SHA-256');
$check($h !== R::hashAccount('eu', '12345', 'secret-b'), 'account hash: depends on secret');
$check($h !== R::hashAccount('us', '12345', 'secret-a') && $h !== R::hashAccount('eu', '12346', 'secret-a'), 'account hash: depends on region and id');
$check($h !== hash('sha256', '12345') && !str_contains($h, '12345'), 'account hash: no plain id');
$threw = false;
try {
    R::hashAccount('eu', '1', '');
} catch (InvalidArgumentException) {
    $threw = true;
}
$check($threw, 'account hash: empty secret rejected');

// Status
$check(R::isOpen('new') && R::isOpen('review') && !R::isOpen('accepted') && !R::isOpen('rejected'), 'open: new and review');
$check(R::canChangeStatus('new', 'review') && R::canChangeStatus('new', 'accepted') && R::canChangeStatus('review', 'rejected')
    && R::canChangeStatus('rejected', 'accepted') && R::canChangeStatus('accepted', 'review'), 'status change: allowed transitions');
$check(!R::canChangeStatus('new', 'new') && !R::canChangeStatus('review', 'review') && !R::canChangeStatus('accepted', 'accepted'), 'status change: not to same status');
$check(!R::canChangeStatus('review', 'new') && !R::canChangeStatus('new', 'deleted') && !R::canChangeStatus('bogus', 'review'), 'status change: unknown or back to new rejected');

// Fraktion der Gilde
$chars = [
    ['name' => 'A', 'faction' => 'HORDE'],
    ['name' => 'B', 'faction' => 'ALLIANCE'],
    ['name' => 'C', 'faction' => 'HORDE'],
    ['name' => 'D', 'faction' => ''],
    ['name' => 'E'],
];
$check(array_column(R::filterByFaction($chars, 'HORDE'), 'name') === ['A', 'C'], 'faction: only guild faction, reindexed');
$check(R::filterByFaction($chars, '') === [], 'faction: unknown guild faction -> none');
$check(R::filterByFaction([], 'HORDE') === [], 'faction: no characters');

// Löschfristen (E5)
$app = static fn (string $status, int $lastActivity, int $decisionTime = 0): array
    => ['status' => $status, 'lastActivity' => $lastActivity, 'decisionTime' => $decisionTime];
$check(!R::isDue($app('rejected', $now, $now - 30 * $day), $now), 'rejected: exactly 30 days kept');
$check(R::isDue($app('rejected', $now, $now - 30 * $day - 1), $now), 'rejected: 30 days + 1 s deleted');
$check(!R::isDue($app('rejected', $now - 100 * $day, $now - 29 * $day), $now), 'rejected: decision counts, not activity');
$check(!R::isDue($app('accepted', $now, $now - 30 * $day), $now) && R::isDue($app('accepted', $now, $now - 31 * $day), $now), 'accepted: at most 30 days');
$check(!R::isDue($app('new', $now - 90 * $day), $now) && R::isDue($app('new', $now - 90 * $day - 1), $now), 'new: 90 days of inactivity');
$check(!R::isDue($app('review', $now - 89 * $day), $now) && R::isDue($app('review', $now - 91 * $day), $now), 'review: 90 days of inactivity');

// 30-Tage-Regel (E10)
$c = static fn (string $status, int $updated, int $attempt = 0, int $expired = 0, string $slug = 'name'): array
    => ['status' => $status, 'characterExpired' => $expired, 'characterSlug' => $slug, 'characterUpdated' => $updated, 'characterAttempt' => $attempt];
$check(!R::needsRefresh($c('new', $now - 7 * $day), $now) && R::needsRefresh($c('new', $now - 7 * $day - 1), $now), 'refresh: after 7 days');
$check(!R::needsRefresh($c('review', $now - 8 * $day, $now - $day + 1), $now) && R::needsRefresh($c('review', $now - 8 * $day, $now - $day - 1), $now), 'refresh: retry after 1 day');
$check(!R::needsRefresh($c('accepted', $now - 8 * $day), $now) && !R::needsRefresh($c('rejected', $now - 8 * $day), $now), 'refresh: only open applications');
$check(!R::needsRefresh($c('new', $now - 8 * $day, 0, 1), $now) && !R::needsRefresh($c('new', $now - 8 * $day, 0, 0, ''), $now), 'refresh: not when expired or without slug');
$check(!R::isCharacterDataExpired($c('new', $now - 30 * $day), $now) && R::isCharacterDataExpired($c('new', $now - 30 * $day - 1), $now), 'expire: after 30 days without refresh');
$check(!R::isCharacterDataExpired($c('new', $now - 31 * $day, 0, 1), $now), 'expire: only once');
// ab 0.3.1 (A4): die Frist gilt unabhängig vom Status; die Löschfristen beginnen erst mit der Entscheidung
foreach (['new', 'review', 'accepted', 'rejected'] as $status) {
    $check(!R::isCharacterDataExpired($c($status, $now - 30 * $day), $now) && R::isCharacterDataExpired($c($status, $now - 30 * $day - 1), $now), "expire: after 30 days in status {$status}");
}
$check(!R::isCharacterDataExpired($c('accepted', $now - 31 * $day, 0, 1), $now), 'expire: only once after the decision too');
$check(R::EXPIRE_AGE > R::REFRESH_AGE + R::RETRY_AFTER, 'expire: at least one retry before removal');

// Übernahme ins Benutzerkonto (E13, E14, E16; 0.2.0)
$check(R::canClaim('accepted', null, 0) && R::canClaim('accepted', 0, 0), 'claim: accepted without account');
$check(!R::canClaim('new', null, 0) && !R::canClaim('review', null, 0) && !R::canClaim('rejected', null, 0), 'claim: only accepted');
$check(!R::canClaim('accepted', 7, 0), 'claim: not when an account is already assigned');
$check(!R::canClaim('accepted', null, $now), 'claim: only once');
$claimed = static fn (string $status, int $claimTime, int $decisionTime): array
    => ['status' => $status, 'lastActivity' => $decisionTime, 'decisionTime' => $decisionTime, 'claimTime' => $claimTime];
$check(!R::isDue($claimed('accepted', $now - 30 * $day, $now - 60 * $day), $now), 'claimed: 30 days after claim kept, even if decision older');
$check(R::isDue($claimed('accepted', $now - 30 * $day - 1, $now - 31 * $day), $now), 'claimed: 30 days + 1 s after claim deleted');
$check(!R::isDue($claimed('accepted', 0, $now - 30 * $day), $now) && R::isDue($claimed('accepted', 0, $now - 31 * $day), $now), 'not claimed: accepted rule unchanged (claimTime 0)');
$check(!R::isDue($claimed('rejected', $now - 10 * $day, $now - 40 * $day), $now), 'claimed: claim time counts after a later status change too');
$check(R::DELETE_CLAIMED_AFTER === 30 * $day, 'claimed: 30 days');

// Armory (E17; 0.2.0)
$a = static fn (string $status, int $claimTime = 0, int $expired = 0, string $slug = 'name'): array
    => ['status' => $status, 'claimTime' => $claimTime, 'characterExpired' => $expired, 'characterSlug' => $slug];
$state = static fn (int $lastFetch, int $lastAttempt): array => ['lastFetch' => $lastFetch, 'lastAttempt' => $lastAttempt];
$check(R::needsArmoryRefresh($a('new'), null, $now) && R::needsArmoryRefresh($a('review'), null, $now), 'armory: open without state -> fetch');
$check(!R::needsArmoryRefresh($a('accepted'), null, $now) && !R::needsArmoryRefresh($a('rejected'), null, $now), 'armory: only open applications');
$check(!R::needsArmoryRefresh($a('new', $now), null, $now), 'armory: not after claim');
$check(!R::needsArmoryRefresh($a('new', 0, 1), null, $now) && !R::needsArmoryRefresh($a('new', 0, 0, ''), null, $now), 'armory: not without character data');
$check(!R::needsArmoryRefresh($a('new'), $state($now - 7 * $day, $now - 7 * $day), $now)
    && R::needsArmoryRefresh($a('new'), $state($now - 7 * $day - 1, $now - 7 * $day - 1), $now), 'armory: refresh after 7 days');
$check(!R::needsArmoryRefresh($a('new'), $state(0, $now - $day + 1), $now) && R::needsArmoryRefresh($a('new'), $state(0, $now - $day - 1), $now), 'armory: retry after 1 day');
$check(!R::isArmoryExpired($state($now - 30 * $day, $now), $now) && R::isArmoryExpired($state($now - 30 * $day - 1, $now), $now), 'armory: expired 30 days after last success');
$check(!R::isArmoryExpired($state(0, $now - 30 * $day), $now) && R::isArmoryExpired($state(0, $now - 30 * $day - 1), $now), 'armory: without success 30 days after last attempt');

// Wartezeit nach einer Ablehnung (F4, 0.4.0)
$check(R::REAPPLY_AFTER === 30 * $day && R::REAPPLY_AFTER === R::DELETE_REJECTED_AFTER, 'reapply: 30 days, same as deletion of rejected applications');
$check(R::reapplyTime($now, $now) === $now + 30 * $day, 'reapply: 30 days after the rejection');
$check(R::reapplyTime($now - 30 * $day + 1, $now) === $now + 1 && R::reapplyTime($now - 30 * $day, $now) === 0, 'reapply: possible after exactly 30 days');
$check(R::reapplyTime(0, $now) === 0, 'reapply: never rejected');

// Charaktere, die schon in der Gilde sind (0.4.1)
$characters = [
    ['blizzardCharacterID' => 1, 'name' => 'Knochen', 'surname' => 'Werner'],
    ['blizzardCharacterID' => 2, 'name' => 'Ochsen', 'surname' => 'Bernd'],
    ['blizzardCharacterID' => 3, 'name' => 'Zichheiner', 'surname' => ''],
];
[$open, $members] = R::splitGuildMembers($characters, [3, 1, 99]);
$check(array_column($open, 'blizzardCharacterID') === [2] && array_is_list($open), 'guild members: only the others remain');
$check($members === ['Knochen Werner', 'Zichheiner'], 'guild members: names in the order of the account');
$check(R::splitGuildMembers($characters, []) === [$characters, []], 'guild members: none');
$check(R::splitGuildMembers($characters, [1, 2, 3])[0] === [], 'guild members: all');

// Vor- und Nachname (0.1.1)
$check(R::fullName('Testtroll', 'Steinfaust') === 'Testtroll Steinfaust', 'name: first and last name');
$check(R::fullName('Testtroll', '') === 'Testtroll' && R::fullName('Testtroll', '  ') === 'Testtroll', 'name: without surname no trailing space');
$check(R::fullName('Testtroll', ' Steinfaust ') === 'Testtroll Steinfaust', 'name: surname trimmed');

// Schlüssellisten
$check(R::joinKeys(['damage', 'tank', 'bogus', 'tank'], R::ROLES) === 'tank,damage', 'join: allowed keys in fixed order, unique');
$check(R::joinKeys([], R::DAYS) === '' && R::splitKeys('', R::DAYS) === [], 'join/split: empty');
$check(R::splitKeys('sun,mon,xyz', R::DAYS) === ['mon', 'sun'], 'split: allowed keys in fixed order');
$check(R::splitKeys(R::joinKeys(R::DAYS, R::DAYS), R::DAYS) === R::DAYS, 'join/split: roundtrip');
$check(strlen(R::joinKeys(R::DAYS, R::DAYS)) <= 50 && strlen(R::joinKeys(R::ROLES, R::ROLES)) <= 50, 'join: fits varchar(50)');

echo $failed === 0 ? "application-rules: {$checks}/{$checks} checks passed\n" : "application-rules: {$failed} of {$checks} checks FAILED\n";
exit($failed === 0 ? 0 : 1);
