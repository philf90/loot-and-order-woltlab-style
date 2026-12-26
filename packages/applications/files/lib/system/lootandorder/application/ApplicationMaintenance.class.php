<?php

namespace wcf\system\lootandorder\application;

use wcf\data\lootandorder\application\Application;
use wcf\data\lootandorder\application\ApplicationEditor;
use wcf\data\lootandorder\application\log\ApplicationLogEntry;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\BlizzardApiException;
use wcf\system\lootandorder\CharacterData;
use wcf\system\registry\RegistryHandler;
use wcf\system\WCF;
use wcf\util\JSON;

/**
 * Stündlicher Lauf des Bewerbungsmoduls (Cronjob, docs/application-concept.md §6.6):
 *
 * 1. Löschfristen (E5, ApplicationRules::isDue()), ab 0.4.0 auch für Wartezeiten nach einer Ablehnung und Einträge über
 *    Löschungen (ApplicationDeletion::deleteExpiredRecords()). Läuft immer, auch ohne API.
 * 2. 30-Tage-Regel (E10): Charakterdaten, die nach ApplicationRules::isCharacterDataExpired() abgelaufen sind (bis
 *    0.3.0 nur bei offenen Bewerbungen), entfernen (Stufe, Klasse, Volk, Charakter-ID, Slug); Name und Freitext bleiben,
 *    `characterExpired` = 1. Läuft immer, auch ohne API.
 *    Mit den Charakterdaten verschwindet auch die Armory (ab 0.2.0).
 * 3. Armory (E17, ab 0.2.0): Stände, die nach ApplicationRules::isArmoryExpired() abgelaufen sind (30 Tage ohne
 *    erfolgreichen Abruf), löschen. Läuft immer, auch ohne API.
 * 4. Auffrischen (E10): höchstens BATCH_SIZE fällige Bewerbungen (ApplicationRules::needsRefresh()) über
 *    `/profile/wow/character/{slug}`. Übernommen wird nur bei gleicher Blizzard-Charakter-ID; 404, andere ID oder
 *    unlesbare Antwort zählen als Fehlschlag (nur `characterAttempt`). Fehler der API brechen den Schritt ab.
 * 5. Armory auffrischen (E17): höchstens ARMORY_BATCH_SIZE fällige Bewerbungen (ApplicationRules::needsArmoryRefresh(),
 *    gleicher Takt wie Schritt 4) über ApplicationArmory::refresh(). Ein Fehler der API bricht den Schritt ab.
 *
 * @license MIT
 */
final class ApplicationMaintenance
{
    public const BATCH_SIZE = 10;

    /**
     * Ein Armory-Abruf sind 8 Anfragen an die API (Profil und 7 Unterseiten) plus Bilder.
     */
    public const ARMORY_BATCH_SIZE = 5;

    public const REGISTRY_PACKAGE = 'de.pf90.lootandorder.applications';

    public const REGISTRY_STATUS = 'maintenance';

    /**
     * Ergebnis des letzten Cronjob-Laufs oder null.
     *
     * @return ?array{time: int, deleted: int, expired: int, checked: int, updated: int, failed: int, error: string,
     *         armoryUpdated?: int, armoryFailed?: int, armoryDeleted?: int}
     */
    public static function getStatus(): ?array
    {
        $value = RegistryHandler::getInstance()->get(self::REGISTRY_PACKAGE, self::REGISTRY_STATUS);
        if ($value === null) {
            return null;
        }
        try {
            $data = JSON::decode($value);
        } catch (\Throwable) {
            return null;
        }

        return \is_array($data) && isset($data['time']) ? $data : null;
    }

    /**
     * @param ?\Closure(string): ?array $fetchProfile Abruf eines Profils per Slug; ohne Angabe die Blizzard-API
     * @param ?ApplicationArmory $armory Abruf der Armory; ohne Angabe mit der Blizzard-API (nur wenn eingerichtet)
     * @return array{deleted: int, expired: int, checked: int, updated: int, failed: int, error: string,
     *         armoryUpdated: int, armoryFailed: int, armoryDeleted: int}
     */
    public static function run(?\Closure $fetchProfile = null, ?int $time = null, ?ApplicationArmory $armory = null): array
    {
        $time ??= \TIME_NOW;
        $result = [
            'deleted' => 0,
            'expired' => 0,
            'checked' => 0,
            'updated' => 0,
            'failed' => 0,
            'error' => '',
            'armoryUpdated' => 0,
            'armoryFailed' => 0,
            'armoryDeleted' => 0,
        ];

        $applications = self::readAll();

        $due = [];
        foreach ($applications as $application) {
            if (ApplicationRules::isDue(self::toArray($application), $time)) {
                $due[] = $application->applicationID;
            }
        }
        $result['deleted'] = ApplicationDeletion::delete($due, $time);
        ApplicationDeletion::deleteExpiredRecords($time);

        foreach ($applications as $application) {
            if (\in_array($application->applicationID, $due, true)) {
                continue;
            }
            if (ApplicationRules::isCharacterDataExpired(self::toArray($application), $time)) {
                (new ApplicationEditor($application))->update([
                    'blizzardCharacterID' => null,
                    'characterSlug' => '',
                    'level' => 0,
                    'classID' => 0,
                    'raceID' => 0,
                    'characterExpired' => 1,
                ]);
                ApplicationService::log($application, ApplicationLogEntry::ACTION_CHARACTER_EXPIRED, true, $time);
                $result['armoryDeleted'] += ApplicationArmory::delete([$application->applicationID]);
                $result['expired']++;
            }
        }

        $expiredArmory = [];
        foreach (ApplicationArmory::readStates() as $applicationID => $state) {
            if (ApplicationRules::isArmoryExpired($state, $time)) {
                $expiredArmory[] = $applicationID;
            }
        }
        $result['armoryDeleted'] += ApplicationArmory::delete($expiredArmory);

        // ohne eingerichtete API nur die Schritte 1–3 (außer ein Test gibt die Abrufe vor)
        $client = ($fetchProfile === null || $armory === null) && BlizzardApiClient::isConfigured()
            ? new BlizzardApiClient()
            : null;
        if ($fetchProfile === null && $client !== null) {
            $fetchProfile = static fn (string $slug): ?array => $client->getCharacterProfile($slug);
        }
        if ($armory === null && $client !== null) {
            $armory = new ApplicationArmory($client);
        }

        foreach ($fetchProfile !== null ? self::readAll() : [] as $application) {
            if ($result['checked'] >= self::BATCH_SIZE) {
                break;
            }
            if (!ApplicationRules::needsRefresh(self::toArray($application), $time)) {
                continue;
            }
            $result['checked']++;

            try {
                $profile = $fetchProfile($application->characterSlug);
            } catch (BlizzardApiException $e) {
                $result['error'] = $e->getMessage();
                break;
            }

            $data = \is_array($profile) ? CharacterData::fromProfile($profile) : null;
            $editor = new ApplicationEditor($application);
            if ($data !== null && $data['blizzardCharacterID'] === (int)$application->blizzardCharacterID) {
                $editor->update([
                    'characterName' => $data['name'],
                    'characterSurname' => $data['surname'],
                    'level' => $data['level'],
                    'classID' => $data['classID'],
                    'raceID' => $data['raceID'],
                    'characterUpdated' => $time,
                    'characterAttempt' => $time,
                ]);
                $result['updated']++;
            } else {
                $editor->update(['characterAttempt' => $time]);
                $result['failed']++;
            }
        }

        $states = ApplicationArmory::readStates();
        $armoryChecked = 0;
        foreach ($armory !== null ? self::readAll() : [] as $application) {
            if ($armoryChecked >= self::ARMORY_BATCH_SIZE) {
                break;
            }
            if (!ApplicationRules::needsArmoryRefresh(self::toArray($application), $states[$application->applicationID] ?? null, $time)) {
                continue;
            }
            $armoryChecked++;

            $status = $armory->refresh($application, $time);
            if ($status === ApplicationArmory::STATUS_OK) {
                $result['armoryUpdated']++;
            } else {
                $result['armoryFailed']++;
            }
            if ($status === ApplicationArmory::STATUS_ERROR) {
                $result['error'] = (string)$armory->lastError;
                break;
            }
        }

        return $result;
    }

    /**
     * @return list<Application>
     */
    private static function readAll(): array
    {
        $statement = WCF::getDB()->prepare("SELECT * FROM wcf1_lootandorder_application ORDER BY characterAttempt, applicationID");
        $statement->execute();

        return $statement->fetchObjects(Application::class);
    }

    private static function toArray(Application $application): array
    {
        return [
            'status' => $application->status,
            'lastActivity' => (int)$application->lastActivity,
            'decisionTime' => (int)$application->decisionTime,
            'claimTime' => (int)$application->claimTime,
            'characterExpired' => (int)$application->characterExpired,
            'characterSlug' => $application->characterSlug,
            'characterUpdated' => (int)$application->characterUpdated,
            'characterAttempt' => (int)$application->characterAttempt,
        ];
    }
}
