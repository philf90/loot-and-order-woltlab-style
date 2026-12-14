<?php

namespace wcf\system\lootandorder\raid;

use wcf\data\lootandorder\character\Character;
use wcf\data\lootandorder\raid\Raid;

/**
 * Felder im Teilnahme-Dialog des Kalenders (Template __lootAndOrderRaidSignupFields, E4–E6, E12).
 *
 * @license MIT
 */
final class RaidSignupView
{
    /**
     * @param list<Character> $characters eigene verknüpfte Charaktere, Main zuerst (E5)
     * @param list<object{id: int, classID: int, name: string, roles: string}> $specializations Spezialisierungen der
     *        Klassen dieser Charaktere; roles kommagetrennt (GameData::SPECIALIZATIONS)
     * @param list<string> $roles alle Rollen in der Reihenfolge von GameData::ROLES
     */
    public function __construct(
        public readonly Raid $raid,
        public readonly int $eventDateID,
        public readonly array $characters,
        public readonly array $specializations,
        public readonly array $roles,
        public readonly int $selectedCharacterID,
        public readonly int $selectedSpecializationID,
        public readonly string $selectedRole,
    ) {
    }
}
