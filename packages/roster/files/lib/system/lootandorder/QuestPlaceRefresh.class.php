<?php

namespace wcf\system\lootandorder;

use GuzzleHttp\ClientInterface;
use wcf\system\io\HttpFactory;
use wcf\system\WCF;
use wcf\util\JSON;

/**
 * Hält Beginn und Abgabe aller Quests des Verzeichnisses von selbst aktuell (ab Roster 0.35.0, Cronjob nach QuestLinkRefresh). Weil jede
 * Quest ihre Orte schon hat, bevor jemand sie verlinkt oder annimmt, fehlt nichts bis zu einem nächsten Lauf. Bis 0.34.1 standen alle
 * Orte von Hand in QuestPlaces; seit 0.35.1 ergänzen sie nur noch.
 *
 * Einmal am Tag und nach jeder Änderung am Verzeichnis der Quests fragt der Lauf ForeverDB.net nach dem Stand der Dateien und lädt sie,
 * wenn sie neu sind. Bei jedem Fehler bleiben die gespeicherten Orte stehen. Seitenaufrufe fragen nie dort nach.
 *
 * @method static array{time: int, result: string, message: string, pausedUntil: int, version: string, hash: string, quests: int, loaded: int}|null getStatus()
 *
 * @license MIT
 */
final class QuestPlaceRefresh
{
    use TStoredStatus;

    public const RESULT_OK = 'ok';

    public const RESULT_PAUSED = 'paused';

    private const INTERVAL = 86400;

    private const TIMEOUT = 20;

    /** Erhöhen, wenn QuestPlaceData dieselben Dateien anders auswertet: Dann lädt der nächste Lauf sie neu */
    private const FORMAT = 2;

    private const REGISTRY_STATUS = 'questPlaceRefresh';

    public static function isEnabled(): bool
    {
        return \defined('LOOTANDORDER_QUEST_PLACES') && (bool)\LOOTANDORDER_QUEST_PLACES;
    }

    /**
     * @param ?ClientInterface $httpClient für Tests; ohne Angabe der echte
     */
    public static function run(?ClientInterface $httpClient = null, ?int $time = null): void
    {
        $time ??= \TIME_NOW;
        $quests = self::isEnabled() ? self::countQuests() : 0;
        $status = self::getStatus() ?? self::getStatusDefaults();
        if (
            $quests === 0
            || $status['pausedUntil'] > $time
            || ($status['result'] === self::RESULT_OK && $status['time'] > $time - self::INTERVAL && $status['quests'] === $quests
                && \str_starts_with($status['hash'], self::FORMAT . ':'))
        ) {
            return;
        }

        try {
            $source = new QuestPlaceSource($httpClient ?? HttpFactory::makeClientWithTimeout(self::TIMEOUT), $time);
            $manifest = $source->getManifest();
            $hash = self::FORMAT . ':' . $manifest['hash'];
            if ($status['hash'] !== $hash || $status['quests'] !== $quests) {
                $status['loaded'] = self::store($source->load($manifest['files']));
            }
            $status = [
                'result' => self::RESULT_OK,
                'message' => '',
                'pausedUntil' => 0,
                'version' => $manifest['version'],
                'hash' => $hash,
                'quests' => $quests,
            ] + $status;
        } catch (QuestPlaceException $e) {
            $status['result'] = self::RESULT_PAUSED;
            $status['message'] = \mb_substr($e->getMessage(), 0, 300);
            $status['pausedUntil'] = $e->pausedUntil ?? $time + self::INTERVAL;
        }
        self::storeStatus(['time' => $time] + $status);
    }

    /**
     * Speichert, was sich geändert hat.
     *
     * @return int Quests mit Beginn oder Abgabe
     */
    private static function store(QuestPlaceData $data): int
    {
        $statement = WCF::getDB()->prepare("SELECT questID, places FROM wcf1_lootandorder_quest_directory");
        $statement->execute();
        $stored = $statement->fetchMap('questID', 'places');
        $places = \array_map(static function (int $questID) use ($data): ?string {
            $places = $data->get($questID);

            return $places !== [] ? JSON::encode($places) : null;
        }, \array_combine(\array_keys($stored), \array_keys($stored)));

        // Fehlt plötzlich die Hälfte, stimmt etwas mit den Dateien nicht
        $loaded = \count(\array_filter($places));
        $known = \count(\array_filter($stored));
        if ($loaded === 0 || $loaded < $known / 2) {
            throw new QuestPlaceException("Only {$loaded} quests with places, {$known} before");
        }

        $update = WCF::getDB()->prepare("UPDATE wcf1_lootandorder_quest_directory SET places = ? WHERE questID = ?");
        WCF::getDB()->beginTransaction();
        try {
            foreach ($places as $questID => $json) {
                if ($json !== $stored[$questID]) {
                    $update->execute([$json, $questID]);
                }
            }
            WCF::getDB()->commitTransaction();
        } catch (\Throwable $e) {
            WCF::getDB()->rollBackTransaction();

            throw $e;
        }

        return $loaded;
    }

    private static function countQuests(): int
    {
        $statement = WCF::getDB()->prepare("SELECT COUNT(*) FROM wcf1_lootandorder_quest_directory");
        $statement->execute();

        return (int)$statement->fetchSingleColumn();
    }

    /**
     * Zahlen für die ACP-Übersicht: gebrauchte Quests und davon die mit Beginn oder Abgabe.
     *
     * @return array{used: int, known: int}
     */
    public static function getCounts(): array
    {
        $loaded = self::isEnabled() ? 'places IS NOT NULL OR' : '';
        $sql = "SELECT  COUNT(*) AS used, SUM({$loaded} questID IN (" . \implode(',', QuestPlaces::getIDs()) . ")) AS known
                FROM    wcf1_lootandorder_quest_directory
                WHERE   questID IN (" . QuestDirectory::getUsedSql() . ")";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute();

        return \array_map('intval', $statement->fetchArray());
    }

    private static function getStatusDefaults(): array
    {
        return ['time' => 0, 'result' => self::RESULT_OK, 'message' => '', 'pausedUntil' => 0, 'version' => '', 'hash' => '', 'quests' => 0, 'loaded' => 0];
    }
}
