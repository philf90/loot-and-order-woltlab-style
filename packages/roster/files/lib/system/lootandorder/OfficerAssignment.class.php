<?php

namespace wcf\system\lootandorder;

use wcf\system\WCF;

/**
 * Zuordnung von Charakteren durch Offiziere (Rückfallweg ohne Battle.net-Verknüpfung). Regeln und Kennzeichen des Nachweises
 * stehen in CharacterStore. Bis 0.25.0 Teil davon.
 *
 * @license MIT
 */
final class OfficerAssignment
{
    /**
     * Ob Offiziere den Charakter zuordnen dürfen: im Gilden-Roster der Region und nicht per Battle.net nachgewiesen
     * (frei oder bereits von einem Offizier zugeordnet).
     */
    public static function isAssignable(string $region, int $characterID): bool
    {
        $sql = "SELECT      COUNT(*)
                FROM        wcf1_lootandorder_character c
                LEFT JOIN   wcf1_lootandorder_character_to_user character_to_user
                ON          character_to_user.characterID = c.characterID
                WHERE       c.characterID = ?
                        AND c.region = ?
                        AND c.guildRank IS NOT NULL
                        AND (character_to_user.verification IS NULL OR character_to_user.verification = ?)";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$characterID, $region, CharacterStore::VERIFICATION_OFFICER]);

        return (int)$statement->fetchSingleColumn() > 0;
    }

    /**
     * Manuelle Zuordnung durch einen Offizier (Rückfallweg ohne Battle.net-Verknüpfung). Ersetzt eine bestehende
     * Offiziers-Zuordnung; beim Wechsel des Benutzers gehen Main-Kennzeichen und Zeitpunkt auf den neuen Stand.
     *
     * @return bool false, wenn der Charakter nicht zuordenbar ist (isAssignable()) oder der Benutzer fehlt
     */
    public static function assign(
        string $region,
        int $characterID,
        int $userID,
        int $assignedBy,
        int $time
    ): bool {
        WCF::getDB()->beginTransaction();
        try {
            // Sperre auf Charakter und Zuordnung, damit ein gleichzeitiger Battle.net-Nachweis nicht überschrieben wird
            $sql = "SELECT      c.characterID
                    FROM        wcf1_lootandorder_character c
                    LEFT JOIN   wcf1_lootandorder_character_to_user character_to_user
                    ON          character_to_user.characterID = c.characterID
                    WHERE       c.characterID = ?
                            AND c.region = ?
                            AND c.guildRank IS NOT NULL
                            AND (character_to_user.verification IS NULL OR character_to_user.verification = ?)
                    FOR UPDATE";
            $statement = WCF::getDB()->prepare($sql);
            $statement->execute([$characterID, $region, CharacterStore::VERIFICATION_OFFICER]);
            $assignable = $statement->fetchSingleColumn() !== false;

            $sql = "SELECT  COUNT(*)
                    FROM    wcf1_user
                    WHERE   userID = ?";
            $statement = WCF::getDB()->prepare($sql);
            $statement->execute([$userID]);
            $userExists = (int)$statement->fetchSingleColumn() > 0;

            if (!$assignable || !$userExists) {
                WCF::getDB()->commitTransaction();

                return false;
            }

            // Reihenfolge der Zuweisungen ist wichtig (die IF vergleichen noch den alten userID-Wert); Spezialisierung
            // und Rolle gehören dem bisherigen Benutzer und entfallen beim Wechsel
            $sql = "INSERT INTO wcf1_lootandorder_character_to_user
                                (characterID, userID, verification, isMain, time, assignedBy)
                    VALUES      (?, ?, ?, 0, ?, ?)
                    ON DUPLICATE KEY UPDATE
                                isMain = IF(userID = VALUES(userID), isMain, 0),
                                specializationID = IF(userID = VALUES(userID), specializationID, NULL),
                                role = IF(userID = VALUES(userID), role, NULL),
                                hideQuests = IF(userID = VALUES(userID), hideQuests, 0),
                                hideStatistics = IF(userID = VALUES(userID), hideStatistics, 0),
                                hideReputation = IF(userID = VALUES(userID), hideReputation, 0),
                                time = IF(userID = VALUES(userID), time, VALUES(time)),
                                assignedBy = IF(userID = VALUES(userID), assignedBy, VALUES(assignedBy)),
                                userID = VALUES(userID)";
            $statement = WCF::getDB()->prepare($sql);
            $statement->execute([
                $characterID,
                $userID,
                CharacterStore::VERIFICATION_OFFICER,
                $time,
                $assignedBy > 0 ? $assignedBy : null,
            ]);

            WCF::getDB()->commitTransaction();
        } catch (\Throwable $e) {
            WCF::getDB()->rollBackTransaction();

            throw $e;
        }

        return true;
    }

    /**
     * Entfernt eine Zuordnung durch Offiziere; per Battle.net nachgewiesene Zuordnungen bleiben unberührt.
     *
     * @return bool false, wenn der Charakter keine Offiziers-Zuordnung hat
     */
    public static function remove(int $characterID): bool
    {
        WCF::getDB()->beginTransaction();
        try {
            $sql = "DELETE FROM wcf1_lootandorder_character_to_user
                    WHERE       characterID = ?
                            AND verification = ?";
            $statement = WCF::getDB()->prepare($sql);
            $statement->execute([$characterID, CharacterStore::VERIFICATION_OFFICER]);
            $removed = $statement->getAffectedRows() > 0;

            CharacterStore::deleteOrphans();

            WCF::getDB()->commitTransaction();
        } catch (\Throwable $e) {
            WCF::getDB()->rollBackTransaction();

            throw $e;
        }

        return $removed;
    }
}
