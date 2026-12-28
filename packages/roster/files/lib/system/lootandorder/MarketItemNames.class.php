<?php

namespace wcf\system\lootandorder;

use wcf\system\WCF;

/**
 * Namen und Qualität der Gegenstände im Auktionshaus für die Suche der Werkbank (ab Roster 0.31.0, docs/roster-0.31.0-plan.md). Die
 * Angebote selbst nennen nur Nummern.
 *
 * Je Lauf von MarketRefresh höchstens BATCHES × BATCH_SIZE Gegenstände, zuerst die noch nie gesuchten; so sind alle nach wenigen Läufen
 * bekannt. Was der Namespace von Forever nicht nennt, wird im selben Lauf in dem von WoW Classic gesucht. Ohne Namen folgt nach einem Tag
 * der nächste Versuch, mit Namen eine Auffrischung vor ProfileRefresh::EXPIRE_AGE.
 *
 * Den Namen von Material setzt weiterhin das Rezept (MarketRefresh). Findet die Suche einen Gegenstand nicht (mehr), bleibt sein Name.
 *
 * @license MIT
 */
final class MarketItemNames
{
    private const BATCH_SIZE = 150;

    private const BATCHES = 10;

    /** gleichzeitige Anfragen; eine Antwort hat ausgepackt rund 300 KB */
    private const CONCURRENCY = 5;

    private const RETRY = 86400;

    private const REFRESH_MARGIN = 5 * 86400;

    /** Gegenstände, die gerade angeboten werden (Tabelle wcf1_lootandorder_market_item ohne Alias) */
    public const IS_LISTED = '(price IS NOT NULL OR variantPrice IS NOT NULL)';

    public static function refresh(BlizzardApiClient $client, int $time): void
    {
        $sql = "SELECT      itemID
                FROM        wcf1_lootandorder_market_item
                WHERE       lastNameFetch < ?
                        OR  (name = ? AND lastNameFetch < ?)
                ORDER BY    lastNameFetch = 0 DESC, recipeCount DESC, quantity + variantQuantity DESC, itemID";
        $statement = WCF::getDB()->prepare($sql, self::BATCH_SIZE * self::BATCHES);
        $statement->execute([$time - ProfileRefresh::EXPIRE_AGE + self::REFRESH_MARGIN, '', $time - self::RETRY]);
        $itemIDs = \array_map('intval', $statement->fetchAll(\PDO::FETCH_COLUMN));

        // je Gruppe speichern, damit ein Fehler nur den Rest aufhält
        foreach (\array_chunk($itemIDs, self::BATCH_SIZE * self::CONCURRENCY) as $group) {
            $locale = CharacterArmory::getLocale();
            $items = $client->searchItems(\array_chunk($group, self::BATCH_SIZE), BlizzardApiClient::getStaticNamespace(), $locale);
            $items = \array_filter($items, static fn (array $item) => $item['name'] !== '');
            $missing = \array_values(\array_diff($group, \array_keys($items)));
            if ($missing !== []) {
                $items += $client->searchItems(\array_chunk($missing, self::BATCH_SIZE), BlizzardApiClient::getClassicNamespace(), $locale);
            }
            self::store($group, $items, $time);
        }
    }

    /**
     * Sucht beim nächsten Lauf alle Namen neu (andere Sprache oder anderer Namespace); die alten bleiben bis dahin stehen.
     */
    public static function invalidate(): void
    {
        WCF::getDB()->prepare("UPDATE wcf1_lootandorder_market_item SET lastNameFetch = 0")->execute();
    }

    /**
     * Zahl der angebotenen Gegenstände, davon mit Namen, noch nie gesucht und ohne Ergebnis gesucht.
     *
     * @return array{listed: int, named: int, pending: int, unnamed: int}
     */
    public static function getCounts(): array
    {
        $sql = "SELECT  COUNT(*) AS listed, SUM(name <> '') AS named, SUM(name = '' AND lastNameFetch = 0) AS pending,
                        SUM(name = '' AND lastNameFetch <> 0) AS unnamed
                FROM    wcf1_lootandorder_market_item
                WHERE   " . self::IS_LISTED;
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute();
        $row = $statement->fetchArray();

        return [
            'listed' => (int)$row['listed'],
            'named' => (int)$row['named'],
            'pending' => (int)$row['pending'],
            'unnamed' => (int)$row['unnamed'],
        ];
    }

    /**
     * @param list<int> $itemIDs
     * @param array<int, array{name: string, quality: string}> $items
     */
    private static function store(array $itemIDs, array $items, int $time): void
    {
        $sql = "UPDATE  wcf1_lootandorder_market_item
                SET     name = IF(? = '' OR (recipeCount > 0 AND name <> ''), name, ?),
                        quality = ?,
                        lastNameFetch = ?
                WHERE   itemID = ?";
        $db = WCF::getDB();
        $statement = $db->prepare($sql);
        $db->beginTransaction();
        try {
            foreach ($itemIDs as $itemID) {
                $item = $items[$itemID] ?? ['name' => '', 'quality' => ''];
                $name = \mb_substr($item['name'], 0, RecipeData::NAME_LENGTH);
                $statement->execute([$name, $name, $item['quality'], $time, $itemID]);
            }
            $db->commitTransaction();
        } catch (\Throwable $e) {
            $db->rollBackTransaction();

            throw $e;
        }
    }
}
