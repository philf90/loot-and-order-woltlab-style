<?php

namespace wcf\system\lootandorder;

use wcf\data\lootandorder\character\Character;
use wcf\data\lootandorder\quest\Quest;
use wcf\data\lootandorder\quest\QuestList;
use wcf\system\WCF;
use wcf\util\JSON;

/**
 * Raid-Bereitschaft der Gilde (ab Roster 0.39.0, docs/raid-readiness-plan.md): Einstimmung (RaidAttunement) und Ausrüstung (GearCheck) für den
 * Reiter „Raid“ der Gildenhalle und die Armory-Seite. Gezählt werden Charaktere der Gilde ab RaidAttunement::MIN_LEVEL.
 *
 * Die Einstimmung sehen Mitglieder mit dem Recht der Gildenhalle, die Ausrüstung nur der Besitzer und die Raidleitung (E2, E3). Verbirgt der
 * Besitzer seine Quests, sehen nur er und die Raidleitung den Charakter hier, ohne Angabe zur Einstimmung (E9).
 *
 * @phpstan-import-type Progress from RaidAttunement
 * @phpstan-import-type Gear from GearCheck
 * @phpstan-type Entry array{character: Character, userID: ?int, isHidden: bool, attunement: ?Progress, gear: ?Gear, isStale: bool}
 *
 * @license MIT
 */
final class RaidReadiness
{
    /** Recht aus dem Raid-Paket; ohne dieses Paket gibt es keine Raidleitung */
    public const PERMISSION_LEAD = 'user.lootandorder.canManageRaidRoster';

    /** Ab diesem Alter des letzten Logins gelten die Angaben zur Ausrüstung als veraltet */
    public const STALE_AGE = 7 * 86400;

    /** Charaktere „am nächsten dran“, solange niemand die Mindeststufe hat */
    private const MAX_NEAREST = 3;

    private function __construct()
    {
    }

    public static function isLead(): bool
    {
        return (bool)WCF::getSession()->getPermission(self::PERMISSION_LEAD);
    }

    /**
     * Charaktere, die der Betrachter sehen darf: die am weitesten zuerst, ohne Angabe zuletzt.
     *
     * @return list<Entry>
     */
    public static function getEntries(int $viewerUserID, bool $isLead, int $time = \TIME_NOW): array
    {
        $sql = "SELECT      c.*, ctu.userID, COALESCE(ctu.hideQuests, 0) AS hideQuests, a.attunementLogin, armory.data AS armoryData
                FROM        wcf1_lootandorder_character c
                LEFT JOIN   wcf1_lootandorder_character_activity a
                ON          a.characterID = c.characterID
                LEFT JOIN   wcf1_lootandorder_character_to_user ctu
                ON          ctu.characterID = c.characterID
                LEFT JOIN   wcf1_lootandorder_character_armory armory
                ON          armory.characterID = c.characterID
                WHERE       c.region = ?
                        AND c.guildRank IS NOT NULL
                        AND c.level >= ?
                ORDER BY    c.level DESC, c.name, c.surname, c.characterID";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([BlizzardApiClient::getRegion(), RaidAttunement::MIN_LEVEL]);
        $rows = $statement->fetchAll(\PDO::FETCH_ASSOC);
        $completed = self::getCompleted(\array_map(static fn (array $row) => (int)$row['characterID'], $rows));

        $entries = [];
        foreach ($rows as $row) {
            $userID = $row['userID'] !== null ? (int)$row['userID'] : null;
            $isHidden = (bool)$row['hideQuests'];
            if ($isHidden && !$isLead && ($viewerUserID === 0 || $userID !== $viewerUserID)) {
                continue;
            }
            $armory = self::decode($row['armoryData']);
            unset($row['armoryData']);
            $character = new Character(null, $row);
            $entries[] = [
                'character' => $character,
                'userID' => $userID,
                'isHidden' => $isHidden,
                'attunement' => $isHidden ? null : self::getProgress((int)$row['attunementLogin'], $completed[$character->characterID] ?? [], $armory),
                'gear' => $isLead ? GearCheck::evaluate($armory['items'] ?? [], $armory['stats'] ?? [], (int)$character->classID) : null,
                'isStale' => self::isStale($character, $time),
            ];
        }
        // stabil: bei Gleichstand bleibt die Reihenfolge der Abfrage
        \usort($entries, static fn (array $a, array $b) => ($b['attunement']['count'] ?? -1) <=> ($a['attunement']['count'] ?? -1));

        return $entries;
    }

    /**
     * Zahl der Eingestimmten unter den Charakteren mit Angabe.
     *
     * @param list<Entry> $entries
     * @return array{complete: int, known: int}
     */
    public static function count(array $entries): array
    {
        $known = \array_filter(\array_column($entries, 'attunement'));

        return ['complete' => \count(\array_filter(\array_column($known, 'isComplete'))), 'known' => \count($known)];
    }

    /**
     * Schritte, die mindestens zwei Spielern als Nächstes bevorstehen, der weiteste zuerst. Mehrere Charaktere desselben Benutzers gelten als
     * einer (wie QuestCompanions); Schritte mit denselben Charakteren stehen zusammen.
     *
     * @param list<Entry> $entries
     * @return list<array{questIDs: non-empty-list<int>, characters: non-empty-list<Character>}>
     */
    public static function getCompanions(array $entries): array
    {
        $characters = $players = [];
        foreach ($entries as $entry) {
            foreach ($entry['attunement']['next'] ?? [] as $questID) {
                $characters[$questID][] = $entry['character'];
                $players[$questID][$entry['userID'] !== null ? "user-{$entry['userID']}" : "character-{$entry['character']->characterID}"] = true;
            }
        }

        $groups = [];
        foreach (\array_reverse(RaidAttunement::getSteps()) as $questID) {
            if (\count($players[$questID] ?? []) < 2) {
                continue;
            }
            $key = \implode(',', \array_map(static fn (Character $character) => $character->characterID, $characters[$questID]));
            $groups[$key] ??= ['questIDs' => [], 'characters' => $characters[$questID]];
            \array_unshift($groups[$key]['questIDs'], $questID);
        }

        return \array_values($groups);
    }

    /**
     * Die höchsten Charaktere der Gilde unter der Mindeststufe, solange niemand sie hat.
     *
     * @return ?list<Character> null, wenn jemand die Mindeststufe hat, auch wenn der Betrachter ihn nicht sehen darf (getEntries())
     */
    public static function getNearest(): ?array
    {
        $sql = "SELECT  COUNT(*)
                FROM    wcf1_lootandorder_character
                WHERE   region = ?
                    AND guildRank IS NOT NULL
                    AND level >= ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([BlizzardApiClient::getRegion(), RaidAttunement::MIN_LEVEL]);
        if ($statement->fetchSingleColumn()) {
            return null;
        }

        $sql = "SELECT      *
                FROM        wcf1_lootandorder_character
                WHERE       region = ?
                        AND guildRank IS NOT NULL
                        AND level > 0
                        AND level < ?
                ORDER BY    level DESC, name, surname, characterID";
        $statement = WCF::getDB()->prepare($sql, self::MAX_NEAREST);
        $statement->execute([BlizzardApiClient::getRegion(), RaidAttunement::MIN_LEVEL]);

        return \array_map(static fn (array $row) => new Character(null, $row), $statement->fetchAll(\PDO::FETCH_ASSOC));
    }

    /**
     * Quests der Einstimmung aus dem Verzeichnis, für Namen und Tooltips; was noch nicht geladen ist, fehlt.
     *
     * @param list<int> $questIDs
     * @return array<int, Quest>
     */
    public static function getQuests(array $questIDs): array
    {
        if ($questIDs === []) {
            return [];
        }
        $quests = new QuestList();
        $quests->setObjectIDs(\array_values(\array_unique($questIDs)));
        $quests->readObjects();

        return $quests->getObjects();
    }

    /**
     * Block „Raid-Vorbereitung“ der Armory-Seite.
     *
     * @param ?array $armory gespeicherter Stand (ArmoryData)
     * @return ?array{attunement: ?Progress, isHidden: bool, quests: array<int, Quest>, showGear: bool, gear: ?Gear, isStale: bool} null, wenn der Betrachter
     *         nichts sehen darf
     */
    public static function getForCharacter(Character $character, bool $isOwn, ?array $armory, int $time = \TIME_NOW): ?array
    {
        if (!$character->isInGuild() || $character->level < RaidAttunement::MIN_LEVEL) {
            return null;
        }
        $showGear = $isOwn || self::isLead();
        $sql = "SELECT      a.attunementLogin, COALESCE(ctu.hideQuests, 0) AS hideQuests
                FROM        wcf1_lootandorder_character c
                LEFT JOIN   wcf1_lootandorder_character_activity a
                ON          a.characterID = c.characterID
                LEFT JOIN   wcf1_lootandorder_character_to_user ctu
                ON          ctu.characterID = c.characterID
                WHERE       c.characterID = ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$character->characterID]);
        $row = $statement->fetchArray() ?: [];
        $isHidden = !empty($row['hideQuests']);
        if (!$showGear && ($isHidden || !WCF::getSession()->getPermission('user.lootandorder.canViewGuildHall'))) {
            return null;
        }

        return [
            'attunement' => $isHidden ? null : self::getProgress(
                (int)($row['attunementLogin'] ?? 0),
                self::getCompleted([$character->characterID])[$character->characterID] ?? [],
                $armory
            ),
            'isHidden' => $isHidden,
            'quests' => $isHidden ? [] : self::getQuests(RaidAttunement::getSteps()),
            'showGear' => $showGear,
            'gear' => $showGear ? GearCheck::evaluate($armory['items'] ?? [], $armory['stats'] ?? [], (int)$character->classID) : null,
            'isStale' => self::isStale($character, $time),
        ];
    }

    /**
     * @param list<int> $completed
     * @return ?Progress null, solange Blizzard die erledigten Quests noch nicht genannt hat
     */
    private static function getProgress(int $attunementLogin, array $completed, ?array $armory): ?array
    {
        $hasAmulet = ($armory['items']['NECK']['itemID'] ?? null) === RaidAttunement::AMULET_ITEM_ID;

        return $attunementLogin !== 0 || $hasAmulet ? RaidAttunement::evaluate($completed, $hasAmulet) : null;
    }

    private static function isStale(Character $character, int $time): bool
    {
        return (int)$character->lastLogin < $time - self::STALE_AGE;
    }

    /**
     * @param list<int> $characterIDs
     * @return array<int, list<int>> Charakter-ID => gespeicherte Quests
     */
    private static function getCompleted(array $characterIDs): array
    {
        if ($characterIDs === []) {
            return [];
        }
        $sql = "SELECT  characterID, questID
                FROM    wcf1_lootandorder_character_attunement
                WHERE   characterID IN (?" . \str_repeat(',?', \count($characterIDs) - 1) . ")";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute($characterIDs);
        $result = [];
        while ($row = $statement->fetchArray()) {
            $result[(int)$row['characterID']][] = (int)$row['questID'];
        }

        return $result;
    }

    private static function decode(?string $data): ?array
    {
        if ($data === null || $data === '') {
            return null;
        }
        try {
            $data = JSON::decode($data);
        } catch (\Throwable) {
            return null;
        }

        return \is_array($data) && ($data['version'] ?? null) === ArmoryData::VERSION ? $data : null;
    }
}
