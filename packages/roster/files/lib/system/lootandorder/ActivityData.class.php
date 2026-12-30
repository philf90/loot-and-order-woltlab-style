<?php

namespace wcf\system\lootandorder;

/**
 * Liest offene Quests, Quest-Angaben, Dungeon-Siege, (ab 0.29.0) ausgewählte Statistikwerte und (ab 0.38.0) den Ruf aus den Antworten der Blizzard-API (ab Roster 0.28.0,
 * docs/roster-0.28.0-plan.md §3).
 *
 * Die API ist nicht dokumentiert. Passt eine Antwort nicht (anderer Charakter, Liste fehlt), ist das Ergebnis null und der
 * gespeicherte Stand bleibt. Eine vorhandene, aber leere Liste ist dagegen ein gültiger Stand ohne Einträge.
 *
 * Ohne Abhängigkeit zum Core (Logiktest tests/roster/activity-data-test.php).
 *
 * @license MIT
 */
final class ActivityData
{
    /** Quest-Typ „Dungeon“ (geprüft 2026-12-27: 15 von 99 Quests; außerdem 1 = Elite, 41 = PvP) */
    public const TYPE_DUNGEON = 81;

    /** Kategorie „Dungeons & Schlachtzüge“ in `/achievements/statistics`; fehlt bei Charakteren ohne Siege */
    private const CATEGORY_DUNGEONS = 14807;

    /** Unterkategorie „Boss-Kills“ */
    private const CATEGORY_BOSS_KILLS = 14821;

    /**
     * Statistikwerte der Ruhmeshalle (ab 0.29.0, docs/roster-0.29.0-plan.md E5): Schlüssel der Sprachvariablen => Blizzard-ID.
     * Von den 92 Werten der API werden nur diese gespeichert.
     */
    public const STATISTICS = [
        'creatures' => 107,
        'quests' => 98,
        'dungeons' => 932,
        'flights' => 349,
        'fish' => 1518,
        'drinks' => 346,
        'potions' => 345,
        'deaths' => 60,
    ];

    private const NAME_LENGTH = 191;

    private const TYPE_LENGTH = 100;

    private function __construct()
    {
    }

    /**
     * Offene Quests aus `/profile/wow/character/{slug}/quests`: Quest-ID => Titel, immer englisch, auch mit `locale=de_DE`
     * (geprüft 2026-12-27).
     *
     * @return ?array<int, string>
     */
    public static function openQuests(?array $response, int $blizzardCharacterID): ?array
    {
        $list = $response['in_progress'] ?? null;
        if (!\is_array($list) || ($response['character']['id'] ?? null) !== $blizzardCharacterID) {
            return null;
        }

        $quests = [];
        foreach ($list as $quest) {
            $id = \is_array($quest) ? $quest['id'] ?? null : null;
            if (!\is_int($id) || $id <= 0) {
                return null;
            }
            $quests[$id] = self::text($quest['name'] ?? null, self::NAME_LENGTH);
        }

        return $quests;
    }

    /**
     * Welche der Quests `$questIDs` hat der Charakter erledigt? Aus `/quests/completed` (ab 0.39.0), alle übrigen entfallen.
     *
     * @param list<int> $questIDs
     * @return ?list<int> null bei unbrauchbarer Antwort
     */
    public static function completedQuests(?array $response, int $blizzardCharacterID, array $questIDs): ?array
    {
        $list = $response['quests'] ?? null;
        if (!\is_array($list) || ($response['character']['id'] ?? null) !== $blizzardCharacterID) {
            return null;
        }

        $completed = [];
        foreach ($list as $quest) {
            $id = \is_array($quest) ? $quest['id'] ?? null : null;
            if (!\is_int($id) || $id <= 0) {
                return null;
            }
            $completed[] = $id;
        }

        return \array_values(\array_intersect($questIDs, $completed));
    }

    /**
     * Angaben zu einer Quest aus `/data/wow/quest/{id}`. `areaName` ist das Gebiet, ohne Gebiet die Kategorie (z. B. „Druide“),
     * außer bei Dungeon-Quests: Dort stünde sonst „Paladin“ als Name des Dungeons (Quest 99187).
     *
     * @return ?array{title: string, areaName: string, typeID: int, typeName: string}
     */
    public static function quest(?array $response, int $questID): ?array
    {
        $title = self::text($response['title'] ?? null, self::NAME_LENGTH);
        if ($title === '' || ($response['id'] ?? null) !== $questID) {
            return null;
        }
        $area = self::text($response['area']['name'] ?? null, self::NAME_LENGTH);
        $typeID = $response['type']['id'] ?? null;
        $typeID = \is_int($typeID) && $typeID > 0 ? $typeID : 0;
        if ($area === '' && $typeID !== self::TYPE_DUNGEON) {
            $area = self::text($response['category']['name'] ?? null, self::NAME_LENGTH);
        }

        return [
            'title' => $title,
            'areaName' => $area,
            'typeID' => $typeID,
            'typeName' => self::text($response['type']['name'] ?? null, self::TYPE_LENGTH),
        ];
    }

    /**
     * Siege über Endgegner aus `/achievements/statistics`: Statistik-ID => Name, Anzahl und Zeitpunkt (Sekunden, 0 ohne
     * brauchbare Angabe). Einträge ohne ID, Namen oder Sieg entfallen.
     *
     * @return ?array<int, array{name: string, quantity: int, time: int}>
     */
    public static function bossKills(?array $response, int $blizzardCharacterID): ?array
    {
        $categories = $response['categories'] ?? null;
        if (!\is_array($categories) || ($response['character']['id'] ?? null) !== $blizzardCharacterID) {
            return null;
        }

        $dungeons = self::category($categories, self::CATEGORY_DUNGEONS);
        $bosses = self::category($dungeons['sub_categories'] ?? [], self::CATEGORY_BOSS_KILLS);
        $kills = [];
        foreach (\is_array($bosses['statistics'] ?? null) ? $bosses['statistics'] : [] as $statistic) {
            $id = $statistic['id'] ?? null;
            $name = self::text($statistic['name'] ?? null, self::NAME_LENGTH);
            $quantity = $statistic['quantity'] ?? null;
            if (!\is_int($id) || $id <= 0 || $name === '' || (!\is_int($quantity) && !\is_float($quantity)) || $quantity < 1) {
                continue;
            }
            $time = $statistic['last_updated_timestamp'] ?? null;
            $kills[$id] = [
                'name' => $name,
                'quantity' => (int)\min($quantity, 4294967295),
                'time' => \is_int($time) && $time > 0 ? \intdiv($time, 1000) : 0,
            ];
        }

        return $kills;
    }

    /** Größter Wert der Datenbankspalte; darüber kann es kein echter Zählerstand sein, der Wert gilt als nicht genannt */
    private const MAX_STATISTIC = 2147483647;

    /**
     * Werte aus STATISTICS aus derselben Antwort wie bossKills(): Statistik-ID => Wert. Werte, die Blizzard nicht nennt, fehlen im
     * Ergebnis: Ein Charakter ohne Angelausflug hat dort keinen Eintrag statt 0.
     *
     * @return ?array<int, int>
     */
    public static function statistics(?array $response, int $blizzardCharacterID): ?array
    {
        $categories = $response['categories'] ?? null;
        if (!\is_array($categories) || ($response['character']['id'] ?? null) !== $blizzardCharacterID) {
            return null;
        }

        $values = [];
        while ($categories !== []) {
            $category = \array_shift($categories);
            foreach (\is_array($category['statistics'] ?? null) ? $category['statistics'] : [] as $statistic) {
                $id = $statistic['id'] ?? null;
                $quantity = $statistic['quantity'] ?? null;
                if (\in_array($id, self::STATISTICS, true) && (\is_int($quantity) || \is_float($quantity))
                    && $quantity >= 0 && $quantity <= self::MAX_STATISTIC
                ) {
                    $values[$id] = (int)$quantity;
                }
            }
            if (\is_array($category['sub_categories'] ?? null)) {
                \array_push($categories, ...\array_values($category['sub_categories']));
            }
        }

        return $values;
    }

    /**
     * Ruf aus `/profile/wow/character/{slug}/reputations` (ab 0.38.0): Fraktions-ID => Name, Stufe (0 Hasserfüllt bis 7 Ehrfürchtig), Name der
     * Stufe und Fortschritt innerhalb der Stufe. Es entfallen Einträge ohne Namen (Blizzards Liste enthält einen, ID 2807), mit unbekannter
     * Stufe und unberührte Fraktionen (Neutral mit 0 Punkten).
     *
     * @return ?array<int, array{name: string, tier: int, tierName: string, value: int, max: int}>
     */
    public static function reputations(?array $response, int $blizzardCharacterID): ?array
    {
        $list = $response['reputations'] ?? null;
        if (!\is_array($list) || ($response['character']['id'] ?? null) !== $blizzardCharacterID) {
            return null;
        }

        $reputations = [];
        foreach ($list as $entry) {
            $id = $entry['faction']['id'] ?? null;
            $name = self::text($entry['faction']['name'] ?? null, self::NAME_LENGTH);
            $tier = $entry['standing']['tier'] ?? null;
            $tierName = self::text($entry['standing']['name'] ?? null, self::TYPE_LENGTH);
            $value = $entry['standing']['value'] ?? null;
            $max = $entry['standing']['max'] ?? null;
            if (!\is_int($id) || $id <= 0 || $name === '' || !\is_int($tier) || $tier < 0 || $tier > 7 || $tierName === ''
                || !\is_int($value) || $value < 0 || $value > self::MAX_STATISTIC || !\is_int($max) || $max < 0 || $max > self::MAX_STATISTIC
                || ($tier === 3 && $value === 0)
            ) {
                continue;
            }
            $reputations[$id] = ['name' => $name, 'tier' => $tier, 'tierName' => $tierName, 'value' => $value, 'max' => $max];
        }

        return $reputations;
    }

    /**
     * Name des Endgegners für Überschriften (ab 0.29.0). Blizzard nennt ihn im deutschen Satz „Siege über …“ im Akkusativ:
     * „den Schemen des Erzmagiers“ wird „Schemen des Erzmagiers“, „Mutanus den Verschlinger“ wird „Mutanus der Verschlinger“.
     * Endet das Wort nach „den“ auf „n“ (gebeugtes Adjektiv, „den Großen“), bleibt der Name, wie er ist.
     */
    public static function bossTitle(string $boss): string
    {
        return \preg_replace(['~^den (?=\p{Lu})~u', '~ den (?=\p{Lu}[\p{L}\'’-]*[^n\P{L}](?:\s|$))~u'], ['', ' der '], $boss) ?? $boss;
    }

    /**
     * Zerlegt den Namen einer Statistik in Endgegner und Dungeon, z. B. „Siege über Bazzalan (Flammenschlund)“ oder
     * „Bazzalan kills (Ragefire Chasm)“; null bei anderem Aufbau (dann steht der ganze Name da).
     *
     * @return ?array{boss: string, dungeon: string}
     */
    public static function splitBossKillName(string $name): ?array
    {
        return \preg_match('~^(?:Siege über (?<de>.+)|(?<en>.+) kills) \((?<dungeon>[^()]+)\)$~iu', $name, $m) === 1
            ? ['boss' => $m['de'] !== '' ? $m['de'] : $m['en'], 'dungeon' => $m['dungeon']]
            : null;
    }

    private static function category(mixed $categories, int $id): ?array
    {
        foreach (\is_array($categories) ? $categories : [] as $category) {
            if (\is_array($category) && ($category['id'] ?? null) === $id) {
                return $category;
            }
        }

        return null;
    }

    private static function text(mixed $value, int $length): string
    {
        return \is_string($value) ? \mb_substr(\trim($value), 0, $length) : '';
    }
}
