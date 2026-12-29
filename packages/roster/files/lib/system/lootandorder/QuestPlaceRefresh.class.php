<?php

namespace wcf\system\lootandorder;

use GuzzleHttp\ClientInterface;
use wcf\system\io\HttpFactory;
use wcf\system\WCF;
use wcf\util\JSON;

/**
 * Lädt Beginn und Abgabe der Quests, die in Beiträgen stehen oder ein Charakter offen hat, von selbst (ab Roster 0.35.0, Cronjob alle 15
 * Minuten, nach QuestLinkRefresh). Bis 0.34.1 standen alle Orte von Hand in QuestPlaces; diese Einträge haben weiter Vorrang.
 *
 * Out of Games wird schonend abgefragt: höchstens BATCH_SIZE Quests je Lauf, nacheinander mit Pause. Lehnt die Seite ab oder antwortet sie
 * nicht, ruht der Abruf (`pausedUntil`). Gespeicherte Orte bleiben bei jedem Fehler stehen. Seitenaufrufe fragen nie dort nach.
 *
 * `zones` übersetzt die englischen Zonen in die Sprache des Forums; die Namen kommen von Blizzard.
 *
 * @method static array{time: int, result: string, message: string, loaded: int, pausedUntil: int, zones: array<string, string>, zonesTime: int, zonesLocale: string}|null getStatus()
 *
 * @license MIT
 */
final class QuestPlaceRefresh
{
    use TStoredStatus;

    /** Quests je Lauf */
    public const BATCH_SIZE = 15;

    public const RESULT_OK = 'ok';

    public const RESULT_ERROR = 'error';

    public const RESULT_PAUSED = 'paused';

    /** Sekunden zwischen zwei Quests */
    private const GAP = 1;

    private const TIMEOUT = 10;

    private const TIME_BUDGET = 20;

    /** Alter, ab dem vollständige Orte aufgefrischt werden */
    private const MAX_AGE = 30 * 86400;

    /** dasselbe, wenn Beginn oder Abgabe fehlt */
    private const INCOMPLETE_AGE = 7 * 86400;

    /** Pause einer einzelnen Quest nach einem Fehler */
    private const RETRY = 86400;

    private const ZONES_AGE = 7 * 86400;

    private const REGISTRY_STATUS = 'questPlaceRefresh';

    public static function isEnabled(): bool
    {
        return \defined('LOOTANDORDER_QUEST_PLACES') && (bool)\LOOTANDORDER_QUEST_PLACES;
    }

    /**
     * @param ?ClientInterface $httpClient für Tests; ohne Angabe der echte
     * @param ?BlizzardApiClient $blizzard dasselbe
     * @param ?\Closure(): float $clock Sekundenzähler für das Zeitbudget (Tests)
     * @param ?\Closure(int): void $sleep Pause zwischen zwei Quests (Tests)
     */
    public static function run(
        ?ClientInterface $httpClient = null,
        ?BlizzardApiClient $blizzard = null,
        ?int $time = null,
        ?\Closure $clock = null,
        ?\Closure $sleep = null
    ): void {
        if (!self::isEnabled()) {
            return;
        }
        $time ??= \TIME_NOW;
        $clock ??= static fn (): float => \microtime(true);
        $sleep ??= static function (int $seconds): void {
            \sleep($seconds);
        };
        $status = ['time' => $time, 'result' => self::RESULT_OK, 'message' => '', 'loaded' => 0]
            + (self::getStatus() ?? []) + self::getStatusDefaults();
        $zoneError = self::refreshZones($status, $blizzard, $time);

        if ($status['pausedUntil'] > $time) {
            $status['result'] = self::RESULT_PAUSED;
            $status['message'] = self::getStatus()['message'] ?? '';
        } else {
            $error = self::load(
                new QuestPlaceSource($httpClient ?? HttpFactory::makeClientWithTimeout(self::TIMEOUT)),
                $status,
                $time,
                $clock,
                $sleep
            ) ?? $zoneError;
            if ($error !== null) {
                $status['result'] = $status['pausedUntil'] > $time ? self::RESULT_PAUSED : self::RESULT_ERROR;
                $status['message'] = \mb_substr($error->getMessage(), 0, 300);
            }
        }
        self::storeStatus($status);
    }

    /**
     * Zonennamen in der Sprache des Forums; ohne sie zeigt der Tooltip die englischen.
     *
     * @return array<string, string>
     */
    public static function getZones(): array
    {
        return self::getStatus()['zones'] ?? [];
    }

    /**
     * Holt fehlende und ältere Orte: neue Quests vor vorhandenen, verlinkte vor offenen.
     *
     * @param \Closure(): float $clock
     * @param \Closure(int): void $sleep
     */
    private static function load(QuestPlaceSource $source, array &$status, int $time, \Closure $clock, \Closure $sleep): ?QuestPlaceException
    {
        $attempt = WCF::getDB()->prepare("UPDATE wcf1_lootandorder_quest_directory SET lastPlaceAttempt = ? WHERE questID = ?");
        $store = WCF::getDB()->prepare(
            "UPDATE wcf1_lootandorder_quest_directory SET places = COALESCE(?, places), lastPlaceFetch = ? WHERE questID = ?"
        );
        $start = $clock();
        $error = null;
        $failures = 0;
        foreach (self::getDue($time) as $i => $questID) {
            if ($i > 0) {
                $sleep(self::GAP);
                if ($clock() - $start >= self::TIME_BUDGET) {
                    break;
                }
            }
            $attempt->execute([$time, $questID]);
            try {
                $places = $source->load($questID, $time);
            } catch (QuestPlaceException $e) {
                $error ??= $e;
                if ($e->pausedUntil !== null) {
                    $status['pausedUntil'] = $e->pausedUntil;

                    return $e;
                }
                // Wahrscheinlich hat sich der Aufbau der Seite geändert
                if (++$failures >= RefreshBackoff::MAX_ERRORS_PER_RUN) {
                    $status['pausedUntil'] = $time + self::RETRY;

                    return $e;
                }
                continue;
            }
            $failures = 0;
            $store->execute([$places !== null ? JSON::encode($places) : null, $time, $questID]);
            $status['loaded'] += $places !== null && $places !== [] ? 1 : 0;
        }

        return $error;
    }

    /**
     * @return list<int>
     */
    private static function getDue(int $time): array
    {
        $sql = "SELECT      quest.questID
                FROM        wcf1_lootandorder_quest_directory quest
                WHERE       quest.questID IN (" . QuestDirectory::getUsedSql() . ")
                        AND quest.questID NOT IN (" . \implode(',', QuestPlaces::getCompleteIDs()) . ")
                        AND quest.lastPlaceFetch < IF(quest.places LIKE '%\"start\":%\"end\":%', ?, ?)
                        AND quest.lastPlaceAttempt < ?
                ORDER BY    quest.lastPlaceFetch > 0, quest.lastPlaceAttempt,
                            quest.questID IN (" . QuestDirectory::getLinkedSql() . ") DESC, quest.questID";
        $statement = WCF::getDB()->prepare($sql, self::BATCH_SIZE);
        $statement->execute([$time - self::MAX_AGE, $time - self::INCOMPLETE_AGE, $time - self::RETRY]);

        return \array_map('intval', $statement->fetchAll(\PDO::FETCH_COLUMN));
    }

    private static function refreshZones(array &$status, ?BlizzardApiClient $client, int $time): ?BlizzardApiException
    {
        $locale = CharacterArmory::getLocale();
        if ($status['zonesLocale'] === $locale && $status['zonesTime'] > $time - self::ZONES_AGE) {
            return null;
        }
        if ($client === null) {
            if (!BlizzardApiClient::isConfigured()) {
                return null;
            }
            $client = new BlizzardApiClient();
        }
        if ($status['zonesLocale'] !== $locale) {
            $status['zones'] = [];
        }
        try {
            $status['zones'] = $client->getQuestAreaNames($locale);
        } catch (BlizzardApiException $e) {
            return $e;
        }
        $status['zonesLocale'] = $locale;
        $status['zonesTime'] = $time;

        return null;
    }

    /**
     * Zahlen für die ACP-Übersicht: gebrauchte Quests und davon die mit Beginn oder Abgabe.
     *
     * @return array{used: int, known: int}
     */
    public static function getCounts(): array
    {
        $loaded = self::isEnabled() ? "places LIKE '%\"name\":%' OR" : '';
        $sql = "SELECT  COUNT(*) AS used, SUM({$loaded} questID IN (" . \implode(',', QuestPlaces::getIDs()) . ")) AS known
                FROM    wcf1_lootandorder_quest_directory
                WHERE   questID IN (" . QuestDirectory::getUsedSql() . ")";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute();

        return \array_map('intval', $statement->fetchArray());
    }

    private static function getStatusDefaults(): array
    {
        return ['loaded' => 0, 'pausedUntil' => 0, 'zones' => [], 'zonesTime' => 0, 'zonesLocale' => ''];
    }
}
