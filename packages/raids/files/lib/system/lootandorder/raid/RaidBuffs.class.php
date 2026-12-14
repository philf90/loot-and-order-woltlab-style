<?php

namespace wcf\system\lootandorder\raid;

/**
 * Buff- und Werkzeug-Prüfung (E9, E21–E25; docs/raids-0.2.0-plan.md §3). Reine Logik ohne Datenbank, lokal testbar
 * (tests/raids/raid-roster-test.php).
 *
 * Feste Tabelle (E21): Jeder Eintrag nennt, welche Klasse (Klassen-ID wie GameData::SPECIALIZATIONS des Roster-Pakets)
 * und gegebenenfalls welche Spezialisierung ihn bringt, und seine Quelle:
 * - 'blizzard': von Blizzard belegt (Deep-Dive-Rückblick 13.09.2026: Göttlicher Wille, Segen der Könige und Verbessertes
 *   Mal der Wildnis ohne Talent).
 * - 'community': nur über Drittseiten belegt. Die Blizzard-Entwicklernotizen, auf die sie sich berufen (raidweite Buffs),
 *   antworteten am 2026-12-14 mit HTTP 404.
 * Effekte, die sich laut Quellen ausschließen, sind ein Eintrag mit mehreren Anbietern („A oder B“, E23).
 *
 * Zählung (E23): Ein Charakter zählt für alle Effekte seiner Klasse; das Forum weiß nicht, was im Spiel wirklich
 * gesetzt wird, die Anzeige sagt deshalb „möglich“. Ist ein Effekt an eine Spezialisierung gebunden und fehlt die
 * Spezialisierung der Anmeldung, zählt der Charakter dafür als „unklar“.
 *
 * @license MIT
 */
final class RaidBuffs
{
    public const KIND_BUFF = 'buff';

    public const KIND_TOOL = 'tool';

    public const SOURCE_BLIZZARD = 'blizzard';

    public const SOURCE_COMMUNITY = 'community';

    public const STATE_COVERED = 'covered';

    public const STATE_UNCLEAR = 'unclear';

    public const STATE_MISSING = 'missing';

    // Klassen-IDs (Blizzard-API, wie im Roster-Paket)
    private const WARRIOR = 1;

    private const PALADIN = 2;

    private const HUNTER = 3;

    private const PRIEST = 5;

    private const SHAMAN = 7;

    private const MAGE = 8;

    private const WARLOCK = 9;

    private const DRUID = 11;

    // Spezialisierungs-IDs (GameData::SPECIALIZATIONS des Roster-Pakets)
    private const HUNTER_MARKSMANSHIP = 163;

    private const DRUID_BALANCE = 574;

    private const DRUID_FERAL = 134;

    /**
     * Schlüssel => [Art, Quelle, Anbieter als Liste von [Klassen-ID, Spezialisierungs-ID oder null]]. Reihenfolge =
     * Anzeige. Namen: Sprachvariablen wcf.lootandorder.raid.buff.<Schlüssel>.
     */
    public const EFFECTS = [
        'divineSpirit' => [self::KIND_BUFF, self::SOURCE_BLIZZARD, [[self::PRIEST, null]]],
        'blessingOfKings' => [self::KIND_BUFF, self::SOURCE_BLIZZARD, [[self::PALADIN, null]]],
        'markOfTheWild' => [self::KIND_BUFF, self::SOURCE_BLIZZARD, [[self::DRUID, null]]],
        'fortitude' => [self::KIND_BUFF, self::SOURCE_COMMUNITY, [[self::PRIEST, null]]],
        'arcaneIntellect' => [self::KIND_BUFF, self::SOURCE_COMMUNITY, [[self::MAGE, null]]],
        'battleShout' => [self::KIND_BUFF, self::SOURCE_COMMUNITY, [[self::WARRIOR, null]]],
        'trueshotAura' => [self::KIND_BUFF, self::SOURCE_COMMUNITY, [[self::HUNTER, self::HUNTER_MARKSMANSHIP]]],
        'packOrMoonkin' => [self::KIND_BUFF, self::SOURCE_COMMUNITY, [[self::DRUID, self::DRUID_FERAL], [self::DRUID, self::DRUID_BALANCE]]],
        'earthAndAirTotems' => [self::KIND_BUFF, self::SOURCE_COMMUNITY, [[self::SHAMAN, null]]],
        'windfuryOrFlametongue' => [self::KIND_BUFF, self::SOURCE_COMMUNITY, [[self::SHAMAN, null]]],
        'removeCurse' => [self::KIND_TOOL, self::SOURCE_COMMUNITY, [[self::MAGE, null], [self::DRUID, null]]],
        'curePoison' => [self::KIND_TOOL, self::SOURCE_COMMUNITY, [[self::DRUID, null], [self::SHAMAN, null], [self::PALADIN, null]]],
        'rebirthInnervate' => [self::KIND_TOOL, self::SOURCE_COMMUNITY, [[self::DRUID, null]]],
        'soulstoneSummon' => [self::KIND_TOOL, self::SOURCE_COMMUNITY, [[self::WARLOCK, null]]],
    ];

    private function __construct()
    {
    }

    /**
     * Wie ein Charakter zu einem Effekt beiträgt: 'yes', 'unclear' (Klasse passt, Spezialisierung fehlt) oder 'no'.
     */
    public static function contribution(string $key, int $classID, ?int $specializationID): string
    {
        $result = 'no';
        foreach (self::EFFECTS[$key][2] ?? [] as [$providerClass, $providerSpecialization]) {
            if ($providerClass !== $classID) {
                continue;
            }
            if ($providerSpecialization === null || $providerSpecialization === $specializationID) {
                return 'yes';
            }
            if ($specializationID === null) {
                $result = 'unclear';
            }
        }

        return $result;
    }

    /**
     * Effekte, die ein Charakter sicher bringt (für „Dein Charakter bringt …“).
     *
     * @return list<string>
     */
    public static function provides(int $classID, ?int $specializationID): array
    {
        $keys = [];
        foreach (\array_keys(self::EFFECTS) as $key) {
            if (self::contribution($key, $classID, $specializationID) === 'yes') {
                $keys[] = $key;
            }
        }

        return $keys;
    }

    /**
     * Stand jedes Effekts für die Zusagen eines Raids.
     *
     * @param list<array{classID: int, specializationID: int|null}> $members Zusagen „ja“ mit berechtigtem Charakter
     * @return list<array{key: string, kind: string, source: string, state: string, count: int, unclear: int}>
     */
    public static function evaluate(array $members): array
    {
        $result = [];
        foreach (self::EFFECTS as $key => [$kind, $source]) {
            $count = $unclear = 0;
            foreach ($members as $member) {
                $contribution = self::contribution($key, (int)$member['classID'], $member['specializationID'] ?? null);
                if ($contribution === 'yes') {
                    $count++;
                } elseif ($contribution === 'unclear') {
                    $unclear++;
                }
            }
            $result[] = [
                'key' => $key,
                'kind' => $kind,
                'source' => $source,
                'state' => $count > 0 ? self::STATE_COVERED : ($unclear > 0 ? self::STATE_UNCLEAR : self::STATE_MISSING),
                'count' => $count,
                'unclear' => $unclear,
            ];
        }

        return $result;
    }

    /**
     * Anbieter eines Effekts als Text für das Skript im Teilnahme-Dialog: "Klasse:Spezialisierung" (0 = jede), mit
     * Komma getrennt.
     */
    public static function providerList(string $key): string
    {
        return \implode(',', \array_map(
            static fn (array $provider): string => $provider[0] . ':' . ($provider[1] ?? 0),
            self::EFFECTS[$key][2] ?? []
        ));
    }
}
