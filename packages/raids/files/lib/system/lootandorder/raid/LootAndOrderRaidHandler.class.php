<?php

namespace wcf\system\lootandorder\raid;

use wcf\data\lootandorder\character\Character;
use wcf\data\lootandorder\character\CharacterList;
use wcf\data\lootandorder\character\UserCharacterList;
use wcf\data\lootandorder\raid\Raid;
use wcf\system\cache\runtime\UserProfileRuntimeCache;
use wcf\system\lootandorder\GameData;
use wcf\system\SingletonFactory;
use wcf\system\WCF;

/**
 * Zugang der Templates zum Raid-Paket (Core-Objekt: `$__wcf->getLootAndOrderRaidHandler()`, coreObject.xml).
 *
 * Die Template-Listener übergeben `$eventDate` und `$participantList` aus den Kalender-Templates. Ist der Kalender
 * nicht wie erwartet (CalendarBridge::isAvailable()) oder gehört die Kategorie des Termins zu keiner Raid-Vorlage,
 * liefern alle Methoden null: Die Seite des Kalenders bleibt dann unverändert.
 *
 * @license MIT
 */
final class LootAndOrderRaidHandler extends SingletonFactory
{
    public const PERMISSION_MANAGE = 'user.lootandorder.canManageRaidRoster';

    /**
     * @var array<int, RaidRosterView|null>
     */
    private array $rosters = [];

    /**
     * Vorlage zum Termin-Datum (über die Kategorie des Termins, E2) oder null.
     */
    public function getRaid(mixed $eventDate): ?Raid
    {
        if (!CalendarBridge::isEventDate($eventDate)) {
            return null;
        }
        $categoryID = CalendarBridge::getCategoryID($eventDate);

        return $categoryID !== null ? RaidStore::getRaidByCategory($categoryID) : null;
    }

    /**
     * Roster für die Terminseite (Template-Events `afterMessageText` und `eventData`); null, wenn kein Raid-Termin oder
     * die Teilnehmerliste für den Betrachter nicht sichtbar ist.
     */
    public function getRoster(mixed $eventDate, mixed $participantList): ?RaidRosterView
    {
        $raid = $this->getRaid($eventDate);
        if ($raid === null || !CalendarBridge::canViewParticipationList($eventDate)) {
            return null;
        }
        $eventDateID = CalendarBridge::getEventDateID($eventDate);
        if (\array_key_exists($eventDateID, $this->rosters)) {
            return $this->rosters[$eventDateID];
        }

        $participants = CalendarBridge::readParticipants($participantList);
        $signups = RaidStore::getSignups($eventDateID);
        $leaderUserID = RaidStore::getLeaderUserID($eventDateID);
        $data = RaidRoster::build(
            $raid->getSlots(),
            (int)$raid->raidSize,
            \array_map(static fn (array $p) => [
                'userID' => $p['userID'],
                'decision' => $p['decision'],
                'participants' => $p['participants'],
            ], $participants),
            $signups,
            $leaderUserID
        );

        $profiles = [];
        foreach ($participants as $participant) {
            $profiles[$participant['userID']] = $participant['profile'];
        }
        $characters = $this->readCharacters($signups);

        $toEntry = function (array $entry) use ($profiles, $signups, $characters): RaidRosterEntry {
            $signup = $signups[$entry['userID']] ?? null;
            $character = ($signup !== null && $signup['characterID'] !== null) ? ($characters[$signup['characterID']] ?? null) : null;
            $specializationName = '';
            if ($character !== null && $signup['specializationID'] !== null
                && \in_array($signup['specializationID'], GameData::specializationIDs((int)$character->classID), true)) {
                $specializationName = WCF::getLanguage()->get('wcf.lootandorder.specialization.' . $signup['specializationID']);
            }

            return new RaidRosterEntry(
                $entry['userID'],
                $profiles[$entry['userID']],
                $entry['decision'],
                $entry['role'],
                $entry['tankMark'],
                $entry['isLeader'],
                $entry['companions'],
                $character,
                $specializationName,
            );
        };

        $groups = [];
        foreach ($data['roles'] as $role => $group) {
            $groups[] = new RaidRosterGroup(
                $role,
                $group['target'],
                $group['count'],
                $group['open'],
                $group['over'],
                \array_map($toEntry, $group['entries'])
            );
        }

        $userID = (int)WCF::getUser()->userID;
        $canManage = $userID > 0
            && (CalendarBridge::canEditEvent($eventDate) || (bool)WCF::getSession()->getPermission(self::PERMISSION_MANAGE));

        return $this->rosters[$eventDateID] = new RaidRosterView(
            $raid,
            $eventDateID,
            $groups,
            \array_map($toEntry, $data['noRole']),
            \array_map($toEntry, $data['maybe']),
            $data['confirmed'],
            $data['occupied'],
            $data['size'],
            $leaderUserID !== null ? ($profiles[$leaderUserID] ?? UserProfileRuntimeCache::getInstance()->getObject($leaderUserID)) : null,
            $data['leader']['confirmed'],
            $data['mainTank'] !== null ? $profiles[$data['mainTank']] : null,
            \array_map(static fn (int $id) => $profiles[$id], $data['offTanks']),
            \array_map(static fn (array $warning) => (object)[
                'key' => $warning['key'],
                'role' => $warning['role'] ?? '',
                'count' => $warning['count'] ?? 0,
            ], $data['warnings']),
            $canManage,
            $canManage || ($userID > 0 && $leaderUserID === $userID),
            $raid->getReadableArticle(),
        );
    }

    /**
     * Felder für den Teilnahme-Dialog (Template-Event `eventDateParticipation`); null außerhalb von Raid-Terminen und
     * für Gäste.
     */
    public function getSignupForm(mixed $eventDate): ?RaidSignupView
    {
        $userID = (int)WCF::getUser()->userID;
        $raid = $this->getRaid($eventDate);
        if ($raid === null || $userID <= 0) {
            return null;
        }
        $eventDateID = CalendarBridge::getEventDateID($eventDate);

        $characterList = new UserCharacterList($userID);
        $characterList->readObjects();
        /** @var list<Character> $characters */
        $characters = \array_values($characterList->getObjects());

        $specializations = [];
        $classes = [];
        foreach ($characters as $character) {
            $classID = (int)$character->classID;
            if (isset($classes[$classID])) {
                continue;
            }
            $classes[$classID] = true;
            foreach (GameData::specializationIDs($classID) as $specializationID) {
                $specializations[] = (object)[
                    'id' => $specializationID,
                    'classID' => $classID,
                    'name' => WCF::getLanguage()->get('wcf.lootandorder.specialization.' . $specializationID),
                    'roles' => \implode(',', GameData::roles($classID, $specializationID)),
                ];
            }
        }

        // Vorbelegung: gespeicherte Anmeldung, sonst Main-Charakter mit seiner Auswahl im Roster (E5)
        $selectedCharacterID = $selectedSpecializationID = 0;
        $selectedRole = '';
        $signup = RaidStore::getSignup($eventDateID, $userID);
        $own = [];
        foreach ($characters as $character) {
            $own[(int)$character->characterID] = $character;
        }
        if ($signup !== null) {
            $selectedRole = $signup['role'];
            if ($signup['characterID'] !== null && isset($own[$signup['characterID']])) {
                $selectedCharacterID = $signup['characterID'];
                $selectedSpecializationID = (int)($signup['specializationID'] ?? 0);
            }
        } elseif ($characters !== []) {
            $main = $characters[0];
            $selectedCharacterID = (int)$main->characterID;
            $selectedSpecializationID = (int)($main->getSpecializationID() ?? 0);
            $selectedRole = (string)($main->getRole() ?? '');
        }

        return new RaidSignupView(
            $raid,
            $eventDateID,
            $characters,
            $specializations,
            GameData::ROLES,
            $selectedCharacterID,
            $selectedSpecializationID,
            $selectedRole,
        );
    }

    /**
     * @param array<int, array{characterID: int|null}> $signups userID => Anmeldung
     * @return array<int, Character> characterID => Charakter
     */
    private function readCharacters(array $signups): array
    {
        $characterIDs = \array_values(\array_unique(\array_filter(\array_column($signups, 'characterID'))));
        if ($characterIDs === []) {
            return [];
        }
        $list = new CharacterList();
        $list->setObjectIDs($characterIDs);
        $list->readObjects();

        // nur Charaktere, die noch dem angemeldeten Benutzer zugeordnet sind
        $owners = RaidStore::getCharacterOwners($characterIDs);
        $characters = [];
        foreach ($signups as $userID => $signup) {
            $characterID = $signup['characterID'];
            if ($characterID !== null && ($owners[$characterID] ?? null) === $userID && isset($list->getObjects()[$characterID])) {
                $characters[$characterID] = $list->getObjects()[$characterID];
            }
        }

        return $characters;
    }
}
