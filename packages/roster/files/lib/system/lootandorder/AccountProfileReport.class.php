<?php

namespace wcf\system\lootandorder;

use wcf\system\registry\RegistryHandler;
use wcf\util\JSON;

/**
 * Aufbau der letzten Antwort von /profile/user/wow (Battle.net-Verknüpfung), ohne Werte (ResponseShape):
 * Feldnamen, Typen, Zahl der Spielkonten und Charaktere sowie die Zahl der davon übernommenen Charaktere.
 * Belegt Phase-2-Prüfung 5 ohne personenbezogene Daten; sichtbar in der ACP-Übersicht. Überschreibt sich bei jeder
 * Verknüpfung (nur der letzte Stand, kein Bezug zu einem Benutzer).
 *
 * Seit 0.1.2 zusätzlich die Slug-Prüfung (nur Zahlen, checkSlugs()): Die Kontoantwort enthält kein Feld `slug`, der
 * Slug kommt aus `character.href`. Geprüft wird, ob er der Roster-Regel `lowercase(name-surname)` folgt (Phase 2:
 * 8/8 im Roster) und ob er dem Slug gleicht, den der Gildenabgleich für denselben Charakter gespeichert hat.
 *
 * @license MIT
 */
final class AccountProfileReport
{
    private const REGISTRY_PACKAGE = 'de.pf90.lootandorder.roster';

    private const REGISTRY_KEY = 'accountProfileShape';

    /**
     * @param array|null $accountProfile Antwort von /profile/user/wow, null bei 404
     * @param list<array> $characters übernommene Charaktere (CharacterData::fromAccountProfile())
     * @param array<int, string> $rosterSlugs blizzardCharacterID => Slug aus dem Gildenabgleich
     */
    public static function save(?array $accountProfile, array $characters, array $rosterSlugs, int $time): void
    {
        $accounts = \is_array($accountProfile['wow_accounts'] ?? null) ? $accountProfile['wow_accounts'] : [];
        $entries = 0;
        foreach ($accounts as $account) {
            if (\is_array($account) && \is_array($account['characters'] ?? null)) {
                $entries += \count($account['characters']);
            }
        }

        RegistryHandler::getInstance()->set(self::REGISTRY_PACKAGE, self::REGISTRY_KEY, JSON::encode([
            'time' => $time,
            'notFound' => $accountProfile === null,
            'accounts' => \count($accounts),
            'characters' => $entries,
            'accepted' => \count($characters),
            'shape' => $accountProfile === null ? null : ResponseShape::describe($accountProfile),
            'slugCheck' => self::checkSlugs($characters, $rosterSlugs),
        ]));
    }

    /**
     * Zählt ohne Werte, wie die Slugs der übernommenen Charaktere gebildet sind. Keine Abhängigkeit vom Core.
     *
     * - `rule`: Slug = lowercase(name + "-" + surname)
     * - `nameOnly`: Slug = lowercase(name), obwohl ein Nachname vorhanden ist
     * - `other`: weder noch
     * - `withoutSurname`: kein Nachname, Regel nicht anwendbar
     * - `rosterCompared`/`rosterMatches`: Charaktere mit Slug aus dem Gildenabgleich bzw. davon gleiche Slugs
     *
     * @param list<array> $characters Datensätze aus CharacterData (slug, name, surname, blizzardCharacterID)
     * @param array<int, string> $rosterSlugs blizzardCharacterID => Slug aus dem Gildenabgleich
     * @return array{checked: int, rule: int, nameOnly: int, other: int, withoutSurname: int, rosterCompared: int, rosterMatches: int}
     */
    public static function checkSlugs(array $characters, array $rosterSlugs): array
    {
        $result = [
            'checked' => 0,
            'rule' => 0,
            'nameOnly' => 0,
            'other' => 0,
            'withoutSurname' => 0,
            'rosterCompared' => 0,
            'rosterMatches' => 0,
        ];
        foreach ($characters as $character) {
            $result['checked']++;
            $slug = $character['slug'];
            $name = \mb_strtolower($character['name']);
            if ($character['surname'] === '') {
                $result['withoutSurname']++;
            } elseif ($slug === $name . '-' . \mb_strtolower($character['surname'])) {
                $result['rule']++;
            } elseif ($slug === $name) {
                $result['nameOnly']++;
            } else {
                $result['other']++;
            }

            $rosterSlug = $rosterSlugs[$character['blizzardCharacterID']] ?? null;
            if ($rosterSlug !== null) {
                $result['rosterCompared']++;
                if ($rosterSlug === $slug) {
                    $result['rosterMatches']++;
                }
            }
        }

        return $result;
    }

    public static function get(): ?array
    {
        $value = RegistryHandler::getInstance()->get(self::REGISTRY_PACKAGE, self::REGISTRY_KEY);
        if ($value === null) {
            return null;
        }
        $data = JSON::decode($value, true);

        return \is_array($data) ? $data : null;
    }
}
