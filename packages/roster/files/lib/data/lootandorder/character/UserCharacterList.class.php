<?php

namespace wcf\data\lootandorder\character;

use wcf\system\lootandorder\CharacterStore;

/**
 * Charaktere eines Benutzers mit Nachweisart und Main-Kennzeichen (Join auf wcf1_lootandorder_character_to_user).
 *
 * @license MIT
 */
class UserCharacterList extends CharacterList
{
    public function __construct(int $userID)
    {
        parent::__construct();

        $this->sqlSelects = 'character_to_user.verification, character_to_user.isMain, character_to_user.specializationID, character_to_user.role, character_to_user.hideQuests, character_to_user.hideStatistics, character_to_user.hideReputation';
        // Join für das Lesen (sqlJoins) und für Zählen/IDs (sqlConditionJoins), da die Bedingung die Join-Tabelle nutzt
        $this->sqlJoins = $this->sqlConditionJoins = 'INNER JOIN wcf1_lootandorder_character_to_user character_to_user
                           ON character_to_user.characterID = ' . $this->getDatabaseTableAlias() . '.characterID';
        $this->getConditionBuilder()->add('character_to_user.userID = ?', [$userID]);
        // ab 0.21.0: ruhende Zuordnungen durch Offiziere (Charakter nicht mehr in der Gilde) zählen nicht
        $this->getConditionBuilder()->add(
            CharacterStore::activeAssignment('character_to_user', $this->getDatabaseTableAlias())
        );
        $this->sqlOrderBy = 'character_to_user.isMain DESC, ' . $this->getDatabaseTableAlias() . '.level DESC, '
            . $this->getDatabaseTableAlias() . '.name ASC';
    }
}
