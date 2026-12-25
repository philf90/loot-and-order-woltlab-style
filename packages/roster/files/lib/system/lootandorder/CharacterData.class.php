<?php

namespace wcf\system\lootandorder;

/**
 * Wandelt Antworten der Blizzard-API (WoW Forever) in einheitliche Charakterdatensätze um.
 *
 * Ohne Abhängigkeit zum Core, damit der Logiktest (tests/roster/character-data-test.php) die Klasse direkt gegen die
 * bereinigten Testdaten in tests/fixtures/blizzard-forever/ prüfen kann. Feldnamen aus der Phase-2-Prüfung
 * (docs/blizzard-api-forever.md): Roster-Mitglied `character.{id,name,surname,slug,level,playable_class.id,
 * playable_race.id,faction.type}` + `rank`; Profil `id,name,surname,level,character_class.id,race.id,faction.type`.
 * Der Slug wird nie selbst gebildet, sondern aus der Antwort übernommen (Feld `slug` oder Link `/character/<slug>`).
 *
 * Einheitlicher Datensatz: blizzardCharacterID, slug, name, surname, level, classID, raceID, faction; aus dem Profil
 * zusätzlich lastLogin (ab 0.14.0, lastLoginFromProfile()).
 *
 * @license MIT
 */
final class CharacterData
{
    /**
     * Liest den Slug aus einem Link wie `https://eu.api.blizzard.com/profile/wow/character/<slug>?namespace=…`.
     */
    public static function slugFromHref(string $href): ?string
    {
        if (!\preg_match('~/profile/wow/character/([^/?#]+)~', $href, $matches)) {
            return null;
        }
        $slug = \rawurldecode($matches[1]);

        return self::isValidSlug($slug) ? $slug : null;
    }

    /**
     * Slugs sind klein geschrieben und enthalten keine Pfad- oder Steuerzeichen (Phase 2: Großschreibung → 404).
     */
    public static function isValidSlug(string $slug): bool
    {
        return $slug !== ''
            && \mb_strlen($slug) <= 191
            && \mb_strtolower($slug) === $slug
            && !\preg_match('~[/?#%\s\x00-\x1F]~u', $slug);
    }

    /**
     * Ein Mitglied aus `/data/wow/guild/{slug}/roster`; liefert zusätzlich `guildRank`.
     */
    public static function fromRosterMember(array $member): ?array
    {
        $character = $member['character'] ?? null;
        if (!\is_array($character) || !isset($member['rank']) || !\is_int($member['rank'])) {
            return null;
        }
        $data = self::normalize(
            $character,
            $character['playable_class']['id'] ?? null,
            $character['playable_race']['id'] ?? null
        );
        if ($data === null) {
            return null;
        }
        $data['guildRank'] = $member['rank'];

        return $data;
    }

    /**
     * Alle Mitglieder eines Roster-Abrufs; ungültige Einträge werden übersprungen.
     *
     * @return list<array>
     */
    public static function fromRoster(array $roster): array
    {
        $result = [];
        foreach ($roster['members'] ?? [] as $member) {
            if (\is_array($member) && ($data = self::fromRosterMember($member)) !== null) {
                $result[] = $data;
            }
        }

        return $result;
    }

    /**
     * Ein Charakterprofil aus `/profile/wow/character/{slug}`.
     */
    public static function fromProfile(array $profile): ?array
    {
        $data = self::normalize(
            $profile,
            $profile['character_class']['id'] ?? null,
            $profile['race']['id'] ?? null
        );
        if ($data !== null) {
            $data['lastLogin'] = self::lastLoginFromProfile($profile);
        }

        return $data;
    }

    /**
     * „Zuletzt online“ (ab 0.14.0): `last_login_timestamp` des Profils (Millisekunden, live geprüft 2026-12-12: 7/7
     * Gildenmitglieder, gleich dem Header `Last-Modified`) in Sekunden. Roster und Kontoübersicht haben das Feld nicht.
     * Null, wenn es fehlt, keine ganze Zahl ist oder nicht in eine Spalte INT(10) passt (1 … 2147483647 s).
     */
    public static function lastLoginFromProfile(array $profile): ?int
    {
        $value = $profile['last_login_timestamp'] ?? null;
        if (!\is_int($value) || $value < 1000) {
            return null;
        }
        $seconds = \intdiv($value, 1000);

        return $seconds <= 2147483647 ? $seconds : null;
    }

    /**
     * Charaktere aus der Kontoübersicht `/profile/user/wow` (Benutzer-Token). Erwartete Form wie bei Retail:
     * `wow_accounts[].characters[]` mit `id`, `name`, `level`, `playable_class.id`, `playable_race.id`,
     * `faction.type`, `character.href`; `surname` und `slug` werden genommen, wenn vorhanden. Die Form für Forever
     * ist noch nicht belegt (Phase 2, Prüfpunkt 5) – fehlende Pflichtfelder überspringen den Eintrag.
     *
     * @return list<array>
     */
    public static function fromAccountProfile(array $accountProfile): array
    {
        $result = [];
        foreach ($accountProfile['wow_accounts'] ?? [] as $account) {
            if (!\is_array($account)) {
                continue;
            }
            foreach ($account['characters'] ?? [] as $character) {
                if (!\is_array($character)) {
                    continue;
                }
                $data = self::normalize(
                    $character,
                    $character['playable_class']['id'] ?? null,
                    $character['playable_race']['id'] ?? null
                );
                if ($data !== null) {
                    $result[] = $data;
                }
            }
        }

        return $result;
    }

    /**
     * Ob fromAccountProfile() jeden Eintrag der Kontoübersicht lesen konnte und mindestens einer enthalten war (ab
     * 0.21.0). Nur dann darf ein fehlender Charakter als „nicht mehr im Konto“ gelten.
     *
     * @param list<array> $characters Ergebnis von fromAccountProfile()
     */
    public static function isCompleteAccountProfile(?array $accountProfile, array $characters): bool
    {
        $accounts = $accountProfile['wow_accounts'] ?? null;
        if (!\is_array($accounts) || $characters === []) {
            return false;
        }
        $entries = 0;
        foreach ($accounts as $account) {
            $list = \is_array($account) ? ($account['characters'] ?? []) : null;
            if (!\is_array($list)) {
                return false;
            }
            $entries += \count($list);
        }

        return $entries === \count($characters);
    }

    /**
     * Gemeinsame Prüfung und Umwandlung. Pflicht: positive ID, Name, gültiger Slug (Feld oder Link).
     */
    private static function normalize(array $source, mixed $classID, mixed $raceID): ?array
    {
        $id = $source['id'] ?? null;
        $name = $source['name'] ?? null;
        if (!\is_int($id) || $id <= 0 || !\is_string($name) || \trim($name) === '') {
            return null;
        }

        $slug = null;
        if (isset($source['slug']) && \is_string($source['slug']) && self::isValidSlug($source['slug'])) {
            $slug = $source['slug'];
        } else {
            foreach (['character', 'key', '_links'] as $linkKey) {
                $href = $source[$linkKey]['href'] ?? ($source[$linkKey]['self']['href'] ?? null);
                if (\is_string($href) && ($slug = self::slugFromHref($href)) !== null) {
                    break;
                }
            }
        }
        if ($slug === null) {
            return null;
        }

        $surname = $source['surname'] ?? '';
        $level = $source['level'] ?? 0;
        $faction = $source['faction']['type'] ?? '';

        return [
            'blizzardCharacterID' => $id,
            'slug' => $slug,
            'name' => \mb_substr(\trim($name), 0, 100),
            'surname' => \is_string($surname) ? \mb_substr(\trim($surname), 0, 100) : '',
            'level' => \is_int($level) ? \max(0, \min(255, $level)) : 0,
            'classID' => \is_int($classID) ? $classID : 0,
            'raceID' => \is_int($raceID) ? $raceID : 0,
            'faction' => \is_string($faction) ? \mb_substr($faction, 0, 20) : '',
        ];
    }
}
