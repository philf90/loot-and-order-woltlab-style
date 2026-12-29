<?php

namespace wcf\data\lootandorder\quest;

use wcf\data\DatabaseObject;
use wcf\data\lootandorder\item\Item;
use wcf\system\lootandorder\CharacterArmory;
use wcf\system\lootandorder\QuestPlaces;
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
     * Nummern aller Gegenstände, die es als Belohnung gibt.
     *
     * @return list<int>
     */
    public function getItemIDs(): array
    {
        $details = $this->getDetails();

        return \array_column([...$details['items'] ?? [], ...$details['choices'] ?? []], 'id');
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
     * nicht HTML-kodiert.
     *
     * @return array<'start'|'end', array{name: string, spots: list<string>}>
     */
    public function getPlaces(): array
    {
        $language = WCF::getLanguage();
        $format = static fn (float $value) => \number_format($value, 1, $language->get('wcf.global.decimalPoint'), '');

        return \array_map(static fn (array $place) => [
            'name' => $place['name'],
            'spots' => \array_map(static function (array $spot) use ($language, $format): string {
                $text = match (true) {
                    $spot['point'] !== null => \sprintf($language->get('wcf.lootandorder.quest.place.point'), $spot['zone'], $format($spot['point'][0]), $format($spot['point'][1])),
                    // im Dungeon: nur dessen Name
                    isset($spot['inside']) => $spot['zone'],
                    default => \sprintf($language->get('wcf.lootandorder.quest.place.wandering'), $spot['zone']),
                };

                return $spot['faction'] !== ''
                    ? \sprintf($language->get("wcf.lootandorder.quest.place.{$spot['faction']}"), $text)
                    : $text;
            }, $place['spots']),
        ], QuestPlaces::get($this->questID, CharacterArmory::getLocale()));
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
