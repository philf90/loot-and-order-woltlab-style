<?php

namespace wcf\system\lootandorder\raid;

use wcf\data\lootandorder\character\Character;
use wcf\data\lootandorder\raid\Raid;

/**
 * Felder im Teilnahme-Dialog des Kalenders (Template __lootAndOrderRaidSignupFields, E4–E6, E12, E19–E24).
 *
 * @license MIT
 */
final class RaidSignupView
{
    /**
     * @param list<Character> $characters eigene berechtigte Charaktere (E20), Main zuerst (E5)
     * @param list<object{id: int, classID: int, name: string, roles: string}> $specializations Spezialisierungen der
     *        Klassen dieser Charaktere; roles kommagetrennt (GameData::SPECIALIZATIONS)
     * @param list<string> $roles alle Rollen in der Reihenfolge von GameData::ROLES
     * @param int $minLevel Mindeststufe der Vorlage (E19); $characters enthält nur berechtigte Charaktere (E20)
     * @param list<object{key: string, kind: string, source: string, state: string, count: int, unclear: int, providers: string}> $effects
     *        Stand der Effekte ohne den eigenen Eintrag (RaidBuffs::evaluate()); providers für das Skript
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
        public readonly int $minLevel,
        public readonly array $effects,
        public readonly int $closingTime,
    ) {
    }

    /**
     * Effekte, die im Raid laut den Zusagen der anderen noch fehlen (E24).
     *
     * @return list<object>
     */
    public function getMissingEffects(): array
    {
        return \array_values(\array_filter(
            $this->effects,
            static fn (object $effect): bool => $effect->state === RaidBuffs::STATE_MISSING
        ));
    }
}
