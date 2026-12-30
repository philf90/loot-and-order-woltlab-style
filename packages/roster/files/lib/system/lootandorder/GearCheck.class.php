<?php

namespace wcf\system\lootandorder;

/**
 * Hinweise zur Ausrüstung für Raids (ab Roster 0.39.0, docs/raid-readiness-plan.md): Verzauberungen, leere Plätze, Haltbarkeit und
 * Feuerresistenz aus dem gespeicherten Armory-Stand (ArmoryData). Es zählt, ob ein Gegenstand dauerhaft verzaubert ist, nicht womit.
 *
 * @phpstan-type Gear array{enchanted: int, enchantable: int, missing: list<string>, optional: list<string>, empty: list<string>, durability: ?int, lowest: ?array{slot: string, percent: int}, needsRepair: bool, fireResistance: ?int}
 *
 * @license MIT
 */
final class GearCheck
{
    /** Entscheidung des Inhabers 2026-12-30 (E5); mit Schild kommt die Schildhand dazu */
    private const REQUIRED = ['CHEST', 'LEGS', 'HANDS', 'FEET', 'WRIST', 'BACK', 'MAIN_HAND'];

    private const OPTIONAL = ['HEAD', 'SHOULDER', 'NECK'];

    /** Entscheidung des Inhabers 2026-12-30 (E6): Hinweis unter diesem Durchschnitt in Prozent */
    public const MIN_DURABILITY = 50;

    /** Klassen, die am Platz der Distanzwaffe ein Relikt tragen: Paladin, Schamane, Druide */
    private const RELIC_CLASSES = [2, 7, 11];

    /** Klassen, deren Distanzwaffe ein Zielfernrohr tragen kann: Krieger, Jäger, Schurke (Zauberstäbe können das nicht) */
    private const SCOPE_CLASSES = [1, 3, 4];

    private function __construct()
    {
    }

    /**
     * Plätze stehen als Schlüssel der API (`MAIN_HAND`) im Ergebnis, dazu `SHIELD` und `RELIC`.
     *
     * @param array<string, array> $items ArmoryData::equipment()
     * @param array<string, list<array>> $stats ArmoryData::statistics()
     * @return ?Gear null ohne Ausrüstung und für Stände vor 0.39.0
     */
    public static function evaluate(array $items, array $stats, int $classID): ?array
    {
        foreach ($items as $item) {
            if (!\array_key_exists('isEnchanted', $item)) {
                return null;
            }
        }
        if ($items === []) {
            return null;
        }

        $hasShield = ($items['OFF_HAND']['inventoryType'] ?? null) === 'SHIELD';
        $required = $hasShield ? [...self::REQUIRED, 'OFF_HAND'] : self::REQUIRED;
        $missing = \array_filter($required, static fn (string $slot) => empty($items[$slot]['isEnchanted']));

        $optional = self::OPTIONAL;
        if (!$hasShield) {
            $optional[] = 'OFF_HAND';
        }
        if (\in_array($classID, self::SCOPE_CLASSES, true)) {
            $optional[] = 'RANGED';
        }
        $optional = \array_filter($optional, static fn (string $slot) => isset($items[$slot]) && !$items[$slot]['isEnchanted']);

        // Die Schildhand bleibt bei einer Zweihandwaffe leer; ohne Waffe ist nicht erkennbar, ob sie leer bleiben soll
        $ignored = ['SHIRT', 'TABARD'];
        if (($items['MAIN_HAND']['inventoryType'] ?? 'TWOHWEAPON') === 'TWOHWEAPON') {
            $ignored[] = 'OFF_HAND';
        }
        $empty = \array_diff(
            [...ArmoryData::SLOTS_LEFT, ...ArmoryData::SLOTS_RIGHT, ...ArmoryData::SLOTS_BOTTOM],
            $ignored,
            \array_keys($items)
        );

        $value = $max = 0;
        $isBroken = false;
        $lowest = null;
        foreach ($items as $slot => $item) {
            if ($item['durability'] === null) {
                continue;
            }
            $value += $item['durability']['value'];
            $max += $item['durability']['max'];
            $isBroken = $isBroken || $item['durability']['value'] === 0;
            $percent = (int)\round($item['durability']['value'] / $item['durability']['max'] * 100);
            if ($lowest === null || $percent < $lowest['percent']) {
                $lowest = ['slot' => $slot, 'percent' => $percent];
            }
        }
        $durability = $max > 0 ? (int)\round($value / $max * 100) : null;

        return [
            'enchanted' => \count($required) - \count($missing),
            'enchantable' => \count($required),
            'missing' => \array_values(\array_map(static fn (string $slot) => $slot === 'OFF_HAND' ? 'SHIELD' : $slot, $missing)),
            'optional' => \array_values($optional),
            'empty' => \array_values(\array_map(
                static fn (string $slot) => $slot === 'RANGED' && \in_array($classID, self::RELIC_CLASSES, true) ? 'RELIC' : $slot,
                $empty
            )),
            'durability' => $durability,
            'lowest' => $lowest,
            'needsRepair' => $isBroken || ($durability !== null && $durability < self::MIN_DURABILITY),
            'fireResistance' => self::getFireResistance($stats),
        ];
    }

    /**
     * @param array<string, list<array>> $stats
     */
    private static function getFireResistance(array $stats): ?int
    {
        foreach ($stats['resistances'] ?? [] as $row) {
            if ($row['key'] === 'fire_resistance') {
                return (int)$row['value'];
            }
        }

        return null;
    }
}
