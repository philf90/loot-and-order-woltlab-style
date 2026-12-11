<?php

namespace wcf\data\lootandorder\character;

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

        $this->sqlSelects = 'character_to_user.verification, character_to_user.isMain, character_to_user.specializationID, character_to_user.role';
        // Join für das Lesen (sqlJoins) und für Zählen/IDs (sqlConditionJoins), da die Bedingung die Join-Tabelle nutzt
        $this->sqlJoins = $this->sqlConditionJoins = 'INNER JOIN wcf1_lootandorder_character_to_user character_to_user
                           ON character_to_user.characterID = ' . $this->getDatabaseTableAlias() . '.characterID';
        $this->getConditionBuilder()->add('character_to_user.userID = ?', [$userID]);
        $this->sqlOrderBy = 'character_to_user.isMain DESC, ' . $this->getDatabaseTableAlias() . '.level DESC, '
            . $this->getDatabaseTableAlias() . '.name ASC';
    }
}
