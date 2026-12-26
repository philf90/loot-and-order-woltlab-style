<?php

namespace wcf\system\lootandorder\raid;

use wcf\system\registry\RegistryHandler;

/**
 * Löscht Anmeldungen und Raidleiter zu Termin-Daten, die der Kalender nicht mehr liefert (E26, ab 0.2.0) oder die seit
 * mehr als RaidRoster::KEEP_DAYS Tagen beendet sind (F7, ab 0.4.0).
 *
 * - Nur wenn die Selbstprüfung des Kalenders gelingt (CalendarBridge::isAvailable()); sonst wäre jedes Termin-Datum
 *   „unbekannt“ und alles würde gelöscht.
 * - Höchstens BATCH_SIZE Termin-Daten je Lauf. Ein Cursor in der Registry merkt sich die zuletzt geprüfte ID; nach dem
 *   letzten Block beginnt der nächste Lauf wieder vorn.
 * - „Nicht mehr geliefert“ heißt: Der Kalender findet das Termin-Datum zur ID nicht (CalendarBridge::getEventDate()
 *   gibt null). Rechte des Lesers spielen dabei keine Rolle (Laden über die ID).
 *
 * @license MIT
 */
final class RaidCleanup
{
    public const BATCH_SIZE = 100;

    private const REGISTRY_PACKAGE = 'de.pf90.lootandorder.raids';

    private const REGISTRY_CURSOR = 'orphanCursor';

    private function __construct()
    {
    }

    /**
     * @return int Zahl der gelöschten Termin-Daten
     */
    public static function run(): int
    {
        if (!CalendarBridge::isAvailable()) {
            return 0;
        }
        $registry = RegistryHandler::getInstance();
        $cursor = \max(0, (int)$registry->get(self::REGISTRY_PACKAGE, self::REGISTRY_CURSOR));
        $eventDateIDs = RaidStore::getEventDateIDsAfter($cursor, self::BATCH_SIZE);

        $delete = [];
        foreach ($eventDateIDs as $eventDateID) {
            $eventDate = CalendarBridge::getEventDate($eventDateID);
            if ($eventDate === null || CalendarBridge::isExpired($eventDate)) {
                $delete[] = $eventDateID;
            }
        }
        RaidStore::deleteEventDates($delete);

        $next = \count($eventDateIDs) < self::BATCH_SIZE ? 0 : (int)\end($eventDateIDs);
        $registry->set(self::REGISTRY_PACKAGE, self::REGISTRY_CURSOR, (string)$next);

        return \count($delete);
    }
}
