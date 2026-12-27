<?php

namespace wcf\system\lootandorder;

use wcf\data\lootandorder\character\Character;
use wcf\system\WCF;

/**
 * Charaktere für das Gildenfoto (ab Roster 0.27.0, docs/roster-0.27.0-plan.md §5): Gildenmitglieder mit gespeichertem
 * Ganzkörperbild, höchstens MAX_FIGURES, zuerst Mains, dann nach Gildenrang und Stufe (Entscheidung E3 vom 2026-12-27).
 * Kein eigener Abruf: Die Bilder speichert der Armory-Abruf. Bilder ohne Maße (von vor 0.27.0) erneuert er beim nächsten
 * Mal, bis dahin fehlen die Figuren.
 *
 * @license MIT
 */
final class GuildPhoto
{
    public const MAX_FIGURES = 15;

    /**
     * Weniger Figuren ergeben kein Gildenfoto.
     */
    public const MIN_FIGURES = 2;

    private function __construct()
    {
    }

    /**
     * Figuren mit ihrem Platz (Prozentwerte als CSS-Text) und die Zahl der Gildenmitglieder, die nicht auf dem Bild sind.
     *
     * @return array{figures: list<array{character: Character, imageUrl: ?string, width: int, height: int, style: string}>, more: int, levels: int}
     */
    public static function get(string $region, int $limit = self::MAX_FIGURES): array
    {
        $sql = "SELECT      c.*, i.width AS imageWidth, i.height AS imageHeight, i.time AS imageTime
                FROM        wcf1_lootandorder_character c
                INNER JOIN  wcf1_lootandorder_armory_image i
                ON          i.imageKey = CONCAT('character-', c.characterID, '-main')
                LEFT JOIN   wcf1_lootandorder_character_to_user ctu
                ON          ctu.characterID = c.characterID
                WHERE       c.region = ?
                        AND c.guildRank IS NOT NULL
                        AND i.width > 0
                        AND i.height > 0
                ORDER BY    COALESCE(ctu.isMain, 0) DESC, c.guildRank, c.level DESC, c.name, c.characterID";
        $statement = WCF::getDB()->prepare($sql, $limit);
        $statement->execute([$region]);
        $rows = $statement->fetchAll(\PDO::FETCH_ASSOC);

        $sql = "SELECT  COUNT(*)
                FROM    wcf1_lootandorder_character
                WHERE   region = ?
                    AND guildRank IS NOT NULL";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$region]);
        $members = (int)$statement->fetchSingleColumn();

        $places = GuildPhotoLayout::place(\array_map(
            static fn (array $row) => ['width' => (int)$row['imageWidth'], 'height' => (int)$row['imageHeight']],
            $rows
        ));
        $figures = [];
        foreach ($rows as $index => $row) {
            $key = "character-{$row['characterID']}-main";
            $place = $places[$index];
            $figures[] = [
                'character' => new Character(null, $row),
                'imageUrl' => ArmoryView::imageUrl($key, [$key => (int)$row['imageTime']]),
                'width' => (int)$row['imageWidth'],
                'height' => (int)$row['imageHeight'],
                // number_format statt Ausgabe im Template: immer mit Punkt, unabhängig von der Sprache
                'style' => \sprintf(
                    'left: %s%%; bottom: %s%%; width: %s%%; z-index: %d',
                    \number_format($place['left'], 2, '.', ''),
                    \number_format($place['bottom'], 2, '.', ''),
                    \number_format($place['width'], 2, '.', ''),
                    $place['layer']
                ),
            ];
        }

        return [
            'figures' => $figures,
            'more' => \max(0, $members - \count($figures)),
            'levels' => \array_sum(\array_map(static fn (array $row) => (int)$row['level'], $rows)),
        ];
    }
}
