<?php

namespace wcf\system\lootandorder;

use wcf\system\registry\RegistryHandler;
use wcf\system\WCF;

/**
 * Statistikwerte der Charaktere und ihr Zuwachs je Monat (ab Roster 0.29.0, docs/roster-0.29.0-plan.md §5), Grundlage der
 * Ruhmeshalle (HallOfFame).
 *
 * - Blizzard nennt nur Gesamtstände. Der Zuwachs ist der Unterschied zum vorigen Abruf und zählt in den Monat des Abrufs. Der
 *   erste Abruf eines Charakters ergibt keinen Zuwachs.
 * - Es sind Zähler: Ein kleinerer oder fehlender Wert ändert nichts. Sonst zählte eine unvollständige Antwort beim nächsten
 *   Abruf den ganzen Bestand als Zuwachs.
 * - Der Zuwachs bleibt für den laufenden und den vorigen Monat (Entscheidung des Inhabers 2026-12-28, E7).
 *
 * Monate gelten in der Zeitzone des Forums, nicht in der des Betrachters.
 *
 * @license MIT
 */
final class CharacterStatistics
{
    private const REGISTRY_SINCE = 'statisticsSince';

    private function __construct()
    {
    }

    /**
     * @param array<int, int> $values ActivityData::statistics()
     * @param bool $hasBaseline false beim ersten Abruf des Charakters (oder nach Ablauf der alten Daten)
     */
    public static function store(int $characterID, array $values, bool $hasBaseline, int $time): void
    {
        $sql = "SELECT  statisticID, value
                FROM    wcf1_lootandorder_character_statistic
                WHERE   characterID = ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$characterID]);
        $known = $statement->fetchMap('statisticID', 'value');

        $sql = "INSERT INTO             wcf1_lootandorder_character_statistic
                                        (characterID, statisticID, value)
                VALUES                  (?, ?, ?)
                ON DUPLICATE KEY UPDATE value = VALUES(value)";
        $update = WCF::getDB()->prepare($sql);
        $sql = "INSERT INTO             wcf1_lootandorder_character_statistic_gain
                                        (characterID, month, statisticID, gain)
                VALUES                  (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE gain = gain + VALUES(gain)";
        $add = WCF::getDB()->prepare($sql);
        $month = self::month($time);
        foreach ($values as $statisticID => $value) {
            $gain = $value - (int)($known[$statisticID] ?? 0);
            if ($gain <= 0) {
                continue;
            }
            $update->execute([$characterID, $statisticID, $value]);
            if ($hasBaseline) {
                $add->execute([$characterID, $month, $statisticID, $gain]);
            }
        }

        if (self::getSince() === 0) {
            RegistryHandler::getInstance()->set('de.pf90.lootandorder.roster', self::REGISTRY_SINCE, (string)$time);
        }
    }

    /**
     * Beginn der Zählung auf dieser Instanz; 0, solange nichts gespeichert ist.
     */
    public static function getSince(): int
    {
        return (int)RegistryHandler::getInstance()->get('de.pf90.lootandorder.roster', self::REGISTRY_SINCE);
    }

    /**
     * Monat als Zahl, z. B. 202701.
     */
    public static function month(int $time): int
    {
        return (int)self::date($time)->format('Ym');
    }

    public static function previousMonth(int $month): int
    {
        return $month % 100 === 1 ? $month - 89 : $month - 1;
    }

    /**
     * Erster Augenblick eines Monats.
     */
    public static function monthStart(int $month): int
    {
        return self::date(0)->setDate(\intdiv($month, 100), $month % 100, 1)->setTime(0, 0)->getTimestamp();
    }

    /**
     * Löscht den Zuwachs vor dem vorigen Monat.
     */
    public static function deleteExpired(int $time): void
    {
        $sql = "DELETE FROM wcf1_lootandorder_character_statistic_gain
                WHERE       month < ?";
        WCF::getDB()->prepare($sql)->execute([self::previousMonth(self::month($time))]);
    }

    private static function date(int $time): \DateTimeImmutable
    {
        return (new \DateTimeImmutable("@{$time}"))->setTimezone(new \DateTimeZone(\TIMEZONE));
    }
}
