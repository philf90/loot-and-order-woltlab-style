<?php

namespace wcf\system\lootandorder;

use wcf\data\lootandorder\character\Character;
use wcf\system\registry\RegistryHandler;
use wcf\system\WCF;
use wcf\util\JSON;

/**
 * Hintergrundabruf der Armory-Daten (ab Roster 0.8.1, Cronjob alle 15 Minuten), damit die Armory-Seite nicht auf
 * Blizzard warten muss (gemessen mit 0.8.0: erster Aufruf je Charakter und Stunde 2,1–4,9 s).
 *
 * Je Lauf höchstens BATCH_SIZE Charaktere der eingestellten Region und höchstens TIME_BUDGET Sekunden (geprüft vor
 * jedem Charakter; ein Abruf selbst dauert gemessen 2–3 s, im schlechtesten Fall 4 × BlizzardApiClient::TIMEOUT).
 * Fällig ist ein Charakter ohne Armory-Stand oder mit einem Stand älter als REFRESH_AGE. Ab 0.22.0 kommt zuerst, wer
 * noch nie versucht wurde, dann der älteste Versuch (bis 0.21.0 der älteste Stand: Ein Charakter mit dauerhaftem Fehler
 * stand dadurch immer vorn). Nach einem erfolglosen Versuch: bei Fehlern der API nach CharacterArmory::RETRY_AFTER,
 * verdoppelt je weiterem Fehler in Folge bis CharacterArmory::ERROR_RETRY_MAX (RefreshBackoff); wenn Blizzard den
 * Charakter nicht (mehr) unter dieser ID findet (`notFound`, `idMismatch`), nach RETRY_AFTER. Ein Fehler beendet den Lauf
 * nicht mehr, erst RefreshBackoff::MAX_ERRORS_PER_RUN; eine Drosselung durch Blizzard beendet ihn sofort und zählt nicht
 * als Fehlversuch.
 *
 * Kandidaten sind alle gespeicherten Charaktere der Region: Gildenmitglieder und verknüpfte Charaktere, also genau die,
 * deren Armory jemand sehen darf (CharacterArmory::canView()); andere hält das Roster nach §2.6 nicht vor. Last bei
 * Blizzard: je Charakter 8 Anfragen (Profil, 7 Unterseiten) plus Medien neuer Items; bei 15 Minuten Abstand höchstens
 * 4 × BATCH_SIZE = 40 Charaktere je Stunde. Größere Gilden werden langsamer reihum erneuert; ist ein Stand älter als
 * CharacterArmory::MAX_AGE, ruft die Seite selbst ab.
 *
 * Der Status des letzten Laufs liegt in der Registry (nur Zeit, Ergebnis, Anzahlen und Fehlertext ohne Charakterdaten).
 *
 * @license MIT
 */
final class ArmoryRefresh
{
    /**
     * Alter, ab dem ein Stand erneuert wird: mit einem Lauf alle 15 Minuten ist ein Stand höchstens etwa eine Stunde alt.
     */
    public const REFRESH_AGE = 2700;

    /**
     * Wartezeit nach `notFound`/`idMismatch` (umbenannter, gelöschter oder transferierter Charakter).
     */
    public const RETRY_AFTER = 6 * 3600;

    public const BATCH_SIZE = 10;

    public const TIME_BUDGET = 20;

    public const RESULT_OK = 'ok';

    public const RESULT_ERROR = 'error';

    public const RESULT_NOT_CONFIGURED = 'notConfigured';

    /** ab 0.22.0: Blizzard drosselt den API-Client, Lauf beendet */
    public const RESULT_THROTTLED = 'throttled';

    private const REGISTRY_PACKAGE = 'de.pf90.lootandorder.roster';

    private const REGISTRY_STATUS = 'armoryRefresh';

    private static ?array $status = null;

    /**
     * @param ?CharacterArmory $armory für Tests mit einem vorgegebenen API-Client; ohne Angabe der echte
     * @param ?\Closure(): float $clock Sekundenzähler für das Zeitbudget (Tests); ohne Angabe microtime(true)
     * @return array{time: int, result: string, checked: int, updated: int, notFound: int, message: string}
     */
    public static function run(?CharacterArmory $armory = null, ?int $time = null, ?\Closure $clock = null): array
    {
        $time ??= \TIME_NOW;
        $clock ??= static fn (): float => \microtime(true);
        $counts = ['checked' => 0, 'updated' => 0, 'notFound' => 0];
        $result = self::RESULT_OK;
        $message = '';
        $errors = 0;

        if ($armory === null && !BlizzardApiClient::isConfigured()) {
            $result = self::RESULT_NOT_CONFIGURED;
        } else {
            $armory ??= new CharacterArmory();
            $start = $clock();
            foreach (self::getCandidates(BlizzardApiClient::getRegion(), $time, self::BATCH_SIZE) as $characterID) {
                if ($clock() - $start >= self::TIME_BUDGET) {
                    break;
                }
                $character = new Character($characterID);
                if (!$character->characterID) {
                    continue;
                }

                $status = $armory->refresh($character, $time);
                if ($status === CharacterArmory::STATUS_BUSY) {
                    continue;
                }
                if ($status === CharacterArmory::STATUS_THROTTLED) {
                    $result = self::RESULT_THROTTLED;
                    $message = (string)$armory->lastError;
                    break;
                }
                $counts['checked']++;
                if ($status === CharacterArmory::STATUS_OK) {
                    $counts['updated']++;
                } elseif ($status === CharacterArmory::STATUS_NOT_FOUND || $status === CharacterArmory::STATUS_ID_MISMATCH) {
                    $counts['notFound']++;
                } elseif ($status === CharacterArmory::STATUS_NOT_CONFIGURED) {
                    $result = self::RESULT_NOT_CONFIGURED;
                    break;
                } else {
                    $result = self::RESULT_ERROR;
                    $message = (string)$armory->lastError;
                    if (++$errors >= RefreshBackoff::MAX_ERRORS_PER_RUN) {
                        break;
                    }
                }
            }
        }

        return self::saveStatus([
            'time' => $time,
            'result' => $result,
            'checked' => $counts['checked'],
            'updated' => $counts['updated'],
            'notFound' => $counts['notFound'],
            'message' => \mb_substr($message, 0, 300),
        ]);
    }

    /**
     * IDs der fälligen Charaktere in Abrufreihenfolge (siehe Klassenbeschreibung).
     *
     * @return list<int>
     */
    public static function getCandidates(string $region, int $time, int $limit): array
    {
        $errorDelay = RefreshBackoff::delaySql('a.failures', CharacterArmory::RETRY_AFTER, CharacterArmory::ERROR_RETRY_MAX);
        $sql = "SELECT      c.characterID
                FROM        wcf1_lootandorder_character c
                LEFT JOIN   wcf1_lootandorder_character_armory a
                ON          a.characterID = c.characterID
                WHERE       c.region = ?
                        AND (a.characterID IS NULL OR a.lastFetch < ?)
                        AND (
                                a.characterID IS NULL
                                OR a.status = ?
                                OR (a.status IN (?, ?) AND a.lastAttempt < ? - {$errorDelay})
                                OR (a.status NOT IN (?, ?, ?) AND a.lastAttempt < ?)
                            )
                ORDER BY    COALESCE(a.lastAttempt, 0), c.characterID";
        $statement = WCF::getDB()->prepare($sql, $limit);
        $statement->execute([
            $region,
            $time - self::REFRESH_AGE,
            CharacterArmory::STATUS_OK,
            CharacterArmory::STATUS_ERROR,
            CharacterArmory::STATUS_NOT_CONFIGURED,
            $time,
            CharacterArmory::STATUS_OK,
            CharacterArmory::STATUS_ERROR,
            CharacterArmory::STATUS_NOT_CONFIGURED,
            $time - self::RETRY_AFTER,
        ]);

        return \array_map('intval', $statement->fetchAll(\PDO::FETCH_COLUMN));
    }

    /**
     * Anzahl der Charaktere der Region, deren Stand fällig ist (ohne Rücksicht auf Wartezeiten), für die ACP-Übersicht.
     */
    public static function getBacklog(string $region, int $time): int
    {
        $sql = "SELECT      COUNT(*)
                FROM        wcf1_lootandorder_character c
                LEFT JOIN   wcf1_lootandorder_character_armory a
                ON          a.characterID = c.characterID
                WHERE       c.region = ?
                        AND (a.characterID IS NULL OR a.lastFetch < ?)";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$region, $time - self::REFRESH_AGE]);

        return (int)$statement->fetchSingleColumn();
    }

    /**
     * @return array{time: int, result: string, checked: int, updated: int, notFound: int, message: string}|null
     */
    public static function getStatus(): ?array
    {
        if (self::$status !== null) {
            return self::$status;
        }

        $value = RegistryHandler::getInstance()->get(self::REGISTRY_PACKAGE, self::REGISTRY_STATUS);
        if ($value === null) {
            return null;
        }
        $data = JSON::decode($value, true);
        self::$status = \is_array($data) ? $data : null;

        return self::$status;
    }

    private static function saveStatus(array $status): array
    {
        RegistryHandler::getInstance()->set(self::REGISTRY_PACKAGE, self::REGISTRY_STATUS, JSON::encode($status));
        self::$status = $status;

        return $status;
    }
}
