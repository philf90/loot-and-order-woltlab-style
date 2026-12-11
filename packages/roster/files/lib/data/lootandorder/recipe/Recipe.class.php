<?php

namespace wcf\data\lootandorder\recipe;

use wcf\data\DatabaseObject;
use wcf\data\lootandorder\character\Character;
use wcf\system\lootandorder\ArmoryView;
use wcf\system\lootandorder\RecipeRefresh;
use wcf\util\JSON;

/**
 * Ein Rezept aus dem Katalog (Tabelle wcf1_lootandorder_recipe, ab Roster 0.11.0): Spieldaten aus
 * `/data/wow/recipe/{id}` (RecipeRefresh), angelegt beim Armory-Abruf (CharacterArmory::storeRecipes()). In
 * GuildRecipeList mit der Anzahl und den Charakteren der Gilde, die es kennen.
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
 * @property-read int|null $knownCount nur in GuildRecipeList
 * @property-read string|null $professionApiName nur in GuildRecipeList (englischer Berufsname aus der API)
 *
 * @license MIT
 */
class Recipe extends DatabaseObject
{
    protected static $databaseTableName = 'lootandorder_recipe';

    protected static $databaseTableIndexName = 'recipeID';

    /**
     * @var list<array{character: Character, userID: ?int, username: ?string, isMain: bool}>
     */
    private array $knownBy = [];

    private ?int $iconTime = null;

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
     * @param list<array{character: Character, userID: ?int, username: ?string, isMain: bool}> $knownBy
     */
    public function setKnownBy(array $knownBy): void
    {
        $this->knownBy = $knownBy;
    }

    /**
     * @return list<array{character: Character, userID: ?int, username: ?string, isMain: bool}>
     */
    public function getKnownBy(): array
    {
        return $this->knownBy;
    }

    public function setIconTime(?int $time): void
    {
        $this->iconTime = $time;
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
