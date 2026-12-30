<?php

namespace wcf\system\lootandorder;

use wcf\data\lootandorder\character\Character;
use wcf\system\WCF;

/**
 * Offene Quests, Dungeon-Siege und Statistikwerte der Charaktere (ab Roster 0.28.0, docs/roster-0.28.0-plan.md §6). CharacterArmory ruft
 * refresh() nach jedem erfolgreichen Armory-Abruf auf.
 *
 * - Neu abgerufen wird nur nach einem neuen Login: Bei unverändertem `last_login_timestamp` waren beide Antworten bei 5 von 5
 *   Charakteren gleich. Ohne neuen Login gilt der gespeicherte Stand als bestätigt (`questTime`, `bossKillTime`).
 * - Quests und Siege sind unabhängig voneinander: Ein Fehler bei dem einen hält das andere nicht auf. Nach einem Fehler,
 *   HTTP 404 oder einer unbrauchbaren Antwort bleibt der gespeicherte Stand, der nächste Armory-Abruf versucht es erneut.
 * - Siege: je gestiegener Anzahl ein neuer Eintrag, damit frühere Zeitpunkte erhalten bleiben. Der erste Abruf legt den
 *   vorhandenen Stand an. Sinkt eine Anzahl, geschieht nichts.
 * - Statistikwerte (ab 0.29.0, CharacterStatistics) stehen in derselben Antwort wie die Siege, haben aber einen eigenen Login:
 *   Nach dem Update auf 0.29.0 werden sie dadurch einmal geholt, auch ohne neuen Login.
 * - Ruf (ab 0.38.0, CharacterReputation): ebenso mit eigenem Login; nur für Charaktere der Gilde und nur, solange der Besitzer ihn nicht
 *   abgeschaltet hat.
 * - Einstimmung (ab 0.39.0, RaidAttunement): ebenso, dazu erst ab RaidAttunement::MIN_LEVEL. Nach der letzten Quest wird nicht mehr abgerufen,
 *   nur noch bestätigt.
 *
 * @license MIT
 */
final class CharacterActivity
{
    private const COLUMNS = ['quests' => 'quest', 'bossKills' => 'bossKill', 'statistics' => 'statistic', 'reputations' => 'reputation', 'attunement' => 'attunement'];

    /** Antwort (BlizzardApiClient::ACTIVITY_RESOURCES), in der die Daten stehen */
    private const RESPONSES = ['quests' => 'quests', 'bossKills' => 'bossKills', 'statistics' => 'bossKills', 'reputations' => 'reputations', 'attunement' => 'completedQuests'];

    private function __construct()
    {
    }

    /**
     * @return ?string Fehlertext für den Status im ACP oder null
     * @throws BlizzardApiException bei Drosselung, bevor eine Anfrage hinausging
     */
    public static function refresh(BlizzardApiClient $client, Character $character, string $locale, int $time): ?string
    {
        $characterID = $character->characterID;
        $row = self::read($characterID);
        $login = $row['lastLogin'];
        if ($login === 0) {
            // ohne den Zeitpunkt ist nicht erkennbar, wie alt die Quests sind; sie würden nirgends gezeigt
            return null;
        }

        $columns = self::COLUMNS;
        if (!$character->isInGuild() || $row['hideReputation'] !== 0) {
            // auch nicht bestätigen: Der Stand eines ausgetretenen Charakters läuft dadurch ab
            unset($columns['reputations']);
        }
        if (!$character->isInGuild() || $row['hideQuests'] !== 0 || $row['level'] < RaidAttunement::MIN_LEVEL) {
            unset($columns['attunement']);
        }
        if ($row['isAttuned']) {
            // eine erledigte Quest bleibt erledigt
            $row['attunementLogin'] = $login;
        }
        $due = \array_keys(\array_filter($columns, static fn (string $c) => $row["{$c}Login"] !== $login));
        foreach (\array_diff_key($columns, \array_flip($due)) as $column) {
            self::confirm($characterID, $column, $login, $time);
        }
        if ($due === []) {
            return null;
        }

        $responses = $client->getCharacterActivity(
            $character->slug,
            \array_values(\array_unique(\array_map(static fn (string $key) => self::RESPONSES[$key], $due))),
            $locale,
            $errors
        );
        $message = $errors !== [] ? BlizzardApiClient::getMainError($errors)->getMessage() : null;
        foreach ($due as $key) {
            if (isset($errors[self::RESPONSES[$key]])) {
                continue;
            }
            $response = $responses[self::RESPONSES[$key]] ?? null;
            $data = match ($key) {
                'quests' => ActivityData::openQuests($response, $character->blizzardCharacterID),
                'bossKills' => ActivityData::bossKills($response, $character->blizzardCharacterID),
                'statistics' => ActivityData::statistics($response, $character->blizzardCharacterID),
                'reputations' => ActivityData::reputations($response, $character->blizzardCharacterID),
                'attunement' => ActivityData::completedQuests($response, $character->blizzardCharacterID, RaidAttunement::getQuestIDs()),
            };
            if ($data === null) {
                $message ??= "Character {$characterID}, {$key}: " . ($response === null ? 'HTTP 404' : 'unexpected response');
                continue;
            }
            WCF::getDB()->beginTransaction();
            try {
                $stored = match ($key) {
                    'quests' => self::storeQuests($characterID, $data),
                    'bossKills' => self::storeBossKills($characterID, $data, $time),
                    'statistics' => CharacterStatistics::store($characterID, $data, $row['statisticLogin'] !== 0, $time),
                    'reputations' => CharacterReputation::store($characterID, $data),
                    'attunement' => RaidAttunement::store($characterID, $data),
                };
                if ($stored !== false) {
                    self::confirm($characterID, self::COLUMNS[$key], $login, $time);
                }
                WCF::getDB()->commitTransaction();
            } catch (\Throwable $e) {
                WCF::getDB()->rollBackTransaction();

                throw $e;
            }
        }

        return $message;
    }

    /**
     * @param array<int, string> $quests ActivityData::openQuests()
     */
    private static function storeQuests(int $characterID, array $quests): void
    {
        WCF::getDB()->prepare("DELETE FROM wcf1_lootandorder_character_quest WHERE characterID = ?")->execute([$characterID]);

        $sql = "INSERT INTO wcf1_lootandorder_character_quest
                            (characterID, questID)
                VALUES      (?, ?)";
        $statement = WCF::getDB()->prepare($sql);
        // Gebiet und Typ lädt QuestRefresh nach; bis dahin steht der englische Titel aus dem Questlog da
        $sql = "INSERT IGNORE INTO  wcf1_lootandorder_quest
                                    (questID, title, status)
                VALUES              (?, ?, ?)";
        $catalog = WCF::getDB()->prepare($sql);
        foreach ($quests as $questID => $title) {
            $statement->execute([$characterID, $questID]);
            $catalog->execute([$questID, $title, QuestRefresh::STATUS_PENDING]);
        }
    }

    /**
     * @param array<int, array{name: string, quantity: int, time: int}> $kills ActivityData::bossKills()
     */
    private static function storeBossKills(int $characterID, array $kills, int $time): void
    {
        $sql = "SELECT      statisticID, MAX(quantity) AS quantity
                FROM        wcf1_lootandorder_character_boss_kill
                WHERE       characterID = ?
                GROUP BY    statisticID";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$characterID]);
        $known = $statement->fetchMap('statisticID', 'quantity');

        $sql = "INSERT INTO wcf1_lootandorder_character_boss_kill
                            (characterID, statisticID, name, quantity, time)
                VALUES      (?, ?, ?, ?, ?)";
        $insert = WCF::getDB()->prepare($sql);
        // Namen in der aktuellen Forensprache halten (CharacterArmory::getLocale())
        $sql = "UPDATE  wcf1_lootandorder_character_boss_kill
                SET     name = ?
                WHERE   characterID = ?
                    AND statisticID = ?";
        $rename = WCF::getDB()->prepare($sql);
        foreach ($kills as $statisticID => $kill) {
            if ($kill['quantity'] > (int)($known[$statisticID] ?? 0)) {
                $killTime = $kill['time'] > 0 && $kill['time'] <= $time ? $kill['time'] : $time;
                $insert->execute([$characterID, $statisticID, $kill['name'], $kill['quantity'], $killTime]);
            }
            $rename->execute([$kill['name'], $characterID, $statisticID]);
        }
    }

    private static function confirm(int $characterID, string $column, int $login, int $time): void
    {
        $sql = "INSERT INTO wcf1_lootandorder_character_activity
                            (characterID, {$column}Login, {$column}Time)
                VALUES      (?, ?, ?)
                ON DUPLICATE KEY UPDATE
                            {$column}Login = VALUES({$column}Login),
                            {$column}Time = VALUES({$column}Time)";
        WCF::getDB()->prepare($sql)->execute([$characterID, $login, $time]);
    }

    /**
     * @return array{lastLogin: int, questLogin: int, bossKillLogin: int, statisticLogin: int, reputationLogin: int, attunementLogin: int, hideReputation: int, hideQuests: int, level: int, isAttuned: bool}
     */
    private static function read(int $characterID): array
    {
        $sql = "SELECT      c.lastLogin, c.level, a.questLogin, a.bossKillLogin, a.statisticLogin, a.reputationLogin, a.attunementLogin,
                            ctu.hideReputation, ctu.hideQuests, attunement.questID AS finalQuestID
                FROM        wcf1_lootandorder_character c
                LEFT JOIN   wcf1_lootandorder_character_activity a
                ON          a.characterID = c.characterID
                LEFT JOIN   wcf1_lootandorder_character_to_user ctu
                ON          ctu.characterID = c.characterID
                LEFT JOIN   wcf1_lootandorder_character_attunement attunement
                ON          attunement.characterID = c.characterID
                        AND attunement.questID = ?
                WHERE       c.characterID = ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([RaidAttunement::FINAL_QUEST_ID, $characterID]);
        $row = $statement->fetchArray() ?: [];

        return [
            'lastLogin' => (int)($row['lastLogin'] ?? 0),
            'questLogin' => (int)($row['questLogin'] ?? 0),
            'bossKillLogin' => (int)($row['bossKillLogin'] ?? 0),
            'statisticLogin' => (int)($row['statisticLogin'] ?? 0),
            'reputationLogin' => (int)($row['reputationLogin'] ?? 0),
            'attunementLogin' => (int)($row['attunementLogin'] ?? 0),
            'hideReputation' => (int)($row['hideReputation'] ?? 0),
            'hideQuests' => (int)($row['hideQuests'] ?? 0),
            'level' => (int)($row['level'] ?? 0),
            'isAttuned' => isset($row['finalQuestID']),
        ];
    }

    /**
     * Löscht Quests, Siege, Statistikwerte, Ruf und Einstimmung, die Blizzard seit `$before` nicht bestätigt hat (30-Tage-Regel wie
     * CharacterArmory::deleteExpired()), und Katalogeinträge, die so lange niemand mehr offen hat.
     */
    public static function deleteExpired(int $before): void
    {
        foreach (['quest' => ['quest'], 'bossKill' => ['boss_kill'], 'statistic' => ['statistic', 'statistic_gain'], 'reputation' => ['reputation'], 'attunement' => ['attunement']] as $column => $tables) {
            foreach ($tables as $table) {
                $sql = "DELETE      data
                        FROM        wcf1_lootandorder_character_{$table} data
                        INNER JOIN  wcf1_lootandorder_character_activity a
                        ON          a.characterID = data.characterID
                        WHERE       a.{$column}Time < ?";
                WCF::getDB()->prepare($sql)->execute([$before]);
            }
            // Login vergessen: Antwortet Blizzard wieder, wird neu abgerufen
            $sql = "UPDATE  wcf1_lootandorder_character_activity
                    SET     {$column}Login = 0
                    WHERE   {$column}Time < ?";
            WCF::getDB()->prepare($sql)->execute([$before]);
        }

        $sql = "DELETE      q
                FROM        wcf1_lootandorder_quest q
                LEFT JOIN   wcf1_lootandorder_character_quest cq
                ON          cq.questID = q.questID
                WHERE       cq.questID IS NULL
                        AND GREATEST(q.lastFetch, q.lastAttempt) < ?";
        WCF::getDB()->prepare($sql)->execute([$before]);
    }
}
