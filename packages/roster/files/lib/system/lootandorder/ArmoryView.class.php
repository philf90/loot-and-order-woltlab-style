<?php

namespace wcf\system\lootandorder;

use wcf\action\LootAndOrderArmoryImageAction;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;
use wcf\util\StringUtil;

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
     * Zeitpunkte der gespeicherten Spezialisierungs-Symbole (`spec-<id>`), beim ersten Aufruf einer Anfrage geladen
     * (specializationIconUrl()); ab 0.20.0.
     *
     * @var array<string, int>|null
     */
    private static ?array $specializationIconTimes = null;

    /**
     * Wie $specializationIconTimes für die Berufs-Symbole (`prof-<id>`, professionIconUrl()); ab 0.25.0.
     *
     * @var ?array<string, int>
     */
    private static ?array $professionIconTimes = null;

    /**
     * Wie $specializationIconTimes für die Klassensymbole (`class-<id>`, classIconUrl()); ab 0.30.0.
     *
     * @var ?array<string, int>
     */
    private static ?array $classIconTimes = null;

    /**
     * Template-Variablen für __lootAndOrderArmoryDoll und __lootAndOrderArmoryPanels (ohne Avatar und Ganzkörperbild,
     * deren Adressen je nach Speicherort der Aufrufer setzt).
     *
     * @param array<string, int> $imageTimes Zeitpunkte der gespeicherten Bilder (ArmoryImages::getTimes())
     * Ab 0.20.0 `talentTrees`: die Talentbäume aus `$data['talents']` mit `iconUrl` (Symbol der Spezialisierung oder
     * null, auch für gespeicherte Stände ohne `id`), ab 0.27.0 auch `grid` (talentTrees()).
     *
     * @return array{slots: array<string, list<array>>, statGroups: array<string, list<array>>, talentPoints: int|float,
     *         professions: list<array>, talentTrees: list<array>}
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
            'talentTrees' => self::talentTrees(\array_values(\array_filter($data['talents'] ?? [], 'is_array'))),
        ];
    }

    /**
     * Talentbäume eines Charakters mit `iconUrl` (Symbol der Spezialisierung oder null) und, ab 0.27.0, `grid` (alle
     * Talente mit Rang, talentGrid()), sofern die Ränge gespeichert sind und zum gespeicherten Baum passen; sonst zeigt die
     * Seite wie bisher nur die Punkte. Hat ein Baum ein `grid`, stehen die meisten Punkte vorn, und die Bäume der Klasse
     * ohne Punkte (`points` 0, die API nennt sie nicht) folgen am Ende.
     *
     * @param list<array{name: string, points: int, id?: int, ranks?: array<int, int>}> $talents ArmoryData::talents()
     * @return list<array>
     */
    public static function talentTrees(array $talents): array
    {
        $known = \array_column(\array_filter($talents, static fn (array $tree) => \is_int($tree['id'] ?? null)), null, 'id');
        $withRanks = \array_filter($known, static fn (array $tree) => isset($tree['ranks']));
        $classID = $withRanks !== [] ? GameData::classOfSpecialization(\array_key_first($withRanks)) : null;
        $trees = $classID !== null ? TalentTreeRefresh::getTrees(\array_keys(GameData::SPECIALIZATIONS[$classID])) : [];

        $result = [];
        $hasGrid = false;
        foreach ($talents as $talent) {
            $id = \is_int($talent['id'] ?? null) ? $talent['id'] : null;
            $grid = null;
            if (isset($talent['ranks'], $trees[$id])) {
                if (TalentTreeData::matches($trees[$id]['talents'], $talent['ranks'], $talent['points'])) {
                    $grid = $trees[$id]['talents'];
                } else {
                    TalentTreeRefresh::markOutdated($id);
                }
            }
            $hasGrid = $hasGrid || $grid !== null;
            $result[] = ['grid' => $grid, 'iconUrl' => self::specializationIconUrl($id)] + $talent;
        }
        if ($hasGrid) {
            \usort($result, static fn (array $a, array $b) => $b['points'] <=> $a['points']);
            foreach (\array_diff_key($trees, $known) as $id => $tree) {
                $result[] = [
                    'id' => $id,
                    'name' => $tree['name'],
                    'points' => 0,
                    'grid' => $tree['talents'],
                    'iconUrl' => self::specializationIconUrl($id),
                ];
            }
        }

        $spellIDs = \array_merge(...\array_map(static fn (array $tree) => \array_column($tree['grid'] ?? [], 'spell'), $result));
        $iconTimes = ArmoryImages::getTimes(\array_map(static fn (int $id) => "spell-{$id}", $spellIDs));
        foreach ($result as &$tree) {
            if ($tree['grid'] !== null) {
                $tree['grid'] = self::talentGrid($tree['grid'], $tree['ranks'] ?? [], $iconTimes);
            }
        }
        unset($tree);

        return $result;
    }

    /**
     * Ein Talentbaum für das Template __lootAndOrderArmoryTalentTree: Talente mit Rang, Zustand (`empty`, `partial`,
     * `full`), Beschreibung des aktuellen und des nächsten Rangs, Namen der Voraussetzungen und Platz im Raster
     * (`area`, CSS `grid-area`); `links` sind die Verbindungen von der Voraussetzung zum Talent, `active`, wenn das
     * Talent Punkte hat. Ab 0.27.0.
     *
     * @param list<array{id: int, spell: int, name: string, row: int, col: int, ranks: list<string>, requires: list<int>}> $talents
     * @param array<int, int> $ranks Talent-ID => Rang
     * @param array<string, int> $iconTimes Zeitpunkte je Bildschlüssel
     * @return array{talents: list<array>, links: list<array{area: string, vertical: bool, active: bool}>}
     */
    public static function talentGrid(array $talents, array $ranks, array $iconTimes): array
    {
        $byID = \array_column($talents, null, 'id');
        $result = ['talents' => [], 'links' => []];
        foreach ($talents as $talent) {
            $rank = $ranks[$talent['id']] ?? 0;
            $max = \count($talent['ranks']);
            $required = \array_values(\array_intersect_key($byID, \array_flip($talent['requires'])));
            $result['talents'][] = [
                'id' => $talent['id'],
                'name' => $talent['name'],
                'rank' => $rank,
                'max' => $max,
                'state' => match (true) {
                    $rank === 0 => 'empty',
                    $rank < $max => 'partial',
                    default => 'full',
                },
                'area' => "{$talent['row']} / {$talent['col']}",
                'current' => $rank > 0 ? $talent['ranks'][$rank - 1] : null,
                'next' => $talent['ranks'][$rank] ?? null,
                'requires' => \implode(', ', \array_column($required, 'name')),
                'iconUrl' => self::imageUrl("spell-{$talent['spell']}", $iconTimes),
            ];
            foreach ($required as $source) {
                // Verbindung in derselben Spalte nach unten oder in derselben Reihe zur Seite; andere kommen nicht vor
                // (geprüft an allen 27 Bäumen) und blieben ohne Linie, die Voraussetzung steht dann nur im Tooltip
                if ($source['col'] !== $talent['col'] && $source['row'] !== $talent['row']) {
                    continue;
                }
                $result['links'][] = [
                    'area' => \sprintf(
                        '%d / %d / %d / %d',
                        $source['row'],
                        \min($source['col'], $talent['col']),
                        $talent['row'] + 1,
                        \max($source['col'], $talent['col']) + 1
                    ),
                    'vertical' => $source['col'] === $talent['col'],
                    'active' => $rank > 0,
                ];
            }
        }

        return $result;
    }

    /**
     * Adresse des gespeicherten Symbols einer Spezialisierung oder null (keine bekannte Spezialisierung, Symbol noch
     * nicht abgerufen). Ab 0.20.0; die Zeitpunkte aller 27 Symbole werden je Anfrage einmal gelesen.
     */
    public static function specializationIconUrl(?int $specializationID): ?string
    {
        if ($specializationID === null || !GameData::isSpecialization($specializationID)) {
            return null;
        }
        self::$specializationIconTimes ??= ArmoryImages::getTimes(
            ArmoryImages::gameIconKeys([], [], GameData::allSpecializationIDs())
        );

        return self::imageUrl('spec-' . $specializationID, self::$specializationIconTimes);
    }

    /**
     * Adresse des gespeicherten Symbols einer Klasse oder null; ab 0.30.0.
     */
    public static function classIconUrl(int $classID): ?string
    {
        self::$classIconTimes ??= ArmoryImages::getTimes(
            ArmoryImages::gameIconKeys(\array_keys(GameData::SPECIALIZATIONS), [])
        );

        return self::imageUrl('class-' . $classID, self::$classIconTimes);
    }

    /**
     * Adresse des gespeicherten Symbols eines Berufs oder null (unbekannter Beruf, Symbol noch nicht abgerufen); ab 0.25.0.
     */
    public static function professionIconUrl(int $professionID): ?string
    {
        self::$professionIconTimes ??= ArmoryImages::getTimes(
            ArmoryImages::gameIconKeys([], [], [], GameData::PROFESSIONS)
        );

        return self::imageUrl('prof-' . $professionID, self::$professionIconTimes);
    }

    /**
     * Symbol und Name eines Berufs als HTML (Berufe- und Rezept-Verzeichnis); `$name` ist unkodiert. Ohne gespeichertes
     * Symbol ein Platzhalter wie bei Klassen und Völkern. Ab 0.25.0.
     */
    public static function professionHtml(int $professionID, string $name): string
    {
        return '<span class="lootAndOrderGameIconText">'
            . WCF::getTPL()->render('wcf', '__lootAndOrderGameIcons', [
                'gameIconUrl' => self::professionIconUrl($professionID),
                'gameIconTitle' => $name,
            ])
            . StringUtil::encodeHTML($name) . '</span>';
    }

    /**
     * Verwirft die in specializationIconUrl(), professionIconUrl() und classIconUrl() gelesenen Zeitpunkte (für Tests, die Symbole in derselben Anfrage
     * speichern und danach anzeigen).
     */
    public static function resetSpecializationIconTimes(): void
    {
        self::$specializationIconTimes = null;
        self::$professionIconTimes = null;
        self::$classIconTimes = null;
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
     * (englisch; auch für gespeicherte Daten vor 0.10.0 ohne `id`). Ab 0.25.0 `iconUrl` (Symbol oder null).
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
                'iconUrl' => self::professionIconUrl(\is_int($p['id'] ?? null) ? $p['id'] : 0),
            ],
            $professions
        );
    }

    /**
     * Wert mit Balken (Template __lootAndOrderMeter, ab 0.10.0): Fertigkeit im Berufe-Verzeichnis, Stufe im Roster.
     * `$text` ist unkodiert; das Template kodiert es. Der Balken ist nur Beiwerk (aria-hidden), der Text bleibt der Inhalt.
     * `$isMaxLevel` (ab 0.25.0): Höchststufe erreicht, Zahl und Balken hervorgehoben.
     */
    public static function meter(string $text, int $percent, bool $isMaxLevel = false): string
    {
        return WCF::getTPL()->render('wcf', '__lootAndOrderMeter', [
            'meterText' => $text,
            'meterPercent' => \max(0, \min(100, $percent)),
            'meterIsMaxLevel' => $isMaxLevel,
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
