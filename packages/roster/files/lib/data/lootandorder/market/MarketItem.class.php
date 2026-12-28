<?php

namespace wcf\data\lootandorder\market;

use wcf\data\DatabaseObject;
use wcf\system\lootandorder\ArmoryView;

/**
 * Gegenstand mit seinem Preis im Auktionshaus (Tabelle wcf1_lootandorder_market_item, ab Roster 0.30.0), gespeichert von
 * MarketRefresh.
 *
 * @property-read int $itemID
 * @property-read string $name in der Forensprache; '' = Name noch nicht abgerufen
 * @property-read int $recipeCount Rezepte der Gilde, die den Gegenstand als Material brauchen
 * @property-read int|null $price günstigster Stückpreis in Kupfer, null = kein Angebot
 * @property-read int $quantity angebotene Stücke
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
     * Adresse des lokal gespeicherten Symbols oder null.
     */
    public function getIconUrl(): ?string
    {
        $key = "item-{$this->itemID}";

        return $this->iconTime !== null ? ArmoryView::imageUrl($key, [$key => (int)$this->iconTime]) : null;
    }
}
