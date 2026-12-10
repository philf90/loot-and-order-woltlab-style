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
 * 1. Löschfristen (E5, ApplicationRules::isDue()). Läuft immer, auch ohne API.
 * 2. 30-Tage-Regel (E10): Charakterdaten offener Bewerbungen, die nach ApplicationRules::isCharacterDataExpired()
 *    abgelaufen sind, entfernen (Stufe, Klasse, Volk, Charakter-ID, Slug); Name und Freitext bleiben,
 *    `characterExpired` = 1. Läuft immer, auch ohne API.
 * 3. Auffrischen (E10): höchstens BATCH_SIZE fällige Bewerbungen (ApplicationRules::needsRefresh()) über
 *    `/profile/wow/character/{slug}`. Übernommen wird nur bei gleicher Blizzard-Charakter-ID; 404, andere ID oder
 *    unlesbare Antwort zählen als Fehlschlag (nur `characterAttempt`). Fehler der API brechen den Schritt ab.
 *
 * @license MIT
 */
final class ApplicationMaintenance
{
    public const BATCH_SIZE = 10;

    public const REGISTRY_PACKAGE = 'de.pf90.lootandorder.applications';

    public const REGISTRY_STATUS = 'maintenance';

    /**
     * Ergebnis des letzten Cronjob-Laufs oder null.
     *
     * @return ?array{time: int, deleted: int, expired: int, checked: int, updated: int, failed: int, error: string}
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
     * @return array{deleted: int, expired: int, checked: int, updated: int, failed: int, error: string}
     */
    public static function run(?\Closure $fetchProfile = null, ?int $time = null): array
    {
        $time ??= \TIME_NOW;
        $result = ['deleted' => 0, 'expired' => 0, 'checked' => 0, 'updated' => 0, 'failed' => 0, 'error' => ''];

        $applications = self::readAll();

        $due = [];
        foreach ($applications as $application) {
            if (ApplicationRules::isDue(self::toArray($application), $time)) {
                $due[] = $application->applicationID;
            }
        }
        $result['deleted'] = ApplicationService::delete($due);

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
                $result['expired']++;
            }
        }

        if ($fetchProfile === null) {
            if (!BlizzardApiClient::isConfigured()) {
                return $result;
            }
            $client = new BlizzardApiClient();
            $fetchProfile = static fn (string $slug): ?array => $client->getCharacterProfile($slug);
        }

        foreach (self::readAll() as $application) {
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
            'characterExpired' => (int)$application->characterExpired,
            'characterSlug' => $application->characterSlug,
            'characterUpdated' => (int)$application->characterUpdated,
            'characterAttempt' => (int)$application->characterAttempt,
        ];
    }
}
