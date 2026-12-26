<?php

namespace wcf\system\lootandorder\raid;

use wcf\data\object\type\ObjectTypeCache;
use wcf\data\package\PackageCache;
use wcf\system\category\CategoryHandler;

/**
 * Einzige Stelle, die Klassen und Methoden des Kalenders (WoltLab, proprietär) anspricht – mit Selbstprüfung.
 *
 * Belegt (Templates und Skript der Testinstanz, 6.2.9, docs/raids-plan.md §2): an Termin-Daten `eventDateID`,
 * `getEvent()`, `getDecision()` (Entscheidung des aktuellen Benutzers: 'yes', 'maybe', 'no', 'invited'),
 * `canViewParticipationList()`; an Terminen `getCategory()` und `canEdit()`; an Teilnehmern `decision`,
 * `participants` und `getUserProfile()`. Ab 0.3.0 dazu `getParticipationEndTime()` (Anmeldeschluss; ohne eigene Angabe
 * der Beginn) und `endTime` am Termin-Datum sowie `decisionTime` an Teilnehmern.
 * Am echten Kalender gemessen (Testinstanz 2026-12-26): Nach dem Anmeldeschluss lehnt er Formular und Speichern für
 * jeden ab, auch für Administratoren und beim Eintragen anderer (HTTP 403).
 * Abgeleitet, nicht gesehen: der Klassenname des Termin-Datums (`calendar\data\event\date\EventDate`, nach der
 * Aktionsklasse `calendar\data\event\date\EventDateAction` im Kalender-Skript) und der Objekttyp der Kalender-Kategorien
 * (hier über das Paket `com.woltlab.calendar` gesucht statt über einen geratenen Namen), ab 0.3.0 auch `canRead()` am
 * Termin (Leserecht; ohne die Methode gilt der Termin als nicht lesbar).
 *
 * Fehlt etwas davon, liefern alle Methoden „nicht verfügbar“: Das Paket zeigt dann nichts an und speichert nichts
 * (Selbstabschaltung, Freigabe des Inhabers 2026-12-14).
 *
 * @license MIT
 */
final class CalendarBridge
{
    public const EVENT_DATE_CLASS = 'calendar\\data\\event\\date\\EventDate';

    public const CALENDAR_PACKAGE = 'com.woltlab.calendar';

    /**
     * Aktionsklasse, über die der Teilnahme-Dialog speichert (Aktion `save` über `index.php?ajax-proxy/` des Core, Parameter
     * `decision` und `username`; leer = für sich selbst). Auf der Testinstanz am 2026-12-14 an der abgefangenen Anfrage
     * beobachtet (E20 Punkt 5, `docs/raids-package.md`).
     */
    public const EVENT_DATE_ACTION_CLASS = 'calendar\\data\\event\\date\\EventDateAction';

    private const EVENT_DATE_METHODS = ['getEvent', 'getDecision', 'canViewParticipationList', 'getParticipationEndTime'];

    private const EVENT_METHODS = ['getCategory', 'canEdit', 'canRead'];

    private static ?bool $available = null;

    /**
     * @var list<string>|null
     */
    private static ?array $categoryObjectTypes = null;

    private function __construct()
    {
    }

    /**
     * Ob die Klasse des Termin-Datums mit den genutzten Methoden existiert und Kalender-Kategorien gefunden werden.
     */
    public static function isAvailable(): bool
    {
        if (self::$available === null) {
            self::$available = \class_exists(self::EVENT_DATE_CLASS)
                && self::hasMethods(self::EVENT_DATE_CLASS, self::EVENT_DATE_METHODS)
                && self::getCategoryObjectTypes() !== [];
        }

        return self::$available;
    }

    /**
     * Termin-Datum zur ID oder null (unbekannt oder Kalender nicht verfügbar).
     */
    public static function getEventDate(int $eventDateID): ?object
    {
        if ($eventDateID <= 0 || !self::isAvailable()) {
            return null;
        }
        $className = self::EVENT_DATE_CLASS;
        $eventDate = new $className($eventDateID);

        return self::isEventDate($eventDate) ? $eventDate : null;
    }

    /**
     * Prüft ein Objekt aus einem Kalender-Template (Duck-Typing, damit ein falscher Klassenname nicht zu Fehlern führt).
     */
    public static function isEventDate(mixed $eventDate): bool
    {
        return \is_object($eventDate)
            && self::isAvailable()
            && self::hasMethods($eventDate, self::EVENT_DATE_METHODS)
            && (int)($eventDate->eventDateID ?? 0) > 0;
    }

    public static function getEventDateID(object $eventDate): int
    {
        return (int)($eventDate->eventDateID ?? 0);
    }

    /**
     * Termin des Termin-Datums, nur mit den genutzten Methoden.
     */
    public static function getEvent(object $eventDate): ?object
    {
        if (!self::isEventDate($eventDate)) {
            return null;
        }
        $event = $eventDate->getEvent();

        return (\is_object($event) && self::hasMethods($event, self::EVENT_METHODS)) ? $event : null;
    }

    public static function getCategoryID(object $eventDate): ?int
    {
        $event = self::getEvent($eventDate);
        if ($event === null) {
            return null;
        }
        $category = $event->getCategory();
        $categoryID = \is_object($category) ? (int)($category->categoryID ?? 0) : 0;

        return $categoryID > 0 ? $categoryID : null;
    }

    public static function canEditEvent(object $eventDate): bool
    {
        $event = self::getEvent($eventDate);

        return $event !== null && (bool)$event->canEdit();
    }

    /**
     * Ob der aktuelle Benutzer den Termin lesen darf (Kategorie-Rechte, Papierkorb, Freischaltung: prüft der Kalender).
     */
    public static function canReadEvent(object $eventDate): bool
    {
        $event = self::getEvent($eventDate);

        return $event !== null && (bool)$event->canRead();
    }

    /**
     * Zeitpunkt, ab dem Mitglieder ihre Anmeldung nicht mehr ändern (F6): der Anmeldeschluss des Kalenders, spätestens
     * das Ende des Termins.
     */
    public static function getClosingTime(object $eventDate): int
    {
        if (!self::isEventDate($eventDate)) {
            return 0;
        }

        return RaidRoster::closingTime((int)$eventDate->getParticipationEndTime(), (int)($eventDate->endTime ?? 0));
    }

    /**
     * Ende des Termins; ohne Angabe der Anmeldeschluss (0 = beides fehlt).
     */
    public static function getEndTime(object $eventDate): int
    {
        if (!self::isEventDate($eventDate)) {
            return 0;
        }

        return \max(0, (int)($eventDate->endTime ?? 0)) ?: \max(0, (int)$eventDate->getParticipationEndTime());
    }

    /**
     * Ob die Aufbewahrung der Anmeldungen zu diesem Termin-Datum abgelaufen ist (F7).
     */
    public static function isExpired(object $eventDate): bool
    {
        return RaidRoster::isExpired(self::getEndTime($eventDate), \TIME_NOW);
    }

    public static function canViewParticipationList(object $eventDate): bool
    {
        return self::isEventDate($eventDate) && (bool)$eventDate->canViewParticipationList();
    }

    /**
     * Entscheidung des aktuellen Benutzers ('' ohne Entscheidung).
     */
    public static function getDecision(object $eventDate): string
    {
        if (!self::isEventDate($eventDate)) {
            return '';
        }
        $decision = $eventDate->getDecision();

        return \is_string($decision) ? $decision : '';
    }

    /**
     * Teilnehmer aus der Teilnehmerliste der Terminseite (`$participantList`).
     *
     * @return list<array{userID: int, decision: string, participants: int, decisionTime: int, profile: object}>
     */
    public static function readParticipants(mixed $participantList): array
    {
        if (!\is_iterable($participantList)) {
            return [];
        }
        $participants = [];
        foreach ($participantList as $participant) {
            if (!\is_object($participant) || !\method_exists($participant, 'getUserProfile')) {
                continue;
            }
            $profile = $participant->getUserProfile();
            $userID = \is_object($profile) ? (int)($profile->userID ?? 0) : 0;
            if ($userID <= 0) {
                continue;
            }
            $participants[] = [
                'userID' => $userID,
                'decision' => (string)($participant->decision ?? ''),
                'participants' => (int)($participant->participants ?? 1),
                'decisionTime' => (int)($participant->decisionTime ?? 0),
                'profile' => $profile,
            ];
        }

        return $participants;
    }

    /**
     * Objekttypen der Kategorien (Definition `com.woltlab.wcf.category`), die das Kalender-Paket mitbringt.
     *
     * @return list<string>
     */
    public static function getCategoryObjectTypes(): array
    {
        if (self::$categoryObjectTypes === null) {
            self::$categoryObjectTypes = [];
            $package = PackageCache::getInstance()->getPackageByIdentifier(self::CALENDAR_PACKAGE);
            if ($package !== null) {
                foreach (ObjectTypeCache::getInstance()->getObjectTypes('com.woltlab.wcf.category') as $objectType) {
                    if ((int)$objectType->packageID === (int)$package->packageID) {
                        self::$categoryObjectTypes[] = $objectType->objectType;
                    }
                }
            }
        }

        return self::$categoryObjectTypes;
    }

    /**
     * Kalender-Kategorien für das ACP (Kategorie-ID => Titel, eingerückt nach Ebene nicht nötig: Titel genügt).
     *
     * @return array<int, string>
     */
    public static function getCategories(): array
    {
        $categories = [];
        foreach (self::getCategoryObjectTypes() as $objectType) {
            foreach (CategoryHandler::getInstance()->getCategories($objectType) as $category) {
                $categories[(int)$category->categoryID] = $category->getTitle();
            }
        }
        \asort($categories, \SORT_NATURAL | \SORT_FLAG_CASE);

        return $categories;
    }

    /**
     * @param object|class-string $objectOrClass
     * @param list<string> $methods
     */
    private static function hasMethods(object|string $objectOrClass, array $methods): bool
    {
        foreach ($methods as $method) {
            if (\method_exists($objectOrClass, $method)) {
                continue;
            }
            // Dekoratoren (z. B. Viewable…) reichen Methoden über __call an das dekorierte Objekt weiter
            if (\is_object($objectOrClass) && \method_exists($objectOrClass, 'getDecoratedObject')) {
                $decorated = $objectOrClass->getDecoratedObject();
                if (\is_object($decorated) && $decorated !== $objectOrClass && self::hasMethods($decorated, [$method])) {
                    continue;
                }
            }

            return false;
        }

        return true;
    }
}
