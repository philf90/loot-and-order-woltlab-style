<?php

namespace wcf\system\lootandorder;

/**
 * Spezialisierungen und Rollen der Klassen in WoW Forever (seit Roster 0.9.0), Berufe (seit 0.10.0).
 *
 * Spezialisierungen: IDs und Zuordnung zur Klasse aus der Blizzard-API (`/data/wow/playable-class/{id}`, Abruf
 * 2026-12-11, `tests/fixtures/blizzard-forever/playable-class-*.json`; der Build prüft die Tabelle dagegen). Namen als
 * Sprachvariablen `wcf.lootandorder.specialization.<id>`.
 *
 * Rollen: Die API liefert keine Rolle je Spezialisierung (`docs/blizzard-api-forever.md` Abschnitt 7). Zuordnung nach
 * Entscheidung des Inhabers vom 2026-12-11 („dein Vorschlag. Verstärkung Schamane ist kein Tank“): Grundlage ist die
 * Tabelle „Specializations & Roles“ von Warcraft Tavern, ohne Tank für Verstärkung. Nur „Wilder Kampf“ hat zwei Rollen.
 *
 * Keine Abhängigkeit von WCF, damit die Regeln ohne Datenbank testbar sind (tests/roster/game-data-test.php).
 *
 * @license MIT
 */
final class GameData
{
    public const ROLE_TANK = 'tank';

    public const ROLE_HEALER = 'healer';

    public const ROLE_DAMAGE = 'damage';

    /**
     * Reihenfolge der Anzeige.
     */
    public const ROLES = [self::ROLE_TANK, self::ROLE_HEALER, self::ROLE_DAMAGE];

    /**
     * Klassen-ID => Spezialisierungs-ID => erlaubte Rollen (Reihenfolge der Spezialisierungen wie in der API).
     */
    public const SPECIALIZATIONS = [
        // Krieger: Waffen, Furor, Schutz
        1 => [26 => [self::ROLE_DAMAGE], 256 => [self::ROLE_DAMAGE], 257 => [self::ROLE_TANK]],
        // Paladin: Heilig, Schutz, Vergeltung
        2 => [594 => [self::ROLE_HEALER], 267 => [self::ROLE_TANK], 184 => [self::ROLE_DAMAGE]],
        // Jäger: Tierherrschaft, Treffsicherheit, Überleben
        3 => [50 => [self::ROLE_DAMAGE], 163 => [self::ROLE_DAMAGE], 51 => [self::ROLE_DAMAGE]],
        // Schurke: Meucheln, Kampf, Feingefühl
        4 => [253 => [self::ROLE_DAMAGE], 38 => [self::ROLE_DAMAGE], 39 => [self::ROLE_DAMAGE]],
        // Priester: Disziplin, Heilig, Schattenmagie
        5 => [613 => [self::ROLE_HEALER], 56 => [self::ROLE_HEALER], 78 => [self::ROLE_DAMAGE]],
        // Schamane: Elementarkampf, Verstärkung, Wiederherstellung
        7 => [375 => [self::ROLE_DAMAGE], 373 => [self::ROLE_DAMAGE], 374 => [self::ROLE_HEALER]],
        // Magier: Arkan, Feuer, Frost
        8 => [237 => [self::ROLE_DAMAGE], 8 => [self::ROLE_DAMAGE], 6 => [self::ROLE_DAMAGE]],
        // Hexenmeister: Gebrechen, Dämonologie, Zerstörung
        9 => [355 => [self::ROLE_DAMAGE], 354 => [self::ROLE_DAMAGE], 593 => [self::ROLE_DAMAGE]],
        // Druide: Gleichgewicht, Wilder Kampf, Wiederherstellung
        11 => [574 => [self::ROLE_DAMAGE], 134 => [self::ROLE_TANK, self::ROLE_DAMAGE], 573 => [self::ROLE_HEALER]],
    ];

    /**
     * Rollen-Symbole (vom Inhaber erstellt, Upload 2026-12-11), ausgeliefert unter
     * `images/lootandorder/roles/<datei>-<32|64>.png`.
     */
    public const ROLE_IMAGES = [self::ROLE_TANK => 'tank', self::ROLE_HEALER => 'healer', self::ROLE_DAMAGE => 'damage'];

    /**
     * Berufe in WoW Forever (ab Roster 0.10.0) in der Reihenfolge der API (`/data/wow/profession/index`, Abruf
     * 2026-12-11, `tests/fixtures/blizzard-forever/profession-index-de.json` und `-en.json`; der Build prüft die Liste
     * dagegen). Namen als Sprachvariablen `wcf.lootandorder.profession.<id>`, weil die Charakter-API Berufsnamen trotz
     * `locale=de_DE` englisch liefert. Nicht aufgenommen: 2933 („Test Profession [DNT]“, im deutschen Index ohne Namen).
     */
    public const PROFESSIONS = [197, 185, 165, 393, 333, 186, 164, 202, 356, 171, 182, 129];

    private function __construct()
    {
    }

    /**
     * Spezialisierungs-IDs der Klasse in der Reihenfolge der API; leer für unbekannte Klassen.
     *
     * @return list<int>
     */
    public static function specializationIDs(int $classID): array
    {
        return \array_keys(self::SPECIALIZATIONS[$classID] ?? []);
    }

    /**
     * Alle 27 Spezialisierungs-IDs, nach Klasse geordnet (für die Spezialisierungs-Symbole, ab 0.20.0).
     *
     * @return list<int>
     */
    public static function allSpecializationIDs(): array
    {
        return \array_merge(...\array_map('array_keys', \array_values(self::SPECIALIZATIONS)));
    }

    /**
     * Ob die ID eine bekannte Spezialisierung ist (gleich welcher Klasse; ab 0.20.0).
     */
    public static function isSpecialization(int $specializationID): bool
    {
        return \in_array($specializationID, self::allSpecializationIDs(), true);
    }

    /**
     * Klassen-ID einer Spezialisierung oder null, wenn sie unbekannt ist (ab 0.27.0).
     */
    public static function classOfSpecialization(int $specializationID): ?int
    {
        foreach (self::SPECIALIZATIONS as $classID => $specializations) {
            if (isset($specializations[$specializationID])) {
                return $classID;
            }
        }

        return null;
    }

    /**
     * Erlaubte Rollen der Klasse (ohne Spezialisierung) bzw. der Spezialisierung, in der Reihenfolge von ROLES.
     * Leer, wenn die Spezialisierung nicht zur Klasse gehört.
     *
     * @return list<string>
     */
    public static function roles(int $classID, ?int $specializationID = null): array
    {
        $specs = self::SPECIALIZATIONS[$classID] ?? [];
        if ($specializationID !== null) {
            $allowed = $specs[$specializationID] ?? [];
        } else {
            $allowed = $specs === [] ? [] : \array_merge(...\array_values($specs));
        }

        return \array_values(\array_filter(self::ROLES, static fn (string $role) => \in_array($role, $allowed, true)));
    }

    public static function isRole(string $role): bool
    {
        return \in_array($role, self::ROLES, true);
    }

    /**
     * Vorgabe der Höchststufe (ACP-Option `lootandorder_max_level`, ab 0.10.0): Die Klassen-Erfolge in Forever enden bei
     * Stufe 60 (Erfolg 61999, API 2026-12-11) – ein Indiz, keine Angabe von Blizzard.
     */
    public const DEFAULT_MAX_LEVEL = 60;

    /**
     * Eingestellte Höchststufe (ACP-Option `lootandorder_max_level`); bei ungültigem Wert die Vorgabe (ab 0.25.0).
     */
    public static function maxLevel(): int
    {
        $level = \defined('LOOTANDORDER_MAX_LEVEL') ? (int)\LOOTANDORDER_MAX_LEVEL : self::DEFAULT_MAX_LEVEL;

        return $level > 0 ? $level : self::DEFAULT_MAX_LEVEL;
    }

    /**
     * Anteil einer Stufe an der Höchststufe in Prozent (0–100) für den Balken im Roster; ungültige Höchststufe wie die
     * Vorgabe.
     */
    public static function levelPercent(int $level, int $maxLevel): int
    {
        if ($maxLevel < 1) {
            $maxLevel = self::DEFAULT_MAX_LEVEL;
        }

        return \max(0, \min(100, (int)\floor(100 * $level / $maxLevel)));
    }

    /**
     * Ob für den Beruf eine Sprachvariable `wcf.lootandorder.profession.<id>` existiert (sonst gilt der Name aus der
     * API).
     */
    public static function isKnownProfession(int $professionID): bool
    {
        return \in_array($professionID, self::PROFESSIONS, true);
    }

    /**
     * Prüft und vervollständigt eine Auswahl. Ohne Spezialisierung ist jede Rolle der Klasse erlaubt; mit
     * Spezialisierung nur deren Rollen, und hat sie genau eine, wird diese gesetzt.
     *
     * @return array{specializationID: ?int, role: ?string}|null null bei ungültiger Kombination
     */
    public static function normalize(int $classID, ?int $specializationID, ?string $role): ?array
    {
        if ($role !== null && !self::isRole($role)) {
            return null;
        }
        if ($specializationID !== null && !isset(self::SPECIALIZATIONS[$classID][$specializationID])) {
            return null;
        }

        $allowed = self::roles($classID, $specializationID);
        if ($role !== null && !\in_array($role, $allowed, true)) {
            return null;
        }
        if ($role === null && $specializationID !== null && \count($allowed) === 1) {
            $role = $allowed[0];
        }

        return ['specializationID' => $specializationID, 'role' => $role];
    }

    /**
     * Vorschlag aus den Talentbäumen der Armory (ArmoryData::talents()): die Spezialisierung der Klasse mit den
     * meisten verteilten Punkten. Erkennt den Baum an der ID (ab 0.9.0 gespeichert) oder, bei älteren Daten, am
     * Namen in einer der übergebenen Schreibweisen. null ohne Punkte oder bei Gleichstand.
     *
     * @param list<array{name?: string, points?: int, id?: int}> $talents
     * @param array<int, list<string>> $names Spezialisierungs-ID => bekannte Namen (z. B. deutsch und englisch)
     */
    public static function suggestSpecialization(int $classID, array $talents, array $names = []): ?int
    {
        $points = [];
        foreach ($talents as $tree) {
            $id = null;
            if (isset($tree['id']) && \is_int($tree['id']) && isset(self::SPECIALIZATIONS[$classID][$tree['id']])) {
                $id = $tree['id'];
            } elseif (isset($tree['name']) && \is_string($tree['name'])) {
                foreach (self::specializationIDs($classID) as $specID) {
                    if (\in_array($tree['name'], $names[$specID] ?? [], true)) {
                        $id = $specID;
                        break;
                    }
                }
            }
            if ($id !== null && \is_int($tree['points'] ?? null) && $tree['points'] > 0) {
                $points[$id] = ($points[$id] ?? 0) + $tree['points'];
            }
        }
        if ($points === []) {
            return null;
        }

        \arsort($points);
        $values = \array_values($points);
        if (\count($values) > 1 && $values[0] === $values[1]) {
            return null;
        }

        return \array_key_first($points);
    }
}
