<?php

namespace wcf\system\lootandorder\raid;

/**
 * Reine Logik des Raid-Rosters (ohne Datenbank und Templates, lokal testbar: tests/raids/raid-roster-test.php).
 *
 * Eingaben sind die Teilnehmer des Kalenders (maßgebliche Entscheidung) und die gespeicherten Anmeldungen des Pakets.
 * Regeln aus docs/raids-plan.md:
 * - E7: Eine Rolle über Soll ist erlaubt; der Zähler zeigt es an (Warnung `roleOver`), nichts wird gesperrt.
 * - E8: Nur „ja“ belegt Plätze; „vielleicht“ steht getrennt.
 * - E20 (ab 0.2.0): Zusagen ohne berechtigten Charakter (Gildencharakter ab Mindeststufe, mit Rolle) stehen unter
 *   „nicht berechtigt“ und belegen keinen Rollenplatz; „vielleicht“ ohne berechtigten Charakter ist gekennzeichnet.
 * - E12: Begleiter (participants − 1) belegen Plätze des Kalenders, haben aber keine Rolle (Warnung `companions`).
 * - E15: Der Raidleiter bleibt gesetzt, auch wenn er nicht (mehr) „ja“ gesagt hat (Warnung `leaderNotConfirmed`).
 * - E16: Main/Off Tank gelten nur bei Zusage „ja“ mit Rolle Tank; höchstens ein Main Tank (der erste zählt).
 *
 * @license MIT
 */
final class RaidRoster
{
    public const ROLES = ['tank', 'healer', 'damage'];

    public const TANK_MARKS = ['main', 'off'];

    /**
     * @param array{tank: int, healer: int, damage: int} $slots Soll-Plätze je Rolle
     * @param int $size Spielerzahl des Raids (0 = keine Prüfung)
     * @param list<array{userID: int, decision: string, participants: int}> $participants aus der Teilnehmerliste
     * @param array<int, array{role: string, tankMark: string, eligible: bool}> $signups userID => gespeicherte Anmeldung;
     *        eligible: Charakter berechtigt (RaidRoster::isEligibleCharacter())
     * @param int|null $leaderUserID gesetzter Raidleiter
     * @return array{
     *     roles: array<string, array{target: int, count: int, open: int, over: int, entries: list<array>}>,
     *     ineligible: list<array>,
     *     maybe: list<array>,
     *     confirmed: int,
     *     companions: int,
     *     occupied: int,
     *     size: int,
     *     leader: array{userID: int|null, confirmed: bool},
     *     mainTank: int|null,
     *     offTanks: list<int>,
     *     warnings: list<array{key: string, role?: string, count?: int}>
     * }
     */
    public static function build(array $slots, int $size, array $participants, array $signups, ?int $leaderUserID): array
    {
        $roles = [];
        foreach (self::ROLES as $role) {
            $roles[$role] = ['target' => \max(0, (int)($slots[$role] ?? 0)), 'count' => 0, 'open' => 0, 'over' => 0, 'entries' => []];
        }
        $ineligible = $maybe = [];
        $confirmed = $companions = 0;
        $mainTank = null;
        $offTanks = [];
        $leaderConfirmed = false;
        $seen = [];

        foreach ($participants as $participant) {
            $userID = (int)$participant['userID'];
            $decision = (string)$participant['decision'];
            if ($userID <= 0 || isset($seen[$userID]) || ($decision !== 'yes' && $decision !== 'maybe')) {
                continue;
            }
            $seen[$userID] = true;

            $signup = $signups[$userID] ?? null;
            $role = ($signup !== null && \in_array($signup['role'], self::ROLES, true)) ? $signup['role'] : null;
            $extra = \max(0, (int)$participant['participants'] - 1);
            $entry = [
                'userID' => $userID,
                'decision' => $decision,
                'role' => $role,
                'eligible' => $role !== null && ($signup['eligible'] ?? false) === true,
                'tankMark' => '',
                'isLeader' => $leaderUserID !== null && $leaderUserID === $userID,
                'companions' => $extra,
            ];

            if ($decision === 'maybe') {
                $maybe[] = $entry;
                continue;
            }

            $confirmed++;
            $companions += $extra;
            if ($entry['isLeader']) {
                $leaderConfirmed = true;
            }
            if (!$entry['eligible']) {
                $ineligible[] = $entry;
                continue;
            }
            if ($role === 'tank' && $signup !== null && \in_array($signup['tankMark'], self::TANK_MARKS, true)) {
                if ($signup['tankMark'] === 'main' && $mainTank === null) {
                    $entry['tankMark'] = 'main';
                    $mainTank = $userID;
                } else {
                    $entry['tankMark'] = 'off';
                    $offTanks[] = $userID;
                }
            }
            $roles[$role]['entries'][] = $entry;
        }

        // Companions in „vielleicht“ belegen keinen Platz, werden aber für die Warnung mitgezählt
        $maybeCompanions = \array_sum(\array_column($maybe, 'companions'));

        $warnings = [];
        foreach ($roles as $role => &$group) {
            // Main Tank zuerst, dann Off Tanks, sonst Reihenfolge der Teilnehmerliste
            $rank = static fn (array $e): int => $e['tankMark'] === 'main' ? 0 : ($e['tankMark'] === 'off' ? 1 : 2);
            $position = \array_flip(\array_column($group['entries'], 'userID'));
            \usort($group['entries'], static fn (array $a, array $b): int => [$rank($a), $position[$a['userID']]] <=> [$rank($b), $position[$b['userID']]]);

            $group['count'] = \count($group['entries']);
            $group['open'] = \max(0, $group['target'] - $group['count']);
            $group['over'] = \max(0, $group['count'] - $group['target']);
            if ($group['over'] > 0) {
                $warnings[] = ['key' => 'roleOver', 'role' => $role, 'count' => $group['over']];
            }
        }
        unset($group);

        $occupied = $confirmed + $companions;
        if ($size > 0 && $occupied > $size) {
            $warnings[] = ['key' => 'overSize', 'count' => $occupied - $size];
        }
        if ($companions + $maybeCompanions > 0) {
            $warnings[] = ['key' => 'companions', 'count' => $companions + $maybeCompanions];
        }
        if ($ineligible !== []) {
            $warnings[] = ['key' => 'ineligible', 'count' => \count($ineligible)];
        }
        if ($leaderUserID !== null && !$leaderConfirmed) {
            $warnings[] = ['key' => 'leaderNotConfirmed'];
        }

        return [
            'roles' => $roles,
            'ineligible' => $ineligible,
            'maybe' => $maybe,
            'confirmed' => $confirmed,
            'companions' => $companions,
            'occupied' => $occupied,
            'size' => \max(0, $size),
            'leader' => ['userID' => $leaderUserID, 'confirmed' => $leaderConfirmed],
            'mainTank' => $mainTank,
            'offTanks' => $offTanks,
            'warnings' => $warnings,
        ];
    }

    /**
     * Ob ein Charakter für einen Raid berechtigt ist (E20): Gildencharakter (Gildenrang gesetzt) mit Stufe ≥ Mindeststufe.
     */
    public static function isEligibleCharacter(int $level, ?int $guildRank, int $minLevel): bool
    {
        return $guildRank !== null && $level >= \max(1, $minLevel);
    }

    /**
     * Tank-Kennzeichen, das beim Speichern einer eigenen Anmeldung erhalten bleibt (E16: entfällt bei Rollenwechsel
     * oder wenn die Entscheidung nicht mehr „ja“ ist).
     */
    public static function keptTankMark(string $previousMark, string $role, string $decision): string
    {
        if ($role !== 'tank' || $decision !== 'yes' || !\in_array($previousMark, self::TANK_MARKS, true)) {
            return '';
        }

        return $previousMark;
    }

    /**
     * Prüft, ob ein Kennzeichen gesetzt werden darf (E13, E15, E16). Liefert null bei Erfolg, sonst einen Fehlerschlüssel.
     *
     * @param string $mark 'leader' | 'main' | 'off' | 'none'
     * @param array{role: string, decision: string}|null $targetSignup gespeicherte Anmeldung des Ziels (null = keine)
     * @param bool $canManage Bearbeitungsrecht des Termins oder Gruppenrecht
     * @param bool $isLeader aktueller Benutzer ist Raidleiter dieses Termin-Datums
     */
    public static function checkMark(string $mark, int $targetUserID, ?array $targetSignup, bool $canManage, bool $isLeader): ?string
    {
        if ($mark === 'leader') {
            if (!$canManage) {
                return 'permission';
            }
            if ($targetUserID === 0) {
                return null;
            }

            return ($targetSignup !== null && $targetSignup['decision'] === 'yes') ? null : 'notConfirmed';
        }
        if (!\in_array($mark, ['main', 'off', 'none'], true)) {
            return 'mark';
        }
        if (!$canManage && !$isLeader) {
            return 'permission';
        }
        if ($targetSignup === null) {
            return 'notConfirmed';
        }
        if ($mark === 'none') {
            return null;
        }
        if ($targetSignup['decision'] !== 'yes') {
            return 'notConfirmed';
        }

        return $targetSignup['role'] === 'tank' ? null : 'notTank';
    }
}
