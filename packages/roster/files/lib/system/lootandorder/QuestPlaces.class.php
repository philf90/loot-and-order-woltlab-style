<?php

namespace wcf\system\lootandorder;

/**
 * Beginn und Abgabe von Quests für den Tooltip (ab Roster 0.34.0): die Quests der Guides und ab 0.34.1 die der Quest-Gefährten. Blizzards Schnittstelle nennt beides nicht; die Angaben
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
        'ashenvale' => ['Ashenvale', 'Ashenvale'],
        'badlands' => ['Ödland', 'Badlands'],
        'barrens' => ['Brachland', 'The Barrens'],
        'desolace' => ['Desolace', 'Desolace'],
        'durotar' => ['Durotar', 'Durotar'],
        'dustwallow' => ['Marschen von Dustwallow', 'Dustwallow Marsh'],
        'hillsbrad' => ['Vorgebirge von Hillsbrad', 'Hillsbrad Foothills'],
        'hinterlands' => ['Hinterland', 'The Hinterlands'],
        'lochModan' => ['Loch Modan', 'Loch Modan'],
        'mulgore' => ['Mulgore', 'Mulgore'],
        'orgrimmar' => ['Orgrimmar', 'Orgrimmar'],
        'plaguelands' => ['Westliche Pestländer', 'Western Plaguelands'],
        'ragefire' => ['Ragefireabgrund', 'Ragefire Chasm'],
        'stonetalon' => ['Steinkrallengebirge', 'Stonetalon Mountains'],
        'sunkenTemple' => ['Versunkener Tempel', 'Sunken Temple'],
        'tanaris' => ['Tanaris', 'Tanaris'],
        'thunderBluff' => ['Thunder Bluff', 'Thunder Bluff'],
        'tirisfal' => ['Tirisfal', 'Tirisfal Glades'],
        'undercity' => ['Undercity', 'Undercity'],
        'westfall' => ['Westfall', 'Westfall'],
        'winterspring' => ['Winterspring', 'Winterspring'],
    ];

    /** ohne Karte mit Koordinaten: Der Name des Dungeons genügt */
    private const DUNGEONS = ['ragefire', 'sunkenTemple'];

    /** Name, Zone, Koordinaten; ohne Koordinaten läuft die Person umher, außer im Dungeon */
    private const PLACES = [
        'ancestralSpirit' => [['Vorfahrengeist', 'Ancestral Spirit'], 'mulgore', 58.3, 30.7],
        'atalaiExile' => [['Verbannter der Atal\'ai', 'Atal\'ai Exile'], 'hinterlands', 33.8, 75.2],
        'baine' => [['Baine Bloodhoof', 'Baine Bloodhoof'], 'mulgore', 46.7, 63.4],
        'borstan' => [['Borstan', 'Borstan'], 'orgrimmar', 57.2, 53.3],
        'ebru' => [['Ebru', 'Ebru'], 'barrens', 46.0, 35.7],
        'emberstrife' => [['Aschenschwinge', 'Emberstrife'], 'dustwallow', 55.0, 84.0],
        'felben' => [['Doctor Martin Felben', 'Doctor Martin Felben'], 'undercity', 46.6, 74.1],
        'gadrin' => [['Meister Gadrin', 'Master Gadrin'], 'durotar', 56.0, 74.7],
        'gann' => [['Gann Stonespire', 'Gann Stonespire'], 'barrens'],
        'goretooth' => [['Kriegsherr Goretooth', 'Warlord Goretooth'], 'badlands', 5.8, 47.6],
        'jeneu' => [['Je\'neu Sancrea', 'Je\'neu Sancrea'], 'ashenvale', 11.6, 34.3],
        'knightOfMourning' => [['Ritter der Trauer', 'Knight of Mourning'], 'tirisfal', 17.6, 67.6],
        'marvon' => [['Marvon Rivetseeker', 'Marvon Rivetseeker'], 'tanaris', 52.7, 45.9],
        'maur' => [['Maur Grimmtotem', 'Maur Grimtotem'], 'ragefire'],
        'mebok' => [['Mebok Mizzyrix', 'Mebok Mizzyrix'], 'barrens', 62.4, 37.6],
        'melisara' => [['Melisara', 'Melisara'], 'hillsbrad', 62.6, 20.7],
        'melor' => [['Melor Stonehoof', 'Melor Stonehoof'], 'thunderBluff', 61.5, 80.9],
        'morin' => [['Morin Cloudstalker', 'Morin Cloudstalker'], 'mulgore'],
        'myranda' => [['Myranda die Vettel', 'Myranda the Hag'], 'plaguelands', 50.8, 77.8],
        'nalpak' => [['Nalpak', 'Nalpak'], 'barrens', 46.0, 35.7],
        'nara' => [['Nara Wildmane', 'Nara Wildmane'], 'thunderBluff', 75.7, 31.6],
        'neeru' => [['Neeru Fireblade', 'Neeru Fireblade'], 'orgrimmar', 49.5, 50.6],
        'rahauro' => [['Rahauro', 'Rahauro'], 'thunderBluff', 70.1, 29.5],
        'rexxar' => [['Rexxar', 'Rexxar'], 'desolace'],
        'seer' => [['Seer Wiserunner', 'Seer Wiserunner'], 'mulgore', 34.3, 43.3],
        'thera' => [['Thera Duskwhisper', 'Thera Duskwhisper'], 'winterspring', 52.9, 40.4],
        'thrall' => [['Thrall', 'Thrall'], 'orgrimmar', 32.0, 37.8],
        'tonga' => [['Tonga Runetotem', 'Tonga Runetotem'], 'barrens', 52.3, 31.9],
        'zamah' => [['Apothekerin Zamah', 'Apothecary Zamah'], 'thunderBluff', 22.8, 20.9],
        // Gegenstände in der Welt
        'altarOfHakkar' => [['Altar von Hakkar', 'Altar of Hakkar'], 'sunkenTemple'],
        'dirt' => [['Erdhaufen', 'Mound of Dirt'], 'stonetalon', 39.6, 49.8],
        'figurine' => [['Geschnitzte Figur', 'Carved Figurine'], 'lochModan', 49.4, 12.9],
        'firePit' => [['Erloschene Feuerstelle', 'Extinguished fire pit'], 'stonetalon', 40.6, 52.4],
        'idolOfHakkar' => [['Idol of Hakkar', 'Idol of Hakkar'], 'sunkenTemple'],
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
        // Quest-Gefährten: Ragefireabgrund
        5722 => ['rahauro', 'maur'],
        5723 => ['rahauro', 'rahauro'],
        5761 => ['neeru', 'neeru'],
        // Mulgore, Brachland, Thunder Bluff
        765 => ['morin', 'morin'],
        773 => ['seer', 'ancestralSpirit'],
        99080 => ['baine', 'baine'],
        846 => ['gann', 'gann'],
        870 => ['tonga', 'tonga'],
        1131 => ['melor', 'melor'],
        // Die Höhlen des Wehklagens
        914 => ['nara', 'nara'],
        962 => ['zamah', 'zamah'],
        1486 => ['nalpak', 'nalpak'],
        1487 => ['ebru', 'ebru'],
        1491 => ['mebok', 'mebok'],
        // weitere Dungeons
        1446 => ['atalaiExile', 'atalaiExile'],
        2936 => ['gadrin', 'gadrin'],
        3446 => ['marvon', 'altarOfHakkar'],
        3447 => ['marvon', 'idolOfHakkar'],
        6563 => ['jeneu', 'jeneu'],
        95697 => ['borstan', 'borstan'],
        96986 => ['melisara', 'melisara'],
        96988 => ['felben', 'felben'],
        99187 => ['knightOfMourning', 'knightOfMourning'],
    ];

    /**
     * @return array<'start'|'end', array{name: string, spots: non-empty-list<array{zone: string, point: ?array{float, float}, faction: ''|'horde'|'alliance', inside?: true}>}> ohne unbelegte Orte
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
     * @return array{name: string, spots: non-empty-list<array{zone: string, point: ?array{float, float}, faction: ''|'horde'|'alliance', inside?: true}>}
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
            ] + (\in_array($place[1], self::DUNGEONS, true) ? ['inside' => true] : []);
        }

        return ['name' => $name, 'spots' => $spots];
    }
}
