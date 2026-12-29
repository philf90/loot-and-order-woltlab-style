<?php

namespace wcf\system\lootandorder;

use wcf\data\lootandorder\quest\Quest;
use wcf\system\WCF;
use wcf\util\JSON;

/**
 * Angaben der Quests aus dem Verzeichnis: Auszug des Textes, Belohnungen, Bedingungen (ab Roster 0.33.0). Geholt werden sie nur für Quests,
 * die in einem Beitrag stehen oder ein Charakter offen hat (refreshUsed(), Cronjob), die gerade im Editor ausgewählt wurden (prepare()) oder
 * dort in der Suche nur an der Belohnung zu unterscheiden sind (load()). Seitenaufrufe fragen nie bei Blizzard nach.
 *
 * @license MIT
 */
final class QuestDetails
{
    /** Quests je Lauf */
    public const BATCH_SIZE = 25;

    /** Zeichen des Questtexts (Entscheidung E3): ein Auszug, nicht der ganze Text von Blizzard */
    public const TEXT_LENGTH = 160;

    /** Neu, bevor 30 Tage um sind (ProfileRefresh::EXPIRE_AGE) */
    private const MAX_AGE = 28 * 86400;

    /** Pause, wenn Blizzard die Quest nicht kennt */
    private const UNKNOWN_RETRY = 7 * 86400;

    /** Pause nach einem Fehler der API */
    private const RETRY = 3600;

    private const NAME_LENGTH = 191;

    private const FLOOD_OBJECT_TYPE = 'de.pf90.lootandorder.roster.questDetails';

    private const DUE_SQL = "quest.lastFetch < IF(quest.details IS NULL, ?, ?) AND quest.lastAttempt < ?";

    /**
     * Holt fehlende und ablaufende Angaben, verlinkte Quests vor offenen, und Symbole der Belohnungen, je Lauf begrenzt.
     *
     * @param-out ?BlizzardApiException $error Drosselung, sonst der erste Fehler; alles andere ist dann trotzdem gespeichert
     * @return array{details: int, icons: int}
     */
    public static function refreshUsed(BlizzardApiClient $client, int $time, ?BlizzardApiException &$error = null): array
    {
        $sql = "SELECT      quest.questID
                FROM        wcf1_lootandorder_quest_directory quest
                WHERE       quest.questID IN (" . QuestDirectory::getUsedSql() . ")
                        AND " . self::DUE_SQL . "
                ORDER BY    quest.questID IN (" . QuestDirectory::getLinkedSql() . ") DESC, quest.lastFetch, quest.questID";
        $statement = WCF::getDB()->prepare($sql, self::BATCH_SIZE);
        $statement->execute(self::getDueParameters($time));
        $details = self::fetch($client, \array_map('intval', $statement->fetchAll(\PDO::FETCH_COLUMN)), $time, $error);

        $sql = "SELECT  quest.details
                FROM    wcf1_lootandorder_quest_directory quest
                WHERE   quest.questID IN (" . QuestDirectory::getUsedSql() . ")
                    AND quest.details IS NOT NULL";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute();
        $itemIDs = self::getItemIDs($statement->fetchAll(\PDO::FETCH_COLUMN));

        return ['details' => $details, 'icons' => ItemDetails::refreshIcons($client, $itemIDs, $time, $error)];
    }

    /**
     * Holt Angaben und Symbole einer gerade ausgewählten Quest, wenn sie fehlen oder ablaufen. Fehler bleiben ohne Folgen: Steht die Quest
     * im Beitrag, holt sie refreshUsed().
     */
    public static function prepare(int $questID, ?BlizzardApiClient $client = null, ?int $time = null): void
    {
        $time ??= \TIME_NOW;
        self::load([$questID], $client, $time);

        $details = (new Quest($questID))->details;
        $itemIDs = $details !== null ? self::getItemIDs([$details]) : [];
        if ($itemIDs !== []) {
            // begrenzt wie die Symbole der Gegenstände
            ItemDetails::prepareIcons($itemIDs, $client, $time);
        }
    }

    /**
     * Holt fehlende Angaben dieser Quests in einem Zug. Fehler bleiben ohne Folgen.
     *
     * @param non-empty-list<int> $questIDs
     */
    public static function load(array $questIDs, ?BlizzardApiClient $client = null, ?int $time = null): void
    {
        $time ??= \TIME_NOW;
        $sql = "SELECT      quest.questID
                FROM        wcf1_lootandorder_quest_directory quest
                WHERE       quest.questID IN (?" . \str_repeat(',?', \count($questIDs) - 1) . ")
                        AND " . self::DUE_SQL . "
                ORDER BY    quest.questID";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([...$questIDs, ...self::getDueParameters($time)]);
        $missing = \array_map('intval', $statement->fetchAll(\PDO::FETCH_COLUMN));
        if ($missing !== [] && EditorFetchLimit::allow(self::FLOOD_OBJECT_TYPE, $client !== null, $time)) {
            self::fetch($client ?? new BlizzardApiClient(), $missing, $time);
        }
    }

    /**
     * Liest aus einer Antwort von `/data/wow/quest/{id}`, was der Tooltip zeigt; ohne leere Felder. Mengen von Gegenständen nennt Blizzard
     * nicht (geprüft 2026-12-29 an 1 161 Quests).
     *
     * @return ?array{text?: string, items?: list<array{id: int, name: string}>, choices?: list<array{id: int, name: string}>, experience?: int, money?: int, reputations?: list<array{name: string, value: int}>, faction?: string, classes?: list<string>, races?: list<string>} null, wenn die Quest nicht aus WoW Forever stammt
     */
    public static function parse(?array $response): ?array
    {
        if ($response === null || !QuestDirectory::isForever($response)) {
            return null;
        }
        $rewards = self::list($response['rewards'] ?? null);
        $requirements = self::list($response['requirements'] ?? null);
        $rewardItems = self::list($rewards['items'] ?? null);

        $reputations = [];
        foreach (self::list($rewards['reputations'] ?? null) as $reputation) {
            $name = self::name($reputation['reward'] ?? null);
            if ($name !== '' && self::isAmount($reputation['value'] ?? null, true)) {
                $reputations[] = ['name' => $name, 'value' => $reputation['value']];
            }
        }
        $experience = $rewards['experience'] ?? null;
        $money = $rewards['money']['value'] ?? null;

        return \array_filter([
            'text' => self::excerpt($response['description'] ?? null),
            'items' => self::items($rewardItems['items'] ?? null),
            'choices' => self::items($rewardItems['choice_of'] ?? null),
            'experience' => self::isAmount($experience) ? $experience : 0,
            'money' => self::isAmount($money) ? $money : 0,
            'reputations' => $reputations,
            'faction' => self::name($requirements['faction'] ?? null),
            'classes' => self::names($requirements['classes'] ?? null),
            'races' => self::names($requirements['races'] ?? null),
        ]);
    }

    /**
     * Anfang des Textes bis zu einer Wortgrenze, höchstens TEXT_LENGTH Zeichen. Platzhalter wie `{name}` enthalten keinen Leerraum und
     * bleiben deshalb ganz; Quest::getText() ersetzt sie.
     */
    private static function excerpt(mixed $text): string
    {
        $text = \is_string($text) ? \trim(\preg_replace('~\s+~u', ' ', $text) ?? '') : '';
        if (\mb_strlen($text) <= self::TEXT_LENGTH) {
            return $text;
        }
        $cut = \mb_substr($text, 0, self::TEXT_LENGTH - 1);
        $end = \mb_strrpos($cut, ' ');

        // nicht rtrim(): Es arbeitet byteweise und zerlegt z. B. ein „À“ am Ende
        return \preg_replace('~[\s,;:.–-]+$~u', '', $end !== false ? \mb_substr($cut, 0, $end) : $cut) . ' …';
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    private static function items(mixed $entries): array
    {
        $items = [];
        foreach (self::list($entries) as $entry) {
            $id = $entry['item']['id'] ?? null;
            $name = self::name($entry['item'] ?? null);
            if (self::isAmount($id) && $name !== '') {
                $items[] = ['id' => $id, 'name' => $name];
            }
        }

        return $items;
    }

    private static function list(mixed $value): array
    {
        return \is_array($value) ? $value : [];
    }

    private static function name(mixed $value): string
    {
        $name = \is_array($value) ? $value['name'] ?? null : null;

        return \is_string($name) ? \mb_substr(\trim($name), 0, self::NAME_LENGTH) : '';
    }

    /**
     * @return list<string>
     */
    private static function names(mixed $entries): array
    {
        return \array_values(\array_filter(\array_map(self::name(...), self::list($entries)), static fn (string $name) => $name !== ''));
    }

    private static function isAmount(mixed $value, bool $signed = false): bool
    {
        return \is_int($value) && ($value > 0 || ($signed && $value < 0));
    }

    /**
     * @param list<string> $details JSON aus parse()
     * @return list<int>
     */
    private static function getItemIDs(array $details): array
    {
        $itemIDs = [];
        foreach ($details as $json) {
            $quest = JSON::decode($json);
            foreach ([...$quest['items'] ?? [], ...$quest['choices'] ?? []] as $item) {
                $itemIDs[$item['id']] = $item['id'];
            }
        }

        return \array_values($itemIDs);
    }

    /**
     * @return array{int, int, int}
     */
    private static function getDueParameters(int $time): array
    {
        return [$time - self::UNKNOWN_RETRY, $time - self::MAX_AGE, $time - self::RETRY];
    }

    /**
     * @param list<int> $questIDs
     * @param-out ?BlizzardApiException $error
     * @return int Zahl der gespeicherten Quests
     */
    private static function fetch(BlizzardApiClient $client, array $questIDs, int $time, ?BlizzardApiException &$error = null): int
    {
        $error = null;
        if ($questIDs === []) {
            return 0;
        }

        $attempt = WCF::getDB()->prepare("UPDATE wcf1_lootandorder_quest_directory SET lastAttempt = ? WHERE questID = ?");
        foreach ($questIDs as $questID) {
            $attempt->execute([$time, $questID]);
        }
        $errors = [];
        try {
            $responses = $client->getQuests($questIDs, CharacterArmory::getLocale(), $errors, BlizzardApiClient::getForeverNamespace());
        } catch (BlizzardApiException $e) {
            $responses = [];
            $errors = \array_fill_keys($questIDs, $e);
        }

        $store = WCF::getDB()->prepare(
            "UPDATE wcf1_lootandorder_quest_directory SET details = COALESCE(?, details), lastFetch = ? WHERE questID = ?"
        );
        $count = 0;
        foreach ($questIDs as $questID) {
            if (isset($errors[$questID])) {
                if ($errors[$questID]->isThrottled()) {
                    $attempt->execute([0, $questID]);
                }
                continue;
            }
            $details = self::parse($responses[$questID] ?? null);
            $store->execute([$details !== null ? JSON::encode($details) : null, $time, $questID]);
            $count += $details !== null ? 1 : 0;
        }
        if ($errors !== []) {
            $error = BlizzardApiClient::getMainError($errors);
        }

        return $count;
    }
}
