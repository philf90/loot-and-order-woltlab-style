<?php

namespace wcf\system\event\listener;

use wcf\system\lootandorder\raid\CalendarBridge;
use wcf\system\lootandorder\raid\LootAndOrderRaidHandler;
use wcf\system\WCF;
use wcf\util\StringUtil;

/**
 * Serverseitige Sperre der Raid-Teilnahme (E20 Punkt 5, ab 0.2.0).
 *
 * Der Teilnahme-Dialog des Kalenders speichert über den Ajax-Proxy des Core (`wcf\action\AJAXProxyAction`) mit der
 * Klasse `calendar\data\event\date\EventDateAction` und der Aktion `save` (auf der Testinstanz am 2026-12-14 an der
 * abgefangenen Anfrage beobachtet). Der Core löst vor dem Aufruf der Aktion das Ereignis `execute` aus
 * (`AbstractAction::execute()`, 6.2.9); eine hier geworfene NamedUserException beendet die Anfrage mit Meldung, ohne
 * dass der Kalender speichert.
 *
 * Gesperrt wird nur die eigene Zusage „ja“ oder „vielleicht“ (`username` leer) in einem Raid-Termin ohne berechtigten
 * Charakter. Wer andere Benutzer einträgt (E6), wird nicht gesperrt; für sie gilt die Anzeige „Nicht berechtigt“ im
 * Roster. Gelesen wird $_POST wie in AJAXInvokeAction/AJAXProxyAction, weil deren Eigenschaften geschützt sind.
 *
 * @license MIT
 */
final class LootAndOrderRaidParticipationListener implements IParameterizedEventListener
{
    #[\Override]
    public function execute($eventObj, $className, $eventName, array &$parameters)
    {
        $userID = (int)WCF::getUser()->userID;
        if ($userID <= 0 || StringUtil::trim((string)($_POST['actionName'] ?? '')) !== 'save') {
            return;
        }
        // Klassennamen sind in PHP unabhängig von Groß- und Kleinschreibung; ein führender Backslash ändert nichts
        $class = \strtolower(\ltrim(StringUtil::trim((string)($_POST['className'] ?? '')), '\\'));
        if ($class !== \strtolower(CalendarBridge::EVENT_DATE_ACTION_CLASS)) {
            return;
        }
        $request = $_POST['parameters'] ?? null;
        if (!\is_array($request)) {
            return;
        }
        $decision = (string)($request['decision'] ?? '');
        if (($decision !== 'yes' && $decision !== 'maybe') || StringUtil::trim((string)($request['username'] ?? '')) !== '') {
            return;
        }
        $objectIDs = $_POST['objectIDs'] ?? null;
        if (!\is_array($objectIDs)) {
            return;
        }
        foreach ($objectIDs as $eventDateID) {
            LootAndOrderRaidHandler::getInstance()->assertParticipationAllowed((int)$eventDateID, $userID);
        }
    }
}
