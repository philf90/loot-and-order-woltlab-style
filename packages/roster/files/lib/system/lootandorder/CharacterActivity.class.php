<?php

namespace wcf\system\lootandorder;

use wcf\data\lootandorder\character\Character;
use wcf\system\WCF;

/**
 * Offene Quests und Dungeon-Siege der Charaktere (ab Roster 0.28.0, docs/roster-0.28.0-plan.md §6). CharacterArmory ruft
 * refresh() nach jedem erfolgreichen Armory-Abruf auf.
 *
 * - Neu abgerufen wird nur nach einem neuen Login: Bei unverändertem `last_login_timestamp` waren beide Antworten bei 5 von 5
 *   Charakteren gleich. Ohne neuen Login gilt der gespeicherte Stand als bestätigt (`questTime`, `bossKillTime`).
 * - Quests und Siege sind unabhängig voneinander: Ein Fehler bei dem einen hält das andere nicht auf. Nach einem Fehler,
 *   HTTP 404 oder einer unbrauchbaren Antwort bleibt der gespeicherte Stand, der nächste Armory-Abruf versucht es erneut.
 * - Siege: je gestiegener Anzahl ein neuer Eintrag, damit frühere Zeitpunkte erhalten bleiben. Der erste Abruf legt den
 *   vorhandenen Stand an. Sinkt eine Anzahl, geschieht nichts.
 *
 * @license MIT
 */
final class CharacterActivity
{
    private const COLUMNS = ['quests' => 'quest', 'bossKills' => 'bossKill'];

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

        $due = \array_keys(\array_filter(self::COLUMNS, static fn (string $c) => $row["{$c}Login"] !== $login));
        foreach (\array_diff_key(self::COLUMNS, \array_flip($due)) as $column) {
            self::confirm($characterID, $column, $login, $time);
        }
        if ($due === []) {
            return null;
        }

        $responses = $client->getCharacterActivity($character->slug, $due, $locale, $errors);
        $message = $errors !== [] ? BlizzardApiClient::getMainError($errors)->getMessage() : null;
        foreach ($due as $key) {
            if (isset($errors[$key])) {
                continue;
            }
            $response = $responses[$key] ?? null;
            $data = $key === 'quests'
                ? ActivityData::openQuests($response, $character->blizzardCharacterID)
                : ActivityData::bossKills($response, $character->blizzardCharacterID);
            if ($data === null) {
                $message ??= "Character {$characterID}, {$key}: " . ($response === null ? 'HTTP 404' : 'unexpected response');
                continue;
            }
            WCF::getDB()->beginTransaction();
            try {
                if ($key === 'quests') {
                    self::storeQuests($characterID, $data);
                } else {
                    self::storeBossKills($characterID, $data, $time);
                }
                self::confirm($characterID, self::COLUMNS[$key], $login, $time);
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
     * @return array{lastLogin: int, questLogin: int, bossKillLogin: int}
     */
    private static function read(int $characterID): array
    {
        $sql = "SELECT      c.lastLogin, a.questLogin, a.bossKillLogin
                FROM        wcf1_lootandorder_character c
                LEFT JOIN   wcf1_lootandorder_character_activity a
                ON          a.characterID = c.characterID
                WHERE       c.characterID = ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$characterID]);
        $row = $statement->fetchArray() ?: [];

        return [
            'lastLogin' => (int)($row['lastLogin'] ?? 0),
            'questLogin' => (int)($row['questLogin'] ?? 0),
            'bossKillLogin' => (int)($row['bossKillLogin'] ?? 0),
        ];
    }

    /**
     * Löscht Quests und Siege, die Blizzard seit `$before` nicht bestätigt hat (30-Tage-Regel wie
     * CharacterArmory::deleteExpired()), und Katalogeinträge, die so lange niemand mehr offen hat.
     */
    public static function deleteExpired(int $before): void
    {
        foreach (['quest' => 'quest', 'bossKill' => 'boss_kill'] as $column => $table) {
            $sql = "DELETE      data
                    FROM        wcf1_lootandorder_character_{$table} data
                    INNER JOIN  wcf1_lootandorder_character_activity a
                    ON          a.characterID = data.characterID
                    WHERE       a.{$column}Time < ?";
            WCF::getDB()->prepare($sql)->execute([$before]);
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
