<?php

namespace wcf\system\lootandorder;

/**
 * Beginn und Abgabe der Quests aus den Guides, für den Tooltip (ab Roster 0.34.0). Blizzards Schnittstelle nennt beides nicht; die Angaben
 * sind von Hand gepflegt, Quellen je Ort in docs/quest-places.md. Was nicht belegt ist, fehlt hier und im Tooltip.
 *
 * Namen je [deutsch, englisch]: Zonen wie im Verzeichnis der Quests von Blizzard, Personen wie in Blizzards Questtexten, sonst der
 * englische Name.
 *
 * @license MIT
 */
final class QuestPlaces
{
    private const ZONES = [
        'badlands' => ['Ödland', 'Badlands'],
        'barrens' => ['Brachland', 'The Barrens'],
        'desolace' => ['Desolace', 'Desolace'],
        'dustwallow' => ['Marschen von Dustwallow', 'Dustwallow Marsh'],
        'hillsbrad' => ['Vorgebirge von Hillsbrad', 'Hillsbrad Foothills'],
        'lochModan' => ['Loch Modan', 'Loch Modan'],
        'orgrimmar' => ['Orgrimmar', 'Orgrimmar'],
        'plaguelands' => ['Westliche Pestländer', 'Western Plaguelands'],
        'stonetalon' => ['Steinkrallengebirge', 'Stonetalon Mountains'],
        'westfall' => ['Westfall', 'Westfall'],
        'winterspring' => ['Winterspring', 'Winterspring'],
    ];

    /** Name, Zone, Koordinaten; ohne Koordinaten läuft die Person umher */
    private const PLACES = [
        'emberstrife' => [['Aschenschwinge', 'Emberstrife'], 'dustwallow', 55.0, 84.0],
        'goretooth' => [['Kriegsherr Goretooth', 'Warlord Goretooth'], 'badlands', 5.8, 47.6],
        'myranda' => [['Myranda die Vettel', 'Myranda the Hag'], 'plaguelands', 50.8, 77.8],
        'rexxar' => [['Rexxar', 'Rexxar'], 'desolace'],
        'thera' => [['Thera Duskwhisper', 'Thera Duskwhisper'], 'winterspring', 52.9, 40.4],
        'thrall' => [['Thrall', 'Thrall'], 'orgrimmar', 32.0, 37.8],
        // Gegenstände in der Welt
        'dirt' => [['Erdhaufen', 'Mound of Dirt'], 'stonetalon', 39.6, 49.8],
        'figurine' => [['Geschnitzte Figur', 'Carved Figurine'], 'lochModan', 49.4, 12.9],
        'firePit' => [['Erloschene Feuerstelle', 'Extinguished fire pit'], 'stonetalon', 40.6, 52.4],
        'litter' => [['Taschenmüll', 'Pocket Litter'], 'stonetalon', 40.6, 52.4],
        'messengerBag' => [['Kuriertasche', 'Messenger Bag'], 'hillsbrad', 87.3, 49.6],
        'plankBarrens' => [['Festgenagelte Planke', 'Nailed Plank'], 'barrens', 46.1, 74.3],
        'plankWestfall' => [['Festgenagelte Planke', 'Nailed Plank'], 'westfall', 37.1, 50.1],
        'remainsBarrens' => [['Ausgebrannte Überreste', 'Burned-Out Remains'], 'barrens', 46.1, 74.3],
        'remainsWestfall' => [['Ausgebrannte Überreste', 'Burned-Out Remains'], 'westfall', 37.1, 50.1],
        'satchel' => [['Hastig eingerollter Beutel', 'Hastily Rolled-Up Satchel'], 'hillsbrad', 87.3, 49.6],
    ];

    /** Quest => [Beginn, Abgabe]; null = nicht belegt, je Fraktion verschiedene Orte mit deren Schlüssel */
    private const QUESTS = [
        // Gemütlicher Schlafsack
        79007 => ['remainsBarrens', 'plankWestfall'],
        79008 => ['remainsWestfall', 'plankBarrens'],
        79192 => [['horde' => 'plankWestfall', 'alliance' => 'plankBarrens'], 'litter'],
        79980 => ['litter', 'dirt'],
        79974 => ['dirt', 'figurine'],
        79975 => ['figurine', 'messengerBag'],
        79976 => ['messengerBag', 'satchel'],
        80001 => ['firePit', 'firePit'],
        // Zugang zu Onyxias Hort (Horde)
        98325 => [null, 'goretooth'],
        4903 => ['goretooth', 'goretooth'],
        4941 => ['goretooth', 'thrall'],
        4974 => ['thrall', 'thrall'],
        6566 => ['thrall', 'thrall'],
        6567 => ['thrall', 'rexxar'],
        6568 => ['rexxar', 'myranda'],
        6569 => ['myranda', 'myranda'],
        6570 => ['myranda', 'emberstrife'],
        6582 => ['emberstrife', 'emberstrife'],
        6583 => ['emberstrife', 'emberstrife'],
        6584 => ['emberstrife', 'emberstrife'],
        6585 => ['emberstrife', 'emberstrife'],
        6601 => ['emberstrife', 'rexxar'],
        6602 => ['rexxar', 'rexxar'],
        // Tiefengrabhügel
        96266 => ['thera', 'thera'],
    ];

    /**
     * @return array<'start'|'end', array{name: string, spots: non-empty-list<array{zone: string, point: ?array{float, float}, faction: ''|'horde'|'alliance'}>}> ohne unbelegte Orte
     */
    public static function get(int $questID, string $locale): array
    {
        [$start, $end] = self::QUESTS[$questID] ?? [null, null];
        $language = \str_starts_with($locale, 'de') ? 0 : 1;

        return \array_map(
            static fn (string|array $keys) => self::resolve($keys, $language),
            \array_filter(['start' => $start, 'end' => $end], static fn (string|array|null $keys) => $keys !== null)
        );
    }

    /**
     * @param string|non-empty-array<'horde'|'alliance', string> $keys
     * @return array{name: string, spots: non-empty-list<array{zone: string, point: ?array{float, float}, faction: ''|'horde'|'alliance'}>}
     */
    private static function resolve(string|array $keys, int $language): array
    {
        $name = '';
        $spots = [];
        foreach (\is_array($keys) ? $keys : ['' => $keys] as $faction => $key) {
            $place = self::PLACES[$key];
            $name = $place[0][$language];
            $spots[] = [
                'zone' => self::ZONES[$place[1]][$language],
                'point' => isset($place[2], $place[3]) ? [$place[2], $place[3]] : null,
                'faction' => $faction,
            ];
        }

        return ['name' => $name, 'spots' => $spots];
    }
}
