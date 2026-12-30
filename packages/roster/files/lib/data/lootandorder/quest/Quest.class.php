<?php

namespace wcf\data\lootandorder\quest;

use wcf\data\DatabaseObject;
use wcf\data\lootandorder\item\Item;
use wcf\system\lootandorder\CharacterArmory;
use wcf\system\lootandorder\ItemDirectory;
use wcf\system\lootandorder\QuestMaps;
use wcf\system\lootandorder\QuestMapView;
use wcf\system\lootandorder\QuestPlaceData;
use wcf\system\lootandorder\QuestPlaceRefresh;
use wcf\system\lootandorder\QuestPlaces;
use wcf\system\lootandorder\QuestPlaceSource;
use wcf\system\WCF;
use wcf\util\JSON;
use wcf\util\StringUtil;

/**
 * Eine Quest aus dem Verzeichnis (Tabelle wcf1_lootandorder_quest_directory, ab Roster 0.33.0, QuestDirectory).
 *
 * @property-read int $questID
 * @property-read string $name in der Sprache des Forums, nicht HTML-kodiert
 * @property-read string $areaName Gebiet, sonst Kategorie, z. B. „Handwerk“; leer, wenn Blizzard beides nicht nennt
 * @property-read string $typeName z. B. „Dungeon“ oder ''
 * @property-read string|null $details QuestDetails::parse() als JSON, null = noch nicht abgerufen
 * @property-read string|null $places QuestPlaceData::get() als JSON (ab 0.35.0), null = nicht bekannt
 *
 * @phpstan-import-type LoadedPlace from QuestPlaceData
 * @phpstan-import-type Goal from QuestPlaceData
 * @phpstan-import-type Place from QuestPlaces
 * @phpstan-import-type Crop from QuestMapView
 * @phpstan-import-type Large from QuestMapView
 *
 * @license MIT
 */
class Quest extends DatabaseObject
{
    protected static $databaseTableName = 'lootandorder_quest_directory';

    protected static $databaseTableIndexName = 'questID';

    /**
     * Belohnungen aus dem Verzeichnis der Gegenstände, von QuestList gesetzt
     *
     * @var array<int, Item>
     */
    private array $items = [];

    private ?array $decodedDetails = null;

    /**
     * @return array{text?: string, items?: list<array{id: int, name: string}>, choices?: list<array{id: int, name: string}>, experience?: int, money?: int, reputations?: list<array{name: string, value: int}>, faction?: string, classes?: list<string>, races?: list<string>}
     */
    public function getDetails(): array
    {
        return $this->decodedDetails ??= $this->details !== null ? JSON::decode($this->details) : [];
    }

    /**
     * @return array{start?: LoadedPlace, end?: LoadedPlace, goals?: non-empty-list<Goal>}
     */
    private function getLoadedPlaces(): array
    {
        return $this->places !== null && QuestPlaceRefresh::isEnabled() ? JSON::decode($this->places) : [];
    }

    /**
     * Zielorte (ab Roster 0.37.0) für die Karte der Gefährten; der Tooltip zeigt sie nicht.
     *
     * @return list<Goal>
     */
    public function getGoals(): array
    {
        return $this->getLoadedPlaces()['goals'] ?? [];
    }

    /**
     * Beginn und Abgabe mit Nummer der Karte und Koordinaten.
     *
     * @return array{start?: Place, end?: Place}
     */
    public function getMapPlaces(): array
    {
        return QuestPlaces::get($this->questID, CharacterArmory::getLocale(), $this->getLoadedPlaces());
    }

    /**
     * „Orgrimmar 32,0 / 37,8“, ohne Zone nur die Koordinaten.
     *
     * @param array{float, float} $point
     */
    public static function getPointLabel(string $zone, array $point): string
    {
        $language = WCF::getLanguage();
        $format = static fn (float $value) => \number_format($value, 1, $language->get('wcf.global.decimalPoint'), '');

        return \trim(\sprintf($language->get('wcf.lootandorder.quest.place.point'), $zone, $format($point[0]), $format($point[1])));
    }

    /**
     * Nummern aller Gegenstände, die es als Belohnung gibt oder die die Quest starten.
     *
     * @return list<int>
     */
    public function getItemIDs(): array
    {
        $details = $this->getDetails();
        $starting = \array_filter(\array_diff_key($this->getLoadedPlaces(), ['goals' => true]), static fn (array $place) => $place['kind'] === 'item');

        return \array_column([...$details['items'] ?? [], ...$details['choices'] ?? [], ...\array_values($starting)], 'id');
    }

    /**
     * @param array<int, Item> $items
     */
    public function setItems(array $items): void
    {
        $this->items = $items;
    }

    /**
     * „Quest · Winterspring“ oder „Dungeon-Quest · Blackrockspitze“; nicht HTML-kodiert.
     */
    public function getSubtitle(): string
    {
        $language = WCF::getLanguage();
        $type = $this->typeName !== ''
            ? \sprintf($language->get('wcf.lootandorder.quest.namedType'), $this->typeName)
            : $language->get('wcf.lootandorder.quest.type');

        return $type . ($this->areaName !== '' ? " · {$this->areaName}" : '');
    }

    /**
     * Auszug des Questtexts, nicht HTML-kodiert. Für Name, Klasse und Volk des Spielers liefert Blizzard Platzhalter.
     */
    public function getText(): string
    {
        return \preg_replace_callback(
            '~\{(\w*)[^}]*\}~',
            static fn (array $match) => \in_array($match[1], ['name', 'class', 'race'], true)
                ? WCF::getLanguage()->get('wcf.lootandorder.quest.placeholder.' . $match[1])
                : '…',
            $this->getDetails()['text'] ?? ''
        );
    }

    /**
     * Beginn und Abgabe, soweit bekannt (ab Roster 0.34.0): Person oder Gegenstand und je Ort eine Zeile wie „Orgrimmar 32,0 / 37,8“;
     * nicht HTML-kodiert. `urls` (ab 0.36.0): zu Zeilen mit Koordinaten die Karte von ForeverDB.net, unter der Nummer der Zeile.
     *
     * @return array{start?: array{name: string, spots: list<string>, urls: array<int, string>}, end?: array{name: string, spots: list<string>, urls: array<int, string>}}
     */
    public function getPlaces(): array
    {
        $places = $this->getMapPlaces();

        return \array_map(fn (array $place) => [
            'name' => $this->getStartingItemName($place['loaded'] ?? null)
                ?? ($place['name'] !== '' ? $place['name'] : WCF::getLanguage()->get('wcf.lootandorder.quest.place.unnamed')),
            'spots' => self::getSpots($place),
            'urls' => \array_map(
                static fn (array $spot) => QuestMaps::getSourceUrl($spot['map'], $spot['point'], $place['name']),
                \array_filter($place['spots'], static fn (array $spot) => $spot['map'] !== 0 && $spot['point'] !== null)
            ),
        ], $places);
    }

    /**
     * Ausschnitte und große Karten zu den Orten (ab Roster 0.36.0).
     *
     * @return ?array{shared: ?Crop, crops: array{start: list<Crop>, end: list<Crop>}, large: non-empty-list<Large>} null, wenn der Benutzer keine Karte sieht
     */
    public function getMapView(): ?array
    {
        $urls = QuestMaps::getVisibleUrls();
        if ($urls === []) {
            return null;
        }

        return QuestMapView::build(
            $this->getMapPlaces(),
            $urls,
            static fn (string $zone, string $faction) => $faction !== ''
                ? \sprintf(WCF::getLanguage()->get("wcf.lootandorder.quest.place.{$faction}"), $zone)
                : $zone
        );
    }

    /**
     * @param Place $place
     * @return list<string>
     */
    private static function getSpots(array $place): array
    {
        $language = WCF::getLanguage();
        $lines = \array_map(static function (array $spot) use ($language): string {
            $text = match (true) {
                $spot['point'] !== null => self::getPointLabel($spot['zone'], $spot['point']),
                // im Dungeon: nur dessen Name
                isset($spot['inside']) => $spot['zone'],
                isset($spot['several']) => $spot['zone'] !== ''
                    ? \sprintf($language->get('wcf.lootandorder.quest.place.several'), $spot['zone'])
                    : $language->get('wcf.lootandorder.quest.place.severalZones'),
                default => \sprintf($language->get('wcf.lootandorder.quest.place.wandering'), $spot['zone']),
            };

            return $spot['faction'] !== ''
                ? \sprintf($language->get("wcf.lootandorder.quest.place.{$spot['faction']}"), $text)
                : $text;
        }, $place['spots']);
        if ($lines === [] && ($place['loaded']['kind'] ?? '') === 'item') {
            $lines[] = $language->get('wcf.lootandorder.quest.place.item');
        }
        if (isset($place['loaded']['also'])) {
            $lines[] = \sprintf($language->get('wcf.lootandorder.quest.place.also'), $place['loaded']['also']);
        }
        if (isset($place['classic'])) {
            $lines[] = $language->get('wcf.lootandorder.quest.place.classic');
        }

        return $lines;
    }

    /**
     * Herkunft der Angaben aus getPlaces(): Die Lizenz von ForeverDB.net verlangt Name und Adresse, sobald etwas von dort dabei ist (`isLoaded`).
     * `manual`: was ganz oder teilweise aus der Liste im Paket stammt.
     *
     * @return ?array{name: string, url: string, isLoaded: bool, manual: ''|'start'|'end'|'both'} null ohne Orte
     */
    public function getPlaceSource(): ?array
    {
        $places = $this->getMapPlaces();
        if ($places === []) {
            return null;
        }

        return [
            'name' => QuestPlaceSource::NAME,
            'url' => QuestPlaceSource::URL,
            'isLoaded' => \array_column($places, 'loaded') !== [],
            'manual' => match ([isset($places['start']['manual']), isset($places['end']['manual'])]) {
                [true, true] => 'both',
                [true, false] => 'start',
                [false, true] => 'end',
                default => '',
            },
        ];
    }

    /**
     * Name eines Gegenstands, der die Quest startet, in der Sprache des Forums, soweit ihn das Verzeichnis aus WoW Forever kennt.
     *
     * @param ?LoadedPlace $place
     */
    private function getStartingItemName(?array $place): ?string
    {
        $item = $place !== null && $place['kind'] === 'item' ? $this->items[$place['id']] ?? null : null;

        return $item?->source === ItemDirectory::SOURCE_FOREVER ? $item->name : null;
    }

    /**
     * @return array<'items'|'choices', list<array{name: string, quality: string, iconUrl: ?string}>> ohne leere Listen
     */
    public function getRewards(): array
    {
        $rewards = [];
        foreach (['items', 'choices'] as $key) {
            foreach ($this->getDetails()[$key] ?? [] as ['id' => $itemID, 'name' => $name]) {
                $item = $this->items[$itemID] ?? null;
                $rewards[$key][] = [
                    // Name aus WoW Forever; das Verzeichnis der Gegenstände enthält auch Classic
                    'name' => $name,
                    'quality' => $item !== null ? $item->getQuality() : '',
                    'iconUrl' => $item?->getIconUrl(),
                ];
            }
        }

        return $rewards;
    }

    /**
     * „2 Gold 43 Silber“ oder ''.
     */
    public function getMoney(): string
    {
        $money = $this->getDetails()['money'] ?? 0;
        $coins = [];
        foreach (['gold' => \intdiv($money, 10000), 'silver' => \intdiv($money, 100) % 100, 'copper' => $money % 100] as $coin => $count) {
            if ($count > 0) {
                $coins[] = StringUtil::formatInteger($count) . ' ' . WCF::getLanguage()->get("wcf.lootandorder.quest.money.{$coin}");
            }
        }

        return \implode(' ', $coins);
    }

    /**
     * Bedingungen und Belohnungen ohne Gegenstände, je Zeile ein Text; nicht HTML-kodiert.
     *
     * @return list<string>
     */
    public function getFacts(): array
    {
        $details = $this->getDetails();
        $language = WCF::getLanguage();
        $facts = [];
        if (isset($details['faction'])) {
            $facts[] = \sprintf($language->get('wcf.lootandorder.quest.onlyFaction'), $details['faction']);
        }
        foreach (['classes', 'races'] as $key) {
            if (isset($details[$key])) {
                $facts[] = \sprintf($language->get("wcf.lootandorder.quest.{$key}"), \implode(', ', $details[$key]));
            }
        }
        if (isset($details['experience'])) {
            $facts[] = $this->getExperience();
        }
        if (($money = $this->getMoney()) !== '') {
            $facts[] = $money;
        }
        foreach ($details['reputations'] ?? [] as ['name' => $name, 'value' => $value]) {
            $facts[] = \sprintf($language->get('wcf.lootandorder.quest.reputation'), StringUtil::formatInteger($value), $name);
        }

        return $facts;
    }

    /**
     * Art, Gebiet und, soweit bekannt, die Belohnung in einer Zeile: So sind gleichnamige Quests in der Suche zu unterscheiden. Nicht
     * HTML-kodiert.
     */
    public function getSummary(): string
    {
        $details = $this->getDetails();

        return \implode(', ', \array_filter([
            $this->typeName,
            $this->areaName,
            isset($details['experience']) ? $this->getExperience() : '',
            $this->getMoney(),
            ...\array_column([...$details['items'] ?? [], ...$details['choices'] ?? []], 'name'),
        ], static fn (string $text) => $text !== ''));
    }

    private function getExperience(): string
    {
        return \sprintf(WCF::getLanguage()->get('wcf.lootandorder.quest.experience'), StringUtil::formatInteger($this->getDetails()['experience']));
    }
}
