<?php

namespace wcf\data\lootandorder\market;

use wcf\data\DatabaseObject;
use wcf\data\lootandorder\character\Character;
use wcf\system\lootandorder\ArmoryView;

/**
 * Gegenstand mit seinem Preis im Auktionshaus (Tabelle wcf1_lootandorder_market_item, ab Roster 0.30.0), gespeichert von
 * MarketRefresh.
 *
 * @property-read int $itemID
 * @property-read string $name in der Forensprache; '' = Name noch nicht abgerufen oder Blizzard unbekannt
 * @property-read string $quality ab 0.31.0: ArmoryData::QUALITIES, '' = unbekannt
 * @property-read int $recipeCount Rezepte der Gilde, die den Gegenstand als Material brauchen
 * @property-read int|null $price günstigster Stückpreis in Kupfer, null = kein Angebot
 * @property-read int $quantity angebotene Stücke
 * @property-read int|null $variantPrice ab 0.31.0: günstigster Stückpreis der Varianten (AuctionReader), null = keine
 * @property-read int $variantQuantity ab 0.31.0
 * @property-read int $lastSeen ab 0.31.0: zuletzt angeboten oder gebraucht
 * @property-read int $lastNameFetch ab 0.31.0: Name und Qualität zuletzt gesucht (MarketItemNames), 0 = noch nie
 * @property-read int $lastIconAttempt
 * @property-read int|null $iconTime nur in MarketItemList
 *
 * @license MIT
 */
class MarketItem extends DatabaseObject
{
    protected static $databaseTableName = 'lootandorder_market_item';

    protected static $databaseTableIndexName = 'itemID';

    /**
     * @var list<Character>
     */
    private array $craftableBy = [];

    /**
     * Charaktere der Gilde, die den Gegenstand herstellen können; nur nach AuctionItemList::readObjects(). Seit 0.31.0.
     *
     * @return list<Character>
     */
    public function getCraftableBy(): array
    {
        return $this->craftableBy;
    }

    /**
     * @param list<Character> $characters
     */
    public function setCraftableBy(array $characters): void
    {
        $this->craftableBy = $characters;
    }

    /**
     * Qualität klein geschrieben wie Recipe::getQuality(). Seit 0.31.0.
     */
    public function getQuality(): string
    {
        return \strtolower($this->quality);
    }

    /**
     * Adresse des lokal gespeicherten Symbols oder null.
     */
    public function getIconUrl(): ?string
    {
        $key = "item-{$this->itemID}";

        return $this->iconTime !== null ? ArmoryView::imageUrl($key, [$key => (int)$this->iconTime]) : null;
    }
}
