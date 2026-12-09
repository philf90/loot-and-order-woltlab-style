<?php

namespace wcf\system\lootandorder;

/**
 * Erlaubte Kombinationen von Volk und Klasse (Benutzeroptionen lootAndOrderRace / lootAndOrderClass).
 *
 * Festgelegt vom Projektverantwortlichen am 2026-12-09 („Wie die Bildliste oben“): genau die 28 Kombinationen, für die
 * Volk-Klasse-Bilder geliefert wurden (assets/avatars/horde/<volk>/). Geprüft vom Build (scripts/build-avatars.sh):
 * Völker = Werte der Option lootAndOrderRace, Klassen = Werte der Option lootAndOrderClass.
 */
final class CharacterRules
{
    public const RACE_CLASSES = [
        'orc' => ['hunter', 'mage', 'rogue', 'shaman', 'warlock', 'warrior'],
        'skyborne' => ['druid', 'hunter', 'rogue', 'shaman', 'warrior'],
        'tauren' => ['druid', 'hunter', 'shaman', 'warrior'],
        'troll' => ['hunter', 'mage', 'priest', 'rogue', 'shaman', 'warlock', 'warrior'],
        'undead' => ['mage', 'paladin', 'priest', 'rogue', 'warlock', 'warrior'],
    ];

    public const CLASSES = ['druid', 'hunter', 'mage', 'paladin', 'priest', 'rogue', 'shaman', 'warlock', 'warrior'];

    /**
     * Ohne Volk oder ohne Klasse („0“ = keine Angabe) ist jede Auswahl erlaubt. Unbekannte Werte lehnt bereits die
     * Prüfung des Auswahlfelds im Core ab (SelectOptionType); sie gelten hier als erlaubt.
     */
    public static function isAllowed(string $race, string $class): bool
    {
        if (!isset(self::RACE_CLASSES[$race]) || !\in_array($class, self::CLASSES, true)) {
            return true;
        }

        return \in_array($class, self::RACE_CLASSES[$race], true);
    }
}
