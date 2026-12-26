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

    public const IMAGE_TTL = 86400;

    /**
     * Dateinamen der Volks-Symbole auf Blizzards Bildserver (Verzeichnis der Klassensymbole). Die API liefert keine
     * Volks-Symbole; die Namen folgen der Benennung der Spieldateien und wurden 2026-12-11 unter `forever-eu/icons/56/`
     * einzeln geprüft (HTTP 200). Ohne Symbol (HTTP 403 für alle geprüften Namen): 4 Nachtelf, 95 und 96
     * Himmelsgeborene; dort zeigt die Seite nur den Text. Weibliche Varianten fehlen dort (`race_orc_female` 403).
     */
    public const RACE_ICONS = [
        1 => 'race_human_male.jpg',
        2 => 'race_orc_male.jpg',
        3 => 'race_dwarf_male.jpg',
        5 => 'race_undead_male.jpg',
        6 => 'race_tauren_male.jpg',
        7 => 'race_gnome_male.jpg',
        8 => 'race_troll_male.jpg',
    ];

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
        $this->lastError = null;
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
            $data['items'] = $this->storeItemIcons($client, $data['items'], $time);
        } catch (BlizzardApiException) {
            $data['items'] = self::markIcons($data['items']);
        }
        try {
            $this->storeCharacterImages($client, $character->characterID, $data['media'], $time);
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

        return self::STATUS_OK;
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
     * Schlüssel lokal gespeicherter Bilder: „character-<id>-avatar“, „character-<id>-main“, „item-<mediaID>“, ab 0.8.4
     * „class-<Klassen-ID>“ und „race-<Volk-ID>“, ab 0.20.0 „spec-<Spezialisierungs-ID>“, ab 0.25.0
     * „prof-<Berufs-ID>“ (storeGameIcons()).
     */
    public static function isValidImageKey(string $key): bool
    {
        return (bool)\preg_match(
            '~^(?:character-[1-9]\d{0,9}-(?:avatar|main)|item-[1-9]\d{0,9}|(?:class|race|spec|prof)-[1-9]\d{0,2})$~',
            $key
        );
    }

    /**
     * Gespeichertes Bild oder null.
     *
     * @return array{characterID: ?int, mimeType: string, data: string, time: int}|null
     */
    public static function getImage(string $key): ?array
    {
        if (!self::isValidImageKey($key)) {
            return null;
        }
        $sql = "SELECT  characterID, mimeType, data, time
                FROM    wcf1_lootandorder_armory_image
                WHERE   imageKey = ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$key]);
        $row = $statement->fetchArray();
        if ($row === false || !\is_string($row['data']) || $row['data'] === '') {
            return null;
        }

        return [
            'characterID' => $row['characterID'] !== null ? (int)$row['characterID'] : null,
            'mimeType' => (string)$row['mimeType'],
            'data' => $row['data'],
            'time' => (int)$row['time'],
        ];
    }

    /**
     * Zeitpunkte der gespeicherten Bilder je Schlüssel (für die Anzeige: Bild vorhanden, Cache-Parameter der Adresse).
     *
     * @param list<string> $keys
     * @return array<string, int>
     */
    public static function getImageTimes(array $keys): array
    {
        $keys = \array_values(\array_filter($keys, self::isValidImageKey(...)));
        if ($keys === []) {
            return [];
        }
        $sql = "SELECT  imageKey, time
                FROM    wcf1_lootandorder_armory_image
                WHERE   imageKey IN (?" . \str_repeat(',?', \count($keys) - 1) . ")";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute($keys);

        return \array_map('intval', $statement->fetchMap('imageKey', 'time'));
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
     * Item-Symbole, die noch nicht (oder vor über 30 Tagen) gespeichert wurden, abrufen und speichern; setzt
     * `hasIcon` je Item. Öffentlich seit 0.8.3 (Armory der Bewerbungen; Symbole sind nicht personenbezogen und liegen
     * für alle in der Roster-Tabelle). Ab 0.22.0 hält ein fehlerhaftes Symbol die übrigen nicht auf: Alle gelieferten
     * werden gespeichert, erst danach wirft die Methode den Fehler.
     *
     * @param array<string, array> $items
     * @return array<string, array>
     */
    public function storeItemIcons(BlizzardApiClient $client, array $items, int $time): array
    {
        $mediaIDs = \array_values(\array_unique(\array_filter(\array_map(
            static fn (array $item) => $item['mediaID'] ?? null,
            $items
        ))));
        $known = self::getImageTimes(\array_map(static fn (int $id) => "item-{$id}", $mediaIDs));
        $missing = \array_values(\array_filter(
            $mediaIDs,
            static fn (int $id) => ($known["item-{$id}"] ?? 0) < $time - ProfileRefresh::EXPIRE_AGE + self::IMAGE_TTL
        ));

        if ($missing !== []) {
            $urls = $errors = $imageErrors = [];
            foreach ($client->getItemMedia($missing, $errors) as $mediaID => $media) {
                $icon = ArmoryData::itemIcon($media);
                if ($icon !== null) {
                    $urls[$mediaID] = $icon['url'];
                }
            }
            // nach einer Drosselung beim Abruf der Medien wirft downloadImages() sofort, ohne Anfrage
            $images = $urls !== [] ? $client->downloadImages(\array_values($urls), $imageErrors) : [];
            foreach ($urls as $mediaID => $url) {
                if (($image = $images[$url] ?? null) !== null) {
                    self::saveImage("item-{$mediaID}", null, $image, $time);
                    $known["item-{$mediaID}"] = $time;
                }
            }
            if ($errors !== [] || $imageErrors !== []) {
                throw BlizzardApiClient::getMainError(\array_merge(\array_values($errors), \array_values($imageErrors)));
            }
        }

        return self::markIcons($items, $known);
    }

    /**
     * Bildschlüssel der Klassen- und Volks-Symbole (Völker nur mit bekanntem Symbol, RACE_ICONS). Seit 0.8.4; ab 0.20.0
     * auch der Spezialisierungs-Symbole (nur bekannte Spezialisierungen, GameData::isSpecialization()), ab 0.25.0 der
     * Berufs-Symbole (nur bekannte Berufe, GameData::isKnownProfession()).
     *
     * @param list<int> $classIDs
     * @param list<int> $raceIDs
     * @param list<int> $specializationIDs
     * @param list<int> $professionIDs
     * @return list<string>
     */
    public static function gameIconKeys(
        array $classIDs,
        array $raceIDs,
        array $specializationIDs = [],
        array $professionIDs = []
    ): array {
        $keys = [];
        foreach (self::positiveIDs($classIDs) as $classID) {
            $keys[] = "class-{$classID}";
        }
        foreach (self::positiveIDs($raceIDs) as $raceID) {
            if (isset(self::RACE_ICONS[$raceID])) {
                $keys[] = "race-{$raceID}";
            }
        }
        foreach (self::specializationIconIDs($specializationIDs) as $specializationID) {
            $keys[] = "spec-{$specializationID}";
        }
        foreach (self::professionIconIDs($professionIDs) as $professionID) {
            $keys[] = "prof-{$professionID}";
        }

        return $keys;
    }

    /**
     * Klassen- und Volks-Symbole, die noch nicht (oder vor über 30 Tagen) gespeichert wurden, abrufen und speichern
     * (wie storeItemIcons(); nicht personenbezogen, für alle ausgeliefert). Klassen über die API
     * (getPlayableClassMedia()), Völker mit dem Dateinamen aus RACE_ICONS im Verzeichnis eines Klassensymbols
     * (ArmoryData::siblingIconUrl()). Seit 0.8.4. Ab 0.20.0 auch Spezialisierungs-Symbole über die API
     * (getPlayableSpecializationMedia()); der Parameter steht hinten, damit bestehende Aufrufe (Bewerbungspaket)
     * unverändert gelten. Ab 0.25.0 ebenso Berufs-Symbole (getProfessionMedia()).
     *
     * @param list<int> $classIDs
     * @param list<int> $raceIDs
     * @param list<int> $specializationIDs
     * @param list<int> $professionIDs
     * @return array<string, int> Zeitpunkte je Bildschlüssel (gespeicherte Symbole)
     */
    public function storeGameIcons(
        BlizzardApiClient $client,
        array $classIDs,
        array $raceIDs,
        int $time,
        array $specializationIDs = [],
        array $professionIDs = []
    ): array {
        $classIDs = self::positiveIDs($classIDs);
        $known = self::getImageTimes(self::gameIconKeys($classIDs, $raceIDs, $specializationIDs, $professionIDs));
        $stale = static fn (string $key): bool
            => ($known[$key] ?? 0) < $time - ProfileRefresh::EXPIRE_AGE + self::IMAGE_TTL;
        $classes = \array_values(\array_filter($classIDs, static fn (int $id) => $stale("class-{$id}")));
        $races = \array_values(\array_filter(
            self::positiveIDs($raceIDs),
            static fn (int $id) => isset(self::RACE_ICONS[$id]) && $stale("race-{$id}")
        ));
        $specializations = \array_values(\array_filter(
            self::specializationIconIDs($specializationIDs),
            static fn (int $id) => $stale("spec-{$id}")
        ));
        $professions = \array_values(\array_filter(
            self::professionIconIDs($professionIDs),
            static fn (int $id) => $stale("prof-{$id}")
        ));
        if ($classes === [] && $races === [] && $specializations === [] && $professions === []) {
            return $known;
        }

        // Völker brauchen das Verzeichnis eines Klassensymbols; sind alle Klassensymbole aktuell, eine Klasse abfragen
        $urls = [];
        if ($classes !== [] || $races !== []) {
            $base = null;
            foreach ($client->getPlayableClassMedia($classes !== [] ? $classes : [$classIDs[0] ?? 1]) as $classID => $media) {
                $icon = ArmoryData::itemIcon($media);
                if ($icon === null) {
                    continue;
                }
                $base ??= $icon['url'];
                if (\in_array($classID, $classes, true)) {
                    $urls["class-{$classID}"] = $icon['url'];
                }
            }
            if ($base !== null) {
                foreach ($races as $raceID) {
                    $url = ArmoryData::siblingIconUrl($base, self::RACE_ICONS[$raceID]);
                    if ($url !== null) {
                        $urls["race-{$raceID}"] = $url;
                    }
                }
            }
        }
        // Spezialisierungen (ab 0.20.0): Waffen/Meucheln und Heilig (Paladin/Priester) haben in WoW Forever dieselbe
        // Datei (geprüft 2026-12-18); downloadImages() lädt jede Adresse nur einmal
        if ($specializations !== []) {
            foreach ($client->getPlayableSpecializationMedia($specializations) as $specializationID => $media) {
                $icon = ArmoryData::itemIcon($media);
                if ($icon !== null) {
                    $urls["spec-{$specializationID}"] = $icon['url'];
                }
            }
        }
        // Berufe (ab 0.25.0)
        if ($professions !== []) {
            foreach ($client->getProfessionMedia($professions) as $professionID => $media) {
                $icon = ArmoryData::itemIcon($media);
                if ($icon !== null) {
                    $urls["prof-{$professionID}"] = $icon['url'];
                }
            }
        }
        if ($urls === []) {
            return $known;
        }

        $images = $client->downloadImages(\array_values($urls));
        foreach ($urls as $key => $url) {
            if (($image = $images[$url] ?? null) !== null) {
                self::saveImage($key, null, $image, $time);
                $known[$key] = $time;
            }
        }

        return $known;
    }

    /**
     * Bekannte Spezialisierungs-IDs ohne Doppelte (ab 0.20.0).
     *
     * @param list<mixed> $ids
     * @return list<int>
     */
    private static function specializationIconIDs(array $ids): array
    {
        return \array_values(\array_filter(self::positiveIDs($ids), GameData::isSpecialization(...)));
    }

    /**
     * Bekannte Berufs-IDs ohne Doppelte (ab 0.25.0).
     *
     * @param list<mixed> $ids
     * @return list<int>
     */
    private static function professionIconIDs(array $ids): array
    {
        return \array_values(\array_filter(self::positiveIDs($ids), GameData::isKnownProfession(...)));
    }

    /**
     * @param list<mixed> $ids
     * @return list<int>
     */
    private static function positiveIDs(array $ids): array
    {
        return \array_values(\array_unique(\array_filter(
            \array_map(static fn ($id) => \is_int($id) ? $id : (int)$id, $ids),
            static fn (int $id) => $id > 0 && $id < 1000
        )));
    }

    /**
     * Setzt `hasIcon` je Item nach den gespeicherten Symbolen (öffentlich seit 0.8.3).
     *
     * @param array<string, array> $items
     * @param ?array<string, int> $known Zeitpunkte je Bildschlüssel; null = aus der Datenbank lesen
     * @return array<string, array>
     */
    public static function markIcons(array $items, ?array $known = null): array
    {
        $known ??= self::getImageTimes(\array_values(\array_filter(\array_map(
            static fn (array $item) => isset($item['mediaID']) ? "item-{$item['mediaID']}" : null,
            $items
        ))));
        foreach ($items as $slot => $item) {
            $items[$slot]['hasIcon'] = isset($item['mediaID'], $known["item-{$item['mediaID']}"]);
        }

        return $items;
    }

    /**
     * Avatar und Ganzkörperbild speichern, wenn sie fehlen oder älter als IMAGE_TTL sind.
     *
     * @param array{avatar: ?string, main: ?string} $media
     */
    private function storeCharacterImages(BlizzardApiClient $client, int $characterID, array $media, int $time): void
    {
        $known = self::getImageTimes(["character-{$characterID}-avatar", "character-{$characterID}-main"]);
        $urls = [];
        foreach (['avatar', 'main'] as $type) {
            $url = $media[$type] ?? null;
            if ($url !== null && ($known["character-{$characterID}-{$type}"] ?? 0) < $time - self::IMAGE_TTL) {
                $urls[$type] = $url;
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
            self::saveImage("character-{$characterID}-{$type}", $characterID, $image, $time);
        }
    }

    /**
     * @param array{data: string, mimeType: string} $image
     */
    private static function saveImage(string $key, ?int $characterID, array $image, int $time): void
    {
        $sql = "INSERT INTO wcf1_lootandorder_armory_image
                            (imageKey, characterID, mimeType, data, time)
                VALUES      (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                            characterID = VALUES(characterID),
                            mimeType = VALUES(mimeType),
                            data = VALUES(data),
                            time = VALUES(time)";
        WCF::getDB()->prepare($sql)->execute([$key, $characterID, $image['mimeType'], $image['data'], $time]);
    }

    /**
     * Besitzer (verknüpfter Benutzer) eines Charakters oder null.
     */
    public static function getOwnerUserID(int $characterID): ?int
    {
        return CharacterStore::getOwnerUserID($characterID);
    }
}
