<?php

namespace wcf\system\lootandorder;

use wcf\system\WCF;
use wcf\util\JSON;

/**
 * Lädt die 27 Talentbäume und die Symbole der Talente im Hintergrund (ab Roster 0.27.0, Cronjob alle 15 Minuten,
 * docs/roster-0.27.0-plan.md §4.2). Spieldaten, nicht personenbezogen.
 *
 * Bäume: je Lauf höchstens BATCH_SIZE, in der Forensprache. Fällig ist ein Baum, der fehlt, in einer anderen Sprache
 * vorliegt oder älter als MAX_AGE ist; zuerst die Klassen der Gilde. Nach einem Fehler oder einer unbrauchbaren Antwort
 * (TalentTreeData::parse()) wächst die Wartezeit wie bei den Rezepten (RefreshBackoff), der bisherige Baum bleibt.
 *
 * Symbole: danach im selben Lauf (sofern das Zeitbudget reicht) die fehlenden oder ablaufenden Symbole von höchstens
 * ICON_TREES Bäumen (16 bis 20 Talente je Baum). Je Baum höchstens ein Versuch je ICON_RETRY, nach einem Fehler nach
 * ICON_ERROR_RETRY. Regel und Speicher wie bei den Item-Symbolen: CharacterArmory::deleteExpired() löscht Bilder nach 30
 * Tagen, deshalb werden sie einen Tag vorher erneuert.
 *
 * Eine Drosselung durch Blizzard beendet den Lauf und zählt nicht als Fehlversuch. Der Status des letzten Laufs liegt in
 * der Registry (nur Zeit, Ergebnis, Anzahlen und Fehlertext).
 *
 * @method static array{time: int, result: string, checked: int, updated: int, icons: int, message: string}|null getStatus()
 *
 * @license MIT
 */
final class TalentTreeRefresh
{
    use TStoredStatus;

    public const BATCH_SIZE = 9;

    public const ICON_TREES = 2;

    // wie die Symbole: neu, bevor 30 Tage um sind (ProfileRefresh::EXPIRE_AGE)
    public const MAX_AGE = 29 * 86400;

    public const ICON_RETRY = 86400;

    public const ICON_ERROR_RETRY = 3600;

    public const ERROR_RETRY_AFTER = 600;

    public const ERROR_RETRY_MAX = 86400;

    /** Abstand zwischen zwei Neuabrufen eines Baums, der nicht zu den Rängen eines Charakters passt (markOutdated()) */
    public const OUTDATED_RETRY = 86400;

    public const TIME_BUDGET = 20;

    public const RESULT_OK = 'ok';

    public const RESULT_ERROR = 'error';

    public const RESULT_NOT_CONFIGURED = 'notConfigured';

    public const RESULT_THROTTLED = 'throttled';

    private const REGISTRY_STATUS = 'talentTreeRefresh';

    /**
     * @param ?BlizzardApiClient $client für Tests mit vorgegebenem HTTP-Client; ohne Angabe der echte
     * @param ?\Closure(): float $clock Sekundenzähler für das Zeitbudget (Tests); ohne Angabe microtime(true)
     * @return array{time: int, result: string, checked: int, updated: int, icons: int, message: string}
     */
    public static function run(?BlizzardApiClient $client = null, ?int $time = null, ?\Closure $clock = null): array
    {
        $time ??= \TIME_NOW;
        $clock ??= static fn (): float => \microtime(true);
        $status = [
            'time' => $time,
            'result' => self::RESULT_OK,
            'checked' => 0,
            'updated' => 0,
            'icons' => 0,
            'message' => '',
        ];

        if ($client === null) {
            if (!BlizzardApiClient::isConfigured()) {
                $status['result'] = self::RESULT_NOT_CONFIGURED;

                return self::storeStatus($status);
            }
            $client = new BlizzardApiClient();
        }

        $start = $clock();
        $locale = CharacterArmory::getLocale();
        $specializationIDs = self::getCandidates($locale, $time, self::BATCH_SIZE);
        if ($specializationIDs !== []) {
            try {
                $treeIDs = TalentTreeData::parseIndex($client->getTalentTreeIndex());
                $status = self::refreshTrees($client, $specializationIDs, $treeIDs, $locale, $time, $status);
            } catch (BlizzardApiException $e) {
                // keine Übersicht, kein Token oder schon gedrosselt: kein Baum abgefragt
                return self::storeStatus(self::withError($status, $e));
            }
            if ($status['result'] === self::RESULT_THROTTLED) {
                return self::storeStatus($status);
            }
        }

        if ($clock() - $start < self::TIME_BUDGET) {
            $status = self::refreshIcons($client, $time, $status);
        }

        return self::storeStatus($status);
    }

    /**
     * @param list<int> $specializationIDs
     * @param array<int, int> $treeIDs Spezialisierungs-ID => Baum-ID
     */
    private static function refreshTrees(
        BlizzardApiClient $client,
        array $specializationIDs,
        array $treeIDs,
        string $locale,
        int $time,
        array $status
    ): array {
        $wanted = \array_intersect_key($treeIDs, \array_flip($specializationIDs));
        $errors = [];
        $responses = $wanted !== [] ? $client->getTalentTrees($wanted, $locale, $errors) : [];
        foreach ($specializationIDs as $specializationID) {
            $error = $errors[$specializationID] ?? null;
            if ($error !== null) {
                $status = self::withError($status, $error);
                if ($error->isThrottled()) {
                    continue;
                }
            }
            $status['checked']++;
            $tree = TalentTreeData::parse($responses[$specializationID] ?? null, $specializationID);
            if ($tree === null) {
                self::saveFailure($specializationID, $time);
                if ($error === null && $status['result'] === self::RESULT_OK) {
                    $status['result'] = self::RESULT_ERROR;
                    $status['message'] = "Talent tree {$specializationID}: missing or unexpected response";
                }
            } else {
                self::store($specializationID, $wanted[$specializationID], $tree, $locale, $time);
                $status['updated']++;
            }
        }

        return $status;
    }

    private static function refreshIcons(BlizzardApiClient $client, int $time, array $status): array
    {
        $candidates = self::getIconCandidates($time, self::ICON_TREES);
        if ($candidates === []) {
            return $status;
        }

        $spellIDs = \array_values(\array_unique(\array_merge(...\array_values($candidates))));
        $retry = $time;
        try {
            ArmoryImages::storeSpellIcons($client, $spellIDs, $time);
        } catch (BlizzardApiException $e) {
            $status = self::withError($status, $e);
            $retry = $e->isThrottled() ? 0 : $time - self::ICON_RETRY + self::ICON_ERROR_RETRY;
        }
        $sql = "UPDATE  wcf1_lootandorder_talent_tree
                SET     lastIconAttempt = ?
                WHERE   specializationID IN (?" . \str_repeat(',?', \count($candidates) - 1) . ")";
        WCF::getDB()->prepare($sql)->execute([$retry, ...\array_keys($candidates)]);
        $status['icons'] = \count(\array_filter(
            ArmoryImages::getTimes(\array_map(static fn (int $id) => "spell-{$id}", $spellIDs)),
            static fn (int $stored) => $stored === $time
        ));

        return $status;
    }

    /**
     * Status mit Ergebnis und Text eines Fehlers; eine Drosselung überwiegt andere Fehler desselben Laufs.
     */
    private static function withError(array $status, BlizzardApiException $e): array
    {
        if ($status['result'] !== self::RESULT_THROTTLED) {
            $status['result'] = $e->isThrottled() ? self::RESULT_THROTTLED : self::RESULT_ERROR;
            $status['message'] = \mb_substr($e->getMessage(), 0, 300);
        }

        return $status;
    }

    /**
     * Zählt einen Fehlversuch; ein vorhandener Baum bleibt.
     */
    private static function saveFailure(int $specializationID, int $time): void
    {
        $sql = "INSERT INTO wcf1_lootandorder_talent_tree
                            (specializationID, lastAttempt, failures)
                VALUES      (?, ?, 1)
                ON DUPLICATE KEY UPDATE
                            lastAttempt = VALUES(lastAttempt),
                            failures = LEAST(failures + 1, " . RefreshBackoff::MAX_FAILURES . ")";
        WCF::getDB()->prepare($sql)->execute([$specializationID, $time]);
    }

    /**
     * @param array{name: string, talents: list<array>} $tree TalentTreeData::parse()
     */
    private static function store(int $specializationID, int $treeID, array $tree, string $locale, int $time): void
    {
        $sql = "INSERT INTO wcf1_lootandorder_talent_tree
                            (specializationID, treeID, name, talents, locale, lastFetch, lastAttempt, failures)
                VALUES      (?, ?, ?, ?, ?, ?, ?, 0)
                ON DUPLICATE KEY UPDATE
                            treeID = VALUES(treeID),
                            name = VALUES(name),
                            talents = VALUES(talents),
                            locale = VALUES(locale),
                            lastFetch = VALUES(lastFetch),
                            lastAttempt = VALUES(lastAttempt),
                            failures = 0,
                            lastIconAttempt = 0";
        WCF::getDB()->prepare($sql)->execute([
            $specializationID,
            $treeID,
            $tree['name'],
            JSON::encode($tree['talents']),
            $locale,
            $time,
            $time,
        ]);
    }

    /**
     * Spezialisierungen der fälligen Bäume: Klassen der Gilde zuerst, darin fehlende vor veralteten.
     *
     * @return list<int>
     */
    public static function getCandidates(string $locale, int $time, int $limit): array
    {
        $sql = "SELECT  specializationID, locale, lastFetch, lastAttempt, failures
                FROM    wcf1_lootandorder_talent_tree";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute();
        $rows = [];
        while ($row = $statement->fetchArray()) {
            $rows[(int)$row['specializationID']] = $row;
        }

        $due = [];
        foreach (self::specializationsByGuildClass() as $order => $specializationID) {
            $row = $rows[$specializationID] ?? null;
            $lastFetch = (int)($row['lastFetch'] ?? 0);
            if ($row !== null && $row['locale'] === $locale && $lastFetch > $time - self::MAX_AGE) {
                continue;
            }
            $failures = (int)($row['failures'] ?? 0);
            if (
                $failures > 0
                && (int)$row['lastAttempt'] >= $time - RefreshBackoff::delay($failures, self::ERROR_RETRY_AFTER, self::ERROR_RETRY_MAX)
            ) {
                continue;
            }
            $due[$specializationID] = [$failures > 0, $order];
        }
        \uasort($due, static fn (array $a, array $b) => $a <=> $b);

        return \array_slice(\array_keys($due), 0, $limit);
    }

    /**
     * Bäume mit fehlenden oder ablaufenden Symbolen (Klassen der Gilde zuerst) und die Zauber-IDs dieser Symbole.
     *
     * @return array<int, list<int>> Spezialisierungs-ID => Zauber-IDs
     */
    public static function getIconCandidates(int $time, int $limit): array
    {
        $result = [];
        foreach (self::missingIcons($time) as $specializationID => ['spellIDs' => $spellIDs, 'lastIconAttempt' => $lastIconAttempt]) {
            if ($spellIDs !== [] && $lastIconAttempt <= $time - self::ICON_RETRY) {
                $result[$specializationID] = $spellIDs;
                if (\count($result) === $limit) {
                    break;
                }
            }
        }

        return $result;
    }

    /**
     * Fortschritt für das ACP: Zahl der Bäume (`total`), davon in der Forensprache geladen (`loaded`), und Talente der
     * geladenen Bäume ohne aktuelles Symbol (`iconsMissing`).
     *
     * @return array{total: int, loaded: int, iconsMissing: int}
     */
    public static function getProgress(string $locale, int $time): array
    {
        $sql = "SELECT  COUNT(*)
                FROM    wcf1_lootandorder_talent_tree
                WHERE   talents IS NOT NULL
                    AND locale = ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$locale]);

        return [
            'total' => \count(GameData::allSpecializationIDs()),
            'loaded' => (int)$statement->fetchSingleColumn(),
            'iconsMissing' => \array_sum(\array_map(
                static fn (array $tree) => \count($tree['spellIDs']),
                self::missingIcons($time)
            )),
        ];
    }

    /**
     * Gespeicherte Bäume je Spezialisierung.
     *
     * @param list<int> $specializationIDs
     * @return array<int, array{name: string, talents: list<array>}>
     */
    public static function getTrees(array $specializationIDs): array
    {
        if ($specializationIDs === []) {
            return [];
        }
        $sql = "SELECT  specializationID, name, talents
                FROM    wcf1_lootandorder_talent_tree
                WHERE   talents IS NOT NULL
                    AND specializationID IN (?" . \str_repeat(',?', \count($specializationIDs) - 1) . ")";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute(\array_values($specializationIDs));
        $result = [];
        while ($row = $statement->fetchArray()) {
            $talents = JSON::decode($row['talents'], true);
            if (\is_array($talents) && $talents !== []) {
                $result[(int)$row['specializationID']] = ['name' => $row['name'], 'talents' => $talents];
            }
        }

        return $result;
    }

    /**
     * Merkt einen Baum zum Neuabruf vor, der nicht zu den Rängen eines Charakters passt (z. B. nach einem Patch); höchstens
     * einmal je OUTDATED_RETRY, damit ein dauerhaft abweichender Charakter nicht jeden Lauf einen Abruf auslöst.
     */
    public static function markOutdated(int $specializationID, ?int $time = null): void
    {
        $sql = "UPDATE  wcf1_lootandorder_talent_tree
                SET     lastFetch = 0
                WHERE   specializationID = ?
                    AND lastFetch > 0
                    AND lastAttempt < ?";
        WCF::getDB()->prepare($sql)->execute([$specializationID, ($time ?? \TIME_NOW) - self::OUTDATED_RETRY]);
    }

    /**
     * Je geladenem Baum die Zauber-IDs ohne aktuelles Symbol, Klassen der Gilde zuerst.
     *
     * @return array<int, array{spellIDs: list<int>, lastIconAttempt: int}>
     */
    private static function missingIcons(int $time): array
    {
        $specializationIDs = self::specializationsByGuildClass();
        $trees = self::getTrees($specializationIDs);
        if ($trees === []) {
            return [];
        }
        $sql = "SELECT  specializationID, lastIconAttempt
                FROM    wcf1_lootandorder_talent_tree";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute();
        $attempts = $statement->fetchMap('specializationID', 'lastIconAttempt');
        $sql = "SELECT  imageKey
                FROM    wcf1_lootandorder_armory_image
                WHERE   imageKey LIKE 'spell-%'
                    AND time >= ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$time - ProfileRefresh::EXPIRE_AGE + ArmoryImages::CHARACTER_IMAGE_TTL]);
        $current = \array_flip($statement->fetchAll(\PDO::FETCH_COLUMN));

        $result = [];
        foreach ($specializationIDs as $specializationID) {
            if (!isset($trees[$specializationID])) {
                continue;
            }
            $result[$specializationID] = [
                'spellIDs' => \array_values(\array_filter(
                    \array_column($trees[$specializationID]['talents'], 'spell'),
                    static fn (int $spellID) => !isset($current["spell-{$spellID}"])
                )),
                'lastIconAttempt' => (int)($attempts[$specializationID] ?? 0),
            ];
        }

        return $result;
    }

    /**
     * Alle bekannten Spezialisierungen, die der Klassen in der Gilde zuerst.
     *
     * @return list<int>
     */
    private static function specializationsByGuildClass(): array
    {
        $sql = "SELECT  DISTINCT classID
                FROM    wcf1_lootandorder_character
                WHERE   region = ?
                    AND guildRank IS NOT NULL";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([BlizzardApiClient::getRegion()]);
        $guildClasses = \array_map('intval', $statement->fetchAll(\PDO::FETCH_COLUMN));

        $first = $others = [];
        foreach (GameData::SPECIALIZATIONS as $classID => $specializations) {
            if (\in_array($classID, $guildClasses, true)) {
                $first = [...$first, ...\array_keys($specializations)];
            } else {
                $others = [...$others, ...\array_keys($specializations)];
            }
        }

        return [...$first, ...$others];
    }
}
