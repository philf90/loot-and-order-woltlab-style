<?php

namespace wcf\system\lootandorder;

use wcf\data\lootandorder\character\Character;
use wcf\data\lootandorder\character\UserCharacterList;
use wcf\system\database\util\PreparedStatementConditionBuilder;
use wcf\system\WCF;

/**
 * Schreibt Charakterdaten und Zuordnungen (Tabellen aus acp/database/install_de.pf90.lootandorder.roster.php).
 *
 * Regeln (docs/guild-plugins-evaluation.md §2.6/§6, docs/roster-package.md):
 * - Schlüssel eines Charakters ist (Region, Blizzard-Charakter-ID), nicht der Name.
 * - Ein Charakter gehört höchstens einem Benutzer. Ein Battle.net-Besitznachweis hat Vorrang vor einer manuellen
 *   Zuordnung durch Offiziere.
 * - Ein Battle.net-Konto ist höchstens mit einem Benutzer verknüpft.
 * - Charaktere ohne Gildenzugehörigkeit und ohne Zuordnung werden nicht aufbewahrt.
 *
 * @license MIT
 */
final class CharacterStore
{
    public const VERIFICATION_BATTLENET = 'battlenet';

    public const VERIFICATION_OFFICER = 'officer';

    /**
     * Benutzer, mit dem dieses Battle.net-Konto verknüpft ist, oder null.
     */
    public static function getUserIDByAccount(string $region, string $accountID): ?int
    {
        $sql = "SELECT  userID
                FROM    wcf1_lootandorder_battlenet_account
                WHERE   region = ?
                    AND accountID = ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$region, $accountID]);
        $userID = $statement->fetchSingleColumn();

        return $userID !== false ? (int)$userID : null;
    }

    public static function hasAccount(int $userID): bool
    {
        $sql = "SELECT  COUNT(*)
                FROM    wcf1_lootandorder_battlenet_account
                WHERE   userID = ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$userID]);

        return (int)$statement->fetchSingleColumn() > 0;
    }

    /**
     * Legt Charaktere an oder aktualisiert sie (ohne Gildenrang). Gibt die lokalen IDs zurück
     * (blizzardCharacterID => characterID).
     *
     * @param list<array> $characters Datensätze aus CharacterData
     * @return array<int, int>
     */
    public static function upsertCharacters(string $region, array $characters, int $time): array
    {
        if ($characters === []) {
            return [];
        }

        $sql = "INSERT INTO wcf1_lootandorder_character
                            (region, blizzardCharacterID, slug, name, surname, level, classID, raceID, faction,
                             lastUpdate, time)
                VALUES      (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                            slug = VALUES(slug),
                            name = VALUES(name),
                            -- eine Quelle ohne Nachnamen (leer) überschreibt keinen bekannten Nachnamen
                            surname = IF(VALUES(surname) = '', surname, VALUES(surname)),
                            level = VALUES(level),
                            classID = VALUES(classID),
                            raceID = VALUES(raceID),
                            faction = VALUES(faction),
                            lastUpdate = VALUES(lastUpdate)";
        $statement = WCF::getDB()->prepare($sql);
        foreach ($characters as $character) {
            $statement->execute([
                $region,
                $character['blizzardCharacterID'],
                $character['slug'],
                $character['name'],
                $character['surname'],
                $character['level'],
                $character['classID'],
                $character['raceID'],
                $character['faction'],
                $time,
                $time,
            ]);
        }

        return self::getCharacterIDs($region, \array_column($characters, 'blizzardCharacterID'));
    }

    /**
     * Übernimmt ein erfolgreich gelesenes Gilden-Roster (GuildRosterSync):
     * - Mitglieder anlegen bzw. aktualisieren, Rang setzen, Fehlzähler zurücksetzen.
     * - Bisherige Mitglieder, die fehlen: Fehlzähler + 1; beim zweiten Fehlen in Folge Rang entfernen.
     * - Danach Charaktere ohne Rang und ohne Zuordnung löschen.
     *
     * @param list<array> $members Datensätze aus CharacterData::fromRoster() (mit guildRank)
     * @return int Anzahl der Charaktere, die die Gildenzugehörigkeit verloren haben
     */
    public static function applyGuildRoster(string $region, array $members, int $time): int
    {
        WCF::getDB()->beginTransaction();
        try {
            $sql = "INSERT INTO wcf1_lootandorder_character
                                (region, blizzardCharacterID, slug, name, surname, level, classID, raceID, faction,
                                 guildRank, lastRosterSeen, rosterMissingCount, lastUpdate, time)
                    VALUES      (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?)
                    ON DUPLICATE KEY UPDATE
                                slug = VALUES(slug),
                                name = VALUES(name),
                                surname = VALUES(surname),
                                level = VALUES(level),
                                classID = VALUES(classID),
                                raceID = VALUES(raceID),
                                faction = VALUES(faction),
                                guildRank = VALUES(guildRank),
                                lastRosterSeen = VALUES(lastRosterSeen),
                                rosterMissingCount = 0,
                                lastUpdate = VALUES(lastUpdate)";
            $statement = WCF::getDB()->prepare($sql);
            foreach ($members as $member) {
                $statement->execute([
                    $region,
                    $member['blizzardCharacterID'],
                    $member['slug'],
                    $member['name'],
                    $member['surname'],
                    $member['level'],
                    $member['classID'],
                    $member['raceID'],
                    $member['faction'],
                    $member['guildRank'],
                    $time,
                    $time,
                    $time,
                ]);
            }

            $conditions = new PreparedStatementConditionBuilder();
            $conditions->add('region = ?', [$region]);
            $conditions->add('guildRank IS NOT NULL');
            $conditions->add('blizzardCharacterID NOT IN (?)', [\array_column($members, 'blizzardCharacterID')]);
            $sql = "UPDATE  wcf1_lootandorder_character
                    SET     rosterMissingCount = rosterMissingCount + 1
                    {$conditions}";
            $statement = WCF::getDB()->prepare($sql);
            $statement->execute($conditions->getParameters());

            $sql = "UPDATE  wcf1_lootandorder_character
                    SET     guildRank = NULL,
                            rosterMissingCount = 0
                    WHERE   region = ?
                        AND guildRank IS NOT NULL
                        AND rosterMissingCount >= 2";
            $statement = WCF::getDB()->prepare($sql);
            $statement->execute([$region]);
            $removed = $statement->getAffectedRows();

            self::deleteOrphans();

            WCF::getDB()->commitTransaction();
        } catch (\Throwable $e) {
            WCF::getDB()->rollBackTransaction();

            throw $e;
        }

        return $removed;
    }

    /**
     * Slugs, die zuletzt der Gildenabgleich geschrieben hat (applyGuildRoster() setzt lastRosterSeen und lastUpdate
     * gleich; jede spätere andere Quelle erhöht nur lastUpdate). Für die Slug-Prüfung in AccountProfileReport.
     *
     * @param list<int> $blizzardCharacterIDs
     * @return array<int, string> blizzardCharacterID => slug
     */
    public static function getRosterSlugs(string $region, array $blizzardCharacterIDs): array
    {
        if ($blizzardCharacterIDs === []) {
            return [];
        }

        $conditions = new PreparedStatementConditionBuilder();
        $conditions->add('region = ?', [$region]);
        $conditions->add('blizzardCharacterID IN (?)', [$blizzardCharacterIDs]);
        $conditions->add('lastRosterSeen > 0');
        $conditions->add('lastRosterSeen >= lastUpdate');
        $sql = "SELECT  blizzardCharacterID, slug
                FROM    wcf1_lootandorder_character
                {$conditions}";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute($conditions->getParameters());

        $slugs = [];
        foreach ($statement->fetchMap('blizzardCharacterID', 'slug') as $id => $slug) {
            $slugs[(int)$id] = $slug;
        }

        return $slugs;
    }

    /**
     * @param list<int> $blizzardCharacterIDs
     * @return array<int, int> blizzardCharacterID => characterID
     */
    public static function getCharacterIDs(string $region, array $blizzardCharacterIDs): array
    {
        if ($blizzardCharacterIDs === []) {
            return [];
        }

        $conditions = new PreparedStatementConditionBuilder();
        $conditions->add('region = ?', [$region]);
        $conditions->add('blizzardCharacterID IN (?)', [$blizzardCharacterIDs]);
        $sql = "SELECT  blizzardCharacterID, characterID
                FROM    wcf1_lootandorder_character
                {$conditions}";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute($conditions->getParameters());

        return \array_map('intval', $statement->fetchMap('blizzardCharacterID', 'characterID'));
    }

    /**
     * Verknüpft ein Battle.net-Konto mit dem Benutzer und übernimmt dessen Charaktere als nachgewiesen. Charaktere,
     * die der Benutzer zuvor per Battle.net besaß und die nicht mehr im Konto sind, verlieren die Zuordnung.
     *
     * @param list<array> $characters Datensätze aus CharacterData::fromAccountProfile()
     * @return int Anzahl der zugeordneten Charaktere
     */
    public static function linkBattleNetAccount(
        int $userID,
        string $region,
        string $accountID,
        array $characters,
        int $time
    ): int {
        WCF::getDB()->beginTransaction();
        try {
            $sql = "INSERT INTO wcf1_lootandorder_battlenet_account
                                (userID, region, accountID, time, lastUpdate)
                    VALUES      (?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE
                                region = VALUES(region),
                                accountID = VALUES(accountID),
                                lastUpdate = VALUES(lastUpdate)";
            $statement = WCF::getDB()->prepare($sql);
            $statement->execute([$userID, $region, $accountID, $time, $time]);

            $characterIDs = \array_values(self::upsertCharacters($region, $characters, $time));

            // nicht mehr im Konto: Battle.net-Zuordnung dieses Benutzers entfernen
            $conditions = new PreparedStatementConditionBuilder();
            $conditions->add('userID = ?', [$userID]);
            $conditions->add('verification = ?', [self::VERIFICATION_BATTLENET]);
            if ($characterIDs !== []) {
                $conditions->add('characterID NOT IN (?)', [$characterIDs]);
            }
            $sql = "DELETE FROM wcf1_lootandorder_character_to_user
                    {$conditions}";
            $statement = WCF::getDB()->prepare($sql);
            $statement->execute($conditions->getParameters());

            // Besitznachweis hat Vorrang: Zuordnung übernehmen; Main-Kennzeichen nur beim selben Benutzer behalten.
            // Reihenfolge der Zuweisungen ist wichtig (isMain/time vergleichen noch den alten userID-Wert).
            $sql = "INSERT INTO wcf1_lootandorder_character_to_user
                                (characterID, userID, verification, isMain, time)
                    VALUES      (?, ?, ?, 0, ?)
                    ON DUPLICATE KEY UPDATE
                                isMain = IF(userID = VALUES(userID), isMain, 0),
                                time = IF(userID = VALUES(userID), time, VALUES(time)),
                                userID = VALUES(userID),
                                verification = VALUES(verification)";
            $statement = WCF::getDB()->prepare($sql);
            foreach ($characterIDs as $characterID) {
                $statement->execute([$characterID, $userID, self::VERIFICATION_BATTLENET, $time]);
            }

            self::deleteOrphans();

            WCF::getDB()->commitTransaction();
        } catch (\Throwable $e) {
            WCF::getDB()->rollBackTransaction();

            throw $e;
        }

        return \count($characterIDs);
    }

    /**
     * Legt den Main-Charakter eines Benutzers fest (höchstens einer je Benutzer); 0 entfernt ihn.
     * Nur Charaktere, die dem Benutzer zugeordnet sind; sonst ändert sich nichts.
     *
     * @return bool false, wenn der Charakter dem Benutzer nicht zugeordnet ist
     */
    public static function setMainCharacter(int $userID, int $characterID): bool
    {
        WCF::getDB()->beginTransaction();
        try {
            if ($characterID !== 0) {
                $sql = "SELECT  COUNT(*)
                        FROM    wcf1_lootandorder_character_to_user
                        WHERE   userID = ?
                            AND characterID = ?";
                $statement = WCF::getDB()->prepare($sql);
                $statement->execute([$userID, $characterID]);
                if (!$statement->fetchSingleColumn()) {
                    WCF::getDB()->commitTransaction();

                    return false;
                }
            }

            $sql = "UPDATE  wcf1_lootandorder_character_to_user
                    SET     isMain = IF(characterID = ?, 1, 0)
                    WHERE   userID = ?";
            $statement = WCF::getDB()->prepare($sql);
            $statement->execute([$characterID, $userID]);

            WCF::getDB()->commitTransaction();
        } catch (\Throwable $e) {
            WCF::getDB()->rollBackTransaction();

            throw $e;
        }

        return true;
    }

    /**
     * Main-Charakter eines Benutzers (höchstens einer, siehe setMainCharacter); null ohne Main.
     */
    public static function getMainCharacter(int $userID): ?Character
    {
        if ($userID <= 0) {
            return null;
        }

        $list = new UserCharacterList($userID);
        $list->getConditionBuilder()->add('character_to_user.isMain = ?', [1]);
        $list->sqlLimit = 1;
        $list->readObjects();

        return $list->getSingleObject();
    }

    /**
     * Trennt das Battle.net-Konto: entfernt Konto und alle per Battle.net nachgewiesenen Zuordnungen des Benutzers.
     */
    public static function unlinkBattleNetAccount(int $userID): void
    {
        WCF::getDB()->beginTransaction();
        try {
            $sql = "DELETE FROM wcf1_lootandorder_battlenet_account
                    WHERE       userID = ?";
            $statement = WCF::getDB()->prepare($sql);
            $statement->execute([$userID]);

            $sql = "DELETE FROM wcf1_lootandorder_character_to_user
                    WHERE       userID = ?
                            AND verification = ?";
            $statement = WCF::getDB()->prepare($sql);
            $statement->execute([$userID, self::VERIFICATION_BATTLENET]);

            self::deleteOrphans();

            WCF::getDB()->commitTransaction();
        } catch (\Throwable $e) {
            WCF::getDB()->rollBackTransaction();

            throw $e;
        }
    }

    /**
     * Entfernt Charaktere, die weder im Gilden-Roster stehen noch einem Benutzer zugeordnet sind (Datensparsamkeit).
     */
    public static function deleteOrphans(): void
    {
        $sql = "DELETE FROM wcf1_lootandorder_character
                WHERE       guildRank IS NULL
                        AND characterID NOT IN (
                                SELECT  characterID
                                FROM    wcf1_lootandorder_character_to_user
                            )";
        WCF::getDB()->prepare($sql)->execute();
    }
}
