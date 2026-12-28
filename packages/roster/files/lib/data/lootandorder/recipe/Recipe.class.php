<?php

namespace wcf\data\lootandorder\recipe;

use wcf\data\DatabaseObject;
use wcf\data\lootandorder\character\Character;
use wcf\system\lootandorder\ArmoryImages;
use wcf\system\lootandorder\ArmoryData;
use wcf\system\lootandorder\ArmoryView;
use wcf\system\lootandorder\CharacterArmory;
use wcf\system\lootandorder\RecipeRefresh;
use wcf\util\JSON;

/**
 * Ein Rezept aus dem Katalog (Tabelle wcf1_lootandorder_recipe, ab Roster 0.11.0): Spieldaten aus
 * `/data/wow/recipe/{id}` (RecipeRefresh), angelegt beim Armory-Abruf (CharacterArmory::storeRecipes()). In
 * GuildRecipeList mit der Anzahl und den Charakteren der Gilde, die es kennen; ab 0.19.0 in CharacterRecipeList die
 * Rezepte eines einzelnen Charakters.
 *
 * @property-read int $recipeID
 * @property-read int $professionID
 * @property-read string $name Name in der Sprache `locale`; vor dem ersten Abruf englisch
 * @property-read string|null $description
 * @property-read int $craftedItemID 0 = kein Gegenstand (z. B. Verzauberungen)
 * @property-read string $craftedItemName
 * @property-read int $craftedQuantity 0 = keine Angabe
 * @property-read string|null $reagents JSON (RecipeData::parse()['reagents'])
 * @property-read int $isCraftable
 * @property-read string $locale
 * @property-read string $status RecipeRefresh::STATUS_*
 * @property-read int $lastFetch
 * @property-read int $lastAttempt
 * @property-read int $lastIconAttempt
 * @property-read string|null $craftedItemTooltip ab 0.18.0: JSON (ArmoryData::tooltip()), null = noch nicht abgerufen
 * @property-read int $lastItemFetch ab 0.18.0
 * @property-read int $lastItemAttempt ab 0.18.0
 * @property-read int|null $knownCount nur in GuildRecipeList
 * @property-read string|null $professionApiName nur in GuildRecipeList und CharacterRecipeList (englischer Berufsname aus
 *     der API)
 * @property-read int|null $materialCost ab 0.30.0, nur in WorkbenchRecipeList wie die drei folgenden: Kupfer, null = nicht genug angeboten
 * @property-read int|null $marketPrice günstigstes Angebot für alle hergestellten Stücke
 * @property-read int|null $difference
 * @property-read int $offers angebotene Stücke
 *
 * @license MIT
 */
class Recipe extends DatabaseObject
{
    protected static $databaseTableName = 'lootandorder_recipe';

    protected static $databaseTableIndexName = 'recipeID';

    /**
     * @var list<Character>
     */
    private array $knownBy = [];

    private ?int $iconTime = null;

    /**
     * @var array<string, mixed>|false|null false = noch nicht dekodiert
     */
    private array|false|null $tooltip = false;

    /**
     * Name des Berufs in der Sprache des Betrachters. Nicht HTML-kodiert.
     */
    public function getProfessionName(): string
    {
        return ArmoryView::professionName($this->professionID, $this->professionApiName ?? '');
    }

    /**
     * Bildschlüssel des Symbols des hergestellten Gegenstands (Medien-ID = Gegenstands-ID, Befund 9 in
     * docs/roster-0.11.0-plan.md) oder null ohne Gegenstand.
     */
    public function getIconKey(): ?string
    {
        return $this->craftedItemID > 0 ? "item-{$this->craftedItemID}" : null;
    }

    /**
     * true, solange RecipeRefresh das Rezept noch nicht abgerufen hat (Name englisch, ohne Gegenstand und Reagenzien).
     */
    public function isPending(): bool
    {
        return $this->status === RecipeRefresh::STATUS_PENDING;
    }

    /**
     * @return list<array{id: int, name: string, quantity: int}>
     */
    public function getReagents(): array
    {
        if ($this->reagents === null || $this->reagents === '') {
            return [];
        }
        $reagents = JSON::decode($this->reagents);

        return \is_array($reagents) ? \array_values(\array_filter($reagents, 'is_array')) : [];
    }

    /**
     * @param list<Character> $knownBy
     */
    public function setKnownBy(array $knownBy): void
    {
        $this->knownBy = $knownBy;
    }

    /**
     * @return list<Character>
     */
    public function getKnownBy(): array
    {
        return $this->knownBy;
    }

    /**
     * Tooltip des hergestellten Gegenstands (ArmoryData::tooltip(), ab 0.18.0) oder null, solange er nicht abgerufen
     * ist oder das Rezept keinen Gegenstand herstellt.
     *
     * @return array<string, mixed>|null
     */
    public function getTooltip(): ?array
    {
        if ($this->tooltip === false) {
            $this->tooltip = null;
            if ($this->craftedItemID > 0 && $this->craftedItemTooltip !== null && $this->craftedItemTooltip !== '') {
                try {
                    $tooltip = JSON::decode($this->craftedItemTooltip);
                } catch (\Throwable) {
                    $tooltip = null;
                }
                $this->tooltip = \is_array($tooltip) && isset($tooltip['name']) ? $tooltip : null;
            }
        }

        return $this->tooltip;
    }

    /**
     * Qualität des hergestellten Gegenstands klein geschrieben wie in der Armory (`uncommon`, Klasse
     * `lootAndOrderArmory__icon--uncommon` für die Randfarbe) oder '' ohne Tooltip bzw. bei unbekanntem Wert.
     */
    public function getQuality(): string
    {
        $quality = $this->getTooltip()['quality'] ?? null;

        return \is_string($quality) && \in_array($quality, ArmoryData::QUALITIES, true) ? \strtolower($quality) : '';
    }

    /**
     * Daten für die Tooltip-Vorlage der Armory (`__lootAndOrderArmoryTooltip`, erwartet `$slot` mit `item.tooltip`,
     * `quality` und `iconUrl` wie ArmoryView::slot()) oder null ohne Tooltip. Seit 0.18.0.
     *
     * @return array{item: array{tooltip: array<string, mixed>}, quality: string, iconUrl: ?string}|null
     */
    public function getTooltipSlot(): ?array
    {
        $tooltip = $this->getTooltip();
        if ($tooltip === null) {
            return null;
        }

        return [
            'item' => ['tooltip' => $tooltip],
            'quality' => $this->getQuality(),
            'iconUrl' => $this->getIconUrl(),
        ];
    }

    public function setIconTime(?int $time): void
    {
        $this->iconTime = $time;
    }

    /**
     * Setzt den Zeitpunkt des gespeicherten Symbols für mehrere Rezepte mit einem Abruf (GuildRecipeList, ab 0.19.0
     * auch CharacterRecipeList).
     *
     * @param array<int, Recipe> $recipes
     */
    public static function loadIconTimes(array $recipes): void
    {
        $iconTimes = ArmoryImages::getTimes(\array_values(\array_filter(\array_map(
            static fn (Recipe $recipe) => $recipe->getIconKey(),
            $recipes
        ))));
        foreach ($recipes as $recipe) {
            $key = $recipe->getIconKey();
            $recipe->setIconTime($key !== null ? ($iconTimes[$key] ?? null) : null);
        }
    }

    /**
     * Adresse des lokal gespeicherten Symbols oder null (dann zeigt die Seite einen leeren Rahmen).
     */
    public function getIconUrl(): ?string
    {
        $key = $this->getIconKey();

        return $key !== null && $this->iconTime !== null ? ArmoryView::imageUrl($key, [$key => $this->iconTime]) : null;
    }
}
