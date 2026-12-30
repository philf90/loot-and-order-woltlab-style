<?php

namespace wcf\system\lootandorder;

/**
 * Beginn und Abgabe von Quests für den Tooltip (ab Roster 0.34.0). Blizzards Schnittstelle nennt beides nicht.
 *
 * Ab 0.35.0 lädt QuestPlaceRefresh die Orte von selbst, ab 0.35.1 haben sie Vorrang. Die Liste hier enthält 47 Quests aus der Zeit davor
 * (docs/quest-places.md). Sie ergänzt nur noch, was die geladenen Angaben nicht enthalten, und gilt allein, wenn der Abruf abgeschaltet ist.
 *
 * Personen je [deutsch, englisch] wie in Blizzards Questtexten, sonst der englische Name.
 * `manual` kennzeichnet Angaben, die ganz oder teilweise aus der Liste stammen.
 *
 * @phpstan-import-type LoadedPlace from QuestPlaceData
 * @phpstan-type Place array{name: string, spots: list<array{map: int, zone: string, point: ?array{float, float}, faction: ''|'horde'|'alliance', inside?: true, several?: true}>, manual?: true, loaded?: LoadedPlace, classic?: true}
 *
 * @license MIT
 */
final class QuestPlaces
{
    /**
     * Zone => Nummer der Karte im Spiel, deutscher und englischer Name. Nummern aus der Tabelle UiMap des Forever-Clients (1.60.1.71619),
     * Namen aus Blizzards Verzeichnis der Gebiete, wie sie auch neben der Quest stehen.
     */
    private const ZONES = [
        'durotar' => [1411, 'Durotar', 'Durotar'],
        'mulgore' => [1412, 'Mulgore', 'Mulgore'],
        'barrens' => [1413, 'Brachland', 'The Barrens'],
        'alteracMountains' => [1416, 'Alteracgebirge', 'Alterac Mountains'],
        'arathiHighlands' => [1417, 'Arathihochland', 'Arathi Highlands'],
        'badlands' => [1418, 'Ödland', 'Badlands'],
        'blastedLands' => [1419, 'Verwüstete Lande', 'Blasted Lands'],
        'tirisfalGlades' => [1420, 'Tirisfal', 'Tirisfal Glades'],
        'silverpineForest' => [1421, 'Silberwald', 'Silverpine Forest'],
        'westernPlaguelands' => [1422, 'Westliche Pestländer', 'Western Plaguelands'],
        'easternPlaguelands' => [1423, 'Östliche Pestländer', 'Eastern Plaguelands'],
        'hillsbradFoothills' => [1424, 'Vorgebirge von Hillsbrad', 'Hillsbrad Foothills'],
        'hinterlands' => [1425, 'Hinterland', 'The Hinterlands'],
        'dunMorogh' => [1426, 'Dun Morogh', 'Dun Morogh'],
        'searingGorge' => [1427, 'Sengende Schlucht', 'Searing Gorge'],
        'burningSteppes' => [1428, 'Brennende Steppe', 'Burning Steppes'],
        'elwynnForest' => [1429, 'Wald von Elwynn', 'Elwynn Forest'],
        'deadwindPass' => [1430, 'Gebirgspass der Totenwinde', 'Deadwind Pass'],
        'duskwood' => [1431, 'Dämmerwald', 'Duskwood'],
        'lochModan' => [1432, 'Loch Modan', 'Loch Modan'],
        'redridgeMountains' => [1433, 'Rotkammgebirge', 'Redridge Mountains'],
        'stranglethornVale' => [1434, 'Schlingendorntal', 'Stranglethorn Vale'],
        'swampOfSorrows' => [1435, 'Sümpfe des Elends', 'Swamp of Sorrows'],
        'westfall' => [1436, 'Westfall', 'Westfall'],
        'wetlands' => [1437, 'Sumpfland', 'Wetlands'],
        'teldrassil' => [1438, 'Teldrassil', 'Teldrassil'],
        'darkshore' => [1439, 'Dunkelküste', 'Darkshore'],
        'ashenvale' => [1440, 'Ashenvale', 'Ashenvale'],
        'thousandNeedles' => [1441, 'Tausend Nadeln', 'Thousand Needles'],
        'stonetalonMountains' => [1442, 'Steinkrallengebirge', 'Stonetalon Mountains'],
        'desolace' => [1443, 'Desolace', 'Desolace'],
        'feralas' => [1444, 'Feralas', 'Feralas'],
        'dustwallowMarsh' => [1445, 'Marschen von Dustwallow', 'Dustwallow Marsh'],
        'tanaris' => [1446, 'Tanaris', 'Tanaris'],
        'azshara' => [1447, 'Azshara', 'Azshara'],
        'felwood' => [1448, 'Teufelswald', 'Felwood'],
        'ungoroCrater' => [1449, 'Un\'Goro-Krater', 'Un\'Goro Crater'],
        'moonglade' => [1450, 'Moonglade', 'Moonglade'],
        'silithus' => [1451, 'Silithus', 'Silithus'],
        'winterspring' => [1452, 'Winterspring', 'Winterspring'],
        'stormwindCity' => [1453, 'Sturmwind', 'Stormwind City'],
        'orgrimmar' => [1454, 'Orgrimmar', 'Orgrimmar'],
        'ironforge' => [1455, 'Ironforge', 'Ironforge'],
        'thunderBluff' => [1456, 'Thunder Bluff', 'Thunder Bluff'],
        'darnassus' => [1457, 'Darnassus', 'Darnassus'],
        'undercity' => [1458, 'Undercity', 'Undercity'],
        'alteracValley' => [1459, 'Alteractal', 'Alterac Valley'],
        'warsongGulch' => [1460, 'Warsongschlucht', 'Warsong Gulch'],
        'arathiBasin' => [1461, 'Arathibecken', 'Arathi Basin'],
        'mountHyjal' => [2482, 'Hyjal', 'Mount Hyjal'],
        'zephrasIsle' => [2521, 'Die Insel Zephras', 'Zephras Isle'],
        'darkspearIslands' => [2524, 'Darkspear-Inseln', 'Darkspear Islands'],
        'riverglades' => [2548, 'Flusslande', 'Riverglades'],
        'shendralas' => [2652, 'Shen\'dralas', 'Shen\'dralas'],
        // ohne Karte mit Koordinaten: Der Name des Dungeons genügt
        'ragefire' => [0, 'Ragefireabgrund', 'Ragefire Chasm'],
        'sunkenTemple' => [0, 'Versunkener Tempel', 'Sunken Temple'],
    ];

    /** Name, Zone, Koordinaten; ohne Koordinaten läuft die Person umher, außer im Dungeon */
    private const PLACES = [
        'ancestralSpirit' => [['Vorfahrengeist', 'Ancestral Spirit'], 'mulgore', 58.3, 30.7],
        'atalaiExile' => [['Verbannter der Atal\'ai', 'Atal\'ai Exile'], 'hinterlands', 33.8, 75.2],
        'baine' => [['Baine Bloodhoof', 'Baine Bloodhoof'], 'mulgore', 46.7, 63.4],
        'borstan' => [['Borstan', 'Borstan'], 'orgrimmar', 57.2, 53.3],
        'ebru' => [['Ebru', 'Ebru'], 'barrens', 46.0, 35.7],
        'emberstrife' => [['Aschenschwinge', 'Emberstrife'], 'dustwallowMarsh', 56.2, 86.4],
        'felben' => [['Doctor Martin Felben', 'Doctor Martin Felben'], 'undercity', 46.6, 74.1],
        'gadrin' => [['Meister Gadrin', 'Master Gadrin'], 'durotar', 56.0, 74.7],
        'gann' => [['Gann Stonespire', 'Gann Stonespire'], 'barrens'],
        'goretooth' => [['Kriegsherr Goretooth', 'Warlord Goretooth'], 'badlands', 5.8, 47.6],
        'jeneu' => [['Je\'neu Sancrea', 'Je\'neu Sancrea'], 'ashenvale', 11.6, 34.3],
        'knightOfMourning' => [['Ritter der Trauer', 'Knight of Mourning'], 'tirisfalGlades', 17.6, 67.6],
        'marvon' => [['Marvon Rivetseeker', 'Marvon Rivetseeker'], 'tanaris', 52.7, 45.9],
        'maur' => [['Maur Grimmtotem', 'Maur Grimtotem'], 'ragefire'],
        'mebok' => [['Mebok Mizzyrix', 'Mebok Mizzyrix'], 'barrens', 62.4, 37.6],
        'melisara' => [['Melisara', 'Melisara'], 'hillsbradFoothills', 62.6, 20.7],
        'melor' => [['Melor Stonehoof', 'Melor Stonehoof'], 'thunderBluff', 61.5, 80.9],
        'morin' => [['Morin Cloudstalker', 'Morin Cloudstalker'], 'mulgore'],
        'myranda' => [['Myranda die Vettel', 'Myranda the Hag'], 'westernPlaguelands', 50.8, 77.8],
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
        'dirt' => [['Erdhaufen', 'Mound of Dirt'], 'stonetalonMountains', 39.6, 49.8],
        'figurine' => [['Geschnitzte Figur', 'Carved Figurine'], 'lochModan', 49.4, 12.9],
        'firePit' => [['Erloschene Feuerstelle', 'Firepit'], 'stonetalonMountains', 40.6, 52.4],
        'idolOfHakkar' => [['Idol of Hakkar', 'Idol of Hakkar'], 'sunkenTemple'],
        'litter' => [['Taschenmüll', 'Pocket Litter'], 'stonetalonMountains', 40.6, 52.4],
        'messengerBag' => [['Kuriertasche', 'Messenger Bag'], 'hillsbradFoothills', 87.3, 49.6],
        'plankBarrens' => [['Festgenagelte Planke', 'Nailed Plank'], 'barrens', 46.1, 74.3],
        'plankWestfall' => [['Festgenagelte Planke', 'Nailed Plank'], 'westfall', 37.1, 50.1],
        'remainsBarrens' => [['Ausgebrannte Überreste', 'Burned-Out Remains'], 'barrens', 46.1, 74.3],
        'remainsWestfall' => [['Ausgebrannte Überreste', 'Burned-Out Remains'], 'westfall', 37.1, 50.1],
        'satchel' => [['Hastig eingerollter Beutel', 'Hastily Rolled-Up Satchel'], 'hillsbradFoothills', 87.3, 49.6],
    ];

    /**
     * Haben Vorrang vor geladenen Angaben: Der Guide erklärt sie auf der Karte des Vorgebirges, ForeverDB.net nennt denselben Ort an der
     * Zonengrenze auf der des Arathihochlands.
     */
    private const PINNED = ['messengerBag', 'satchel'];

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
     * @param array{start?: LoadedPlace, end?: LoadedPlace} $loaded geladene Orte; sie haben Vorrang, außer bei verschiedenen Orten je Fraktion und bei PINNED
     * @return array{start?: Place, end?: Place} ohne unbekannte Orte
     */
    public static function get(int $questID, string $locale, array $loaded = []): array
    {
        [$start, $end] = self::QUESTS[$questID] ?? [null, null];
        $language = \str_starts_with($locale, 'de') ? 0 : 1;

        $places = [];
        foreach (['start' => $start, 'end' => $end] as $kind => $keys) {
            if (isset($loaded[$kind]) && !\is_array($keys) && !\in_array($keys, self::PINNED, true)) {
                $places[$kind] = self::resolveLoaded($loaded[$kind], $language);
            } elseif ($keys !== null) {
                $places[$kind] = self::resolve($keys, $language);
            }
        }

        return $places;
    }

    /**
     * Quests der Liste.
     *
     * @return non-empty-list<int>
     */
    public static function getIDs(): array
    {
        return \array_keys(self::QUESTS);
    }

    /**
     * Nummern der Karten, deren Namen hier stehen.
     *
     * @return non-empty-list<int>
     */
    public static function getMapIDs(): array
    {
        return \array_values(\array_filter(\array_column(self::ZONES, 0)));
    }

    /**
     * @return non-empty-array<int, string> Nummer der Karte => Name der Zone
     */
    public static function getMapNames(string $locale): array
    {
        $names = \array_column(self::ZONES, \str_starts_with($locale, 'de') ? 1 : 2, 0);
        unset($names[0]);

        return $names;
    }

    /**
     * Die Liste ergänzt, was die geladenen Angaben nicht enthalten: deutsche Namen, „läuft umher“ statt eines Punkts und den Dungeon.
     *
     * @param LoadedPlace $loaded
     * @return Place
     */
    private static function resolveLoaded(array $loaded, int $language): array
    {
        $name = $loaded['name'];
        $isPlaced = isset($loaded['map']) || isset($loaded['several']);
        foreach (self::PLACES as $key => $place) {
            if ($place[0][1] !== $loaded['name']) {
                continue;
            }
            $name = $place[0][$language];
            $map = self::ZONES[$place[1]][0];
            if (!isset($place[2]) && ($map === 0 ? !$isPlaced : $map === ($loaded['map'] ?? null))) {
                return self::resolve($key, $language) + ['loaded' => $loaded];
            }
        }

        $spots = [];
        if ($isPlaced) {
            $spots[] = [
                'map' => $loaded['map'] ?? 0,
                'zone' => \array_column(self::ZONES, 1 + $language, 0)[$loaded['map'] ?? -1] ?? '',
                'point' => $loaded['point'] ?? null,
                'faction' => '',
            ] + (isset($loaded['several']) ? ['several' => true] : []);
        }

        return ['name' => $name, 'spots' => $spots, 'loaded' => $loaded] + (isset($loaded['classic']) ? ['classic' => true] : []);
    }

    /**
     * @param string|non-empty-array<'horde'|'alliance', string> $keys
     * @return Place
     */
    private static function resolve(string|array $keys, int $language): array
    {
        $name = '';
        $spots = [];
        foreach (\is_array($keys) ? $keys : ['' => $keys] as $faction => $key) {
            $place = self::PLACES[$key];
            $name = $place[0][$language];
            $spots[] = [
                // 0: im Dungeon
                'map' => self::ZONES[$place[1]][0],
                'zone' => self::ZONES[$place[1]][1 + $language],
                'point' => isset($place[2], $place[3]) ? [$place[2], $place[3]] : null,
                'faction' => $faction,
            ] + (self::ZONES[$place[1]][0] === 0 ? ['inside' => true] : []);
        }

        return ['name' => $name, 'spots' => $spots, 'manual' => true];
    }
}
