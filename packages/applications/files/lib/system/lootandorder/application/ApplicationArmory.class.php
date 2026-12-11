<?php

namespace wcf\system\lootandorder\application;

use wcf\action\LootAndOrderApplicationArmoryImageAction;
use wcf\data\lootandorder\application\Application;
use wcf\system\lootandorder\ArmoryData;
use wcf\system\lootandorder\ArmoryImageProcessor;
use wcf\system\lootandorder\ArmoryView;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\BlizzardApiException;
use wcf\system\lootandorder\CharacterArmory;
use wcf\system\lootandorder\CharacterData;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;
use wcf\util\JSON;

/**
 * Armory des Charakters einer Bewerbung (E17, ab 0.2.0), aus den Bausteinen des Roster-Pakets (ab 0.8.3): derselbe
 * Abruf und dieselbe Aufbereitung wie die Armory-Seite eines Roster-Charakters, aber ein eigener Stand je Bewerbung
 * (Tabelle wcf1_lootandorder_application_armory) und eigene Charakterbilder (wcf1_lootandorder_application_image).
 * Bewerber erscheinen damit nicht in der Charaktertabelle des Rosters.
 *
 * Abruf beim Absenden der Bewerbung, danach mit der Auffrischung offener Bewerbungen (E10: alle 7 Tage, nach einem
 * Fehlschlag frühestens nach einem Tag, ApplicationRules::needsArmoryRefresh()). Ablauf:
 * 1. Profil `/profile/wow/character/{slug}`; nur bei derselben Blizzard-Charakter-ID wie in der Bewerbung.
 * 2. Unterseiten (BlizzardApiClient::CHARACTER_RESOURCES) und ArmoryData::fromResponses().
 * 3. Item-Symbole über CharacterArmory::storeItemIcons() (Roster-Tabelle, ohne Personenbezug); Avatar und
 *    Ganzkörperbild (zugeschnitten) in der eigenen Tabelle. Der Browser lädt keine Bilder von Blizzard-Servern.
 * Schlägt ein Abruf fehl, bleibt der letzte Stand (mit Hinweis). Gelöscht wird der Stand mit der Bewerbung
 * (Fremdschlüssel), bei der Übernahme ins Benutzerkonto (E16), mit den Charakterdaten (E10) und nach 30 Tagen ohne
 * erfolgreichen Abruf (ApplicationRules::isArmoryExpired()).
 *
 * Sichtbar wie die Bewerbung: auf der Detailseite der Gilde (Recht „Kann Bewerbungen sehen“) und auf der Statusseite
 * des Bewerbers (geheimer Link oder eigenes Konto). Die Bilder liefert LootAndOrderApplicationArmoryImageAction nur
 * unter denselben Bedingungen aus (canViewImages()).
 *
 * @license MIT
 */
final class ApplicationArmory
{
    public const STATUS_OK = CharacterArmory::STATUS_OK;

    public const STATUS_NOT_FOUND = CharacterArmory::STATUS_NOT_FOUND;

    public const STATUS_ID_MISMATCH = CharacterArmory::STATUS_ID_MISMATCH;

    public const STATUS_ERROR = CharacterArmory::STATUS_ERROR;

    public const STATUS_NOT_CONFIGURED = CharacterArmory::STATUS_NOT_CONFIGURED;

    public const IMAGE_TYPES = ['avatar', 'main'];

    /**
     * Bewerbungen, deren Statusseite in dieser Sitzung über den geheimen Link geöffnet wurde (für die Bilder).
     */
    public const SESSION_ACCESS = 'de.pf90.lootandorder.applications.armoryAccess';

    /**
     * Text der letzten BlizzardApiException in refresh() (ohne Token), sonst null.
     */
    public ?string $lastError = null;

    public function __construct(private readonly ?BlizzardApiClient $client = null)
    {
    }

    /**
     * Ruft die Armory ab und speichert sie; liefert einen der STATUS_*-Werte. Wirft nicht bei Fehlern der API.
     */
    public function refresh(Application $application, int $time): string
    {
        $this->lastError = null;
        $applicationID = $application->applicationID;
        if ($application->characterSlug === '' || !$application->blizzardCharacterID) {
            self::saveAttempt($applicationID, self::STATUS_NOT_FOUND, $time);

            return self::STATUS_NOT_FOUND;
        }

        $client = $this->client;
        if ($client === null) {
            if (!BlizzardApiClient::isConfigured()) {
                self::saveAttempt($applicationID, self::STATUS_NOT_CONFIGURED, $time);

                return self::STATUS_NOT_CONFIGURED;
            }
            $client = new BlizzardApiClient();
        }

        $locale = CharacterArmory::getLocale();
        try {
            $profile = $client->getCharacterProfile($application->characterSlug, $locale);
            $character = \is_array($profile) ? CharacterData::fromProfile($profile) : null;
            if ($character === null) {
                self::saveAttempt($applicationID, self::STATUS_NOT_FOUND, $time);

                return self::STATUS_NOT_FOUND;
            }
            if ($character['blizzardCharacterID'] !== (int)$application->blizzardCharacterID) {
                self::saveAttempt($applicationID, self::STATUS_ID_MISMATCH, $time);

                return self::STATUS_ID_MISMATCH;
            }

            $responses = $client->getCharacterResources(
                $application->characterSlug,
                \array_keys(BlizzardApiClient::CHARACTER_RESOURCES),
                $locale
            );
        } catch (BlizzardApiException $e) {
            $this->lastError = $e->getMessage();
            self::saveAttempt($applicationID, self::STATUS_ERROR, $time);

            return self::STATUS_ERROR;
        }

        $data = ArmoryData::fromResponses(['profile' => $profile] + $responses);
        $data['locale'] = $locale;
        // Bilder sind Beiwerk: ein Fehler dabei verhindert nicht das Speichern der Daten
        try {
            $data['items'] = (new CharacterArmory($client))->storeItemIcons($client, $data['items'], $time);
        } catch (BlizzardApiException) {
            $data['items'] = CharacterArmory::markIcons($data['items']);
        }
        try {
            self::storeCharacterImages($client, $applicationID, $data['media'], $time);
        } catch (BlizzardApiException) {
            // älteres Bild bleibt, sofern vorhanden
        }

        $sql = "INSERT INTO wcf1_lootandorder_application_armory
                            (applicationID, data, lastFetch, lastAttempt, status)
                VALUES      (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                            data = VALUES(data),
                            lastFetch = VALUES(lastFetch),
                            lastAttempt = VALUES(lastAttempt),
                            status = VALUES(status)";
        WCF::getDB()->prepare($sql)->execute([$applicationID, JSON::encode($data), $time, $time, self::STATUS_OK]);

        return self::STATUS_OK;
    }

    /**
     * Gespeicherter Stand oder null; Daten eines anderen Aufbaus (ArmoryData::VERSION) gelten als keine Daten.
     *
     * @return array{data: ?array, lastFetch: int, lastAttempt: int, status: string}|null
     */
    public static function read(int $applicationID): ?array
    {
        $sql = "SELECT  data, lastFetch, lastAttempt, status
                FROM    wcf1_lootandorder_application_armory
                WHERE   applicationID = ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$applicationID]);
        $row = $statement->fetchArray();
        if ($row === false) {
            return null;
        }

        $data = null;
        if (\is_string($row['data']) && $row['data'] !== '') {
            try {
                $data = JSON::decode($row['data'], true);
            } catch (\Throwable) {
                $data = null;
            }
            if (!\is_array($data) || ($data['version'] ?? null) !== ArmoryData::VERSION) {
                $data = null;
            }
        }

        return [
            'data' => $data,
            'lastFetch' => (int)$row['lastFetch'],
            'lastAttempt' => (int)$row['lastAttempt'],
            'status' => (string)$row['status'],
        ];
    }

    /**
     * Zeitpunkte aller Stände je Bewerbung (für den Cronjob).
     *
     * @return array<int, array{lastFetch: int, lastAttempt: int}>
     */
    public static function readStates(): array
    {
        $statement = WCF::getDB()->prepare("SELECT applicationID, lastFetch, lastAttempt FROM wcf1_lootandorder_application_armory");
        $statement->execute();
        $states = [];
        while ($row = $statement->fetchArray()) {
            $states[(int)$row['applicationID']] = [
                'lastFetch' => (int)$row['lastFetch'],
                'lastAttempt' => (int)$row['lastAttempt'],
            ];
        }

        return $states;
    }

    /**
     * Löscht Stand und Charakterbilder der Bewerbungen; liefert die Zahl gelöschter Datensätze.
     *
     * @param list<int> $applicationIDs
     */
    public static function delete(array $applicationIDs): int
    {
        if ($applicationIDs === []) {
            return 0;
        }

        $count = 0;
        $placeholders = '?' . \str_repeat(',?', \count($applicationIDs) - 1);
        foreach (['wcf1_lootandorder_application_armory', 'wcf1_lootandorder_application_image'] as $table) {
            $statement = WCF::getDB()->prepare("DELETE FROM {$table} WHERE applicationID IN ({$placeholders})");
            $statement->execute($applicationIDs);
            $count += $statement->getAffectedRows();
        }

        return $count;
    }

    /**
     * Gespeichertes Charakterbild oder null.
     *
     * @return array{mimeType: string, data: string, time: int}|null
     */
    public static function getImage(int $applicationID, string $type): ?array
    {
        if (!\in_array($type, self::IMAGE_TYPES, true)) {
            return null;
        }
        $sql = "SELECT  mimeType, data, time
                FROM    wcf1_lootandorder_application_image
                WHERE   applicationID = ?
                    AND imageType = ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$applicationID, $type]);
        $row = $statement->fetchArray();
        if ($row === false || !\is_string($row['data']) || $row['data'] === '') {
            return null;
        }

        return ['mimeType' => (string)$row['mimeType'], 'data' => $row['data'], 'time' => (int)$row['time']];
    }

    /**
     * Darf der Besucher dieser Anfrage die Charakterbilder der Bewerbung sehen? Gilde mit „Kann Bewerbungen sehen“,
     * der Besitzer (Benutzerkonto der Bewerbung) und wer in dieser Sitzung die Statusseite mit gültigem Link geöffnet
     * hat (grantAccess()). Nach der Übernahme gibt es keine Bilder mehr (E16).
     */
    public static function canViewImages(Application $application): bool
    {
        if (Application::canView()) {
            return true;
        }
        if ($application->userID && (int)$application->userID === (int)WCF::getUser()->userID) {
            return true;
        }
        $granted = WCF::getSession()->getVar(self::SESSION_ACCESS);

        return \is_array($granted) && \in_array($application->applicationID, $granted, true);
    }

    /**
     * Merkt sich für die Bilder, dass die Statusseite dieser Bewerbung mit gültigem Link geöffnet wurde; so muss der
     * geheime Link nicht in den Bildadressen stehen.
     */
    public static function grantAccess(Application $application): void
    {
        $granted = WCF::getSession()->getVar(self::SESSION_ACCESS);
        $granted = \is_array($granted) ? $granted : [];
        if (!\in_array($application->applicationID, $granted, true)) {
            $granted[] = $application->applicationID;
            WCF::getSession()->register(self::SESSION_ACCESS, \array_slice($granted, -10));
        }
    }

    /**
     * Template-Variablen für __lootAndOrderApplicationArmory (und darin __lootAndOrderArmoryDoll/-Panels des Rosters).
     *
     * @return array<string, mixed>
     */
    public static function getTemplateVariables(Application $application): array
    {
        $state = $application->claimTime ? null : self::read($application->applicationID);
        $data = $state['data'] ?? null;
        $images = [];
        if ($state !== null) {
            $sql = "SELECT  imageType, time
                    FROM    wcf1_lootandorder_application_image
                    WHERE   applicationID = ?";
            $statement = WCF::getDB()->prepare($sql);
            $statement->execute([$application->applicationID]);
            $images = \array_map('intval', $statement->fetchMap('imageType', 'time'));
        }
        $imageUrl = static fn (string $type): ?string => isset($images[$type])
            ? LinkHandler::getInstance()->getControllerLink(
                LootAndOrderApplicationArmoryImageAction::class,
                [],
                \http_build_query(['id' => $application->applicationID, 'type' => $type, 't' => $images[$type]], '', '&')
            )
            : null;

        return [
            'armoryState' => $state,
            'armory' => $data,
            'armoryStatus' => $state['status'] ?? '',
            'armoryLastFetch' => $state['lastFetch'] ?? 0,
            'armoryAvatarUrl' => $imageUrl('avatar'),
            'figureUrl' => $imageUrl('main'),
            'armoryName' => $application->getTitle(),
            'armoryLevel' => $application->level,
        ] + ArmoryView::variables($data, CharacterArmory::getImageTimes(ArmoryView::itemImageKeys($data['items'] ?? [])));
    }

    /**
     * @param array{avatar: ?string, main: ?string} $media
     */
    private static function storeCharacterImages(BlizzardApiClient $client, int $applicationID, array $media, int $time): void
    {
        $urls = [];
        foreach (self::IMAGE_TYPES as $type) {
            if (($media[$type] ?? null) !== null) {
                $urls[$type] = $media[$type];
            }
        }
        if ($urls === []) {
            return;
        }

        $images = $client->downloadImages(\array_values($urls));
        foreach ($urls as $type => $url) {
            $image = $images[$url] ?? null;
            if ($image === null) {
                continue;
            }
            if ($type === 'main') {
                $image = ArmoryImageProcessor::cropFigure($image);
            }
            $sql = "INSERT INTO wcf1_lootandorder_application_image
                                (applicationID, imageType, mimeType, data, time)
                    VALUES      (?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE
                                mimeType = VALUES(mimeType),
                                data = VALUES(data),
                                time = VALUES(time)";
            WCF::getDB()->prepare($sql)->execute([$applicationID, $type, $image['mimeType'], $image['data'], $time]);
        }
    }

    private static function saveAttempt(int $applicationID, string $status, int $time): void
    {
        $sql = "INSERT INTO wcf1_lootandorder_application_armory
                            (applicationID, data, lastFetch, lastAttempt, status)
                VALUES      (?, '', 0, ?, ?)
                ON DUPLICATE KEY UPDATE
                            lastAttempt = VALUES(lastAttempt),
                            status = VALUES(status)";
        WCF::getDB()->prepare($sql)->execute([$applicationID, $time, $status]);
    }
}
