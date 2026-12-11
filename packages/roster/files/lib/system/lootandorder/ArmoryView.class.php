<?php

namespace wcf\system\lootandorder;

use wcf\action\LootAndOrderArmoryImageAction;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;

/**
 * Aufbereitung gespeicherter Armory-Daten (ArmoryData) für die Anzeige (ab Roster 0.8.3): Ausrüstungsplätze mit
 * Symbolen, formatierte Werte, Berufe, Talentpunkte. Bis 0.8.2 private Methoden von LootAndOrderCharacterPage; jetzt
 * öffentlich, damit das Bewerbungspaket dieselbe Darstellung nutzt (Templates __lootAndOrderArmoryDoll und
 * __lootAndOrderArmoryPanels). Verhalten unverändert; ab 0.10.0 Berufsnamen in der Sprache des Betrachters.
 *
 * @license MIT
 */
final class ArmoryView
{
    /**
     * Template-Variablen für __lootAndOrderArmoryDoll und __lootAndOrderArmoryPanels (ohne Avatar und Ganzkörperbild,
     * deren Adressen je nach Speicherort der Aufrufer setzt).
     *
     * @param array<string, int> $imageTimes Zeitpunkte der gespeicherten Bilder (CharacterArmory::getImageTimes())
     * @return array{slots: array<string, list<array>>, statGroups: array<string, list<array>>, talentPoints: int|float,
     *         professions: list<array>}
     */
    public static function variables(?array $data, array $imageTimes): array
    {
        $items = $data['items'] ?? [];
        $slots = [];
        foreach (ArmoryData::layout($items) as $position => $slotTypes) {
            foreach ($slotTypes as $slotType) {
                $slots[$position][] = self::slot($slotType, $items[$slotType] ?? null, $imageTimes);
            }
        }

        return [
            'slots' => $slots,
            'statGroups' => self::statGroups($data['stats'] ?? []),
            'talentPoints' => \array_sum(\array_column($data['talents'] ?? [], 'points')),
            'professions' => self::professions($data['professions'] ?? []),
        ];
    }

    /**
     * Bildschlüssel der Item-Symbole (`item-<mediaID>`), für die ein Symbol gespeichert wurde.
     *
     * @param array<string, array> $items
     * @return list<string>
     */
    public static function itemImageKeys(array $items): array
    {
        $keys = [];
        foreach ($items as $item) {
            if (!empty($item['hasIcon'])) {
                $keys[] = 'item-' . $item['mediaID'];
            }
        }

        return $keys;
    }

    /**
     * Anzeige eines Ausrüstungsplatzes: Beschriftung (Name der API, sonst Sprachvariable), Item, Symbol, Qualität.
     *
     * @param array<string, int> $imageTimes
     * @return array{type: string, id: string, label: string, item: ?array, iconUrl: ?string, quality: string}
     */
    public static function slot(string $slotType, ?array $item, array $imageTimes): array
    {
        $phrase = 'wcf.lootandorder.armory.slot.' . \strtolower(\str_replace('_', '', $slotType));
        $label = $item['slotName'] ?? WCF::getLanguage()->get($phrase, true);
        if ($label === '' || $label === $phrase) {
            $label = $slotType;
        }

        return [
            'type' => $slotType,
            // für die IDs der Tooltip-Vorlagen
            'id' => \strtolower(\preg_replace('~[^A-Za-z0-9]~', '', $slotType)),
            'label' => $label,
            'item' => $item,
            'iconUrl' => isset($item['mediaID']) && !empty($item['hasIcon'])
                ? self::imageUrl('item-' . $item['mediaID'], $imageTimes)
                : null,
            'quality' => \strtolower($item['quality'] ?? ''),
        ];
    }

    /**
     * Adresse eines in der Roster-Tabelle gespeicherten Bildes (mit Zeitstempel gegen veraltete Browser-Caches) oder
     * null. Item-Symbole liefert LootAndOrderArmoryImageAction jedem aus; Charakterbilder nur mit Recht auf den
     * Roster-Charakter.
     *
     * @param array<string, int> $imageTimes
     */
    public static function imageUrl(string $key, array $imageTimes): ?string
    {
        if (!isset($imageTimes[$key])) {
            return null;
        }

        return LinkHandler::getInstance()->getControllerLink(
            LootAndOrderArmoryImageAction::class,
            [],
            \http_build_query(['key' => $key, 't' => $imageTimes[$key]], '', '&')
        );
    }

    /**
     * Berufe mit Anteil der Fertigkeit am Höchstwert in Prozent (für den Balken) und, ab 0.10.0, dem Namen in der
     * Sprache des Betrachters (`label`): bei bekannter Berufs-ID aus der Sprachvariable, sonst der Name aus der API
     * (englisch; auch für gespeicherte Daten vor 0.10.0 ohne `id`).
     *
     * @param list<array> $professions
     * @return list<array>
     */
    public static function professions(array $professions): array
    {
        return \array_map(
            static fn (array $p) => $p + [
                'percent' => $p['max'] > 0 ? \min(100, (int)\round(100 * $p['skill'] / $p['max'])) : 0,
                'label' => self::professionName(\is_int($p['id'] ?? null) ? $p['id'] : 0, (string)$p['name']),
            ],
            $professions
        );
    }

    /**
     * Wert mit Balken (Template __lootAndOrderMeter, ab 0.10.0): Fertigkeit im Berufe-Verzeichnis, Stufe im Roster.
     * `$text` ist unkodiert; das Template kodiert es. Der Balken ist nur Beiwerk (aria-hidden), der Text bleibt der Inhalt.
     */
    public static function meter(string $text, int $percent): string
    {
        return WCF::getTPL()->render('wcf', '__lootAndOrderMeter', [
            'meterText' => $text,
            'meterPercent' => \max(0, \min(100, $percent)),
        ]);
    }

    /**
     * Name eines Berufs in der Sprache des Betrachters; für unbekannte IDs der übergebene Name aus der API (ab 0.10.0).
     */
    public static function professionName(int $professionID, string $apiName): string
    {
        return GameData::isKnownProfession($professionID)
            ? WCF::getLanguage()->get('wcf.lootandorder.profession.' . $professionID)
            : $apiName;
    }

    /**
     * Charakterwerte formatiert in der Sprache des Betrachters; Beschriftung aus der Sprachvariable, bei der Energie
     * der Text der API (Mana, Wut, Energie).
     *
     * @param array<string, list<array>> $groups
     * @return array<string, list<array{label: string, value: string, base: ?string}>>
     */
    public static function statGroups(array $groups): array
    {
        $locale = WCF::getLanguage()->getLocale();
        $integer = new \NumberFormatter($locale, \NumberFormatter::DECIMAL);
        $integer->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, 0);
        $decimal = new \NumberFormatter($locale, \NumberFormatter::DECIMAL);
        $decimal->setAttribute(\NumberFormatter::MIN_FRACTION_DIGITS, 1);
        $decimal->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, 1);
        $percent = new \NumberFormatter($locale, \NumberFormatter::PERCENT);
        $percent->setAttribute(\NumberFormatter::MIN_FRACTION_DIGITS, 2);
        $percent->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, 2);

        $result = [];
        foreach ($groups as $group => $rows) {
            foreach ($rows as $row) {
                $format = static fn (float $v): string => match ($row['format']) {
                    'percent' => (string)$percent->format($v / 100),
                    'decimal' => (string)$decimal->format($v),
                    default => (string)$integer->format(\round($v)),
                };
                $result[$group][] = [
                    'label' => $row['label'] ?? WCF::getLanguage()->get('wcf.lootandorder.armory.stat.' . $row['key']),
                    'value' => $format($row['value']),
                    'base' => isset($row['base']) && \round($row['base']) !== \round($row['value']) ? $format($row['base']) : null,
                ];
            }
        }

        return $result;
    }
}
