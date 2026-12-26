<?php

namespace wcf\system\lootandorder;

use wcf\system\registry\RegistryHandler;
use wcf\system\WCF;
use wcf\util\JSON;

/**
 * Lädt die Rezept-Daten in der Forensprache nach (ab Roster 0.11.0, Cronjob alle 15 Minuten,
 * docs/roster-0.11.0-plan.md §4.3): Name, Beschreibung, hergestellter Gegenstand und Reagenzien aus
 * `/data/wow/recipe/{id}`, danach die Symbole der hergestellten Gegenstände.
 *
 * Namen: je Lauf höchstens BATCH_SIZE Katalogeinträge, gleichzeitig abgerufen. Fällig ist ein Rezept, das ein
 * Gildenmitglied kennt und das noch nicht abgerufen wurde (`pending`), dessen Name in einer anderen Sprache vorliegt
 * (Standardsprache des Forums geändert) oder das Blizzard nicht fand (`notFound`) und dessen letzter Versuch länger
 * als NOT_FOUND_RETRY zurückliegt. Ab 0.22.0 gilt ein Fehler der API nur für das betroffene Rezept: Die übrigen des
 * Laufs werden gespeichert, das fehlerhafte kommt nach ERROR_RETRY_AFTER wieder an die Reihe, verdoppelt je weiterem
 * Fehler in Folge bis ERROR_RETRY_MAX (RefreshBackoff), und immer nach den Rezepten ohne Fehler. Bis 0.21.0 verwarf ein
 * Fehler die Antworten aller 25 Rezepte des Laufs, und der nächste Lauf fragte dieselben 25 ab. Eine Drosselung durch
 * Blizzard beendet den Lauf, auch zwischen den Schritten, und zählt nicht als Fehlversuch. Sind alle Rezepte eines Laufs
 * fehlgeschlagen (Ausfall), entfallen Symbole und Tooltips.
 *
 * Symbole: danach im selben Lauf (sofern das Zeitbudget reicht) höchstens ICON_BATCH_SIZE hergestellte Gegenstände
 * von Rezepten, die ein Gildenmitglied kennt, deren Symbol fehlt oder älter als 29 Tage ist (gleiche Regel und
 * gleicher Speicher wie die Armory, CharacterArmory::storeItemIcons()). Je Gegenstand höchstens ein Versuch je
 * ICON_RETRY, damit ein Gegenstand ohne Symbol bei Blizzard nicht jeden Lauf erneut abgefragt wird und andere nicht
 * verdrängt. Ein Fehler bei den Symbolen ändert die Namen nicht.
 *
 * Tooltips (ab 0.18.0): danach im selben Lauf (sofern das Zeitbudget reicht) höchstens TOOLTIP_BATCH_SIZE hergestellte
 * Gegenstände aus `/data/wow/item/{id}` in der Forensprache, aufbereitet wie die Ausrüstung der Armory
 * (ArmoryData::tooltip() auf `preview_item`). Fällig ist ein Gegenstand ohne Tooltip oder mit einem älter als
 * TOOLTIP_MAX_AGE; je Gegenstand höchstens ein Versuch je ICON_RETRY (wie bei den Symbolen). Ein neuer Abruf des
 * Rezepts (z. B. nach einem Wechsel der Forensprache) verwirft den Tooltip. Ein Fehler hier ändert Namen und Symbole
 * nicht.
 *
 * Der Status des letzten Laufs liegt in der Registry (nur Zeit, Ergebnis, Anzahlen und Fehlertext).
 *
 * @license MIT
 */
final class RecipeRefresh
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_OK = 'ok';

    public const STATUS_NOT_FOUND = 'notFound';

    public const BATCH_SIZE = 25;

    public const ICON_BATCH_SIZE = 25;

    public const TOOLTIP_BATCH_SIZE = 25;

    // Spieldaten ändern sich nur mit Patches; nach 30 Tagen neu (wie die Armory, ProfileRefresh::EXPIRE_AGE)
    public const TOOLTIP_MAX_AGE = 30 * 86400;

    public const NOT_FOUND_RETRY = 7 * 86400;

    public const ICON_RETRY = 86400;

    public const ERROR_RETRY_AFTER = 600;

    public const ERROR_RETRY_MAX = 86400;

    public const TIME_BUDGET = 20;

    public const RESULT_OK = 'ok';

    public const RESULT_ERROR = 'error';

    public const RESULT_NOT_CONFIGURED = 'notConfigured';

    /** ab 0.22.0: Blizzard drosselt den API-Client, Lauf beendet */
    public const RESULT_THROTTLED = 'throttled';

    private const REGISTRY_PACKAGE = 'de.pf90.lootandorder.roster';

    private const REGISTRY_STATUS = 'recipeRefresh';

    private static ?array $status = null;

    /**
     * @param ?BlizzardApiClient $client für Tests mit vorgegebenem HTTP-Client; ohne Angabe der echte
     * @param ?\Closure(): float $clock Sekundenzähler für das Zeitbudget (Tests); ohne Angabe microtime(true)
     * @return array{time: int, result: string, checked: int, updated: int, notFound: int, icons: int, tooltips: int, message: string}
     */
    public static function run(?BlizzardApiClient $client = null, ?int $time = null, ?\Closure $clock = null): array
    {
        $time ??= \TIME_NOW;
        $clock ??= static fn (): float => \microtime(true);
        $status = [
            'time' => $time,
            'result' => self::RESULT_OK,
            'checked' => 0,
            'updated' => 0,
            'notFound' => 0,
            'icons' => 0,
            'tooltips' => 0,
            'message' => '',
        ];

        if ($client === null) {
            if (!BlizzardApiClient::isConfigured()) {
                $status['result'] = self::RESULT_NOT_CONFIGURED;

                return self::saveStatus($status);
            }
            $client = new BlizzardApiClient();
        }

        $start = $clock();
        $locale = CharacterArmory::getLocale();
        $recipeIDs = self::getCandidates($locale, $time, self::BATCH_SIZE);
        if ($recipeIDs !== []) {
            $errors = [];
            try {
                $responses = $client->getRecipes($recipeIDs, $locale, $errors);
            } catch (BlizzardApiException $e) {
                // kein Token oder schon gedrosselt: kein Rezept abgefragt
                return self::saveStatus(self::withError($status, $e));
            }
            foreach ($recipeIDs as $recipeID) {
                $error = $errors[$recipeID] ?? null;
                if ($error !== null) {
                    $status = self::withError($status, $error);
                    if (!$error->isThrottled()) {
                        $status['checked']++;
                        self::saveFailure($recipeID, $time);
                    }
                    continue;
                }
                $status['checked']++;
                if (self::store($recipeID, RecipeData::parse($responses[$recipeID] ?? null, $recipeID), $locale, $time)) {
                    $status['updated']++;
                } else {
                    $status['notFound']++;
                }
            }
            if ($status['result'] === self::RESULT_THROTTLED || \count($errors) === \count($recipeIDs)) {
                return self::saveStatus($status);
            }
        }

        if ($clock() - $start < self::TIME_BUDGET) {
            $itemIDs = self::getIconCandidates($time, self::ICON_BATCH_SIZE);
            if ($itemIDs !== []) {
                self::markIconAttempt($itemIDs, $time);
                $items = [];
                foreach ($itemIDs as $itemID) {
                    $items["item-{$itemID}"] = ['mediaID' => $itemID];
                }
                try {
                    (new CharacterArmory($client))->storeItemIcons($client, $items, $time);
                } catch (BlizzardApiException $e) {
                    if ($e->isThrottled()) {
                        self::markIconAttempt($itemIDs, 0);
                        $status['icons'] = self::countIcons($items, $time);

                        return self::saveStatus(self::withError($status, $e));
                    }
                    // Symbole sind Beiwerk: die Namen bleiben gespeichert, nächster Versuch nach ICON_RETRY
                    $status['message'] = \mb_substr($e->getMessage(), 0, 300);
                }
                $status['icons'] = self::countIcons($items, $time);
            }
        }

        if ($clock() - $start < self::TIME_BUDGET) {
            $itemIDs = self::getTooltipCandidates($locale, $time, self::TOOLTIP_BATCH_SIZE);
            if ($itemIDs !== []) {
                self::markItemAttempt($itemIDs, $time);
                try {
                    $errors = [];
                    $responses = $client->getItems($itemIDs, $locale, $errors);
                    foreach ($itemIDs as $itemID) {
                        if (isset($errors[$itemID])) {
                            // nächster Versuch nach ICON_RETRY, bei einer Drosselung im nächsten Lauf
                            $status['message'] = \mb_substr($errors[$itemID]->getMessage(), 0, 300);
                            if ($errors[$itemID]->isThrottled()) {
                                self::markItemAttempt([$itemID], 0);
                                $status = self::withError($status, $errors[$itemID]);
                            }
                        } elseif (self::storeTooltip($itemID, RecipeData::parseItem($responses[$itemID] ?? null, $itemID), $locale, $time)) {
                            $status['tooltips']++;
                        }
                    }
                } catch (BlizzardApiException $e) {
                    if ($e->isThrottled()) {
                        self::markItemAttempt($itemIDs, 0);
                        $status = self::withError($status, $e);
                    }
                    // Tooltips sind Beiwerk wie die Symbole: nächster Versuch nach ICON_RETRY
                    $status['message'] = \mb_substr($e->getMessage(), 0, 300);
                }
            }
        }

        return self::saveStatus($status);
    }

    /**
     * Status mit Ergebnis und Text eines Fehlers; eine Drosselung überwiegt andere Fehler desselben Laufs.
     */
    private static function withError(array $status, BlizzardApiException $e): array
    {
        if ($status['result'] !== self::RESULT_THROTTLED) {
            $status['result'] = $e->isThrottled() ? self::RESULT_THROTTLED : self::RESULT_ERROR;
            $status['message'] = \mb_substr($e->getMessage(), 0, 300);
        }

        return $status;
    }

    /**
     * Zahl der in diesem Lauf gespeicherten Symbole (ein älteres, das nicht erneuert werden konnte, zählt nicht).
     */
    private static function countIcons(array $items, int $time): int
    {
        return \count(\array_filter(
            CharacterArmory::getImageTimes(\array_keys($items)),
            static fn (int $stored) => $stored === $time
        ));
    }

    /**
     * Zählt einen Fehler der API; Status und bisherige Daten des Rezepts bleiben.
     */
    private static function saveFailure(int $recipeID, int $time): void
    {
        $sql = "UPDATE  wcf1_lootandorder_recipe
                SET     lastAttempt = ?,
                        failures = LEAST(failures + 1, " . RefreshBackoff::MAX_FAILURES . ")
                WHERE   recipeID = ?";
        WCF::getDB()->prepare($sql)->execute([$time, $recipeID]);
    }

    /**
     * Speichert den Tooltip bei allen Rezepten mit diesem Gegenstand in der Sprache, in der ihre Namen vorliegen;
     * false ohne Tooltip (der bisherige bleibt, nächster Versuch nach ICON_RETRY).
     */
    private static function storeTooltip(int $itemID, ?array $tooltip, string $locale, int $time): bool
    {
        if ($tooltip === null) {
            return false;
        }

        $sql = "UPDATE  wcf1_lootandorder_recipe
                SET     craftedItemTooltip = ?,
                        lastItemFetch = ?
                WHERE   craftedItemID = ?
                    AND status = ?
                    AND locale = ?";
        WCF::getDB()->prepare($sql)->execute([JSON::encode($tooltip), $time, $itemID, self::STATUS_OK, $locale]);

        return true;
    }

    /**
     * Speichert das Ergebnis eines Abrufs; liefert false bei 404 oder unbrauchbarer Antwort (`notFound`, der Eintrag
     * behält seinen bisherigen Namen).
     *
     * @param ?array $recipe RecipeData::parse()
     */
    private static function store(int $recipeID, ?array $recipe, string $locale, int $time): bool
    {
        if ($recipe === null) {
            $sql = "UPDATE  wcf1_lootandorder_recipe
                    SET     status = ?,
                            lastAttempt = ?,
                            failures = 0
                    WHERE   recipeID = ?";
            WCF::getDB()->prepare($sql)->execute([self::STATUS_NOT_FOUND, $time, $recipeID]);

            return false;
        }

        $sql = "UPDATE  wcf1_lootandorder_recipe
                SET     name = ?,
                        description = ?,
                        craftedItemID = ?,
                        craftedItemName = ?,
                        craftedQuantity = ?,
                        reagents = ?,
                        isCraftable = ?,
                        locale = ?,
                        status = ?,
                        lastFetch = ?,
                        lastAttempt = ?,
                        failures = 0,
                        craftedItemTooltip = NULL,
                        lastItemFetch = 0,
                        lastItemAttempt = 0
                WHERE   recipeID = ?";
        WCF::getDB()->prepare($sql)->execute([
            $recipe['name'],
            $recipe['description'],
            $recipe['craftedItemID'],
            $recipe['craftedItemName'],
            $recipe['craftedQuantity'],
            JSON::encode($recipe['reagents']),
            $recipe['isCraftable'] ? 1 : 0,
            $locale,
            self::STATUS_OK,
            $time,
            $time,
            $recipeID,
        ]);

        return true;
    }

    /**
     * IDs der fälligen Rezepte in Abrufreihenfolge (Rezepte ohne Fehler zuerst, darin `pending` vor den übrigen, dann der
     * älteste Versuch).
     *
     * @return list<int>
     */
    public static function getCandidates(string $locale, int $time, int $limit): array
    {
        $errorDelay = RefreshBackoff::delaySql('r.failures', self::ERROR_RETRY_AFTER, self::ERROR_RETRY_MAX);
        $sql = "SELECT      r.recipeID
                FROM        wcf1_lootandorder_recipe r
                WHERE       " . self::knownByGuildCondition(BlizzardApiClient::getRegion()) . "
                        AND (
                                r.status = ?
                                OR (r.status = ? AND r.locale <> ?)
                                OR (r.status = ? AND r.lastAttempt < ?)
                            )
                        AND (r.failures = 0 OR r.lastAttempt < ? - {$errorDelay})
                ORDER BY    r.failures > 0, r.status = ? DESC, r.lastAttempt, r.recipeID";
        $statement = WCF::getDB()->prepare($sql, $limit);
        $statement->execute([
            self::STATUS_PENDING,
            self::STATUS_OK,
            $locale,
            self::STATUS_NOT_FOUND,
            $time - self::NOT_FOUND_RETRY,
            $time,
            self::STATUS_PENDING,
        ]);

        return \array_map('intval', $statement->fetchAll(\PDO::FETCH_COLUMN));
    }

    /**
     * IDs der hergestellten Gegenstände, deren Symbol fehlt oder erneuert werden muss (siehe Klassenbeschreibung);
     * fehlende zuerst, dann das älteste.
     *
     * @return list<int>
     */
    public static function getIconCandidates(int $time, int $limit): array
    {
        $sql = "SELECT      r.craftedItemID
                FROM        wcf1_lootandorder_recipe r
                LEFT JOIN   wcf1_lootandorder_armory_image i
                ON          i.imageKey = CONCAT('item-', r.craftedItemID)
                WHERE       r.craftedItemID > 0
                        AND r.status = ?
                        AND " . self::knownByGuildCondition(BlizzardApiClient::getRegion()) . "
                        AND (i.imageKey IS NULL OR i.time < ?)
                GROUP BY    r.craftedItemID
                HAVING      MAX(r.lastIconAttempt) < ?
                ORDER BY    COALESCE(MAX(i.time), 0), MAX(r.lastIconAttempt), r.craftedItemID";
        $statement = WCF::getDB()->prepare($sql, $limit);
        $statement->execute([
            self::STATUS_OK,
            $time - ProfileRefresh::EXPIRE_AGE + CharacterArmory::IMAGE_TTL,
            $time - self::ICON_RETRY,
        ]);

        return \array_map('intval', $statement->fetchAll(\PDO::FETCH_COLUMN));
    }

    /**
     * IDs der hergestellten Gegenstände, deren Tooltip fehlt oder älter als TOOLTIP_MAX_AGE ist (nur Rezepte mit Namen
     * in der Forensprache, siehe Klassenbeschreibung); fehlende zuerst, dann der älteste.
     *
     * @return list<int>
     */
    public static function getTooltipCandidates(string $locale, int $time, int $limit): array
    {
        $sql = "SELECT      r.craftedItemID
                FROM        wcf1_lootandorder_recipe r
                WHERE       r.craftedItemID > 0
                        AND r.status = ?
                        AND r.locale = ?
                        AND " . self::knownByGuildCondition(BlizzardApiClient::getRegion()) . "
                        AND (r.craftedItemTooltip IS NULL OR r.lastItemFetch < ?)
                GROUP BY    r.craftedItemID
                HAVING      MAX(r.lastItemAttempt) < ?
                ORDER BY    MIN(r.lastItemFetch), MAX(r.lastItemAttempt), r.craftedItemID";
        $statement = WCF::getDB()->prepare($sql, $limit);
        $statement->execute([
            self::STATUS_OK,
            $locale,
            $time - self::TOOLTIP_MAX_AGE,
            $time - self::ICON_RETRY,
        ]);

        return \array_map('intval', $statement->fetchAll(\PDO::FETCH_COLUMN));
    }

    /**
     * Fortschritt für die Seite und das ACP: Rezepte, die ein Gildenmitglied kennt (`total`), davon mit Namen in der
     * Forensprache (`loaded`), noch fällige Namen (`pending`, ohne Rücksicht auf Wartezeiten) und hergestellte
     * Gegenstände ohne aktuelles Symbol (`iconsMissing`) und ab 0.18.0 hergestellte Gegenstände ohne Tooltip
     * (`tooltipsMissing`, nur Rezepte mit Namen in der Forensprache).
     *
     * @return array{total: int, loaded: int, pending: int, iconsMissing: int, tooltipsMissing: int}
     */
    public static function getProgress(string $locale, int $time): array
    {
        $sql = "SELECT      COUNT(*) AS total,
                            COALESCE(SUM(r.status = ? AND r.locale = ?), 0) AS loaded,
                            COALESCE(SUM(r.status = ? OR (r.status = ? AND r.locale <> ?)), 0) AS pending
                FROM        wcf1_lootandorder_recipe r
                WHERE       " . self::knownByGuildCondition(BlizzardApiClient::getRegion());
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([
            self::STATUS_OK,
            $locale,
            self::STATUS_PENDING,
            self::STATUS_OK,
            $locale,
        ]);
        $row = $statement->fetchArray();

        $sql = "SELECT      COUNT(DISTINCT r.craftedItemID)
                FROM        wcf1_lootandorder_recipe r
                LEFT JOIN   wcf1_lootandorder_armory_image i
                ON          i.imageKey = CONCAT('item-', r.craftedItemID)
                WHERE       r.craftedItemID > 0
                        AND r.status = ?
                        AND " . self::knownByGuildCondition(BlizzardApiClient::getRegion()) . "
                        AND (i.imageKey IS NULL OR i.time < ?)";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([self::STATUS_OK, $time - ProfileRefresh::EXPIRE_AGE + CharacterArmory::IMAGE_TTL]);
        $iconsMissing = (int)$statement->fetchSingleColumn();

        $sql = "SELECT      COUNT(DISTINCT r.craftedItemID)
                FROM        wcf1_lootandorder_recipe r
                WHERE       r.craftedItemID > 0
                        AND r.status = ?
                        AND r.locale = ?
                        AND r.craftedItemTooltip IS NULL
                        AND " . self::knownByGuildCondition(BlizzardApiClient::getRegion());
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([self::STATUS_OK, $locale]);

        return [
            'total' => (int)$row['total'],
            'loaded' => (int)$row['loaded'],
            'pending' => (int)$row['pending'],
            'iconsMissing' => $iconsMissing,
            'tooltipsMissing' => (int)$statement->fetchSingleColumn(),
        ];
    }

    /**
     * @return array{time: int, result: string, checked: int, updated: int, notFound: int, icons: int, tooltips: int, message: string}|null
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
        // Einträge von vor 0.18.0 haben keine Tooltip-Zahl
        self::$status = \is_array($data) ? $data + ['tooltips' => 0] : null;

        return self::$status;
    }

    /**
     * SQL-Bedingung für Katalogeinträge (Alias `r`), die mindestens ein Gildenmitglied der Region kennt (wie
     * GuildRecipeList). Die Region steht im SQL und wird deshalb geprüft (BlizzardApiClient::getRegion(): eu, us, kr, tw).
     */
    public static function knownByGuildCondition(string $region): string
    {
        if (!\preg_match('~^[a-z]{2}$~', $region)) {
            throw new \InvalidArgumentException("Invalid region '{$region}'");
        }

        return "EXISTS (
                    SELECT  1
                    FROM    wcf1_lootandorder_character_recipe cr
                    INNER JOIN wcf1_lootandorder_character c
                    ON      c.characterID = cr.characterID
                    WHERE   cr.recipeID = r.recipeID
                        AND c.region = '{$region}'
                        AND c.guildRank IS NOT NULL
                )";
    }

    /**
     * @param list<int> $itemIDs
     */
    private static function markIconAttempt(array $itemIDs, int $time): void
    {
        $sql = "UPDATE  wcf1_lootandorder_recipe
                SET     lastIconAttempt = ?
                WHERE   craftedItemID IN (?" . \str_repeat(',?', \count($itemIDs) - 1) . ")";
        WCF::getDB()->prepare($sql)->execute([$time, ...$itemIDs]);
    }

    /**
     * @param list<int> $itemIDs
     */
    private static function markItemAttempt(array $itemIDs, int $time): void
    {
        $sql = "UPDATE  wcf1_lootandorder_recipe
                SET     lastItemAttempt = ?
                WHERE   craftedItemID IN (?" . \str_repeat(',?', \count($itemIDs) - 1) . ")";
        WCF::getDB()->prepare($sql)->execute([$time, ...$itemIDs]);
    }

    private static function saveStatus(array $status): array
    {
        RegistryHandler::getInstance()->set(self::REGISTRY_PACKAGE, self::REGISTRY_STATUS, JSON::encode($status));
        self::$status = $status;

        return $status;
    }
}
