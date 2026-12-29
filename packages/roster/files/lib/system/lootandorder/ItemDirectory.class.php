<?php

namespace wcf\system\lootandorder;

use wcf\system\database\util\PreparedStatementConditionBuilder;
use wcf\system\WCF;
use wcf\util\JSON;

/**
 * Verzeichnis aller Gegenstände für die Suche im Editor (Tabelle wcf1_lootandorder_item, ab Roster 0.32.0, docs/roster-0.32.0-plan.md):
 * alle benannten Gegenstände von WoW Forever, ergänzt um die von WoW Classic und um Stücke, die beide Suchen nicht kennen, aber ein
 * Gildenmitglied trägt.
 *
 * Aus der getragenen Ausrüstung stammen auch Werte, die Blizzard für Forever nicht liefert. Übernommen wird nur, was für den Gegenstand
 * allgemein gilt (cleanTooltip()), und nur bei gleichem Namen ohne Zufallszusatz. Werte aus Classic zeigt das Paket nie: Bei der
 * Messung am 2026-12-28 stimmten 17 von 28 nicht.
 *
 * @license MIT
 */
final class ItemDirectory
{
    public const SOURCE_FOREVER = 'forever';

    public const SOURCE_CLASSIC = 'classic';

    public const SOURCE_ARMORY = 'armory';

    /** Object Type der eingebetteten Gegenstände (objectType.xml) */
    public const EMBEDDED_OBJECT_TYPE = 'de.pf90.lootandorder.roster.item';

    /** Ab dieser Nummer kennt Classic nur Gegenstände der Saison, die es in Forever nicht gibt */
    public const CLASSIC_END = 190000;

    /** Ausrüstung der Modelle von Gegnern, für Spieler nicht erhältlich */
    private const HIDDEN_PREFIX = 'Monster -';

    private const NAME_LENGTH = 191;

    private const STORE_BATCH = 500;

    /**
     * Speichert eine Seite der Suche. Was Forever kennt, geht vor: Ein im selben Durchgang dort gefundener Gegenstand bleibt, auch wenn
     * ihn Classic ebenfalls nennt.
     *
     * @param array<int, array{name: string, quality: string}> $items
     * @param self::SOURCE_FOREVER|self::SOURCE_CLASSIC $source
     * @param int $seen Beginn des Durchgangs
     */
    public static function store(array $items, string $source, int $seen): void
    {
        $rows = [];
        foreach ($items as $itemID => $item) {
            if ($item['name'] !== '' && !\str_starts_with($item['name'], self::HIDDEN_PREFIX)) {
                $rows[] = [$itemID, \mb_substr($item['name'], 0, self::NAME_LENGTH), $item['quality'], $source, $seen];
            }
        }

        // MySQL weist von links nach rechts zu: `source` und `lastSeen` stehen deshalb hinten. Kommt ein Gegenstand neu zu Forever, holt
        // ItemDetails seine Werte beim nächsten Lauf; bis dahin bleiben die aus der Ausrüstung.
        $keep = "source = '" . self::SOURCE_FOREVER . "' AND VALUES(source) <> source AND lastSeen = VALUES(lastSeen)";
        $isNew = "VALUES(source) = '" . self::SOURCE_FOREVER . "' AND source <> VALUES(source)";
        foreach (\array_chunk($rows, self::STORE_BATCH) as $batch) {
            $sql = "INSERT INTO wcf1_lootandorder_item
                                (itemID, name, quality, source, lastSeen)
                    VALUES      (?, ?, ?, ?, ?)" . \str_repeat(', (?, ?, ?, ?, ?)', \count($batch) - 1) . "
                    ON DUPLICATE KEY UPDATE
                                name = IF({$keep}, name, VALUES(name)),
                                quality = IF({$keep}, quality, VALUES(quality)),
                                lastFetch = IF({$isNew}, 0, lastFetch),
                                lastAttempt = IF({$isNew}, 0, lastAttempt),
                                source = IF({$keep}, source, VALUES(source)),
                                lastSeen = VALUES(lastSeen)";
            WCF::getDB()->prepare($sql)->execute(\array_merge(...$batch));
        }
    }

    /**
     * Löscht Gegenstände, die Blizzard seit ProfileRefresh::EXPIRE_AGE nicht mehr nennt. Stücke aus der Ausrüstung und in Beiträgen
     * verlinkte bleiben.
     */
    public static function deleteExpired(int $time): void
    {
        $sql = "DELETE FROM wcf1_lootandorder_item
                WHERE       lastSeen < ?
                        AND source <> ?
                        AND itemID NOT IN (" . self::getUsedSql() . ")";
        WCF::getDB()->prepare($sql)->execute([$time - ProfileRefresh::EXPIRE_AGE, self::SOURCE_ARMORY]);
    }

    /**
     * Fragt die Werte aller Gegenstände neu ab, sobald sie gebraucht werden (andere Sprache oder anderer Namespace); die alten bleiben bis
     * dahin stehen.
     */
    public static function invalidate(): void
    {
        WCF::getDB()->prepare("UPDATE wcf1_lootandorder_item SET lastFetch = 0, lastAttempt = 0")->execute();
    }

    /**
     * Übernimmt die Ausrüstung der Gildenmitglieder, deren Armory nach $after abgerufen wurde.
     *
     * @return int Zeitpunkt des neuesten gelesenen Abrufs, sonst $after
     */
    public static function importArmory(int $after): int
    {
        $sql = "SELECT      armory.data, armory.lastFetch
                FROM        wcf1_lootandorder_character_armory armory
                INNER JOIN  wcf1_lootandorder_character player
                ON          player.characterID = armory.characterID
                WHERE       player.guildRank IS NOT NULL
                        AND player.region = ?
                        AND armory.data <> ''
                        AND armory.lastFetch > ?
                ORDER BY    armory.lastFetch, armory.characterID";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([BlizzardApiClient::getRegion(), $after]);

        $items = [];
        while ($row = $statement->fetchArray()) {
            $after = (int)$row['lastFetch'];
            try {
                $data = JSON::decode($row['data']);
            } catch (\Throwable) {
                continue;
            }
            if (($data['version'] ?? null) !== ArmoryData::VERSION) {
                continue;
            }
            foreach ($data['items'] ?? [] as $item) {
                // ohne `isVariant` vor 0.32.0 gespeichert: unbekannt, ob der Name einen Zufallszusatz hat
                if (($item['isVariant'] ?? null) === false && isset($item['itemID'], $item['name'], $item['tooltip']['name'])) {
                    $items[$item['itemID']] = $item;
                }
            }
        }
        self::storeArmoryItems($items, $after);

        return $after;
    }

    /**
     * @param array<int, array> $items
     */
    private static function storeArmoryItems(array $items, int $time): void
    {
        if ($items === []) {
            return;
        }
        $conditions = new PreparedStatementConditionBuilder();
        $conditions->add('itemID IN (?)', [\array_keys($items)]);
        $statement = WCF::getDB()->prepare("SELECT itemID, name, tooltipSource FROM wcf1_lootandorder_item {$conditions}");
        $statement->execute($conditions->getParameters());
        $known = [];
        while ($row = $statement->fetchArray()) {
            $known[(int)$row['itemID']] = $row;
        }

        $insert = WCF::getDB()->prepare(
            "INSERT IGNORE INTO wcf1_lootandorder_item
                                (itemID, name, quality, source, tooltip, tooltipSource, lastSeen)
             VALUES             (?, ?, ?, ?, ?, ?, ?)"
        );
        $update = WCF::getDB()->prepare("UPDATE wcf1_lootandorder_item SET tooltip = ?, tooltipSource = ? WHERE itemID = ?");
        foreach ($items as $itemID => $item) {
            $name = \mb_substr($item['name'], 0, self::NAME_LENGTH);
            $tooltip = JSON::encode(self::cleanTooltip($item['tooltip']));
            if (!isset($known[$itemID])) {
                $insert->execute([$itemID, $name, $item['quality'] ?? '', self::SOURCE_ARMORY, $tooltip, self::SOURCE_ARMORY, $time]);
            } elseif ($known[$itemID]['tooltipSource'] !== self::SOURCE_FOREVER && $known[$itemID]['name'] === $name) {
                $update->execute([$tooltip, self::SOURCE_ARMORY, $itemID]);
            }
        }
    }

    /**
     * Tooltip eines getragenen Stücks (ArmoryData::tooltip()) ohne das, was nur für den Träger gilt: Verzauberung, Sockel, Abnutzung und
     * Stand des Sets. Ergebnis wie bei `/data/wow/item/{id}` (geprüft 2026-12-28 an 45 Gegenständen).
     *
     * @param array<string, mixed> $tooltip
     * @return array<string, mixed>
     */
    public static function cleanTooltip(array $tooltip): array
    {
        unset($tooltip['enchantments'], $tooltip['sockets'], $tooltip['emptySockets']);
        if (isset($tooltip['durability'])) {
            // „Haltbarkeit 116 / 120“ → „Haltbarkeit 120 / 120“
            $tooltip['durability'] = \preg_replace('~\d+(\s*/\s*)(\d+)~', '$2$1$2', $tooltip['durability']);
        }
        if (isset($tooltip['set'])) {
            // „Gewandung des Fäulnisheilers (3/5)“
            $tooltip['set']['name'] = \preg_replace('~\s*\(\d+/\d+\)$~', '', $tooltip['set']['name'] ?? '');
            foreach ($tooltip['set']['items'] as $i => $_) {
                $tooltip['set']['items'][$i]['equipped'] = false;
            }
            foreach ($tooltip['set']['effects'] as $i => $_) {
                $tooltip['set']['effects'][$i]['active'] = false;
            }
        }

        return $tooltip;
    }

    /**
     * Nummern der Gegenstände, deren Name alle Wörter der Suche enthält, bei einer Zahl auch des Gegenstands mit dieser Nummer.
     * Reihenfolge: Gegenstände aus Classic zuletzt, Namen mit der Suche am Anfang vor den übrigen, kurze vor langen.
     *
     * @return list<int>
     */
    public static function search(string $query, int $limit): array
    {
        $db = WCF::getDB();
        $names = $parameters = [];
        foreach (\preg_split('~\s+~u', $query, -1, \PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            $names[] = 'name LIKE ?';
            $parameters[] = '%' . $db->escapeLikeValue($word) . '%';
        }
        if ($names === []) {
            return [];
        }
        $sql = "SELECT      itemID
                FROM        wcf1_lootandorder_item
                WHERE       (" . \implode(' AND ', $names) . ")
                        OR  itemID = ?
                ORDER BY    itemID = ? DESC, source = ?, name LIKE ? DESC, CHAR_LENGTH(name), name, itemID";
        $itemID = \preg_match('~^[1-9]\d{0,8}$~', $query) ? (int)$query : 0;
        $statement = $db->prepare($sql, $limit);
        $statement->execute([...$parameters, $itemID, $itemID, self::SOURCE_CLASSIC, $db->escapeLikeValue($query) . '%']);

        return \array_map('intval', $statement->fetchAll(\PDO::FETCH_COLUMN));
    }

    /**
     * Unterabfrage der Nummern, die in Beiträgen verlinkt sind.
     */
    public static function getUsedSql(): string
    {
        return "SELECT  embedded.embeddedObjectID
                FROM    wcf1_message_embedded_object embedded
                INNER JOIN wcf1_object_type objectType
                ON      objectType.objectTypeID = embedded.embeddedObjectTypeID
                WHERE   objectType.objectType = '" . self::EMBEDDED_OBJECT_TYPE . "'";
    }

    /**
     * Zahlen für die ACP-Übersicht. `usedUnknown`: verlinkte Gegenstände, deren Werte Blizzard nicht liefert und die niemand trägt.
     *
     * @return array{total: int, forever: int, classic: int, armory: int, used: int, usedUnknown: int}
     */
    public static function getCounts(): array
    {
        $sql = "SELECT  COUNT(*) AS total, SUM(source = ?) AS forever, SUM(source = ?) AS classic, SUM(source = ?) AS armory
                FROM    wcf1_lootandorder_item";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([self::SOURCE_FOREVER, self::SOURCE_CLASSIC, self::SOURCE_ARMORY]);
        $counts = $statement->fetchArray();

        $sql = "SELECT  COUNT(*) AS used, SUM(tooltip IS NULL AND lastFetch > 0) AS usedUnknown
                FROM    wcf1_lootandorder_item
                WHERE   itemID IN (" . self::getUsedSql() . ")";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute();

        return \array_map('intval', $counts + $statement->fetchArray());
    }
}
