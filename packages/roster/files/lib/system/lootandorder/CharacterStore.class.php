<?php

namespace wcf\system\lootandorder;

use wcf\data\lootandorder\character\Character;
use wcf\data\lootandorder\character\UserCharacterList;
use wcf\system\database\exception\DatabaseQueryExecutionException;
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
 * - Ab 0.21.0: Eine leere oder unvollständige Antwort von Blizzard entfernt nichts (linkBattleNetAccount(),
 *   applyGuildRoster()). Eine Zuordnung durch Offiziere ruht nach dem Austritt (ACTIVE_ASSIGNMENT) und endet erst nach
 *   SUSPENDED_AGE.
 * - Ab 0.10.0: Jeder Schreibweg mit Stufe (applyGuildRoster(), upsertCharacters()) vergleicht vorher die gespeicherte
 *   Stufe und hält Aufstiege fest (CharacterLevelUps).
 *
 * Ab 0.26.0 in eigenen Klassen: Aufstiege (CharacterLevelUps), Zuordnung durch Offiziere (OfficerAssignment), Main und Rolle
 * eigener Charaktere (CharacterSelection).
 *
 * @license MIT
 */
final class CharacterStore
{
    public const VERIFICATION_BATTLENET = 'battlenet';

    public const VERIFICATION_OFFICER = 'officer';

    /**
     * Austritt aus der Gilde (Entscheidung F3 des Inhabers 2026-12-25): Der Charakter fehlt in zwei Abgleichen mit
     * mindestens diesem Abstand und wurde dazwischen nicht gesehen.
     */
    public const LEAVE_AFTER = 6 * 3600;

    /**
     * So lange nach dem letzten Abgleich mit dem Charakter bleibt eine ruhende Zuordnung durch Offiziere bestehen.
     */
    public const SUSPENDED_AGE = 30 * 86400;

    /**
     * Bedingung für wirksame Zuordnungen: Battle.net-Nachweis immer, Zuordnung durch Offiziere nur in der Gilde.
     * `%1$s` ist der Alias der Zuordnung, `%2$s` der des Charakters.
     */
    private const ACTIVE_ASSIGNMENT = "(%1\$s.verification = 'battlenet' OR %2\$s.guildRank IS NOT NULL)";

    public static function activeAssignment(string $assignmentAlias, string $characterAlias): string
    {
        return \sprintf(self::ACTIVE_ASSIGNMENT, $assignmentAlias, $characterAlias);
    }

    /**
     * Benutzer, dem der Charakter wirksam zugeordnet ist, oder null.
     */
    public static function getOwnerUserID(int $characterID): ?int
    {
        $sql = "SELECT      character_to_user.userID
                FROM        wcf1_lootandorder_character_to_user character_to_user
                INNER JOIN  wcf1_lootandorder_character c
                ON          c.characterID = character_to_user.characterID
                WHERE       character_to_user.characterID = ?
                        AND " . self::activeAssignment('character_to_user', 'c');
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$characterID]);
        $userID = $statement->fetchSingleColumn();

        return $userID !== false ? (int)$userID : null;
    }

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
        $known = CharacterLevelUps::getLevels($region, \array_column($characters, 'blizzardCharacterID'));

        $sql = "INSERT INTO wcf1_lootandorder_character
                            (region, blizzardCharacterID, slug, name, surname, level, classID, raceID, faction,
                             lastLogin, lastUpdate, time)
                VALUES      (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                            slug = VALUES(slug),
                            name = VALUES(name),
                            -- eine Quelle ohne Nachnamen (leer) überschreibt keinen bekannten Nachnamen
                            surname = IF(VALUES(surname) = '', surname, VALUES(surname)),
                            level = VALUES(level),
                            classID = VALUES(classID),
                            raceID = VALUES(raceID),
                            faction = VALUES(faction),
                            -- ab 0.14.0: nur das Profil liefert lastLogin; Quellen ohne den Wert (NULL) behalten ihn
                            lastLogin = COALESCE(VALUES(lastLogin), lastLogin),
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
                $character['lastLogin'] ?? null,
                $time,
                $time,
            ]);
        }
        CharacterLevelUps::record(CharacterLevelUps::detect($known, $characters), $time);

        return self::getCharacterIDs($region, \array_column($characters, 'blizzardCharacterID'));
    }

    /**
     * Übernimmt ein erfolgreich gelesenes Gilden-Roster (GuildRosterSync):
     * - Mitglieder anlegen bzw. aktualisieren, Rang setzen, Fehlzähler zurücksetzen. Die Stufe steigt dabei nur (ab 0.29.2):
     *   Blizzard erneuert die Gildenliste nur in größeren Abständen, das Profil nach jedem Ausloggen. Bis 0.29.1 setzte jeder Abgleich
     *   eine neuere Stufe aus dem Profil zurück, und der nächste Aufstieg begann bei der alten Stufe.
     * - Bisherige Mitglieder, die fehlen: Fehlzähler + 1; der Rang endet, wenn sie in zwei Abgleichen mit mindestens
     *   LEAVE_AFTER Abstand fehlen (bis 0.20.1 beim zweiten Fehlen, auch nach Sekunden).
     * - Fehlt mehr als die Hälfte der bisherigen Mitglieder, gilt die Liste als unvollständig: niemand verliert den Rang
     *   (`blocked`), außer ein Administrator bestätigt es ($confirmShrink).
     * - Andere Gilde eingestellt ($otherGuild): Wer in der neuen fehlt, verliert den Rang sofort.
     * - Danach Charaktere ohne Rang und ohne Zuordnung löschen; Zuordnungen durch Offiziere ruhen bis SUSPENDED_AGE.
     *
     * @param list<array> $members Datensätze aus CharacterData::fromRoster() (mit guildRank)
     * @return array{removed: int, missing: int, pending: int, blocked: bool} entfernte Mitglieder, fehlende Mitglieder,
     *         davon schon LEAVE_AFTER lang fehlend (nur bei `blocked`), Liste unvollständig
     */
    public static function applyGuildRoster(
        string $region,
        array $members,
        int $time,
        bool $confirmShrink = false,
        bool $otherGuild = false
    ): array {
        WCF::getDB()->beginTransaction();
        try {
            // vor dem Schreiben zählen: neue Mitglieder dürfen den Schwund nicht verdecken
            $conditions = new PreparedStatementConditionBuilder();
            $conditions->add('region = ?', [$region]);
            $conditions->add('guildRank IS NOT NULL');
            $sql = "SELECT  COUNT(*)
                    FROM    wcf1_lootandorder_character
                    {$conditions}";
            $statement = WCF::getDB()->prepare($sql);
            $statement->execute($conditions->getParameters());
            $before = (int)$statement->fetchSingleColumn();
            $conditions->add('blizzardCharacterID NOT IN (?)', [\array_column($members, 'blizzardCharacterID')]);
            $sql = "SELECT  COUNT(*)
                    FROM    wcf1_lootandorder_character
                    {$conditions}";
            $statement = WCF::getDB()->prepare($sql);
            $statement->execute($conditions->getParameters());
            $missing = (int)$statement->fetchSingleColumn();
            $blocked = !$confirmShrink && !$otherGuild && $missing * 2 > $before;

            $known = CharacterLevelUps::getLevels($region, \array_column($members, 'blizzardCharacterID'));
            $sql = "INSERT INTO wcf1_lootandorder_character
                                (region, blizzardCharacterID, slug, name, surname, level, classID, raceID, faction,
                                 guildRank, lastRosterSeen, rosterMissingCount, lastUpdate, time)
                    VALUES      (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?)
                    ON DUPLICATE KEY UPDATE
                                slug = VALUES(slug),
                                name = VALUES(name),
                                surname = VALUES(surname),
                                level = GREATEST(level, VALUES(level)),
                                classID = VALUES(classID),
                                raceID = VALUES(raceID),
                                faction = VALUES(faction),
                                guildRank = VALUES(guildRank),
                                lastRosterSeen = VALUES(lastRosterSeen),
                                rosterMissingCount = 0,
                                rosterMissingSince = 0,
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
            CharacterLevelUps::record(CharacterLevelUps::detect($known, $members), $time);

            // auch bei unvollständiger Liste mitzählen, damit eine Bestätigung nicht noch einmal warten muss. Der Zähler
            // endet bei 100 (TINYINT; innerhalb der Wartezeit sind beliebig viele Abgleiche möglich)
            $sql = "UPDATE  wcf1_lootandorder_character
                    SET     rosterMissingCount = LEAST(rosterMissingCount + 1, 100),
                            rosterMissingSince = IF(rosterMissingSince = 0, ?, rosterMissingSince)
                    {$conditions}";
            $statement = WCF::getDB()->prepare($sql);
            $statement->execute([$time, ...$conditions->getParameters()]);

            $conditions = new PreparedStatementConditionBuilder();
            $conditions->add('region = ?', [$region]);
            $conditions->add('guildRank IS NOT NULL');
            $conditions->add('rosterMissingCount > 0');
            if (!$otherGuild) {
                $conditions->add('rosterMissingCount >= 2');
                $conditions->add('rosterMissingSince <= ?', [$time - self::LEAVE_AFTER]);
            }
            $removed = $pending = 0;
            if ($blocked) {
                $sql = "SELECT  COUNT(*)
                        FROM    wcf1_lootandorder_character
                        {$conditions}";
                $statement = WCF::getDB()->prepare($sql);
                $statement->execute($conditions->getParameters());
                $pending = (int)$statement->fetchSingleColumn();
            } else {
                $sql = "UPDATE  wcf1_lootandorder_character
                        SET     guildRank = NULL,
                                rosterMissingCount = 0,
                                rosterMissingSince = 0
                        {$conditions}";
                $statement = WCF::getDB()->prepare($sql);
                $statement->execute($conditions->getParameters());
                $removed = $statement->getAffectedRows();
            }

            // ohne Gildenzugehörigkeit ruhen Zuordnungen durch Offiziere (ACTIVE_ASSIGNMENT); kehrt der Charakter
            // nicht zurück, enden sie nach SUSPENDED_AGE (Battle.net-Nachweis bleibt)
            $sql = "DELETE      character_to_user
                    FROM        wcf1_lootandorder_character_to_user character_to_user
                    INNER JOIN  wcf1_lootandorder_character c
                    ON          c.characterID = character_to_user.characterID
                    WHERE       c.region = ?
                            AND c.guildRank IS NULL
                            AND c.lastRosterSeen < ?
                            AND character_to_user.verification = ?";
            $statement = WCF::getDB()->prepare($sql);
            $statement->execute([$region, $time - self::SUSPENDED_AGE, self::VERIFICATION_OFFICER]);

            self::deleteOrphans();

            WCF::getDB()->commitTransaction();
        } catch (\Throwable $e) {
            WCF::getDB()->rollBackTransaction();

            throw $e;
        }

        return ['removed' => $removed, 'missing' => $missing, 'pending' => $pending, 'blocked' => $blocked];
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
     * Charaktere mit Gildenrang (wie TrophyConditionSql::GUILD_CHARACTERS: `guildRank IS NOT NULL`), ab 0.16.0 für
     * den Vorschlag des Benutzernamens bei der Registrierung mit Battle.net.
     *
     * @param list<int> $blizzardCharacterIDs
     * @return list<int> blizzardCharacterIDs
     */
    public static function getGuildCharacterIDs(string $region, array $blizzardCharacterIDs): array
    {
        if ($blizzardCharacterIDs === []) {
            return [];
        }

        $conditions = new PreparedStatementConditionBuilder();
        $conditions->add('region = ?', [$region]);
        $conditions->add('blizzardCharacterID IN (?)', [$blizzardCharacterIDs]);
        $conditions->add('guildRank IS NOT NULL');
        $sql = "SELECT  blizzardCharacterID
                FROM    wcf1_lootandorder_character
                {$conditions}";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute($conditions->getParameters());

        return \array_map('intval', $statement->fetchAll(\PDO::FETCH_COLUMN));
    }

    /**
     * Verknüpft ein Battle.net-Konto mit dem Benutzer und übernimmt dessen Charaktere als nachgewiesen. Charaktere,
     * die der Benutzer zuvor per Battle.net besaß und die nicht mehr im Konto sind, verlieren die Zuordnung.
     *
     * Ab 0.21.0 gilt das nur für eine vollständige Liste: Ist sie leer oder unvollständig, bleiben die bisherigen
     * Zuordnungen bestehen (Entfernen mit „Verknüpfung aufheben“). Ausnahme: Der Benutzer verknüpft ein anderes
     * Battle.net-Konto als bisher, dann enden die Nachweise des alten.
     *
     * @param list<array> $characters Datensätze aus CharacterData::fromAccountProfile()
     * @param bool $complete ob $characters alle Charaktere der Antwort enthält (CharacterData::isCompleteAccountProfile())
     * @return int Anzahl der zugeordneten Charaktere aus $characters
     * @throws AccountInUseException wenn das Konto mit einem anderen Benutzer verknüpft ist, auch bei gleichzeitigen
     *         Versuchen; dann ändert sich nichts
     */
    public static function linkBattleNetAccount(
        int $userID,
        string $region,
        string $accountID,
        array $characters,
        int $time,
        bool $complete = true
    ): int {
        WCF::getDB()->beginTransaction();
        try {
            $sql = "SELECT  region, accountID
                    FROM    wcf1_lootandorder_battlenet_account
                    WHERE   userID = ?";
            $statement = WCF::getDB()->prepare($sql);
            $statement->execute([$userID]);
            $previous = $statement->fetchArray();
            $accountChanged = $previous !== false
                && ($previous['region'] !== $region || $previous['accountID'] !== $accountID);

            $sql = "INSERT INTO wcf1_lootandorder_battlenet_account
                                (userID, region, accountID, time, lastUpdate)
                    VALUES      (?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE
                                region = VALUES(region),
                                accountID = VALUES(accountID),
                                lastUpdate = VALUES(lastUpdate)";
            $statement = WCF::getDB()->prepare($sql);
            try {
                $statement->execute([$userID, $region, $accountID, $time, $time]);
            } catch (DatabaseQueryExecutionException $e) {
                // Benutzer hat schon eine Verknüpfung, das neue Konto gehört einem anderen: Schlüssel regionAccount.
                // 1062 = doppelter Schlüssel; SQLSTATE 23000 allein träfe auch gelöschte Benutzer (Fremdschlüssel)
                $previousError = $e->getPrevious();
                throw $previousError instanceof \PDOException && ($previousError->errorInfo[1] ?? 0) === 1062
                    ? new AccountInUseException('', 0, $e)
                    : $e;
            }
            // Benutzer ohne Verknüpfung: ON DUPLICATE KEY UPDATE träfe still die Zeile des anderen Benutzers. FOR UPDATE
            // liest den festgeschriebenen Stand, auch wenn der andere Versuch erst während dieser Transaktion fertig wurde
            $sql = "SELECT  userID
                    FROM    wcf1_lootandorder_battlenet_account
                    WHERE   region = ?
                        AND accountID = ?
                    FOR UPDATE";
            $statement = WCF::getDB()->prepare($sql);
            $statement->execute([$region, $accountID]);
            if ((int)$statement->fetchSingleColumn() !== $userID) {
                throw new AccountInUseException();
            }

            $characterIDs = \array_values(self::upsertCharacters($region, $characters, $time));

            // nicht mehr im Konto: Battle.net-Zuordnung dieses Benutzers entfernen
            if (($complete && $characterIDs !== []) || $accountChanged) {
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
            }

            // Besitznachweis hat Vorrang: Zuordnung übernehmen; Main-Kennzeichen, Spezialisierung, Rolle und
            // ausgeblendete Quests nur beim selben Benutzer behalten. Reihenfolge der Zuweisungen ist wichtig (die IF vergleichen noch den alten
            // userID-Wert).
            $sql = "INSERT INTO wcf1_lootandorder_character_to_user
                                (characterID, userID, verification, isMain, time)
                    VALUES      (?, ?, ?, 0, ?)
                    ON DUPLICATE KEY UPDATE
                                isMain = IF(userID = VALUES(userID), isMain, 0),
                                specializationID = IF(userID = VALUES(userID), specializationID, NULL),
                                role = IF(userID = VALUES(userID), role, NULL),
                                hideQuests = IF(userID = VALUES(userID), hideQuests, 0),
                                hideStatistics = IF(userID = VALUES(userID), hideStatistics, 0),
                                hideReputation = IF(userID = VALUES(userID), hideReputation, 0),
                                time = IF(userID = VALUES(userID), time, VALUES(time)),
                                userID = VALUES(userID),
                                verification = VALUES(verification),
                                assignedBy = NULL";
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
     * Anzahl der per Battle.net nachgewiesenen Charaktere eines Benutzers.
     */
    public static function countBattleNetCharacters(int $userID): int
    {
        $sql = "SELECT  COUNT(*)
                FROM    wcf1_lootandorder_character_to_user
                WHERE   userID = ?
                    AND verification = ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$userID, self::VERIFICATION_BATTLENET]);

        return (int)$statement->fetchSingleColumn();
    }

    /**
     * Charaktere der Region, deren Daten aufgefrischt werden sollen (ProfileRefresh): letzte erfolgreiche
     * Aktualisierung älter als ProfileRefresh::REFRESH_AGE, letzter Versuch älter als ProfileRefresh::RETRY_AFTER;
     * die ältesten zuerst.
     *
     * @return list<array{characterID: int, blizzardCharacterID: int, slug: string}>
     */
    public static function getRefreshCandidates(string $region, int $time, int $limit): array
    {
        $errorDelay = RefreshBackoff::delaySql(
            'profileFailures',
            ProfileRefresh::ERROR_RETRY_AFTER,
            ProfileRefresh::RETRY_AFTER
        );
        $sql = "SELECT      characterID, blizzardCharacterID, slug
                FROM        wcf1_lootandorder_character
                WHERE       region = ?
                        AND lastUpdate < ?
                        AND lastProfileAttempt < ? - IF(profileStatus = ?, {$errorDelay}, ?)
                ORDER BY    lastProfileAttempt, lastUpdate, characterID";
        $statement = WCF::getDB()->prepare($sql, $limit);
        $statement->execute([
            $region,
            $time - ProfileRefresh::REFRESH_AGE,
            $time,
            ProfileRefresh::STATUS_ERROR,
            ProfileRefresh::RETRY_AFTER,
        ]);

        $candidates = [];
        while ($row = $statement->fetchArray()) {
            $candidates[] = [
                'characterID' => (int)$row['characterID'],
                'blizzardCharacterID' => (int)$row['blizzardCharacterID'],
                'slug' => $row['slug'],
            ];
        }

        return $candidates;
    }

    /**
     * Ergebnis und Zeitpunkt des letzten Profilabrufs (ProfileRefresh::STATUS_*); `profileFailures` (ab 0.22.0) zählt
     * Fehler der API in Folge.
     */
    public static function setProfileAttempt(int $characterID, string $status, int $time): void
    {
        $sql = "UPDATE  wcf1_lootandorder_character
                SET     lastProfileAttempt = ?,
                        profileStatus = ?,
                        profileFailures = IF(? = 1, LEAST(profileFailures + 1, " . RefreshBackoff::MAX_FAILURES . "), 0)
                WHERE   characterID = ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$time, $status, $status === ProfileRefresh::STATUS_ERROR ? 1 : 0, $characterID]);
    }

    /**
     * Löscht Charaktere, deren letzte erfolgreiche Aktualisierung vor $before liegt (30-Tage-Regel); Zuordnungen
     * entfernt der Fremdschlüssel mit.
     *
     * @return int Anzahl gelöschter Charaktere
     */
    public static function deleteExpired(int $before): int
    {
        $sql = "DELETE FROM wcf1_lootandorder_character
                WHERE       lastUpdate < ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$before]);

        return $statement->getAffectedRows();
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
     * Konten zusammenführen (Q1, ab 0.23.0): überträgt Charaktere und Battle.net-Verknüpfung auf das Zielkonto.
     *
     * - Ein Benutzer hat höchstens ein Battle.net-Konto: Es bleibt das des Zielkontos, sonst das zuletzt aktualisierte.
     * - Charaktere eines wegfallenden Battle.net-Kontos würden beim nächsten Verknüpfen als „nicht mehr im Konto“
     *   entfernt. In der Gilde gelten sie deshalb ab jetzt als durch Offiziere zugeordnet ($mergedBy); außerhalb der
     *   Gilde bleibt der Nachweis bis zum nächsten Verknüpfen stehen (eine Zuordnung durch Offiziere wirkt dort nicht).
     * - Main-Charakter bleibt der des Zielkontos, sonst der zuletzt zugeordnete der alten Konten.
     *
     * @param list<int> $userIDs alte Konten, ohne das Zielkonto
     */
    public static function mergeUsers(array $userIDs, int $destinationUserID, int $mergedBy): void
    {
        if ($userIDs === []) {
            return;
        }
        WCF::getDB()->beginTransaction();
        try {
            $all = new PreparedStatementConditionBuilder();
            $all->add('userID IN (?)', [[$destinationUserID, ...$userIDs]]);
            $sql = "SELECT      userID
                    FROM        wcf1_lootandorder_battlenet_account
                    {$all}
                    ORDER BY    userID = ? DESC, lastUpdate DESC, userID
                    FOR UPDATE";
            $statement = WCF::getDB()->prepare($sql);
            $statement->execute([...$all->getParameters(), $destinationUserID]);
            $accountUserID = (int)$statement->fetchSingleColumn();
            $statement->closeCursor();
            if ($accountUserID !== 0 && $accountUserID !== $destinationUserID) {
                $sql = "UPDATE  wcf1_lootandorder_battlenet_account
                        SET     userID = ?
                        WHERE   userID = ?";
                WCF::getDB()->prepare($sql)->execute([$destinationUserID, $accountUserID]);
            }

            $otherUserIDs = \array_values(\array_diff($userIDs, [$accountUserID]));
            if ($otherUserIDs !== []) {
                $conditions = new PreparedStatementConditionBuilder();
                $conditions->add('character_to_user.userID IN (?)', [$otherUserIDs]);
                $conditions->add('character_to_user.verification = ?', [self::VERIFICATION_BATTLENET]);
                $conditions->add('c.guildRank IS NOT NULL');
                $sql = "UPDATE      wcf1_lootandorder_character_to_user character_to_user
                        INNER JOIN  wcf1_lootandorder_character c
                        ON          c.characterID = character_to_user.characterID
                        SET         character_to_user.verification = ?,
                                    character_to_user.assignedBy = ?
                        {$conditions}";
                WCF::getDB()->prepare($sql)->execute([
                    self::VERIFICATION_OFFICER,
                    $mergedBy ?: null,
                    ...$conditions->getParameters(),
                ]);
            }

            $sql = "SELECT      characterID
                    FROM        wcf1_lootandorder_character_to_user
                    {$all}
                            AND isMain = 1
                    ORDER BY    userID = ? DESC, time DESC, characterID";
            $statement = WCF::getDB()->prepare($sql, 1);
            $statement->execute([...$all->getParameters(), $destinationUserID]);
            $mainCharacterID = (int)$statement->fetchSingleColumn();

            $sql = "UPDATE  wcf1_lootandorder_character_to_user
                    SET     userID = ?,
                            isMain = IF(characterID = ?, 1, 0)
                    {$all}";
            WCF::getDB()->prepare($sql)->execute([$destinationUserID, $mainCharacterID, ...$all->getParameters()]);

            // Zuordnungen, die eines der alten Konten als Offizier vorgenommen hat
            $conditions = new PreparedStatementConditionBuilder();
            $conditions->add('assignedBy IN (?)', [$userIDs]);
            $sql = "UPDATE  wcf1_lootandorder_character_to_user
                    SET     assignedBy = ?
                    {$conditions}";
            WCF::getDB()->prepare($sql)->execute([$destinationUserID, ...$conditions->getParameters()]);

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
