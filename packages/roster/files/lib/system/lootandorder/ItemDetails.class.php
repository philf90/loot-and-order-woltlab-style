<?php

namespace wcf\system\lootandorder;

use wcf\system\flood\FloodControl;
use wcf\system\WCF;
use wcf\util\JSON;

/**
 * Werte (Tooltip) und Symbole der Gegenstände aus dem Verzeichnis (ab Roster 0.32.0). Geholt werden sie nur für Gegenstände, die in einem
 * Beitrag stehen (refreshUsed(), Cronjob) oder gerade im Editor ausgewählt wurden (prepare()), Symbole auch für die Treffer der Suche dort
 * (prepareIcons()); Seitenaufrufe fragen nie bei Blizzard nach.
 *
 * Kennt Blizzard die Werte für Forever nicht (404), bleiben die aus der Ausrüstung (ItemDirectory::importArmory()) oder der Gegenstand
 * steht ohne Werte da; nächster Versuch nach UNKNOWN_RETRY.
 *
 * @license MIT
 */
final class ItemDetails
{
    /** Gegenstände und Symbole je Lauf */
    public const BATCH_SIZE = 25;

    /** Neu, bevor 30 Tage um sind (ProfileRefresh::EXPIRE_AGE) */
    private const MAX_AGE = 28 * 86400;

    private const UNKNOWN_RETRY = 7 * 86400;

    /** Pause nach einem Fehler der API */
    private const RETRY = 3600;

    private const FLOOD_OBJECT_TYPE = 'de.pf90.lootandorder.roster.itemDetails';

    /** So oft kann ein Benutzer in FLOOD_INTERVAL laden lassen (ein Gegenstand oder die Symbole einer Suche); den Rest holt der Cronjob */
    private const FLOOD_LIMIT = 60;

    private const FLOOD_INTERVAL = 'PT10M';

    /**
     * Holt fehlende und ablaufende Werte und Symbole der verlinkten Gegenstände, je höchstens BATCH_SIZE.
     *
     * @param-out ?BlizzardApiException $error Drosselung, sonst der erste Fehler; alles andere ist dann trotzdem gespeichert
     * @return array{tooltips: int, icons: int}
     */
    public static function refreshUsed(BlizzardApiClient $client, int $time, ?BlizzardApiException &$error = null): array
    {
        $used = 'item.itemID IN (' . ItemDirectory::getUsedSql() . ')';
        $sql = "SELECT      item.itemID
                FROM        wcf1_lootandorder_item item
                WHERE       {$used}
                        AND " . self::getDueSql() . "
                        AND item.lastAttempt < ?
                ORDER BY    item.lastFetch, item.itemID";
        $statement = WCF::getDB()->prepare($sql, self::BATCH_SIZE);
        $statement->execute([...self::getDueParameters($time), $time - self::RETRY]);
        $tooltips = self::fetchTooltips($client, \array_map('intval', $statement->fetchAll(\PDO::FETCH_COLUMN)), $time, $error);

        $sql = "SELECT      item.itemID
                FROM        wcf1_lootandorder_item item
                LEFT JOIN   wcf1_lootandorder_armory_image image
                ON          image.imageKey = CONCAT('item-', item.itemID)
                WHERE       {$used}
                        AND (image.imageKey IS NULL OR image.time < ?)
                        AND item.lastIconAttempt < ?
                ORDER BY    COALESCE(image.time, 0), item.itemID";
        $statement = WCF::getDB()->prepare($sql, self::BATCH_SIZE);
        $statement->execute([self::getIconLimit($time), $time - RecipeRefresh::ICON_RETRY]);
        $icons = self::fetchIcons($client, \array_map('intval', $statement->fetchAll(\PDO::FETCH_COLUMN)), $time, $error);

        return ['tooltips' => $tooltips, 'icons' => $icons];
    }

    /**
     * Holt Werte und Symbol eines gerade ausgewählten Gegenstands, wenn sie fehlen oder ablaufen. Fehler bleiben ohne Folgen: Steht der
     * Gegenstand im Beitrag, holt sie refreshUsed().
     */
    public static function prepare(int $itemID, ?BlizzardApiClient $client = null, ?int $time = null): void
    {
        $time ??= \TIME_NOW;
        $sql = "SELECT      " . self::getDueSql() . " AND item.lastAttempt < ? AS needsTooltip,
                            COALESCE(image.time, 0) < ? AND item.lastIconAttempt < ? AS needsIcon
                FROM        wcf1_lootandorder_item item
                LEFT JOIN   wcf1_lootandorder_armory_image image
                ON          image.imageKey = CONCAT('item-', item.itemID)
                WHERE       item.itemID = ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([
            ...self::getDueParameters($time),
            $time - self::RETRY,
            self::getIconLimit($time),
            $time - RecipeRefresh::ICON_RETRY,
            $itemID,
        ]);
        $row = $statement->fetchArray();
        if (!$row || (!$row['needsTooltip'] && !$row['needsIcon']) || !self::isAllowed($client !== null, $time)) {
            return;
        }
        $client ??= new BlizzardApiClient();

        if ($row['needsTooltip']) {
            self::fetchTooltips($client, [$itemID], $time);
        }
        if ($row['needsIcon']) {
            self::fetchIcons($client, [$itemID], $time);
        }
    }

    /**
     * Holt fehlende Symbole der Treffer im Dialog des Editors in einem Zug. Fehler bleiben ohne Folgen.
     *
     * @param non-empty-list<int> $itemIDs
     */
    public static function prepareIcons(array $itemIDs, ?BlizzardApiClient $client = null, ?int $time = null): void
    {
        $time ??= \TIME_NOW;
        $sql = "SELECT      item.itemID
                FROM        wcf1_lootandorder_item item
                LEFT JOIN   wcf1_lootandorder_armory_image image
                ON          image.imageKey = CONCAT('item-', item.itemID)
                WHERE       item.itemID IN (?" . \str_repeat(',?', \count($itemIDs) - 1) . ")
                        AND COALESCE(image.time, 0) < ?
                        AND item.lastIconAttempt < ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([...$itemIDs, self::getIconLimit($time), $time - RecipeRefresh::ICON_RETRY]);
        $missing = \array_map('intval', $statement->fetchAll(\PDO::FETCH_COLUMN));
        if ($missing !== [] && self::isAllowed($client !== null, $time)) {
            self::fetchIcons($client ?? new BlizzardApiClient(), $missing, $time);
        }
    }

    /**
     * Darf der Editor gerade bei Blizzard nachfragen? Nur für angemeldete Benutzer, damit niemand ohne Konto das Kontingent aufbraucht,
     * nicht während einer Drosselung und höchstens FLOOD_LIMIT Mal; zählt den Aufruf.
     */
    private static function isAllowed(bool $hasClient, int $time): bool
    {
        if (!WCF::getUser()->userID || (!$hasClient && (!BlizzardApiClient::isConfigured() || ApiThrottle::getEnd() !== null))) {
            return false;
        }
        $floodControl = FloodControl::getInstance();
        $count = $floodControl->countContent(self::FLOOD_OBJECT_TYPE, new \DateInterval(self::FLOOD_INTERVAL), $time)['count'];
        if ($count >= self::FLOOD_LIMIT) {
            return false;
        }
        $floodControl->registerContent(self::FLOOD_OBJECT_TYPE, $time);

        return true;
    }

    private static function getDueSql(): string
    {
        return "item.lastFetch < IF(item.tooltipSource = ?, ?, ?)";
    }

    /**
     * @return array{string, int, int}
     */
    private static function getDueParameters(int $time): array
    {
        return [ItemDirectory::SOURCE_FOREVER, $time - self::MAX_AGE, $time - self::UNKNOWN_RETRY];
    }

    private static function getIconLimit(int $time): int
    {
        return $time - ProfileRefresh::EXPIRE_AGE + ArmoryImages::CHARACTER_IMAGE_TTL;
    }

    /**
     * @param list<int> $itemIDs
     * @param-out ?BlizzardApiException $error
     * @return int Zahl der gespeicherten Tooltips
     */
    private static function fetchTooltips(BlizzardApiClient $client, array $itemIDs, int $time, ?BlizzardApiException &$error = null): int
    {
        $error = null;
        if ($itemIDs === []) {
            return 0;
        }

        $attempt = WCF::getDB()->prepare("UPDATE wcf1_lootandorder_item SET lastAttempt = ? WHERE itemID = ?");
        foreach ($itemIDs as $itemID) {
            $attempt->execute([$time, $itemID]);
        }
        $errors = [];
        try {
            $responses = $client->getItems($itemIDs, CharacterArmory::getLocale(), $errors);
        } catch (BlizzardApiException $e) {
            $responses = [];
            $errors = \array_fill_keys($itemIDs, $e);
        }

        $found = WCF::getDB()->prepare(
            "UPDATE wcf1_lootandorder_item SET tooltip = ?, tooltipSource = ?, quality = ?, lastFetch = ? WHERE itemID = ?"
        );
        $unknown = WCF::getDB()->prepare("UPDATE wcf1_lootandorder_item SET lastFetch = ? WHERE itemID = ?");
        $count = 0;
        foreach ($itemIDs as $itemID) {
            if (isset($errors[$itemID])) {
                if ($errors[$itemID]->isThrottled()) {
                    $attempt->execute([0, $itemID]);
                }
                continue;
            }
            $tooltip = RecipeData::parseItem($responses[$itemID] ?? null, $itemID);
            if ($tooltip === null) {
                $unknown->execute([$time, $itemID]);
                continue;
            }
            $quality = $tooltip['quality'] ?? null;
            $found->execute([
                JSON::encode($tooltip),
                ItemDirectory::SOURCE_FOREVER,
                \in_array($quality, ArmoryData::QUALITIES, true) ? $quality : '',
                $time,
                $itemID,
            ]);
            $count++;
        }
        if ($errors !== []) {
            $error = BlizzardApiClient::getMainError($errors);
        }

        return $count;
    }

    /**
     * @param list<int> $itemIDs
     * @param ?BlizzardApiException $error Fehler des vorigen Schritts; eine Drosselung verhindert den Abruf und bleibt stehen
     * @param-out ?BlizzardApiException $error
     * @return int Zahl der gespeicherten Symbole
     */
    private static function fetchIcons(BlizzardApiClient $client, array $itemIDs, int $time, ?BlizzardApiException &$error = null): int
    {
        if ($itemIDs === [] || $error?->isThrottled()) {
            return 0;
        }

        $attempt = WCF::getDB()->prepare("UPDATE wcf1_lootandorder_item SET lastIconAttempt = ? WHERE itemID = ?");
        foreach ($itemIDs as $itemID) {
            $attempt->execute([$time, $itemID]);
        }
        try {
            ArmoryImages::storeItemIcons($client, \array_map(static fn (int $itemID) => ['mediaID' => $itemID], $itemIDs), $time);
        } catch (BlizzardApiException $e) {
            if ($e->isThrottled()) {
                foreach ($itemIDs as $itemID) {
                    $attempt->execute([0, $itemID]);
                }
            }
            if ($error === null || $e->isThrottled()) {
                $error = $e;
            }
        }
        $times = ArmoryImages::getTimes(\array_map(static fn (int $itemID) => "item-{$itemID}", $itemIDs));

        return \count(\array_filter($times, static fn (int $stored) => $stored === $time));
    }
}
