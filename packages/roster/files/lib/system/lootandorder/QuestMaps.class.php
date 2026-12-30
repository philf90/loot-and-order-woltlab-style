<?php

namespace wcf\system\lootandorder;

use wcf\action\LootAndOrderQuestMapAction;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;

/**
 * Karten der Zonen für den Quest-Tooltip (ab Roster 0.36.0, docs/quest-map-plan.md; Tabelle `lootandorder_quest_map`). Die Bilder lädt der
 * Administrator im ACP hoch (QuestMapImport), das Paket enthält keine. Schlüssel ist die Nummer der Karte im Spiel (QuestPlaces::ZONES).
 *
 * Sichtbar nur mit eingeschalteter Einstellung und dem Recht der Gruppe; beides prüft auch die Auslieferung (LootAndOrderQuestMapAction).
 *
 * @license MIT
 */
final class QuestMaps
{
    public const PERMISSION = 'user.lootandorder.canViewQuestMaps';

    /**
     * @var ?array<int, string>
     */
    private static ?array $urls = null;

    /**
     * Die Einstellung gibt es während eines Updates erst nach der Tabelle; bis dahin fragt also niemand die Tabelle ab.
     */
    public static function isEnabled(): bool
    {
        return \defined('LOOTANDORDER_QUEST_MAPS') && (bool)\LOOTANDORDER_QUEST_MAPS;
    }

    public static function canView(): bool
    {
        return self::isEnabled() && (bool)WCF::getSession()->getPermission(self::PERMISSION);
    }

    /**
     * Adressen der Bilder, die der Benutzer sehen darf. Die Prüfsumme macht sie nach einem neuen Bild neu.
     *
     * @return array<int, string> Nummer der Karte => Adresse
     */
    public static function getVisibleUrls(): array
    {
        if (!self::canView()) {
            return [];
        }
        if (self::$urls === null) {
            $statement = WCF::getDB()->prepare("SELECT mapID, hash FROM wcf1_lootandorder_quest_map");
            $statement->execute();
            self::$urls = [];
            foreach ($statement->fetchMap('mapID', 'hash') as $mapID => $hash) {
                self::$urls[(int)$mapID] = LinkHandler::getInstance()->getControllerLink(
                    LootAndOrderQuestMapAction::class,
                    ['map' => $mapID, 'v' => \substr($hash, 0, 8), 'forceFrontend' => true]
                );
            }
        }

        return self::$urls;
    }

    /**
     * Karte von ForeverDB.net mit gesetzter Markierung.
     *
     * @param array{float, float} $point
     */
    public static function getSourceUrl(int $mapID, array $point, string $name): string
    {
        $pin = \sprintf('%.1F,%.1F,', $point[0], $point[1]) . $name;

        return QuestPlaceSource::URL . "/maps/{$mapID}?pin=" . \rawurlencode($pin);
    }

    /**
     * @return ?array{mimeType: string, data: string, hash: string}
     */
    public static function get(int $mapID): ?array
    {
        $statement = WCF::getDB()->prepare("SELECT mimeType, data, hash FROM wcf1_lootandorder_quest_map WHERE mapID = ?");
        $statement->execute([$mapID]);
        $row = $statement->fetchArray();

        return $row !== false && \is_string($row['data']) && $row['data'] !== '' ? $row : null;
    }

    /**
     * Speichert oder ersetzt die Karte einer Zone.
     *
     * @param array{mimeType: string, data: string, width: int, height: int} $image
     */
    public static function store(int $mapID, array $image, int $time): void
    {
        $sql = "REPLACE INTO wcf1_lootandorder_quest_map
                            (mapID, mimeType, data, hash, width, height, size, time)
                VALUES      (?, ?, ?, ?, ?, ?, ?, ?)";
        WCF::getDB()->prepare($sql)->execute([
            $mapID,
            $image['mimeType'],
            $image['data'],
            \hash('sha256', $image['data']),
            $image['width'],
            $image['height'],
            \strlen($image['data']),
            $time,
        ]);
        self::$urls = null;
    }

    public static function deleteAll(): void
    {
        WCF::getDB()->prepare("DELETE FROM wcf1_lootandorder_quest_map")->execute();
        self::$urls = null;
    }

    /**
     * Alle Zonen nach Namen mit ihrer Karte, soweit vorhanden.
     *
     * @return list<array{mapID: int, zone: string, map: ?array{width: int, height: int, size: int, time: int}}>
     */
    public static function getOverview(string $locale): array
    {
        $statement = WCF::getDB()->prepare("SELECT mapID, width, height, size, time FROM wcf1_lootandorder_quest_map");
        $statement->execute();
        $maps = [];
        while ($row = $statement->fetchArray()) {
            $row = \array_map('intval', $row);
            $maps[$row['mapID']] = ['width' => $row['width'], 'height' => $row['height'], 'size' => $row['size'], 'time' => $row['time']];
        }

        $zones = QuestPlaces::getMapNames($locale);
        $collator = new \Collator($locale);
        $collator->asort($zones);
        $overview = [];
        foreach ($zones as $mapID => $zone) {
            $overview[] = ['mapID' => $mapID, 'zone' => $zone, 'map' => $maps[$mapID] ?? null];
        }

        return $overview;
    }

    /**
     * @return array{stored: int, zones: int}
     */
    public static function getCounts(): array
    {
        $statement = WCF::getDB()->prepare("SELECT COUNT(*) FROM wcf1_lootandorder_quest_map");
        $statement->execute();

        return ['stored' => (int)$statement->fetchSingleColumn(), 'zones' => \count(QuestPlaces::getMapIDs())];
    }
}
