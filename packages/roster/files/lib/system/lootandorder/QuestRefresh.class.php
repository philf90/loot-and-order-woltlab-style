<?php

namespace wcf\system\lootandorder;

use wcf\system\WCF;

/**
 * Lädt Titel, Gebiet und Typ der offenen Quests im Hintergrund (ab Roster 0.28.0, Cronjob alle 15 Minuten,
 * docs/roster-0.28.0-plan.md §6). Spieldaten, nicht personenbezogen.
 *
 * Je Lauf höchstens BATCH_SIZE Quests, die ein Charakter gerade offen hat: neue zuerst, dann solche in einer anderen als der
 * Forensprache oder älter als MAX_AGE. Kennt Blizzard eine Quest nicht (404), fragt QuestRefresh nach NOT_FOUND_RETRY erneut;
 * nach einem Fehler wächst die Wartezeit wie bei den Rezepten (RefreshBackoff). Bis zum ersten Abruf steht der englische Titel
 * aus dem Questlog des Charakters da. Eine Drosselung durch Blizzard zählt nicht als Fehlversuch. Der Status des letzten Laufs liegt in der
 * Registry (nur Zeit, Ergebnis, Anzahlen und Fehlertext).
 *
 * @method static array{time: int, result: string, checked: int, updated: int, notFound: int, message: string}|null getStatus()
 *
 * @license MIT
 */
final class QuestRefresh
{
    use TStoredStatus;

    public const BATCH_SIZE = 25;

    // neu, bevor 30 Tage um sind (ProfileRefresh::EXPIRE_AGE)
    public const MAX_AGE = 29 * 86400;

    public const NOT_FOUND_RETRY = 7 * 86400;

    public const ERROR_RETRY_AFTER = 600;

    public const ERROR_RETRY_MAX = 86400;

    public const STATUS_PENDING = 'pending';

    public const STATUS_OK = 'ok';

    public const STATUS_NOT_FOUND = 'notFound';

    public const RESULT_OK = 'ok';

    public const RESULT_ERROR = 'error';

    public const RESULT_NOT_CONFIGURED = 'notConfigured';

    public const RESULT_THROTTLED = 'throttled';

    private const REGISTRY_STATUS = 'questRefresh';

    /**
     * @param ?BlizzardApiClient $client für Tests mit vorgegebenem HTTP-Client; ohne Angabe der echte
     * @return array{time: int, result: string, checked: int, updated: int, notFound: int, message: string}
     */
    public static function run(?BlizzardApiClient $client = null, ?int $time = null): array
    {
        $time ??= \TIME_NOW;
        $status = ['time' => $time, 'result' => self::RESULT_OK, 'checked' => 0, 'updated' => 0, 'notFound' => 0, 'message' => ''];
        if ($client === null) {
            if (!BlizzardApiClient::isConfigured()) {
                $status['result'] = self::RESULT_NOT_CONFIGURED;

                return self::storeStatus($status);
            }
            $client = new BlizzardApiClient();
        }

        $locale = CharacterArmory::getLocale();
        $questIDs = self::getCandidates($locale, $time, self::BATCH_SIZE);
        if ($questIDs === []) {
            return self::storeStatus($status);
        }
        try {
            $responses = $client->getQuests($questIDs, $locale, $errors);
        } catch (BlizzardApiException $e) {
            // kein Token oder schon gedrosselt: keine Quest abgefragt
            return self::storeStatus(self::withError($status, $e));
        }

        foreach ($questIDs as $questID) {
            $error = $errors[$questID] ?? null;
            if ($error !== null) {
                $status = self::withError($status, $error);
                if (!$error->isThrottled()) {
                    $status['checked']++;
                    self::saveFailure($questID, $time);
                }
                continue;
            }
            $status['checked']++;
            $response = $responses[$questID] ?? null;
            $quest = ActivityData::quest($response, $questID);
            if ($quest !== null) {
                self::store($questID, $quest, $locale, $time);
                $status['updated']++;
            } elseif ($response === null) {
                self::saveNotFound($questID, $time);
                $status['notFound']++;
            } else {
                self::saveFailure($questID, $time);
                if ($status['result'] === self::RESULT_OK) {
                    $status['result'] = self::RESULT_ERROR;
                    $status['message'] = "Quest {$questID}: unexpected response";
                }
            }
        }

        return self::storeStatus($status);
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

    private static function saveFailure(int $questID, int $time): void
    {
        $sql = "UPDATE  wcf1_lootandorder_quest
                SET     lastAttempt = ?,
                        failures = LEAST(failures + 1, " . RefreshBackoff::MAX_FAILURES . ")
                WHERE   questID = ?";
        WCF::getDB()->prepare($sql)->execute([$time, $questID]);
    }

    /**
     * Blizzard kennt die Quest nicht (mehr); Titel und Gebiet bleiben.
     */
    private static function saveNotFound(int $questID, int $time): void
    {
        $sql = "UPDATE  wcf1_lootandorder_quest
                SET     status = ?,
                        lastAttempt = ?,
                        failures = 0
                WHERE   questID = ?";
        WCF::getDB()->prepare($sql)->execute([self::STATUS_NOT_FOUND, $time, $questID]);
    }

    /**
     * @param array{title: string, areaName: string, typeID: int, typeName: string} $quest ActivityData::quest()
     */
    private static function store(int $questID, array $quest, string $locale, int $time): void
    {
        $sql = "UPDATE  wcf1_lootandorder_quest
                SET     title = ?,
                        areaName = ?,
                        typeID = ?,
                        typeName = ?,
                        locale = ?,
                        status = ?,
                        lastFetch = ?,
                        lastAttempt = ?,
                        failures = 0
                WHERE   questID = ?";
        WCF::getDB()->prepare($sql)->execute([
            $quest['title'],
            $quest['areaName'],
            $quest['typeID'],
            $quest['typeName'],
            $locale,
            self::STATUS_OK,
            $time,
            $time,
            $questID,
        ]);
    }

    /**
     * @return list<int>
     */
    public static function getCandidates(string $locale, int $time, int $limit): array
    {
        $errorDelay = RefreshBackoff::delaySql('q.failures', self::ERROR_RETRY_AFTER, self::ERROR_RETRY_MAX);
        $sql = "SELECT      q.questID
                FROM        wcf1_lootandorder_quest q
                WHERE       EXISTS (
                                SELECT  1
                                FROM    wcf1_lootandorder_character_quest cq
                                WHERE   cq.questID = q.questID
                            )
                        AND (
                                q.status = ?
                                OR (q.status = ? AND (q.locale <> ? OR q.lastFetch < ?))
                                OR (q.status = ? AND q.lastAttempt < ?)
                            )
                        AND (q.failures = 0 OR q.lastAttempt < ? - {$errorDelay})
                ORDER BY    q.failures > 0, q.status = ? DESC, q.lastAttempt, q.questID";
        $statement = WCF::getDB()->prepare($sql, $limit);
        $statement->execute([
            self::STATUS_PENDING,
            self::STATUS_OK,
            $locale,
            $time - self::MAX_AGE,
            self::STATUS_NOT_FOUND,
            $time - self::NOT_FOUND_RETRY,
            $time,
            self::STATUS_PENDING,
        ]);

        return \array_map('intval', $statement->fetchAll(\PDO::FETCH_COLUMN));
    }

    /**
     * Fortschritt für das ACP: offene Quests aller Charaktere (`total`), davon mit Angaben in der Forensprache (`loaded`).
     *
     * @return array{total: int, loaded: int}
     */
    public static function getProgress(string $locale): array
    {
        $sql = "SELECT      COUNT(DISTINCT q.questID) AS total,
                            COUNT(DISTINCT IF(q.status = ? AND q.locale = ?, q.questID, NULL)) AS loaded
                FROM        wcf1_lootandorder_quest q
                INNER JOIN  wcf1_lootandorder_character_quest cq
                ON          cq.questID = q.questID";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([self::STATUS_OK, $locale]);
        $row = $statement->fetchArray();

        return ['total' => (int)$row['total'], 'loaded' => (int)$row['loaded']];
    }
}
