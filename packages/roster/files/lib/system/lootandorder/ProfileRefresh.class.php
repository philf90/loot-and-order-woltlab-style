<?php

namespace wcf\system\lootandorder;

use wcf\system\registry\RegistryHandler;
use wcf\system\WCF;
use wcf\util\JSON;

/**
 * 30-Tage-Regel für Charakterdaten (docs/guild-plugins-evaluation.md §2.6, Entscheidung 2026-12-09 „zu 2: ja“;
 * Blizzard: Daten innerhalb von 30 Tagen aktualisieren oder löschen).
 *
 * Ablauf je Lauf (stündlicher Cronjob):
 * 1. Aktualisieren, gestaffelt: höchstens BATCH_SIZE Charaktere der eingestellten Region, deren letzte erfolgreiche
 *    Aktualisierung (`lastUpdate`, aus Roster, Kontoübersicht oder Profil) älter als REFRESH_AGE ist; nach einem
 *    erfolglosen Versuch frühestens nach RETRY_AFTER erneut. Abruf `/profile/wow/character/{slug}`:
 *    - 200 mit derselben Blizzard-ID: Daten übernehmen (`lastUpdate` neu), Status `ok`;
 *    - 200 mit anderer ID (Name inzwischen vergeben): nichts übernehmen, Status `idMismatch`;
 *    - 404 (im Normalbetrieb häufig, §2.1): behalten und später erneut versuchen, Status `notFound`;
 *    - unlesbare Antwort: Status `invalid`;
 *    - Fehler der API: Lauf abbrechen, der betroffene Charakter bleibt unverändert.
 *    Gildenmitglieder aktualisiert normalerweise schon der stündliche Gildenabgleich; sie werden hier nur fällig, wenn
 *    dieser länger ausfällt.
 * 2. Löschen: Charaktere, deren letzte erfolgreiche Aktualisierung älter als EXPIRE_AGE ist, samt Zuordnung. Läuft
 *    auch ohne API-Zugangsdaten und nach API-Fehlern, damit die Frist in jedem Fall gilt. Ab 0.8.0 ebenso
 *    Armory-Daten und lokal gespeicherte Armory-Bilder ohne neuen Abruf seit EXPIRE_AGE (CharacterArmory), ab 0.10.0
 *    Berufszeilen wie die Armory und Aufstiege älter als CharacterStore::LEVEL_UP_AGE.
 *
 * Der Status des letzten Laufs liegt in der Registry (nur Zeit, Ergebnis und Anzahlen, keine Charakterdaten).
 *
 * @license MIT
 */
final class ProfileRefresh
{
    public const REFRESH_AGE = 7 * 86400;

    public const RETRY_AFTER = 86400;

    public const EXPIRE_AGE = 30 * 86400;

    /**
     * Vorlauf für die Anzeige „bald zur Löschung fällig“ in der ACP-Übersicht.
     */
    public const EXPIRE_WARNING = 7 * 86400;

    public const BATCH_SIZE = 10;

    public const RESULT_OK = 'ok';

    public const RESULT_ERROR = 'error';

    public const RESULT_NOT_CONFIGURED = 'notConfigured';

    public const STATUS_OK = 'ok';

    public const STATUS_NOT_FOUND = 'notFound';

    public const STATUS_ID_MISMATCH = 'idMismatch';

    public const STATUS_INVALID = 'invalid';

    private const REGISTRY_PACKAGE = 'de.pf90.lootandorder.roster';

    private const REGISTRY_STATUS = 'profileRefresh';

    /**
     * Zuletzt gelesener bzw. geschriebener Status dieser Anfrage (siehe GuildRosterSync::$status).
     */
    private static ?array $status = null;

    /**
     * @param ?\Closure(string): ?array $fetchProfile Abruf eines Profils per Slug (null bei 404, BlizzardApiException
     *        bei Fehlern); ohne Angabe BlizzardApiClient::getCharacterProfile(). Für Tests mit Fixtures.
     * @return array{time: int, result: string, checked: int, updated: int, notFound: int, idMismatch: int,
     *         invalid: int, expired: int, armoryExpired: int, message: string}
     */
    public static function run(?\Closure $fetchProfile = null, ?int $time = null): array
    {
        $time ??= \TIME_NOW;
        $region = BlizzardApiClient::getRegion();
        $counts = [
            'checked' => 0,
            self::STATUS_OK => 0,
            self::STATUS_NOT_FOUND => 0,
            self::STATUS_ID_MISMATCH => 0,
            self::STATUS_INVALID => 0,
        ];
        $result = self::RESULT_OK;
        $message = '';

        if ($fetchProfile === null && !BlizzardApiClient::isConfigured()) {
            $result = self::RESULT_NOT_CONFIGURED;
        } else {
            if ($fetchProfile === null) {
                $client = new BlizzardApiClient();
                $fetchProfile = static fn (string $slug): ?array => $client->getCharacterProfile($slug);
            }

            foreach (CharacterStore::getRefreshCandidates($region, $time, self::BATCH_SIZE) as $candidate) {
                try {
                    $profile = $fetchProfile($candidate['slug']);
                } catch (BlizzardApiException $e) {
                    $result = self::RESULT_ERROR;
                    $message = $e->getMessage();
                    break;
                }

                $status = self::applyProfile($region, $candidate, $profile, $time);
                $counts['checked']++;
                $counts[$status]++;
            }
        }

        $expired = CharacterStore::deleteExpired($time - self::EXPIRE_AGE);
        if ($expired > 0) {
            // ab 0.15.0: gelöschte Charaktere verlieren ihre Zuordnung, also ggf. die Gruppe für Gildenmitglieder
            GuildMemberGroupSync::runSafely();
        }
        $armoryExpired = CharacterArmory::deleteExpired($time - self::EXPIRE_AGE);
        // Aufstiege (ab 0.10.0) nach CharacterStore::LEVEL_UP_AGE; nicht im Status, keine Personendaten außer der ID
        CharacterStore::deleteLevelUps($time - CharacterStore::LEVEL_UP_AGE);

        return self::saveStatus([
            'time' => $time,
            'result' => $result,
            'checked' => $counts['checked'],
            'updated' => $counts[self::STATUS_OK],
            'notFound' => $counts[self::STATUS_NOT_FOUND],
            'idMismatch' => $counts[self::STATUS_ID_MISMATCH],
            'invalid' => $counts[self::STATUS_INVALID],
            'expired' => $expired,
            'armoryExpired' => $armoryExpired,
            // Ausnahmetext enthält nur Methode, URL ohne Query und HTTP-Status (BlizzardApiClient::request())
            'message' => \mb_substr($message, 0, 300),
        ]);
    }

    /**
     * Wertet eine Profilantwort für einen Charakter aus und speichert Ergebnis und Versuchszeit.
     *
     * @param array{characterID: int, blizzardCharacterID: int, slug: string} $candidate
     * @return string einer der STATUS_*-Werte
     */
    public static function applyProfile(string $region, array $candidate, ?array $profile, int $time): string
    {
        if ($profile === null) {
            $status = self::STATUS_NOT_FOUND;
        } else {
            $data = CharacterData::fromProfile($profile);
            if ($data === null) {
                $status = self::STATUS_INVALID;
            } elseif ($data['blizzardCharacterID'] !== $candidate['blizzardCharacterID']) {
                $status = self::STATUS_ID_MISMATCH;
            } else {
                $status = self::STATUS_OK;
                CharacterStore::upsertCharacters($region, [$data], $time);
            }
        }

        CharacterStore::setProfileAttempt($candidate['characterID'], $status, $time);

        return $status;
    }

    /**
     * Anzahl der Charaktere mit Daten älter als REFRESH_AGE (fällig) bzw. älter als EXPIRE_AGE − EXPIRE_WARNING
     * (Löschung in höchstens EXPIRE_WARNING, sofern keine Aktualisierung gelingt). Für die ACP-Übersicht.
     *
     * @return array{due: int, expiringSoon: int}
     */
    public static function getBacklog(int $time): array
    {
        $sql = "SELECT  COUNT(CASE WHEN lastUpdate < ? THEN 1 END) AS due,
                        COUNT(CASE WHEN lastUpdate < ? THEN 1 END) AS expiringSoon
                FROM    wcf1_lootandorder_character";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$time - self::REFRESH_AGE, $time - self::EXPIRE_AGE + self::EXPIRE_WARNING]);
        $row = $statement->fetchArray();

        return ['due' => (int)$row['due'], 'expiringSoon' => (int)$row['expiringSoon']];
    }

    /**
     * @return array{time: int, result: string, checked: int, updated: int, notFound: int, idMismatch: int,
     *         invalid: int, expired: int, armoryExpired: int, message: string}|null
     */
    public static function getStatus(): ?array
    {
        if (self::$status !== null) {
            return self::$status;
        }

        $value = RegistryHandler::getInstance()->get(self::REGISTRY_PACKAGE, self::REGISTRY_STATUS);
        if ($value === null) {
            return null;
        }
        $data = JSON::decode($value, true);
        self::$status = \is_array($data) ? $data : null;

        return self::$status;
    }

    private static function saveStatus(array $status): array
    {
        RegistryHandler::getInstance()->set(self::REGISTRY_PACKAGE, self::REGISTRY_STATUS, JSON::encode($status));
        self::$status = $status;

        return $status;
    }
}
