<?php

namespace wcf\system\lootandorder\raid;

use wcf\data\lootandorder\character\Character;
use wcf\data\lootandorder\character\CharacterList;
use wcf\data\lootandorder\character\UserCharacterList;
use wcf\data\lootandorder\raid\Raid;
use wcf\system\cache\runtime\UserProfileRuntimeCache;
use wcf\system\exception\NamedUserException;
use wcf\system\lootandorder\ArmoryView;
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
        $characters = $this->readCharacters($signups);
        $signups = self::withEligibility($signups, $characters, $raid->getMinLevel());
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

        $toEntry = function (array $entry) use ($profiles, $signups, $characters): RaidRosterEntry {
            $signup = $signups[$entry['userID']] ?? null;
            $character = ($signup !== null && $signup['characterID'] !== null) ? ($characters[$signup['characterID']] ?? null) : null;
            $specializationName = '';
            $specializationIconUrl = null;
            if ($character !== null && $signup['specializationID'] !== null
                && \in_array($signup['specializationID'], GameData::specializationIDs((int)$character->classID), true)) {
                $specializationName = WCF::getLanguage()->get('wcf.lootandorder.specialization.' . $signup['specializationID']);
                // ab 0.2.1: Symbol der Spezialisierung (Roster ab 0.20.0)
                $specializationIconUrl = ArmoryView::specializationIconUrl((int)$signup['specializationID']);
            }

            return new RaidRosterEntry(
                $entry['userID'],
                $profiles[$entry['userID']],
                $entry['decision'],
                $entry['role'],
                $entry['eligible'],
                $entry['tankMark'],
                $entry['isLeader'],
                $entry['companions'],
                $character,
                $specializationName,
                $specializationIconUrl,
            );
        };

        // E23: Buffs aus den Zusagen „ja“ mit berechtigtem Charakter (nur diese stehen in den Rollen)
        $members = [];
        foreach ($data['roles'] as $group) {
            foreach ($group['entries'] as $entry) {
                $member = self::buffMember($signups[$entry['userID']] ?? null, $characters);
                if ($member !== null) {
                    $members[] = $member;
                }
            }
        }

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
            \array_map($toEntry, $data['ineligible']),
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
            \array_map(static fn (array $effect) => (object)$effect, RaidBuffs::evaluate($members)),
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

        $minLevel = $raid->getMinLevel();
        $characters = $this->getEligibleCharacters($userID, $raid);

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
        if ($signup !== null && $signup['characterID'] !== null && isset($own[$signup['characterID']])) {
            $selectedRole = $signup['role'];
            $selectedCharacterID = $signup['characterID'];
            $selectedSpecializationID = (int)($signup['specializationID'] ?? 0);
        } elseif ($characters !== []) {
            $main = $characters[0];
            $selectedCharacterID = (int)$main->characterID;
            $selectedSpecializationID = (int)($main->getSpecializationID() ?? 0);
            $selectedRole = (string)($main->getRole() ?? '');
        }

        // E24: was im Raid noch fehlt, aus den gespeicherten Zusagen „ja“ der anderen (ohne den eigenen Eintrag). Die
        // Teilnehmerliste des Kalenders steht im Dialog nicht zur Verfügung; Grundlage sind daher die Anmeldungen.
        $others = RaidStore::getSignups($eventDateID);
        unset($others[$userID]);
        $others = \array_filter($others, static fn (array $other): bool => $other['decision'] === 'yes');
        $otherCharacters = $this->readCharacters($others);
        $members = [];
        foreach (self::withEligibility($others, $otherCharacters, $minLevel) as $other) {
            $member = self::buffMember($other, $otherCharacters);
            if ($member !== null) {
                $members[] = $member;
            }
        }
        $effects = [];
        foreach (RaidBuffs::evaluate($members) as $effect) {
            $effects[] = (object)($effect + ['providers' => RaidBuffs::providerList($effect['key'])]);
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
            $minLevel,
            $effects,
        );
    }

    /**
     * Eigene Gildencharaktere ab der Mindeststufe der Vorlage (E20), Reihenfolge wie UserCharacterList (Main zuerst).
     *
     * @return list<Character>
     */
    public function getEligibleCharacters(int $userID, Raid $raid): array
    {
        if ($userID <= 0) {
            return [];
        }
        $characterList = new UserCharacterList($userID);
        $characterList->readObjects();
        $minLevel = $raid->getMinLevel();

        return \array_values(\array_filter(
            $characterList->getObjects(),
            static fn (Character $character): bool => RaidRoster::isEligibleCharacter(
                (int)$character->level,
                $character->guildRank !== null ? (int)$character->guildRank : null,
                $minLevel
            )
        ));
    }

    /**
     * Serverseitige Sperre der eigenen Zusage „ja“/„vielleicht“ im Kalender (E20 Punkt 5, ab 0.2.0): wirft eine
     * NamedUserException, wenn das Termin-Datum ein Raid-Termin ist und der Benutzer keinen berechtigten Charakter hat.
     * Außerhalb von Raid-Terminen oder ohne verfügbaren Kalender (Selbstprüfung) geschieht nichts.
     *
     * @throws NamedUserException
     */
    public function assertParticipationAllowed(int $eventDateID, int $userID): void
    {
        $eventDate = CalendarBridge::getEventDate($eventDateID);
        $raid = $eventDate !== null ? $this->getRaid($eventDate) : null;
        if ($raid === null || $this->getEligibleCharacters($userID, $raid) !== []) {
            return;
        }

        throw new NamedUserException(WCF::getLanguage()->getDynamicVariable(
            'wcf.lootandorder.raid.signup.error.noCharacter',
            ['minLevel' => $raid->getMinLevel()]
        ));
    }

    /**
     * Ob die gespeicherte Anmeldung eines Benutzers berechtigt ist (E20; für Kennzeichen, SetRaidMark).
     *
     * @param array{characterID: int|null, role: string}|null $signup
     */
    public function isEligibleSignup(int $userID, ?array $signup, Raid $raid): bool
    {
        if ($signup === null) {
            return false;
        }
        $signups = [$userID => $signup];

        return self::withEligibility($signups, $this->readCharacters($signups), $raid->getMinLevel())[$userID]['eligible'];
    }

    /**
     * Ergänzt jede Anmeldung um `eligible` (E20): Charakter noch dem Benutzer zugeordnet, Gildencharakter, Stufe ≥
     * Mindeststufe, gültige Rolle.
     *
     * @param array<int, array{characterID: int|null, role: string}> $signups userID => Anmeldung
     * @param array<int, Character> $characters characterID => Charakter (readCharacters())
     * @return array<int, array> userID => Anmeldung mit `eligible`
     */
    private static function withEligibility(array $signups, array $characters, int $minLevel): array
    {
        foreach ($signups as $userID => $signup) {
            $character = $signup['characterID'] !== null ? ($characters[$signup['characterID']] ?? null) : null;
            $signups[$userID]['eligible'] = $character !== null
                && GameData::isRole($signup['role'])
                && RaidRoster::isEligibleCharacter(
                    (int)$character->level,
                    $character->guildRank !== null ? (int)$character->guildRank : null,
                    $minLevel
                );
        }

        return $signups;
    }

    /**
     * Klasse und gültige Spezialisierung einer berechtigten Anmeldung für RaidBuffs (null: nicht berechtigt).
     *
     * @param array{characterID: int|null, specializationID: int|null, eligible?: bool}|null $signup
     * @param array<int, Character> $characters
     * @return array{classID: int, specializationID: int|null}|null
     */
    private static function buffMember(?array $signup, array $characters): ?array
    {
        if ($signup === null || !($signup['eligible'] ?? false)) {
            return null;
        }
        $character = $characters[$signup['characterID']] ?? null;
        if ($character === null) {
            return null;
        }
        $classID = (int)$character->classID;
        $specializationID = $signup['specializationID'];
        if ($specializationID !== null && !\in_array($specializationID, GameData::specializationIDs($classID), true)) {
            $specializationID = null;
        }

        return ['classID' => $classID, 'specializationID' => $specializationID];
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
