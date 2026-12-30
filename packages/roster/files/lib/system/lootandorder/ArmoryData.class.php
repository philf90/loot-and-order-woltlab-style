<?php

namespace wcf\system\lootandorder;

/**
 * Wandelt die Antworten der Blizzard-API (WoW Forever) für die Armory-Seite eines Charakters in einen kompakten,
 * gespeicherten Datensatz um (Roster 0.8.0, docs/roster-package.md „0.8.0: Armory“).
 *
 * Vorlage ist die Karte „WoW Arsenal“ der Home-Assistant-Integration „WoW Charakter“ (HA-WOW 0.35.0,
 * `parsers.py`: `equipment()`, `tooltip()`, `clean_text()`, `media_url()`, `icon_url()`); übernommen sind Aufbau und
 * Regeln, angepasst an die Forever-Antworten vom 2026-12-10 (`tests/fixtures/blizzard-forever/armory-*.json`):
 * Items haben in Forever **kein Itemlevel**, das Profil hat kein `active_spec` und keinen Titel; die Talente stehen in
 * `specialization_groups` mit verteilten Punkten je Baum.
 *
 * Ohne Abhängigkeit zum Core, damit der Logiktest (tests/roster/armory-data-test.php) die Klasse direkt gegen die
 * bereinigten Testdaten prüfen kann. Alle Texte bleiben unkodiert; das Template kodiert sie.
 *
 * @license MIT
 */
final class ArmoryData
{
    /**
     * Version des gespeicherten Datensatzes; ein anderer Wert im Speicher gilt als veraltet und wird neu abgerufen.
     */
    public const VERSION = 1;

    /**
     * Plätze links und rechts der Figur in der Reihenfolge des Arsenals (wie HA-WOW `LINKS`/`RECHTS`), darunter die
     * Waffenreihe; Forever kennt wie Classic zusätzlich die Distanzwaffe (`RANGED`, Fixture m03).
     */
    public const SLOTS_LEFT = ['HEAD', 'NECK', 'SHOULDER', 'BACK', 'CHEST', 'SHIRT', 'TABARD', 'WRIST'];

    public const SLOTS_RIGHT = ['HANDS', 'WAIST', 'LEGS', 'FEET', 'FINGER_1', 'FINGER_2', 'TRINKET_1', 'TRINKET_2'];

    public const SLOTS_BOTTOM = ['MAIN_HAND', 'OFF_HAND', 'RANGED'];

    /**
     * Offizielle Qualitätsstufen (Feld `quality.type`); die Farben stehen im SCSS und nur als Rand, nie als Schrift.
     */
    public const QUALITIES = ['POOR', 'COMMON', 'UNCOMMON', 'RARE', 'EPIC', 'LEGENDARY', 'ARTIFACT', 'HEIRLOOM'];

    /**
     * Charakterwerte aus `/statistics`, gruppiert. Format: `int` (ganze Zahl), `percent` (Prozent, 2 Nachkommastellen),
     * `decimal` (1 Nachkommastelle). Felder mit `base`/`effective` nutzen `effective`, mit `value` den Wert.
     * Nicht übernommen: Felder, deren Einheit in Forever nicht belegt ist (z. B. `movement_speed` 115.0,
     * `mana_regen_combat`), und Retail-Werte ohne Bedeutung in Forever (Vielseitigkeit, Meisterschaft, Lebensraub).
     */
    public const STAT_GROUPS = [
        'general' => ['health' => 'int', 'power' => 'int'],
        'attributes' => ['strength' => 'int', 'agility' => 'int', 'stamina' => 'int', 'intellect' => 'int',
            'spirit' => 'int'],
        'melee' => ['attack_power' => 'int', 'main_hand_dps' => 'decimal', 'melee_crit' => 'percent',
            'melee_hit' => 'percent'],
        'ranged' => ['ranged_attack_power' => 'int', 'ranged_crit' => 'percent', 'ranged_hit' => 'percent'],
        'spell' => ['spell_power' => 'int', 'spell_healing' => 'int', 'spell_crit' => 'percent',
            'spell_hit' => 'percent'],
        'defense' => ['armor' => 'int', 'defense' => 'int', 'dodge' => 'percent', 'parry' => 'percent',
            'block' => 'percent'],
        'resistances' => ['fire_resistance' => 'int', 'nature_resistance' => 'int', 'frost_resistance' => 'int',
            'shadow_resistance' => 'int', 'arcane_resistance' => 'int'],
    ];

    /**
     * Steuerzeichen des Spiels wie `|cffffffff…|r` (Farbe) oder `|A:…|a` (Symbol), wie HA-WOW `_GAME_MARKUP`.
     */
    private const GAME_MARKUP = '~\|A:[^|]*\|a|\|c[0-9a-fA-F]{8}|\|c[nN][^:]*:|\|r~';

    /**
     * Baut den Datensatz aus den einzelnen Antworten; `null` für eine fehlende Unterseite (404) ist erlaubt.
     *
     * @param array<string, ?array> $responses Schlüssel: profile, equipment, media, statistics, pvp, specializations,
     *        professions, mounts
     */
    public static function fromResponses(array $responses): array
    {
        $profile = $responses['profile'] ?? null;
        $pvp = $responses['pvp'] ?? null;
        $mounts = $responses['mounts'] ?? null;

        return [
            'version' => self::VERSION,
            'profile' => self::profile(\is_array($profile) ? $profile : []),
            'media' => [
                'avatar' => self::mediaUrl($responses['media'] ?? null, 'avatar'),
                'main' => self::mediaUrl($responses['media'] ?? null, 'main'),
            ],
            'items' => self::equipment($responses['equipment'] ?? null),
            'stats' => self::statistics($responses['statistics'] ?? null),
            'talents' => self::talents($responses['specializations'] ?? null),
            'professions' => self::professions($responses['professions'] ?? null),
            'honorableKills' => \is_array($pvp) && \is_int($pvp['honorable_kills'] ?? null) ? $pvp['honorable_kills'] : null,
            'mounts' => \is_array($mounts) && \is_array($mounts['mounts'] ?? null) ? \count($mounts['mounts']) : null,
        ];
    }

    /**
     * Angaben aus dem Profil, die die Roster-Tabelle nicht hat (Klasse, Volk, Stufe kommen aus der Datenbank).
     */
    public static function profile(array $profile): array
    {
        $guild = \is_array($profile['guild'] ?? null) ? $profile['guild'] : [];

        return [
            'factionType' => self::str($profile['faction']['type'] ?? null),
            'factionName' => self::str($profile['faction']['name'] ?? null),
            'genderName' => self::str($profile['gender']['name'] ?? null),
            'guildName' => self::str($guild['name'] ?? null),
            'rulesetName' => self::str($profile['ruleset']['name'] ?? null),
            'achievementPoints' => \is_int($profile['achievement_points'] ?? null) ? $profile['achievement_points'] : null,
        ];
    }

    /**
     * Bildadresse aus `/character-media`: `avatar` bzw. das Ganzkörperbild mit Ausweichbildern wie HA-WOW
     * `media_url()` (main-raw, main, inset, avatar).
     */
    public static function mediaUrl(?array $media, string $key): ?string
    {
        $assets = [];
        foreach ($media['assets'] ?? [] as $asset) {
            if (\is_array($asset) && \is_string($asset['key'] ?? null) && \is_string($asset['value'] ?? null)) {
                $assets[$asset['key']] = $asset['value'];
            }
        }
        $candidates = $key === 'avatar' ? ['avatar'] : ['main-raw', 'main', 'inset', 'avatar'];
        foreach ($candidates as $candidate) {
            if (isset($assets[$candidate]) && self::isRenderUrl($assets[$candidate])) {
                return $assets[$candidate];
            }
        }

        return null;
    }

    /**
     * Symbol und Datei-ID aus `/data/wow/media/item/{id}` (wie HA-WOW `icon_url()`: Schlüssel `icon`, sonst das
     * erste Bild).
     *
     * @return array{url: string, fileDataID: int}|null
     */
    public static function itemIcon(?array $media): ?array
    {
        $assets = \array_values(\array_filter(
            $media['assets'] ?? [],
            static fn ($a) => \is_array($a) && \is_string($a['value'] ?? null) && self::isRenderUrl($a['value'])
        ));
        foreach ($assets as $asset) {
            if (($asset['key'] ?? null) === 'icon') {
                return self::icon($asset);
            }
        }

        return $assets !== [] ? self::icon($assets[0]) : null;
    }

    /**
     * Adresse eines Symbols mit bekanntem Dateinamen im selben Verzeichnis wie ein Symbol aus einer API-Antwort
     * (`…/icons/56/626008.jpg` → `…/icons/56/race_orc_male.jpg`); null bei fremdem Host oder unzulässigem Namen.
     * Für Volks-Symbole: Die API hat keinen Medien-Endpunkt für Völker (`/data/wow/media/playable-race/{id}` → 404,
     * geprüft 2026-12-11). Seit 0.8.4.
     */
    public static function siblingIconUrl(string $iconUrl, string $fileName): ?string
    {
        if (!self::isRenderUrl($iconUrl) || !\preg_match('~^[a-z0-9_]{1,60}\.jpg$~', $fileName)) {
            return null;
        }
        $url = \substr($iconUrl, 0, \strrpos($iconUrl, '/') + 1) . $fileName;

        return self::isRenderUrl($url) ? $url : null;
    }

    /**
     * Bilder nur von Blizzards Bildserver (keine beliebigen Adressen aus der Antwort herunterladen).
     */
    public static function isRenderUrl(string $url): bool
    {
        return (bool)\preg_match('~^https://render\.worldofwarcraft\.com/[A-Za-z0-9/_.-]+\.(?:png|jpg|jpeg|webp)$~', $url);
    }

    /**
     * Platz (z. B. `HEAD`) → angelegtes Item, wie HA-WOW `equipment()`.
     *
     * @return array<string, array>
     */
    public static function equipment(?array $data): array
    {
        $result = [];
        foreach ($data['equipped_items'] ?? [] as $item) {
            if (!\is_array($item)) {
                continue;
            }
            $slot = $item['slot']['type'] ?? null;
            if (!\is_string($slot) || !\preg_match('~^[A-Z0-9_]{1,30}$~', $slot)) {
                continue;
            }
            $quality = self::str($item['quality']['type'] ?? null);
            $result[$slot] = [
                'slotName' => self::str($item['slot']['name'] ?? null),
                'name' => self::str($item['name'] ?? null),
                'itemID' => \is_int($item['item']['id'] ?? null) ? $item['item']['id'] : null,
                'mediaID' => \is_int($item['media']['id'] ?? null) ? $item['media']['id'] : null,
                'quality' => \in_array($quality, self::QUALITIES, true) ? $quality : null,
                // ab 0.32.0: Zufallszusatz wie „des Adlers“; Name und Werte gelten dann nur für dieses Exemplar (ItemDirectory)
                'isVariant' => !empty($item['bonus_list']),
                // ab 0.39.0 für GearCheck; ältere Stände ohne diese Felder bleiben gültig (VERSION unverändert)
                'inventoryType' => self::str($item['inventory_type']['type'] ?? null),
                'isEnchanted' => self::isEnchanted($item['enchantments'] ?? null),
                'durability' => self::durability($item['durability'] ?? null),
                // setzt CharacterArmory, sobald das Symbol lokal gespeichert ist
                'hasIcon' => false,
                'tooltip' => self::tooltip($item),
            ];
        }

        return $result;
    }

    /**
     * Trägt der Gegenstand eine dauerhafte Verzauberung? Öle und Wetzsteine sind befristet und zählen nicht. Ab 0.39.0.
     */
    private static function isEnchanted(mixed $enchantments): bool
    {
        foreach (\is_array($enchantments) ? $enchantments : [] as $enchantment) {
            if (($enchantment['enchantment_slot']['type'] ?? null) === 'PERMANENT') {
                return true;
            }
        }

        return false;
    }

    /**
     * Den Höchstwert nennt die API nur im Text („Haltbarkeit 94 / 100“). Ab 0.39.0.
     *
     * @return ?array{value: int, max: int} null bei Gegenständen ohne Haltbarkeit und unbekanntem Aufbau
     */
    private static function durability(mixed $durability): ?array
    {
        $value = $durability['value'] ?? null;
        $text = $durability['display_string'] ?? null;
        if (!\is_int($value) || !\is_string($text) || \preg_match('~(\d+)\s*/\s*(\d+)~', $text, $match) !== 1) {
            return null;
        }
        $max = (int)$match[2];

        return (int)$match[1] === $value && $max > 0 && $value <= $max ? ['value' => $value, 'max' => $max] : null;
    }

    /**
     * Zeilen des Item-Tooltips im Spiel ohne leere Angaben, wie HA-WOW `tooltip()`. Texte kommen fertig in der Sprache
     * der Anfrage (`display_string`).
     */
    public static function tooltip(array $item): array
    {
        $stats = [];
        foreach ($item['stats'] ?? [] as $stat) {
            if (!\is_array($stat) || ($text = self::cleanText($stat['display']['display_string'] ?? null)) === null) {
                continue;
            }
            $stats[] = [
                'text' => $text,
                // Zweitwerte stehen im Spiel grün
                'bonus' => (bool)($stat['is_equip_bonus'] ?? false),
                'negated' => (bool)($stat['is_negated'] ?? false),
            ];
        }

        $weapon = \is_array($item['weapon'] ?? null) ? $item['weapon'] : [];
        $sell = $item['sell_price']['display_strings'] ?? null;
        $data = [
            'name' => self::str($item['name'] ?? null),
            'quality' => self::str($item['quality']['type'] ?? null),
            'qualityName' => self::str($item['quality']['name'] ?? null),
            'nameDescription' => self::cleanText($item['name_description']['display_string'] ?? null),
            'level' => self::cleanText($item['level']['display_string'] ?? null),
            'binding' => self::str($item['binding']['name'] ?? null),
            'unique' => self::cleanText($item['unique_equipped'] ?? null),
            'slot' => self::str($item['inventory_type']['name'] ?? null),
            'subclass' => !empty($item['is_subclass_hidden']) ? null : self::str($item['item_subclass']['name'] ?? null),
            'armor' => self::cleanText($item['armor']['display']['display_string'] ?? null),
            'damage' => self::cleanText($weapon['damage']['display_string'] ?? null),
            'speed' => self::cleanText($weapon['attack_speed']['display_string'] ?? null),
            'dps' => self::cleanText($weapon['dps']['display_string'] ?? null),
            'stats' => $stats,
            'enchantments' => self::texts($item['enchantments'] ?? null, 'display_string'),
            // Edelstein-Wirkung, sonst sein Name, sonst die Sockelart (leer)
            'sockets' => \array_values(\array_filter(\array_map(
                static fn ($s) => \is_array($s)
                    ? (self::cleanText($s['display_string'] ?? null)
                        ?? self::str($s['item']['name'] ?? null)
                        ?? self::str($s['socket_type']['name'] ?? null))
                    : null,
                \is_array($item['sockets'] ?? null) ? $item['sockets'] : []
            ))),
            'emptySockets' => \count(\array_filter(
                \is_array($item['sockets'] ?? null) ? $item['sockets'] : [],
                static fn ($s) => \is_array($s) && empty($s['item'])
            )),
            'spells' => self::texts($item['spells'] ?? null, 'description'),
            'set' => null,
            'description' => self::cleanText($item['description'] ?? null),
            'durability' => self::cleanText($item['durability']['display_string'] ?? null),
            'requirements' => \array_values(\array_filter([
                self::cleanText($item['requirements']['playable_classes']['display_string'] ?? null),
                self::cleanText($item['requirements']['level']['display_string'] ?? null),
            ])),
            'sellPrice' => \is_array($sell) ? self::sellPrice($sell) : null,
        ];

        $set = $item['set'] ?? null;
        if (\is_array($set)) {
            $data['set'] = [
                'name' => self::cleanText($set['display_string'] ?? null) ?? self::str($set['item_set']['name'] ?? null),
                'items' => \array_values(\array_map(
                    static fn ($i) => ['name' => self::str($i['item']['name'] ?? null), 'equipped' => !empty($i['is_equipped'])],
                    \array_filter($set['items'] ?? [], 'is_array')
                )),
                'effects' => \array_values(\array_map(
                    static fn ($e) => ['text' => self::cleanText($e['display_string'] ?? null), 'active' => !empty($e['is_active'])],
                    \array_filter($set['effects'] ?? [], 'is_array')
                )),
            ];
        }

        return \array_filter($data, static fn ($v) => $v !== null && $v !== [] && $v !== '' && $v !== 0);
    }

    /**
     * Charakterwerte nach STAT_GROUPS; fehlende Felder entfallen, leere Gruppen ebenso. Die Energieart (Mana, Wut …)
     * steht als Text der API in `label` der Zeile `power`.
     *
     * @return array<string, list<array{key: string, value: float, format: string, base?: float, label?: string}>>
     */
    public static function statistics(?array $data): array
    {
        if ($data === null) {
            return [];
        }

        $result = [];
        foreach (self::STAT_GROUPS as $group => $keys) {
            $rows = [];
            foreach ($keys as $key => $format) {
                $raw = $data[$key] ?? null;
                $row = null;
                if (\is_int($raw) || \is_float($raw)) {
                    $row = ['key' => $key, 'value' => (float)$raw, 'format' => $format];
                } elseif (\is_array($raw) && isset($raw['effective']) && \is_numeric($raw['effective'])) {
                    $row = ['key' => $key, 'value' => (float)$raw['effective'], 'format' => $format];
                    if (isset($raw['base']) && \is_numeric($raw['base'])) {
                        $row['base'] = (float)$raw['base'];
                    }
                } elseif (\is_array($raw) && isset($raw['value']) && \is_numeric($raw['value'])) {
                    $row = ['key' => $key, 'value' => (float)$raw['value'], 'format' => $format];
                }
                if ($row === null) {
                    continue;
                }
                if ($key === 'power' && ($label = self::str($data['power_type']['name'] ?? null)) !== null) {
                    $row['label'] = $label;
                }
                $rows[] = $row;
            }
            if ($rows !== []) {
                $result[$group] = $rows;
            }
        }

        return $result;
    }

    /**
     * Talentbäume der aktiven Gruppe mit verteilten Punkten (Forever: `specialization_groups`, Fixture m01:
     * Heilig 10, Vergeltung 31); Bäume ohne Punkte nennt die API nicht. Seit 0.9.0 mit der Spezialisierungs-ID, wenn
     * die API sie nennt (für den Vorschlag in GameData::suggestSpecialization()). Ab 0.27.0 mit den Rängen je Talent
     * (`ranks`, Talent-ID => Rang) für den Talentbaum; VERSION bleibt 1, ältere Stände ohne `ranks` zeigen nur die Punkte.
     *
     * @return list<array{name: string, points: int, id?: int, ranks?: array<int, int>}>
     */
    public static function talents(?array $data): array
    {
        $groups = \array_values(\array_filter($data['specialization_groups'] ?? [], 'is_array'));
        $active = null;
        foreach ($groups as $group) {
            if (!empty($group['is_active'])) {
                $active = $group;
                break;
            }
        }
        $active ??= $groups[0] ?? null;

        $result = [];
        foreach ($active['specializations'] ?? [] as $tree) {
            if (!\is_array($tree)) {
                continue;
            }
            $name = self::str($tree['specialization_name'] ?? null) ?? self::str($tree['specialization']['name'] ?? null);
            if ($name !== null && \is_int($tree['spent_points'] ?? null)) {
                $entry = ['name' => $name, 'points' => $tree['spent_points']];
                if (\is_int($tree['specialization']['id'] ?? null) && $tree['specialization']['id'] > 0) {
                    $entry['id'] = $tree['specialization']['id'];
                }
                $ranks = [];
                foreach (\is_array($tree['talents'] ?? null) ? $tree['talents'] : [] as $talent) {
                    if (\is_int($talent['talent']['id'] ?? null) && \is_int($talent['talent_rank'] ?? null)) {
                        $ranks[$talent['talent']['id']] = $talent['talent_rank'];
                    }
                }
                if ($ranks !== []) {
                    $entry['ranks'] = $ranks;
                }
                $result[] = $entry;
            }
        }

        return $result;
    }

    /**
     * Berufe mit Skill der letzten Stufe; Hauptberufe zuerst, dann Nebenberufe, je in der Reihenfolge der API. Ab 0.10.0
     * mit der Berufs-ID (`profession.id`, für deutsche Namen und das Berufe-Verzeichnis; `null`, wenn die API keine
     * liefert). Ältere gespeicherte Daten ohne `id` bleiben gültig (VERSION unverändert, docs/roster-0.10.0-plan.md §2).
     *
     * @return list<array{id: ?int, name: string, skill: int, max: int, primary: bool}>
     */
    public static function professions(?array $data): array
    {
        $result = [];
        foreach (['primaries' => true, 'secondaries' => false] as $key => $primary) {
            foreach ($data[$key] ?? [] as $profession) {
                if (!\is_array($profession) || ($name = self::str($profession['profession']['name'] ?? null)) === null) {
                    continue;
                }
                $tiers = \array_values(\array_filter($profession['tiers'] ?? [], 'is_array'));
                $tier = $tiers[\count($tiers) - 1] ?? $profession;
                if (!\is_int($tier['skill_points'] ?? null) || !\is_int($tier['max_skill_points'] ?? null)) {
                    continue;
                }
                $id = $profession['profession']['id'] ?? null;
                $result[] = [
                    'id' => \is_int($id) && $id > 0 ? $id : null,
                    'name' => $name,
                    'skill' => $tier['skill_points'],
                    'max' => $tier['max_skill_points'],
                    'primary' => $primary,
                ];
            }
        }

        return $result;
    }

    /**
     * Bekannte Rezepte aus der Antwort `/professions` (`known_recipes` aller Stufen) für das Rezept-Verzeichnis (ab
     * 0.11.0), je Rezept-ID der Beruf und der Name aus der API (englisch, auch mit `locale=de_DE`, Befund 1 in
     * docs/roster-0.11.0-plan.md; nur Rückfall, bis RecipeRefresh den Namen in der Forensprache geladen hat).
     * Bewusst nicht Teil von fromResponses(): die Armory-Anzeige braucht die Rezepte nicht, der gespeicherte Stand
     * bleibt unverändert. Einträge ohne gültige Rezept- oder Berufs-ID werden übergangen.
     *
     * @return array<int, array{professionID: int, name: string}>
     */
    public static function knownRecipes(?array $data): array
    {
        $result = [];
        foreach (['primaries', 'secondaries'] as $key) {
            foreach ($data[$key] ?? [] as $profession) {
                $professionID = \is_array($profession) ? ($profession['profession']['id'] ?? null) : null;
                if (!\is_int($professionID) || $professionID <= 0) {
                    continue;
                }
                foreach ($profession['tiers'] ?? [] as $tier) {
                    foreach (\is_array($tier) ? ($tier['known_recipes'] ?? []) : [] as $recipe) {
                        $id = \is_array($recipe) ? ($recipe['id'] ?? null) : null;
                        if (!\is_int($id) || $id <= 0 || isset($result[$id])) {
                            continue;
                        }
                        $result[$id] = [
                            'professionID' => $professionID,
                            'name' => self::str($recipe['name'] ?? null) ?? '',
                        ];
                    }
                }
            }
        }

        return $result;
    }

    /**
     * Entfernt Steuerzeichen des Spiels und doppelten Leerraum (HA-WOW `clean_text()`); null bei leerem Text.
     */
    public static function cleanText(mixed $text): ?string
    {
        if (!\is_string($text)) {
            return null;
        }
        $text = \trim((string)\preg_replace('~\s+~u', ' ', (string)\preg_replace(self::GAME_MARKUP, '', $text)));

        return $text !== '' ? $text : null;
    }

    /**
     * Plätze in Anzeigereihenfolge: links, rechts und die Waffenreihe; Plätze, die keiner Liste angehören, hängt die
     * Waffenreihe an (wie HA-WOW die Zusatzplätze außerhalb von Retail).
     *
     * @return array{left: list<string>, right: list<string>, bottom: list<string>}
     */
    public static function layout(array $items): array
    {
        $known = \array_merge(self::SLOTS_LEFT, self::SLOTS_RIGHT, self::SLOTS_BOTTOM);
        $extra = \array_values(\array_diff(\array_keys($items), $known));
        \sort($extra);

        return [
            'left' => self::SLOTS_LEFT,
            'right' => self::SLOTS_RIGHT,
            'bottom' => \array_merge(self::SLOTS_BOTTOM, $extra),
        ];
    }

    /**
     * @param array{key?: mixed, value: string, file_data_id?: mixed} $asset
     * @return array{url: string, fileDataID: int}|null
     */
    private static function icon(array $asset): ?array
    {
        $id = $asset['file_data_id'] ?? null;
        if (!\is_int($id) || $id <= 0) {
            // ohne Datei-ID aus dem Dateinamen (…/icons/56/<id>.jpg)
            if (!\preg_match('~/(\d+)\.(?:png|jpg|jpeg|webp)$~', $asset['value'], $m)) {
                return null;
            }
            $id = (int)$m[1];
        }

        return ['url' => $asset['value'], 'fileDataID' => $id];
    }

    /**
     * @return list<string>
     */
    private static function texts(mixed $list, string $key): array
    {
        if (!\is_array($list)) {
            return [];
        }
        $result = [];
        foreach ($list as $entry) {
            if (\is_array($entry) && ($text = self::cleanText($entry[$key] ?? null)) !== null) {
                $result[] = $text;
            }
        }

        return $result;
    }

    /**
     * Verkaufspreis als Text, z. B. „Verkaufspreis: 2 g 69 s 62 k“ (Einheitenkürzel aus der Sprache des Forums macht
     * das Template; hier nur die Zahlen).
     *
     * @return array{header: ?string, gold: ?string, silver: ?string, copper: ?string}|null
     */
    private static function sellPrice(array $sell): ?array
    {
        $result = [];
        foreach (['header', 'gold', 'silver', 'copper'] as $key) {
            $value = $sell[$key] ?? null;
            $result[$key] = \is_string($value) || \is_int($value) ? (string)$value : null;
        }
        foreach (['gold', 'silver', 'copper'] as $key) {
            if ($result[$key] !== null && !\preg_match('~^\d+$~', $result[$key])) {
                $result[$key] = null;
            }
        }

        return $result['gold'] === null && $result['silver'] === null && $result['copper'] === null ? null : $result;
    }

    private static function str(mixed $value): ?string
    {
        if (!\is_string($value)) {
            return null;
        }
        $value = \trim($value);

        return $value !== '' ? $value : null;
    }
}
