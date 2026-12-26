<?php

namespace wcf\data\lootandorder\raid;

use wcf\data\lootandorder\character\CharacterList;

/**
 * Berechtigte Charaktere mit ihrem Benutzer (`ownerID`, `ownerName`) für den Dialog der Raidleitung (F6, ab 0.3.0):
 * verknüpfte Gildencharaktere ab der Mindeststufe (E20, wie RaidRoster::isEligibleCharacter()).
 *
 * @license MIT
 */
class RaidCandidateList extends CharacterList
{
    /**
     * @param int $userID nur Charaktere dieses Benutzers, Main zuerst; 0 = aller Benutzer, nach Name
     */
    public function __construct(int $minLevel, int $userID = 0)
    {
        parent::__construct();

        $alias = $this->getDatabaseTableAlias();
        $this->sqlSelects = 'character_to_user.isMain, character_to_user.specializationID, character_to_user.role, '
            . 'owner.userID AS ownerID, owner.username AS ownerName';
        $this->sqlJoins = $this->sqlConditionJoins = "INNER JOIN wcf1_lootandorder_character_to_user character_to_user
                           ON character_to_user.characterID = {$alias}.characterID
                           INNER JOIN wcf1_user owner
                           ON owner.userID = character_to_user.userID";
        $this->getConditionBuilder()->add("{$alias}.guildRank IS NOT NULL");
        $this->getConditionBuilder()->add("{$alias}.level >= ?", [\max(1, $minLevel)]);
        if ($userID > 0) {
            $this->getConditionBuilder()->add('character_to_user.userID = ?', [$userID]);
            $this->sqlOrderBy = "character_to_user.isMain DESC, {$alias}.level DESC, {$alias}.name ASC";
        } else {
            $this->sqlOrderBy = "{$alias}.name ASC";
        }
    }
}
