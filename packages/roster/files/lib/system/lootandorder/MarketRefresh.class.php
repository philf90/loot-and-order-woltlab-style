<?php

namespace wcf\system\lootandorder;

use wcf\system\WCF;
use wcf\util\JSON;

/**
 * Holt die Preise des Auktionshauses für Werkbank und Box „Marktpreise“ (ab Roster 0.30.0, docs/roster-0.30.0-plan.md, Cronjob alle
 * 15 Minuten).
 *
 * Ein Auktionshaus besteht aus zwei Listen (Einzelstücke und Handelswaren); ein Rezept braucht meist beide. Beide werden mit
 * `If-Modified-Since` abgefragt; Blizzard erneuert sie etwa stündlich und antwortet dazwischen mit HTTP 304 ohne Inhalt. Hat sich
 * eine geändert, werden beide gelesen. Ändern sich Rezepte der Gilde, Sprache oder Einstellungen (`basis`), wird ohne die Bedingung
 * abgefragt, weil dann andere Gegenstände zählen.
 *
 * Gespeichert werden die Preise aller angebotenen Gegenstände (lootandorder_market_item; bis 0.30.0 nur Material und Waren der Box) und
 * je Rezept das Ergebnis (lootandorder_recipe_value), damit die Werkbank danach sortieren kann. Der bisherige Stand wird erst ersetzt,
 * wenn beide Listen vollständig gelesen sind; nach ProfileRefresh::EXPIRE_AGE ohne neuen entfällt er. Ebenso lange bleibt ein Gegenstand
 * ohne Angebot gespeichert, damit Name und Symbol nicht jedes Mal neu geholt werden.
 *
 * Danach im selben Lauf fehlende Namen (MarketItemNames) und höchstens ICON_BATCH_SIZE fehlende oder ablaufende Symbole, je Gegenstand
 * ein Versuch am Tag (wie RecipeRefresh), Material und Waren der Box zuerst.
 *
 * `dataTime` ist der Stand bei Blizzard (der ältere beider Listen), 0 = noch keine Preise; `auctions` die Zahl der dabei gelesenen
 * Angebote.
 *
 * @method static array{time: int, result: string, message: string, auctions: int, icons: int, dataTime: int, houseID: int, houseName: string, basis: string, nameBasis: string, modified: list<?int>}|null getStatus()
 *
 * @license MIT
 */
final class MarketRefresh
{
    use TStoredStatus;

    public const RESULT_OK = 'ok';

    public const RESULT_ERROR = 'error';

    public const RESULT_NOT_CONFIGURED = 'notConfigured';

    public const RESULT_THROTTLED = 'throttled';

    public const ICON_BATCH_SIZE = 25;

    /** Ab diesem Alter weisen die Seiten auf den Stand hin */
    public const STALE_AGE = 3 * 3600;

    /** Höchstens so viele Waren in der Box */
    public const MAX_BOX_ITEMS = 10;

    private const DEFAULT_HOUSE = 114;

    private const DEFAULT_BOX_ITEMS = '2842, 3577, 3859, 4306, 2450';

    /** Bei Änderungen am gespeicherten Umfang erhöhen: Der erste Lauf nach dem Update fragt dann ohne Bedingung ab */
    private const DATA_VERSION = 2;

    private const STORE_BATCH = 500;

    private const REGISTRY_STATUS = 'marketRefresh';

    /**
     * @param ?BlizzardApiClient $client für Tests mit vorgegebenem HTTP-Client; ohne Angabe der echte
     */
    public static function run(?BlizzardApiClient $client = null, ?int $time = null): array
    {
        $time ??= \TIME_NOW;
        $status = [
            'time' => $time,
            'result' => self::RESULT_OK,
            'message' => '',
            'icons' => 0,
        ] + (self::getStatus() ?? []) + self::getStatusDefaults();

        if ($status['dataTime'] !== 0 && $status['dataTime'] < $time - ProfileRefresh::EXPIRE_AGE) {
            WCF::getDB()->prepare("DELETE FROM wcf1_lootandorder_market_item")->execute();
            WCF::getDB()->prepare("DELETE FROM wcf1_lootandorder_recipe_value")->execute();
            $status = self::getStatusDefaults() + $status;
        }

        if ($client === null) {
            if (!BlizzardApiClient::isConfigured()) {
                return self::storeStatus(['result' => self::RESULT_NOT_CONFIGURED] + $status);
            }
            $client = new BlizzardApiClient();
        }

        try {
            $status = self::refreshPrices($client, $status, $time);
            $nameBasis = self::getNameBasis($client);
            if ($status['nameBasis'] !== $nameBasis) {
                MarketItemNames::invalidate();
                $status['nameBasis'] = $nameBasis;
            }
            $nameError = null;
            try {
                MarketItemNames::refresh($client, $time);
            } catch (BlizzardApiException $e) {
                if ($e->isThrottled()) {
                    throw $e;
                }
                // Symbole hängen nicht an den Namen
                $nameError = $e;
            }
            $status['icons'] = self::refreshIcons($client, $time);
            if ($nameError !== null) {
                throw $nameError;
            }
        } catch (BlizzardApiException $e) {
            $status['result'] = $e->isThrottled() ? self::RESULT_THROTTLED : self::RESULT_ERROR;
            $status['message'] = \mb_substr($e->getMessage(), 0, 300);
        }

        return self::storeStatus($status);
    }

    private static function refreshPrices(BlizzardApiClient $client, array $status, int $time): array
    {
        $recipes = self::getRecipes();
        $boxItemIDs = self::getBoxItemIDs();
        $items = self::getItems($recipes, $boxItemIDs);

        $locale = CharacterArmory::getLocale();
        $houseID = self::getHouseID();
        $basis = \hash('sha256', JSON::encode([
            self::DATA_VERSION,
            $client->getApiBaseUrl(),
            BlizzardApiClient::getDynamicNamespace(),
            RulesetStatus::getRulesetID(),
            $houseID,
            $locale,
            $boxItemIDs,
            $recipes,
        ]));
        $modified = $status['basis'] === $basis ? $status['modified'] : [null, null];

        $itemIDs = \array_values(\array_unique([...\array_keys($items), ...\array_column($recipes, 'craftedItemID')]));
        $lists = [];
        foreach ([false, true] as $i => $commodities) {
            // ist die erste Liste neu, wird auch die zweite gelesen
            $lists[$i] = $client->readAuctions(
                RulesetStatus::getRulesetID(),
                $houseID,
                $commodities,
                $itemIDs,
                $locale,
                ($lists[0] ?? null) === null ? $modified[$i] : null
            );
        }
        if ($lists === [null, null]) {
            return $status;
        }
        $lists[0] ??= $client->readAuctions(RulesetStatus::getRulesetID(), $houseID, false, $itemIDs, $locale);
        \assert($lists[0] !== null && $lists[1] !== null);

        $count = $lists[0]['reader']->getCount() + $lists[1]['reader']->getCount();
        if ($count === 0) {
            throw new BlizzardApiException("Auction house {$houseID} has no auctions");
        }

        $items = self::addNames($client, $items, $locale, $status['basis'] === $basis);
        // ein Gegenstand steht nur in einer der beiden Listen (docs/blizzard-api-forever.md §13)
        self::store(
            $recipes,
            $items,
            $lists[0]['reader']->getListings() + $lists[1]['reader']->getListings(),
            new MarketPrices($lists[0]['reader']->getOffers(), $lists[1]['reader']->getOffers()),
            $time
        );

        $modified = [$lists[0]['lastModified'], $lists[1]['lastModified']];

        return [
            'auctions' => $count,
            'dataTime' => \min($modified[0] ?? $time, $modified[1] ?? $time),
            'houseID' => $houseID,
            'houseName' => \mb_substr($lists[0]['reader']->getHouseName() ?? '', 0, 100),
            'basis' => $basis,
            'modified' => $modified,
        ] + $status;
    }

    /**
     * Wovon die Namen der Gegenstände abhängen; bei einer Änderung holt MarketItemNames alle neu.
     */
    private static function getNameBasis(BlizzardApiClient $client): string
    {
        return \hash('sha256', JSON::encode([
            $client->getApiBaseUrl(),
            BlizzardApiClient::getStaticNamespace(),
            CharacterArmory::getLocale(),
        ]));
    }

    /**
     * Herstellbare Rezepte der Gilde mit bekannten Reagenzien.
     *
     * @return list<array{recipeID: int, craftedItemID: int, craftedQuantity: int, reagents: list<array{id: int, name: string, quantity: int}>}>
     */
    private static function getRecipes(): array
    {
        $sql = "SELECT      r.recipeID, r.craftedItemID, r.craftedQuantity, r.reagents
                FROM        wcf1_lootandorder_recipe r
                WHERE       r.isCraftable = ?
                        AND r.status = ?
                        AND " . RecipeRefresh::knownByGuildCondition(BlizzardApiClient::getRegion()) . "
                ORDER BY    r.recipeID";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([1, RecipeRefresh::STATUS_OK]);

        $recipes = [];
        while ($row = $statement->fetchArray()) {
            $recipes[] = [
                'recipeID' => (int)$row['recipeID'],
                'craftedItemID' => (int)$row['craftedItemID'],
                'craftedQuantity' => (int)$row['craftedQuantity'],
                'reagents' => JSON::decode((string)$row['reagents']),
            ];
        }

        return $recipes;
    }

    /**
     * Gegenstände, die auch ohne Angebot gespeichert werden: Material mit Namen und Zahl der Rezepte, dazu die Waren der Box (Name '' = nicht aus Rezepten bekannt).
     *
     * @param list<int> $boxItemIDs
     * @return array<int, array{name: string, recipeCount: int}>
     */
    private static function getItems(array $recipes, array $boxItemIDs): array
    {
        $items = [];
        foreach ($recipes as $recipe) {
            // ein Material zählt je Rezept einmal
            foreach (\array_column($recipe['reagents'], 'name', 'id') as $itemID => $name) {
                $items[$itemID] ??= ['name' => $name, 'recipeCount' => 0];
                $items[$itemID]['recipeCount']++;
            }
        }
        foreach ($boxItemIDs as $itemID) {
            $items[$itemID] ??= ['name' => '', 'recipeCount' => 0];
        }

        return $items;
    }

    /**
     * Ergänzt die Namen der Waren der Box, die in keinem Rezept vorkommen. Ein Fehler hält die Preise nicht auf; ohne Namen fehlt die
     * Ware in der Box, bis der nächste Lauf mit neuen Preisen ihn holt.
     *
     * @param array<int, array{name: string, recipeCount: int}> $items
     * @param bool $useStored ob die gespeicherten Namen zu Sprache und Einstellungen passen
     * @return array<int, array{name: string, recipeCount: int}>
     */
    private static function addNames(BlizzardApiClient $client, array $items, string $locale, bool $useStored): array
    {
        $missing = \array_keys(\array_filter($items, static fn (array $item) => $item['name'] === ''));
        if ($useStored) {
            foreach (\array_filter(self::getStoredNames($missing), static fn (string $name) => $name !== '') as $itemID => $name) {
                $items[$itemID]['name'] = $name;
            }
            $missing = \array_values(\array_filter($missing, static fn (int $itemID) => $items[$itemID]['name'] === ''));
        }
        if ($missing !== []) {
            $errors = [];
            foreach ($client->getItems($missing, $locale, $errors) as $itemID => $response) {
                $items[$itemID]['name'] = \mb_substr(ArmoryData::cleanText($response['name'] ?? null) ?? '', 0, RecipeData::NAME_LENGTH);
            }
        }

        return $items;
    }

    /**
     * @param list<int> $itemIDs
     * @return array<int, string>
     */
    private static function getStoredNames(array $itemIDs): array
    {
        if ($itemIDs === []) {
            return [];
        }
        $sql = "SELECT  itemID, name
                FROM    wcf1_lootandorder_market_item
                WHERE   itemID IN (?" . \str_repeat(',?', \count($itemIDs) - 1) . ")";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute($itemIDs);

        return $statement->fetchMap('itemID', 'name');
    }

    /**
     * @param array<int, array{name: string, recipeCount: int}> $items Material und Waren der Box
     * @param array<int, array{price: ?int, quantity: int, variantPrice: ?int, variantQuantity: int}> $listings
     */
    private static function store(array $recipes, array $items, array $listings, MarketPrices $prices, int $time): void
    {
        $db = WCF::getDB();
        $db->beginTransaction();
        try {
            $sql = "UPDATE  wcf1_lootandorder_market_item
                    SET     recipeCount = 0, price = NULL, quantity = 0, variantPrice = NULL, variantQuantity = 0";
            $db->prepare($sql)->execute();

            // Name, Qualität und Zeitpunkte bleiben bei vorhandenen Gegenständen
            $rows = [];
            foreach ($items + $listings as $itemID => $_) {
                $rows[] = [
                    $itemID,
                    $items[$itemID]['name'] ?? '',
                    $items[$itemID]['recipeCount'] ?? 0,
                    $listings[$itemID]['price'] ?? null,
                    $listings[$itemID]['quantity'] ?? 0,
                    $listings[$itemID]['variantPrice'] ?? null,
                    $listings[$itemID]['variantQuantity'] ?? 0,
                    $time,
                ];
            }
            foreach (\array_chunk($rows, self::STORE_BATCH) as $batch) {
                $sql = "INSERT INTO wcf1_lootandorder_market_item
                                    (itemID, name, recipeCount, price, quantity, variantPrice, variantQuantity, lastSeen)
                        VALUES      (?, ?, ?, ?, ?, ?, ?, ?)" . \str_repeat(', (?, ?, ?, ?, ?, ?, ?, ?)', \count($batch) - 1) . "
                        ON DUPLICATE KEY UPDATE
                                    name = IF(VALUES(name) <> '', VALUES(name), name),
                                    recipeCount = VALUES(recipeCount),
                                    price = VALUES(price),
                                    quantity = VALUES(quantity),
                                    variantPrice = VALUES(variantPrice),
                                    variantQuantity = VALUES(variantQuantity),
                                    lastSeen = VALUES(lastSeen)";
                $db->prepare($sql)->execute(\array_merge(...$batch));
            }
            $db->prepare("DELETE FROM wcf1_lootandorder_market_item WHERE lastSeen < ?")->execute([$time - ProfileRefresh::EXPIRE_AGE]);

            $db->prepare("DELETE FROM wcf1_lootandorder_recipe_value")->execute();
            $sql = "INSERT INTO wcf1_lootandorder_recipe_value
                                (recipeID, materialCost, marketPrice, difference, offers)
                    VALUES      (?, ?, ?, ?, ?)";
            $statement = $db->prepare($sql);
            foreach ($recipes as $recipe) {
                $value = $prices->getRecipeValue($recipe['reagents'], $recipe['craftedItemID'], $recipe['craftedQuantity']);
                $statement->execute([$recipe['recipeID'], ...\array_values($value)]);
            }
            $db->commitTransaction();
        } catch (\Throwable $e) {
            $db->rollBackTransaction();

            throw $e;
        }
    }

    /**
     * Holt fehlende oder ablaufende Symbole und liefert ihre Zahl.
     */
    private static function refreshIcons(BlizzardApiClient $client, int $time): int
    {
        $boxItemIDs = self::getBoxItemIDs();
        $sql = "SELECT      item.itemID
                FROM        wcf1_lootandorder_market_item item
                LEFT JOIN   wcf1_lootandorder_armory_image image
                ON          image.imageKey = CONCAT('item-', item.itemID)
                WHERE       (image.imageKey IS NULL OR image.time < ?)
                        AND item.lastIconAttempt < ?
                ORDER BY    COALESCE(image.time, 0), item.itemID IN (?" . \str_repeat(',?', \count($boxItemIDs)) . ") DESC, item.recipeCount DESC,
                            item.quantity + item.variantQuantity DESC, item.itemID";
        $statement = WCF::getDB()->prepare($sql, self::ICON_BATCH_SIZE);
        $statement->execute([
            $time - ProfileRefresh::EXPIRE_AGE + ArmoryImages::CHARACTER_IMAGE_TTL,
            $time - RecipeRefresh::ICON_RETRY,
            0,
            ...$boxItemIDs,
        ]);
        $itemIDs = \array_map('intval', $statement->fetchAll(\PDO::FETCH_COLUMN));
        if ($itemIDs === []) {
            return 0;
        }

        self::markIconAttempt($itemIDs, $time);
        try {
            ArmoryImages::storeItemIcons($client, \array_map(static fn (int $itemID) => ['mediaID' => $itemID], $itemIDs), $time);
        } catch (BlizzardApiException $e) {
            if ($e->isThrottled()) {
                self::markIconAttempt($itemIDs, 0);
            }

            throw $e;
        }

        return \count(ArmoryImages::getTimes(\array_map(static fn (int $itemID) => "item-{$itemID}", $itemIDs)));
    }

    /**
     * @param non-empty-list<int> $itemIDs
     */
    private static function markIconAttempt(array $itemIDs, int $time): void
    {
        $sql = "UPDATE  wcf1_lootandorder_market_item
                SET     lastIconAttempt = ?
                WHERE   itemID IN (?" . \str_repeat(',?', \count($itemIDs) - 1) . ")";
        WCF::getDB()->prepare($sql)->execute([$time, ...$itemIDs]);
    }

    /**
     * Stand der Preise für die Anzeige oder null, solange es keine gibt.
     *
     * @return array{time: int, isStale: bool, houseName: string}|null
     */
    public static function getDataState(int $time): ?array
    {
        $status = self::getStatus();
        if ($status === null || $status['dataTime'] === 0) {
            return null;
        }

        return [
            'time' => $status['dataTime'],
            'isStale' => $status['dataTime'] < $time - self::STALE_AGE,
            'houseName' => $status['houseName'],
        ];
    }

    public static function getHouseID(): int
    {
        // Während eines Updates gibt es neue Optionen noch nicht, Seiten und Boxen aber schon
        return \defined('LOOTANDORDER_AUCTION_HOUSE') ? (int)\LOOTANDORDER_AUCTION_HOUSE : self::DEFAULT_HOUSE;
    }

    /**
     * Waren der Box in der Reihenfolge der ACP-Einstellung.
     *
     * @return list<int>
     */
    public static function getBoxItemIDs(): array
    {
        $value = \defined('LOOTANDORDER_MARKET_ITEMS') ? (string)\LOOTANDORDER_MARKET_ITEMS : self::DEFAULT_BOX_ITEMS;
        \preg_match_all('~\d{1,9}~', $value, $matches);
        $itemIDs = \array_unique(\array_filter(\array_map('intval', $matches[0])));

        return \array_slice(\array_values($itemIDs), 0, self::MAX_BOX_ITEMS);
    }

    private static function getStatusDefaults(): array
    {
        return [
            'auctions' => 0,
            'dataTime' => 0,
            'houseID' => 0,
            'houseName' => '',
            'basis' => '',
            'nameBasis' => '',
            'modified' => [null, null],
        ];
    }
}
