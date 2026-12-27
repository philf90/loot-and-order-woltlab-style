<?php

namespace wcf\system\lootandorder;

use wcf\data\lootandorder\character\Character;
use wcf\system\language\LanguageFactory;
use wcf\system\WCF;
use wcf\util\JSON;

/**
 * Armory-Daten eines Charakters (Roster 0.8.0): Abruf bei der Blizzard-API, Zwischenspeicher, lokale Bilder,
 * Sichtbarkeit. Die Seite LootAndOrderCharacterPage zeigt sie an.
 *
 * Abruf im Hintergrund (ab 0.8.1, ArmoryRefresh, Cronjob alle 15 Minuten): Stände älter als
 * ArmoryRefresh::REFRESH_AGE werden gestaffelt erneuert, die Seite zeigt den gespeicherten Stand ohne Wartezeit. Die
 * Seite ruft selbst nur noch ab, wenn kein brauchbarer Stand vorliegt (keiner, andere Sprache, älter als MAX_AGE, z. B.
 * nach einem Ausfall des Cronjobs) und die Wartezeit nach dem letzten erfolglosen Versuch vorbei ist. Ab 0.22.0 ruft je
 * Charakter immer nur eine Anfrage ab (Sperre der Datenbank, refresh()); weitere zeigen den gespeicherten Stand, und die
 * Wartezeit nach Fehlern verdoppelt sich von RETRY_AFTER bis ERROR_RETRY_MAX (RefreshBackoff). Ablauf eines Abrufs:
 * 1. Profil `/profile/wow/character/{slug}`; nur bei derselben Blizzard-ID werden die Daten genommen
 *    (ProfileRefresh::applyProfile(): aktualisiert dabei auch Stufe, Klasse usw. in der Roster-Tabelle und damit
 *    die 30-Tage-Frist des Charakters).
 * 2. Unterseiten gleichzeitig (BlizzardApiClient::CHARACTER_RESOURCES).
 * 3. Bilder lokal speichern: Avatar und Ganzkörperbild (zugeschnitten, ArmoryImageProcessor) höchstens einmal am Tag,
 *    Item-Symbole einmal je Medien-ID. Der Browser lädt dadurch keine Bilder von Blizzard-Servern.
 * 4. Ab 0.28.0 nach einem neuen Login: offene Quests und Dungeon-Siege (CharacterActivity).
 * Schlägt ein Abruf fehl, bleibt der letzte gespeicherte Stand sichtbar (mit Hinweis).
 *
 * 30-Tage-Regel (wie die Charakterdaten, docs/guild-plugins-evaluation.md §2.6): deleteExpired() löscht Daten und
 * Bilder (ab 0.10.0 auch die Berufszeilen des Berufe-Verzeichnisses), die 30 Tage nicht neu abgerufen wurden (z. B.
 * Charaktere, die Blizzard nicht mehr findet);
 * ProfileRefresh::run() ruft es stündlich auf. Mit dem Charakter
 * verschwinden beide über den Fremdschlüssel.
 *
 * Sichtbarkeit (canView()): Gildenmitglieder laut letztem Gildenabgleich für alle mit dem Recht, das Roster zu sehen;
 * Charaktere außerhalb der Gilde nur für den verknüpften Benutzer selbst und für Benutzer mit dem Recht der
 * ACP-Übersicht „Charaktere (Blizzard-API)“ (`admin.configuration.canEditOption`), die dort ohnehin alle verknüpften
 * Charaktere sehen.
 *
 * @license MIT
 */
final class CharacterArmory
{
    /**
     * Ab diesem Alter ruft die Seite selbst ab (Rückfall, wenn der Hintergrundabruf ausfällt oder nicht nachkommt).
     */
    public const MAX_AGE = 3 * 3600;

    /**
     * Wartezeit nach dem ersten Fehler der API; verdoppelt sich je weiterem Fehler in Folge bis ERROR_RETRY_MAX.
     */
    public const RETRY_AFTER = 600;

    public const ERROR_RETRY_MAX = 3 * 3600;

    public const STATUS_OK = 'ok';

    public const STATUS_NOT_FOUND = 'notFound';

    public const STATUS_ID_MISMATCH = 'idMismatch';

    public const STATUS_ERROR = 'error';

    public const STATUS_NOT_CONFIGURED = 'notConfigured';

    /**
     * Nur Rückgabewerte (ab 0.22.0), nie gespeichert: Blizzard drosselt, kein Versuch gezählt; eine andere Anfrage ruft
     * diesen Charakter gerade ab.
     */
    public const STATUS_THROTTLED = 'throttled';

    public const STATUS_BUSY = 'busy';

    /**
     * Sprache der Texte (Itemnamen, Tooltips, Plätze) je Sprachcode des Forums; das Paket bringt Deutsch und Englisch
     * mit, alles andere bekommt Englisch. Die API liefert ohne `locale` jeden Text in allen Sprachen.
     */
    public const LOCALES = ['de' => 'de_DE', 'en' => 'en_US'];

    public const DEFAULT_LOCALE = 'en_US';

    /**
     * Text der letzten BlizzardApiException in refresh() (nur Methode, URL ohne Query, HTTP-Status), sonst null.
     */
    public ?string $lastError = null;

    /**
     * Fehler beim Abruf der Quests und Siege im letzten refresh(), sonst null (ab 0.28.0). Die Armory ist davon unberührt.
     */
    public ?string $activityError = null;

    /**
     * SQL-Ausdruck mit zwei Platzhaltern (WCF_N, Charakter-ID), höchstens 64 Zeichen lang.
     */
    private const LOCK_NAME = "CONCAT('lao_armory_', MD5(CONCAT(DATABASE(), '|', ?)), '_', ?)";

    public function __construct(private readonly ?BlizzardApiClient $client = null)
    {
    }

    /**
     * Recht der ACP-Übersicht (LootAndOrderCharacterOverviewPage::PERMISSION): sieht alle Charaktere.
     */
    public const PERMISSION_ALL = 'admin.configuration.canEditOption';

    /**
     * Darf der Benutzer die Armory des Charakters sehen? Verknüpfter Besitzer und Benutzer mit PERMISSION_ALL immer;
     * sonst nur Gildenmitglieder mit dem Recht `user.lootandorder.canViewRoster`.
     */
    public static function canView(
        Character $character,
        ?int $ownerUserID,
        int $viewerUserID,
        bool $canViewRoster,
        bool $canSeeAll = false
    ): bool {
        if ($canSeeAll || ($ownerUserID !== null && $viewerUserID > 0 && $ownerUserID === $viewerUserID)) {
            return true;
        }

        return $character->isInGuild() && $canViewRoster;
    }

    /**
     * canView() für den angemeldeten Benutzer bzw. Gast dieser Anfrage.
     */
    public static function canViewCurrentUser(Character $character, ?int $ownerUserID): bool
    {
        return self::canView(
            $character,
            $ownerUserID,
            (int)WCF::getUser()->userID,
            (bool)WCF::getSession()->getPermission('user.lootandorder.canViewRoster'),
            (bool)WCF::getSession()->getPermission(self::PERMISSION_ALL)
        );
    }

    /**
     * Gespeicherter Stand; nur ohne brauchbaren Stand vorher neu abgerufen (sonst erneuert ihn ArmoryRefresh).
     *
     * @return array{data: ?array, lastFetch: int, status: string, refreshed: bool}
     */
    public function get(Character $character, ?int $time = null): array
    {
        $time ??= \TIME_NOW;
        $row = self::read($character->characterID);
        // ein Stand in einer anderen Sprache (Standardsprache des Forums geändert) gilt als unbrauchbar
        $fresh = $row !== null
            && $row['data'] !== null
            && $row['lastFetch'] > $time - self::MAX_AGE
            && ($row['data']['locale'] ?? null) === self::getLocale();
        $retryBlocked = $row !== null
            && $row['status'] !== self::STATUS_OK
            && $row['lastAttempt'] > $time - RefreshBackoff::delay($row['failures'], self::RETRY_AFTER, self::ERROR_RETRY_MAX);
        if ($fresh || $retryBlocked) {
            return $row + ['refreshed' => false];
        }

        $lastAttempt = $row['lastAttempt'] ?? 0;
        $status = $this->refresh($character, $time, $lastAttempt);
        $row = self::read($character->characterID)
            ?? ['data' => null, 'lastFetch' => 0, 'lastAttempt' => 0, 'status' => $status, 'failures' => 0];
        if ($status === self::STATUS_BUSY) {
            // eine andere Anfrage ruft gerade ab oder war eben fertig: gespeicherten Stand zeigen
            if ($row['data'] === null && $row['lastAttempt'] === $lastAttempt) {
                $row['status'] = self::STATUS_BUSY;
            }

            return $row + ['refreshed' => false];
        }

        return [
            'data' => $row['data'],
            'lastFetch' => $row['lastFetch'],
            'status' => $status,
            'refreshed' => true,
        ];
    }

    /**
     * Ruft die Daten ab und speichert sie; liefert einen der STATUS_*-Werte. Ab 0.22.0 ruft je Charakter nur eine Anfrage
     * gleichzeitig ab: STATUS_BUSY, wenn eine andere die Sperre hält oder seit `$lastAttempt` fertig wurde.
     *
     * @param ?int $lastAttempt dem Aufrufer bekannter letzter Versuch; null = nicht prüfen
     */
    public function refresh(Character $character, int $time, ?int $lastAttempt = null): string
    {
        $this->lastError = $this->activityError = null;
        if (!self::lock($character->characterID)) {
            return self::STATUS_BUSY;
        }

        try {
            if ($lastAttempt !== null && (self::read($character->characterID)['lastAttempt'] ?? 0) !== $lastAttempt) {
                return self::STATUS_BUSY;
            }

            return $this->fetch($character, $time);
        } catch (BlizzardApiException $e) {
            $this->lastError = $e->getMessage();
            if ($e->isThrottled()) {
                return self::STATUS_THROTTLED;
            }
        } catch (\Throwable $e) {
            // unerwarteter Aufbau einer Antwort: ohne gespeicherten Versuch bräche jeder Lauf an diesem Charakter ab
            \wcf\functions\exception\logThrowable($e);
            $this->lastError = $e::class;
        } finally {
            self::unlock($character->characterID);
        }
        self::saveAttempt($character->characterID, self::STATUS_ERROR, $time);

        return self::STATUS_ERROR;
    }

    /**
     * Sperre je Charakter ohne Warten (GET_LOCK der Datenbank); sie endet spätestens mit der Verbindung, ein abgebrochener
     * Aufruf hinterlässt also keine. Der Name enthält Datenbank und Tabellenpräfix, weil er für den ganzen Server gilt.
     */
    private static function lock(int $characterID): bool
    {
        $statement = WCF::getDB()->prepare('SELECT GET_LOCK(' . self::LOCK_NAME . ', 0)');
        $statement->execute([\WCF_N, $characterID]);

        // NULL = Fehler der Datenbank: dann lieber ohne Sperre abrufen als nie
        return (string)($statement->fetchSingleColumn() ?? 1) !== '0';
    }

    private static function unlock(int $characterID): void
    {
        WCF::getDB()->prepare('DO RELEASE_LOCK(' . self::LOCK_NAME . ')')->execute([\WCF_N, $characterID]);
    }

    /**
     * @throws BlizzardApiException
     */
    private function fetch(Character $character, int $time): string
    {
        $client = $this->client;
        if ($client === null) {
            if (!BlizzardApiClient::isConfigured()) {
                self::saveAttempt($character->characterID, self::STATUS_NOT_CONFIGURED, $time);

                return self::STATUS_NOT_CONFIGURED;
            }
            $client = new BlizzardApiClient();
        }

        $locale = self::getLocale();
        $profile = $client->getCharacterProfile($character->slug, $locale);
        $profileStatus = ProfileRefresh::applyProfile($character->region, [
            'characterID' => $character->characterID,
            'blizzardCharacterID' => $character->blizzardCharacterID,
            'slug' => $character->slug,
        ], $profile, $time);
        if ($profileStatus !== ProfileRefresh::STATUS_OK) {
            $status = $profileStatus === ProfileRefresh::STATUS_ID_MISMATCH ? self::STATUS_ID_MISMATCH : self::STATUS_NOT_FOUND;
            self::saveAttempt($character->characterID, $status, $time);

            return $status;
        }

        $responses = $client->getCharacterResources(
            $character->slug,
            \array_keys(BlizzardApiClient::CHARACTER_RESOURCES),
            $locale
        );

        $data = ArmoryData::fromResponses(['profile' => $profile] + $responses);
        $data['locale'] = $locale;
        // Bilder sind Beiwerk: ein Fehler dabei verhindert nicht das Speichern der Daten (Symbole fehlen dann bis zum
        // nächsten Abruf, die Seite zeigt leere Rahmen)
        try {
            $data['items'] = ArmoryImages::storeItemIcons($client, $data['items'], $time);
        } catch (BlizzardApiException) {
            $data['items'] = ArmoryImages::markIcons($data['items']);
        }
        try {
            ArmoryImages::storeCharacterImages($client, $character->characterID, $data['media'], $time);
        } catch (BlizzardApiException) {
            // älteres Bild bleibt, sofern vorhanden
        }

        $sql = "INSERT INTO wcf1_lootandorder_character_armory
                            (characterID, data, lastFetch, lastAttempt, status)
                VALUES      (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                            data = VALUES(data),
                            lastFetch = VALUES(lastFetch),
                            lastAttempt = VALUES(lastAttempt),
                            status = VALUES(status),
                            failures = 0";
        WCF::getDB()->prepare($sql)->execute([
            $character->characterID,
            JSON::encode($data),
            $time,
            $time,
            self::STATUS_OK,
        ]);
        self::storeProfessions($character->characterID, $data['professions'], $time);
        self::storeRecipes($character->characterID, ArmoryData::knownRecipes($responses['professions'] ?? null), $time);
        $this->refreshActivity($client, $character, $locale, $time);

        return self::STATUS_OK;
    }

    /**
     * Offene Quests und Dungeon-Siege (ab 0.28.0). Der Armory-Stand ist hier schon gespeichert; ein Fehler steht nur im
     * Status (`activityError`), eine Drosselung beendet den Lauf beim nächsten Charakter.
     */
    private function refreshActivity(BlizzardApiClient $client, Character $character, string $locale, int $time): void
    {
        try {
            $this->activityError = CharacterActivity::refresh($client, $character, $locale, $time);
        } catch (BlizzardApiException $e) {
            $this->activityError = $e->getMessage();
        } catch (\Throwable $e) {
            \wcf\functions\exception\logThrowable($e);
            $this->activityError = $e::class;
        }
    }

    /**
     * Ersetzt die Berufszeilen eines Charakters für das Berufe-Verzeichnis (ab 0.10.0) durch den eben abgerufenen Stand.
     * Eine fehlende Antwort (404) ergibt eine leere Liste; ein Fehler der API erreicht diese Stelle nicht (refresh()
     * bricht vorher ab), die alten Zeilen bleiben dann. Berufe ohne ID werden übergangen.
     *
     * @param list<array{id?: ?int, name: string, skill: int, max: int, primary: bool}> $professions ArmoryData::professions()
     */
    public static function storeProfessions(int $characterID, array $professions, int $time): void
    {
        WCF::getDB()->beginTransaction();
        try {
            $sql = "DELETE FROM wcf1_lootandorder_character_profession
                    WHERE       characterID = ?";
            WCF::getDB()->prepare($sql)->execute([$characterID]);

            $sql = "INSERT IGNORE INTO  wcf1_lootandorder_character_profession
                                        (characterID, professionID, name, skill, maxSkill, isPrimary, time)
                    VALUES              (?, ?, ?, ?, ?, ?, ?)";
            $statement = WCF::getDB()->prepare($sql);
            foreach ($professions as $profession) {
                $id = $profession['id'] ?? null;
                if (!\is_int($id) || $id <= 0) {
                    continue;
                }
                $statement->execute([
                    $characterID,
                    $id,
                    \mb_substr($profession['name'], 0, 100),
                    \max(0, \min(65535, $profession['skill'])),
                    \max(0, \min(65535, $profession['max'])),
                    $profession['primary'] ? 1 : 0,
                    $time,
                ]);
            }

            WCF::getDB()->commitTransaction();
        } catch (\Throwable $e) {
            WCF::getDB()->rollBackTransaction();

            throw $e;
        }
    }

    /**
     * Ersetzt die Rezeptzeilen eines Charakters für das Rezept-Verzeichnis (ab 0.11.0) wie storeProfessions(): eine
     * fehlende Antwort (404) ergibt keine Rezepte, ein Fehler der API erreicht diese Stelle nicht. Rezepte, die noch
     * nicht im Katalog stehen, legt sie dort mit `status = pending` und dem Namen aus der API (englisch) als Rückfall
     * an; RecipeRefresh lädt Namen, Gegenstand und Reagenzien nach. Vorhandene Katalogeinträge bleiben unverändert.
     *
     * @param array<int, array{professionID: int, name: string}> $recipes ArmoryData::knownRecipes()
     */
    public static function storeRecipes(int $characterID, array $recipes, int $time): void
    {
        WCF::getDB()->beginTransaction();
        try {
            $sql = "DELETE FROM wcf1_lootandorder_character_recipe
                    WHERE       characterID = ?";
            WCF::getDB()->prepare($sql)->execute([$characterID]);

            if ($recipes !== []) {
                $sql = "INSERT IGNORE INTO  wcf1_lootandorder_character_recipe
                                            (characterID, recipeID, professionID, time)
                        VALUES              (?, ?, ?, ?)";
                $statement = WCF::getDB()->prepare($sql);
                $sql = "INSERT IGNORE INTO  wcf1_lootandorder_recipe
                                            (recipeID, professionID, name, status)
                        VALUES              (?, ?, ?, ?)";
                $catalog = WCF::getDB()->prepare($sql);
                foreach ($recipes as $recipeID => $recipe) {
                    $statement->execute([$characterID, $recipeID, $recipe['professionID'], $time]);
                    $catalog->execute([
                        $recipeID,
                        $recipe['professionID'],
                        \mb_substr($recipe['name'], 0, RecipeData::NAME_LENGTH),
                        RecipeRefresh::STATUS_PENDING,
                    ]);
                }
            }

            WCF::getDB()->commitTransaction();
        } catch (\Throwable $e) {
            WCF::getDB()->rollBackTransaction();

            throw $e;
        }
    }

    /**
     * Löscht Armory-Daten, Bilder, (ab 0.10.0) Berufszeilen und (ab 0.11.0) Rezeptzeilen, die seit `$before` nicht neu
     * abgerufen wurden; liefert die Anzahl gelöschter Datensätze. Der Rezept-Katalog bleibt (Spieldaten).
     *
     * Ab 0.22.0 bleiben Zeilen ohne jeden erfolgreichen Abruf (`lastFetch` 0): Sie enthalten keine Armory-Daten, sondern
     * nur Zeitpunkt und Ergebnis des letzten Versuchs. Bis 0.21.0 löschte sie jeder Lauf, das ACP meldete sie als
     * „älter als 30 Tage“, und die Wartezeit nach dem Fehlversuch ging verloren.
     */
    public static function deleteExpired(int $before): int
    {
        $count = 0;
        foreach ([
            'wcf1_lootandorder_character_armory' => 'lastFetch',
            'wcf1_lootandorder_armory_image' => 'time',
            // ab 0.10.0: Berufe-Verzeichnis, Zeitpunkt des letzten erfolgreichen Armory-Abrufs
            'wcf1_lootandorder_character_profession' => 'time',
            // ab 0.11.0: Rezept-Verzeichnis, ebenso
            'wcf1_lootandorder_character_recipe' => 'time',
        ] as $table => $column) {
            $statement = WCF::getDB()->prepare("DELETE FROM {$table} WHERE {$column} < ? AND {$column} > 0");
            $statement->execute([$before]);
            $count += $statement->getAffectedRows();
        }
        CharacterActivity::deleteExpired($before);

        return $count;
    }

    /**
     * Sprache der Armory-Texte nach der Standardsprache des Forums (LOCALES); ein Stand gilt je Charakter für alle
     * Besucher, deshalb nicht nach der Sprache des einzelnen Besuchers.
     */
    public static function getLocale(): string
    {
        $code = \strtolower(LanguageFactory::getInstance()->getDefaultLanguage()->languageCode);

        return self::LOCALES[$code] ?? self::DEFAULT_LOCALE;
    }

    /**
     * Talentbäume aus dem gespeicherten Armory-Stand (ArmoryData::talents()), ohne Abruf bei Blizzard; leer ohne
     * Stand. Für den Vorschlag der Spezialisierung auf „Meine Charaktere“ (ab 0.9.0).
     *
     * @return list<array{name: string, points: int, id?: int}>
     */
    public static function getCachedTalents(int $characterID): array
    {
        $talents = self::read($characterID)['data']['talents'] ?? [];

        return \is_array($talents) ? \array_values(\array_filter($talents, 'is_array')) : [];
    }

    /**
     * @return array{data: ?array, lastFetch: int, lastAttempt: int, status: string, failures: int}|null
     */
    private static function read(int $characterID): ?array
    {
        $sql = "SELECT  data, lastFetch, lastAttempt, status, failures
                FROM    wcf1_lootandorder_character_armory
                WHERE   characterID = ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$characterID]);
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
            // anderer Aufbau (ältere Paketversion): wie kein Stand behandeln, wird neu abgerufen
            if (!\is_array($data) || ($data['version'] ?? null) !== ArmoryData::VERSION) {
                $data = null;
            }
        }

        return [
            'data' => $data,
            'lastFetch' => (int)$row['lastFetch'],
            'lastAttempt' => (int)$row['lastAttempt'],
            'status' => (string)$row['status'],
            'failures' => (int)$row['failures'],
        ];
    }

    /**
     * Hält einen erfolglosen Versuch fest; `failures` zählt nur Fehler der API in Folge (RefreshBackoff).
     */
    private static function saveAttempt(int $characterID, string $status, int $time): void
    {
        $failed = $status === self::STATUS_ERROR ? 1 : 0;
        $sql = "INSERT INTO wcf1_lootandorder_character_armory
                            (characterID, data, lastFetch, lastAttempt, status, failures)
                VALUES      (?, '', 0, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                            lastAttempt = VALUES(lastAttempt),
                            status = VALUES(status),
                            failures = IF(VALUES(failures) = 1, LEAST(failures + 1, " . RefreshBackoff::MAX_FAILURES . "), 0)";
        WCF::getDB()->prepare($sql)->execute([$characterID, $time, $status, $failed]);
    }

    /**
     * Besitzer (verknüpfter Benutzer) eines Charakters oder null.
     */
    public static function getOwnerUserID(int $characterID): ?int
    {
        return CharacterStore::getOwnerUserID($characterID);
    }

    /**
     * Weiterleitungen für Bewerbungen bis 0.6.0 (dort noch über diese Klasse aufgerufen); neue Aufrufe über ArmoryImages.
     * Ohne sie scheiterten die Bewerbungsseiten zwischen den Updates beider Pakete.
     *
     * @deprecated 0.26.0
     */
    public function storeItemIcons(BlizzardApiClient $client, array $items, int $time): array
    {
        return ArmoryImages::storeItemIcons($client, $items, $time);
    }

    /**
     * @deprecated 0.26.0 siehe storeItemIcons()
     */
    public function storeGameIcons(BlizzardApiClient $client, array $classIDs, array $raceIDs, int $time): array
    {
        return ArmoryImages::storeGameIcons($client, $classIDs, $raceIDs, $time);
    }

    /**
     * @deprecated 0.26.0 siehe storeItemIcons()
     */
    public static function markIcons(array $items): array
    {
        return ArmoryImages::markIcons($items);
    }

    /**
     * @deprecated 0.26.0 siehe storeItemIcons()
     */
    public static function gameIconKeys(array $classIDs, array $raceIDs): array
    {
        return ArmoryImages::gameIconKeys($classIDs, $raceIDs);
    }

    /**
     * @deprecated 0.26.0 siehe storeItemIcons()
     */
    public static function getImageTimes(array $keys): array
    {
        return ArmoryImages::getTimes($keys);
    }
}
