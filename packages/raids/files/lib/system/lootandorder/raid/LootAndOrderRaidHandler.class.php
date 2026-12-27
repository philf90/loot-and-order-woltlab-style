<?php

namespace wcf\system\lootandorder\raid;

use wcf\data\lootandorder\character\Character;
use wcf\data\lootandorder\character\CharacterList;
use wcf\data\lootandorder\character\UserCharacterList;
use wcf\data\lootandorder\raid\Raid;
use wcf\data\lootandorder\raid\RaidCandidateList;
use wcf\system\cache\runtime\UserProfileRuntimeCache;
use wcf\system\exception\NamedUserException;
use wcf\system\lootandorder\ArmoryView;
use wcf\system\lootandorder\GameData;
use wcf\system\SingletonFactory;
use wcf\system\WCF;

use function wcf\functions\exception\logThrowable;

/**
 * Zugang der Templates zum Raid-Paket (Template-Variable `$lootAndOrderRaidHandler`, bereitgestellt von
 * LootAndOrderRaidTemplateListener; bis 0.2.1 ein Core-Objekt).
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
     * Raid-Felder des Teilnahme-Dialogs als HTML ('' außerhalb von Raid-Terminen).
     */
    public function renderSignupFields(mixed $eventDate): string
    {
        return $this->render(
            '__lootAndOrderRaidSignupFields',
            'lootAndOrderRaidSignup',
            fn (): ?object => $this->getSignupForm($eventDate)
        );
    }

    /**
     * Raid-Roster der Terminseite als HTML ('' außerhalb von Raid-Terminen).
     */
    public function renderRoster(mixed $eventDate, mixed $participantList): string
    {
        // Auch die Prüfung auf Ablauf steht in render() (ab 0.4.1): Während der Deinstallation fehlen ihr Klassen oder Tabellen
        $expired = $this->render(
            '__lootAndOrderRaidRosterExpired',
            'lootAndOrderRaid',
            fn (): ?object => $this->isExpiredRaid($eventDate) ? (object)[
                'title' => $this->getRaid($eventDate)->getTitle(),
                'days' => RaidRoster::KEEP_DAYS,
            ] : null
        );

        return $expired !== '' ? $expired : $this->render(
            '__lootAndOrderRaidRoster',
            'lootAndOrderRaidRoster',
            fn (): ?object => $this->getRoster($eventDate, $participantList)
        );
    }

    /**
     * Kurzfassung für die Box „Termin-Informationen“ als HTML ('' außerhalb von Raid-Terminen).
     */
    public function renderSummary(mixed $eventDate, mixed $participantList): string
    {
        return $this->render(
            '__lootAndOrderRaidSummary',
            'lootAndOrderRaidRoster',
            fn (): ?object => $this->getRoster($eventDate, $participantList)
        );
    }

    /**
     * Fehlt während Installation, Update oder Deinstallation ein Teil des Pakets (Template, Tabelle), bleibt die Seite
     * des Kalenders erreichbar (K18): Der Fehler steht im Protokoll, die Seite erscheint ohne die Raid-Angaben.
     *
     * @param \Closure(): ?object $view
     */
    private function render(string $templateName, string $variable, \Closure $view): string
    {
        try {
            $object = $view();

            return $object !== null ? WCF::getTPL()->render('wcf', $templateName, [$variable => $object]) : '';
        } catch (\Throwable $e) {
            logThrowable($e);

            return '';
        }
    }

    /**
     * Termin-Datum eines Raids, das der aktuelle Benutzer lesen darf. Null ohne Unterschied, ob es das Termin-Datum
     * nicht gibt, ob es kein Raid ist oder ob das Leserecht fehlt (K17): Endpunkte antworten dann gleich. Ebenso nach
     * Ablauf der Aufbewahrung (F7), sonst entstünden Einträge, die der nächste Cronjob wieder löscht.
     */
    public function getReadableRaidDate(int $eventDateID): ?object
    {
        $eventDate = CalendarBridge::getEventDate($eventDateID);

        return $eventDate !== null && CalendarBridge::canReadEvent($eventDate) && $this->getRaid($eventDate) !== null
            && !CalendarBridge::isExpired($eventDate)
            ? $eventDate
            : null;
    }

    /**
     * Ob der aktuelle Benutzer jederzeit Anmeldungen ändern darf, auch die anderer (F6): der gesetzte Raidleiter und
     * alle mit dem Gruppenrecht „Kann Raid-Roster verwalten“ (Administratoren ab Werk, Offiziere per Gruppenrecht).
     */
    public function canEditSignups(object $eventDate): bool
    {
        $userID = (int)WCF::getUser()->userID;

        return $userID > 0 && (
            (bool)WCF::getSession()->getPermission(self::PERMISSION_MANAGE)
            || RaidStore::getLeaderUserID(CalendarBridge::getEventDateID($eventDate)) === $userID
        );
    }

    /**
     * Raid-Termin, dessen Anmeldungen nach RaidRoster::KEEP_DAYS Tagen gelöscht werden (F7, ab 0.4.0): Die Terminseite
     * zeigt statt des Rosters einen Hinweis, sonst stünden dort alle Zusagen als „nicht berechtigt“.
     */
    private function isExpiredRaid(mixed $eventDate): bool
    {
        return CalendarBridge::isEventDate($eventDate)
            && CalendarBridge::isExpired($eventDate)
            && $this->getRaid($eventDate) !== null;
    }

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
        if ($raid === null || CalendarBridge::isExpired($eventDate) || !CalendarBridge::canViewParticipationList($eventDate)) {
            return null;
        }
        $eventDateID = CalendarBridge::getEventDateID($eventDate);
        if (\array_key_exists($eventDateID, $this->rosters)) {
            return $this->rosters[$eventDateID];
        }

        $signups = RaidStore::getSignups($eventDateID);
        $profiles = $participants = [];
        foreach (CalendarBridge::readParticipants($participantList) as $participant) {
            $profiles[$participant['userID']] = $participant['profile'];
            unset($participant['profile']);
            $participants[] = $participant;
        }
        // F6: Einträge der Raidleitung gelten statt der Entscheidung im Kalender; Ergänzte stehen dort nicht
        $participants = RaidRoster::applyOverrides($participants, $signups);
        $missingUserIDs = \array_values(\array_diff(\array_column($participants, 'userID'), \array_keys($profiles)));
        if ($missingUserIDs !== []) {
            $profiles += \array_filter(UserProfileRuntimeCache::getInstance()->getObjects($missingUserIDs));
            $participants = \array_values(\array_filter(
                $participants,
                static fn (array $participant): bool => isset($profiles[$participant['userID']])
            ));
        }
        $leaderUserID = RaidStore::getLeaderUserID($eventDateID);
        $characters = $this->readCharacters($signups);
        $signups = self::withEligibility($signups, $characters, $raid->getMinLevel());
        $data = RaidRoster::build(
            $raid->getSlots(),
            (int)$raid->raidSize,
            $participants,
            $signups,
            $leaderUserID
        );

        $toEntry = function (array $entry) use ($profiles, $signups, $characters): RaidRosterEntry {
            $signup = $signups[$entry['userID']] ?? null;
            $character = $characters[$entry['userID']] ?? null;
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
                $entry['isOverride'],
            );
        };

        // E23: Buffs aus den Zusagen „ja“ mit berechtigtem Charakter (nur diese stehen in den Rollen)
        $members = [];
        foreach ($data['roles'] as $group) {
            foreach ($group['entries'] as $entry) {
                $member = self::buffMember($signups[$entry['userID']] ?? null, $characters[$entry['userID']] ?? null);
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
        $canEditSignups = $this->canEditSignups($eventDate);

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
            CalendarBridge::getClosingTime($eventDate),
            $canEditSignups,
            $canEditSignups && (new RaidCandidateList($raid->getMinLevel()))->countObjects() > 0,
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
        if ($raid === null || $userID <= 0 || CalendarBridge::isExpired($eventDate)) {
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
        foreach (self::withEligibility($others, $otherCharacters, $minLevel) as $otherUserID => $other) {
            $member = self::buffMember($other, $otherCharacters[$otherUserID] ?? null);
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
            CalendarBridge::getClosingTime($eventDate),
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
     * Berechtigte Charaktere für den Dialog der Raidleitung (F6): die des Benutzers oder mit 0 die aller Mitglieder.
     *
     * @return array<int, Character> characterID => Charakter mit `ownerID` und `ownerName`
     */
    public function getCandidates(Raid $raid, int $userID): array
    {
        $candidateList = new RaidCandidateList($raid->getMinLevel(), $userID);
        $candidateList->readObjects();

        return $candidateList->getObjects();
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
     * @param array<int, Character> $characters userID => Charakter (readCharacters())
     * @return array<int, array> userID => Anmeldung mit `eligible`
     */
    private static function withEligibility(array $signups, array $characters, int $minLevel): array
    {
        foreach ($signups as $userID => $signup) {
            $character = $characters[$userID] ?? null;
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
     * @param array{specializationID: int|null, eligible?: bool}|null $signup
     * @return array{classID: int, specializationID: int|null}|null
     */
    private static function buffMember(?array $signup, ?Character $character): ?array
    {
        if ($signup === null || $character === null || !($signup['eligible'] ?? false)) {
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
     * Charakter je Benutzer, nur solange er ihm noch zugeordnet ist. Nach dem Benutzer geordnet, nicht nach dem
     * Charakter: Nach einem Besitzerwechsel nennen zwei Anmeldungen denselben Charakter, zählen darf nur die des
     * neuen Besitzers (K14).
     *
     * @param array<int, array{characterID: int|null}> $signups userID => Anmeldung
     * @return array<int, Character> userID => Charakter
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

        $owners = RaidStore::getCharacterOwners($characterIDs);
        $characters = [];
        foreach ($signups as $userID => $signup) {
            $characterID = $signup['characterID'];
            if ($characterID !== null && ($owners[$characterID] ?? null) === $userID && isset($list->getObjects()[$characterID])) {
                $characters[$userID] = $list->getObjects()[$characterID];
            }
        }

        return $characters;
    }
}
