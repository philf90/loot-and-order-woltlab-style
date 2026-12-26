<?php

namespace wcf\system\event\listener;

use wcf\acp\action\UserExportGdprAction;
use wcf\system\lootandorder\raid\CalendarBridge;
use wcf\system\lootandorder\raid\LootAndOrderRaidHandler;
use wcf\system\lootandorder\raid\RaidStore;
use wcf\system\WCF;

/**
 * Export persönlicher Daten im ACP (Q1, ab 0.4.0): ergänzt Raid-Anmeldungen und Raidleitung. Zeiten sind
 * Unix-Zeitstempel wie im Export des Core. Wer einen Eintrag vorgenommen hat, fehlt (Daten eines anderen Benutzers).
 *
 * @license MIT
 */
final class LootAndOrderRaidUserExportListener implements IParameterizedEventListener
{
    #[\Override]
    public function execute($eventObj, $className, $eventName, array &$parameters)
    {
        \assert($eventObj instanceof UserExportGdprAction);
        $userID = (int)$eventObj->user->userID;

        $signups = [];
        foreach (RaidStore::getUserSignups($userID) as $row) {
            $signups[] = self::describeEventDate((int)$row['eventDateID']) + [
                'decision' => $row['decision'],
                'character' => \trim("{$row['characterName']} {$row['characterSurname']}"),
                'specialization' => $row['specializationID'] !== null
                    ? WCF::getLanguage()->get('wcf.lootandorder.specialization.' . (int)$row['specializationID'])
                    : '',
                'role' => $row['role'],
                'tankMark' => $row['tankMark'],
                'byRaidLeadership' => (bool)$row['isOverride'],
                'time' => (int)$row['time'],
            ];
        }

        $eventObj->data['de.pf90.lootandorder.raids'] = [
            'signups' => $signups,
            'raidLeader' => \array_map(self::describeEventDate(...), RaidStore::getLeaderEventDateIDs($userID)),
        ];
    }

    /**
     * @return array{eventDateID: int, raid: string, endTime: int}
     */
    private static function describeEventDate(int $eventDateID): array
    {
        $eventDate = CalendarBridge::getEventDate($eventDateID);

        return [
            'eventDateID' => $eventDateID,
            'raid' => $eventDate !== null ? (LootAndOrderRaidHandler::getInstance()->getRaid($eventDate)?->getTitle() ?? '') : '',
            'endTime' => $eventDate !== null ? CalendarBridge::getEndTime($eventDate) : 0,
        ];
    }
}
