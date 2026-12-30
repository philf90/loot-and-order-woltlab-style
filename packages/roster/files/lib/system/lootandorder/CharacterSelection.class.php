<?php

namespace wcf\system\lootandorder;

use wcf\data\lootandorder\character\Character;
use wcf\data\lootandorder\character\UserCharacterList;
use wcf\system\WCF;

/**
 * Angaben der Mitglieder zu ihren eigenen Charakteren: Main, Spezialisierung, Rolle und Sichtbarkeit der Quests. Bis 0.25.0 Teil von CharacterStore.
 *
 * @license MIT
 */
final class CharacterSelection
{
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
            if ($characterID !== 0 && CharacterStore::getOwnerUserID($characterID) !== $userID) {
                WCF::getDB()->commitTransaction();

                return false;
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
     * Speichert Spezialisierung und Rolle eines eigenen Charakters (ab 0.9.0). Nur für Charaktere, die dem Benutzer
     * zugeordnet sind, und nur gültige Kombinationen (GameData::normalize(), Klasse aus der Datenbank); sonst ändert
     * sich nichts.
     *
     * @return array{specializationID: ?int, role: ?string}|null gespeicherte Werte; null, wenn nicht erlaubt
     */
    public static function setCharacterRole(int $userID, int $characterID, ?int $specializationID, ?string $role): ?array
    {
        WCF::getDB()->beginTransaction();
        try {
            $sql = "SELECT      c.classID
                    FROM        wcf1_lootandorder_character_to_user character_to_user
                    INNER JOIN  wcf1_lootandorder_character c
                    ON          c.characterID = character_to_user.characterID
                    WHERE       character_to_user.userID = ?
                            AND character_to_user.characterID = ?
                            AND " . CharacterStore::activeAssignment('character_to_user', 'c') . "
                    FOR UPDATE";
            $statement = WCF::getDB()->prepare($sql);
            $statement->execute([$userID, $characterID]);
            $classID = $statement->fetchSingleColumn();
            $values = $classID === false ? null : GameData::normalize((int)$classID, $specializationID, $role);
            if ($values === null) {
                WCF::getDB()->commitTransaction();

                return null;
            }

            $sql = "UPDATE  wcf1_lootandorder_character_to_user
                    SET     specializationID = ?,
                            role = ?
                    WHERE   userID = ?
                        AND characterID = ?";
            $statement = WCF::getDB()->prepare($sql);
            $statement->execute([$values['specializationID'], $values['role'], $userID, $characterID]);

            WCF::getDB()->commitTransaction();
        } catch (\Throwable $e) {
            WCF::getDB()->rollBackTransaction();

            throw $e;
        }

        return $values;
    }

    /**
     * Zeigt die offenen Quests (ab 0.28.0) und die Einstimmung (ab 0.39.0) eines eigenen Charakters der Gilde oder nicht. Die Zuordnung prüft
     * der Aufrufer; ohne Zuordnung ändert sich nichts. Abgeschaltet wird die Einstimmung gelöscht und nicht mehr abgerufen.
     */
    public static function setQuestVisibility(int $userID, int $characterID, bool $isVisible): void
    {
        WCF::getDB()->beginTransaction();
        try {
            $sql = "UPDATE  wcf1_lootandorder_character_to_user
                    SET     hideQuests = ?
                    WHERE   userID = ?
                        AND characterID = ?
                        AND hideQuests <> ?";
            $statement = WCF::getDB()->prepare($sql);
            $statement->execute([$isVisible ? 0 : 1, $userID, $characterID, $isVisible ? 0 : 1]);
            if ($statement->getAffectedRows() && !$isVisible) {
                RaidAttunement::delete($characterID);
                $sql = "UPDATE  wcf1_lootandorder_character_activity
                        SET     attunementLogin = 0
                        WHERE   characterID = ?";
                WCF::getDB()->prepare($sql)->execute([$characterID]);
            }
            WCF::getDB()->commitTransaction();
        } catch (\Throwable $e) {
            WCF::getDB()->rollBackTransaction();

            throw $e;
        }
    }

    /**
     * Nennt einen eigenen Charakter in den Bestwerten der Ruhmeshalle oder nicht (ab 0.29.0), sonst wie setQuestVisibility().
     */
    public static function setStatisticVisibility(int $userID, int $characterID, bool $isVisible): void
    {
        $sql = "UPDATE  wcf1_lootandorder_character_to_user
                SET     hideStatistics = ?
                WHERE   userID = ?
                    AND characterID = ?";
        WCF::getDB()->prepare($sql)->execute([$isVisible ? 0 : 1, $userID, $characterID]);
    }

    /**
     * Zeigt den Ruf eines eigenen Charakters auf der Armory-Seite oder nicht (ab 0.38.0), sonst wie setQuestVisibility(). Abgeschaltet
     * werden die gespeicherten Werte gelöscht; eingeschaltet holt sie der nächste Armory-Abruf wieder.
     */
    public static function setReputationVisibility(int $userID, int $characterID, bool $isVisible): void
    {
        WCF::getDB()->beginTransaction();
        try {
            $sql = "UPDATE  wcf1_lootandorder_character_to_user
                    SET     hideReputation = ?
                    WHERE   userID = ?
                        AND characterID = ?
                        AND hideReputation <> ?";
            $statement = WCF::getDB()->prepare($sql);
            $statement->execute([$isVisible ? 0 : 1, $userID, $characterID, $isVisible ? 0 : 1]);
            if ($statement->getAffectedRows() && !$isVisible) {
                CharacterReputation::delete($characterID);
                $sql = "UPDATE  wcf1_lootandorder_character_activity
                        SET     reputationLogin = 0
                        WHERE   characterID = ?";
                WCF::getDB()->prepare($sql)->execute([$characterID]);
            }
            WCF::getDB()->commitTransaction();
        } catch (\Throwable $e) {
            WCF::getDB()->rollBackTransaction();

            throw $e;
        }
    }

    /**
     * Spezialisierung und Rolle eines Charakters (ab 0.9.0); null ohne wirksame Zuordnung.
     *
     * @return array{userID: int, specializationID: ?int, role: ?string}|null
     */
    public static function getRoleSelection(int $characterID): ?array
    {
        $sql = "SELECT      character_to_user.userID, character_to_user.specializationID, character_to_user.role
                FROM        wcf1_lootandorder_character_to_user character_to_user
                INNER JOIN  wcf1_lootandorder_character c
                ON          c.characterID = character_to_user.characterID
                WHERE       character_to_user.characterID = ?
                        AND " . CharacterStore::activeAssignment('character_to_user', 'c');
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$characterID]);
        $row = $statement->fetchArray();
        if ($row === false) {
            return null;
        }

        return [
            'userID' => (int)$row['userID'],
            'specializationID' => $row['specializationID'] !== null ? (int)$row['specializationID'] : null,
            'role' => $row['role'] !== null && GameData::isRole($row['role']) ? $row['role'] : null,
        ];
    }
}
