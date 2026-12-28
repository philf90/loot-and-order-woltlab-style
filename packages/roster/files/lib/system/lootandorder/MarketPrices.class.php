<?php

namespace wcf\system\lootandorder;

/**
 * Rechnet mit den Angeboten eines Auktionshauses (ab Roster 0.30.0). Preisregel (Entscheidung des Inhabers 2026-12-28, E2 in
 * docs/roster-0.30.0-plan.md): Es zählt das günstigste Angebot; beim Material die günstigsten Stücke in der Menge, die das Rezept
 * braucht. Alle Beträge in Kupfer, ohne Gebühren.
 *
 * Keine Abhängigkeit vom Core (Logiktest ohne Installation).
 *
 * @license MIT
 */
final class MarketPrices
{
    /**
     * @var array<int, array<int, int>>
     */
    private array $offers = [];

    /**
     * @param array<int, array<int, int>> ...$lists AuctionReader::getOffers(), eine Liste je Abruf
     */
    public function __construct(array ...$lists)
    {
        foreach ($lists as $list) {
            foreach ($list as $itemID => $prices) {
                foreach ($prices as $price => $quantity) {
                    $this->offers[$itemID][$price] = ($this->offers[$itemID][$price] ?? 0) + $quantity;
                }
            }
        }
        foreach ($this->offers as &$prices) {
            \ksort($prices);
        }
    }

    /**
     * Günstigster Stückpreis oder null ohne Angebot.
     */
    public function getPrice(int $itemID): ?int
    {
        return isset($this->offers[$itemID]) ? \array_key_first($this->offers[$itemID]) : null;
    }

    /**
     * Angebotene Stücke.
     */
    public function getQuantity(int $itemID): int
    {
        return \array_sum($this->offers[$itemID] ?? []);
    }

    /**
     * Preis der günstigsten `$quantity` Stücke; null, wenn nicht genug angeboten wird oder die Menge unbekannt ist (0).
     */
    public function getCost(int $itemID, int $quantity): ?int
    {
        if ($quantity < 1) {
            return null;
        }

        $cost = 0;
        foreach ($this->offers[$itemID] ?? [] as $price => $available) {
            $taken = \min($available, $quantity);
            $cost += $price * $taken;
            $quantity -= $taken;
            if ($quantity === 0) {
                return $cost;
            }
        }

        return null;
    }

    /**
     * Werte eines Rezepts. `materialCost` ist null, sobald ein Material fehlt; `marketPrice` gilt für alle hergestellten Stücke.
     *
     * @param list<array{id: int, quantity: int, ...}> $reagents
     * @return array{materialCost: ?int, marketPrice: ?int, difference: ?int, offers: int}
     */
    public function getRecipeValue(array $reagents, int $craftedItemID, int $craftedQuantity): array
    {
        $materialCost = $reagents !== [] ? 0 : null;
        foreach ($reagents as $reagent) {
            $cost = $this->getCost($reagent['id'], $reagent['quantity']);
            if ($cost === null) {
                $materialCost = null;
                break;
            }
            $materialCost += $cost;
        }

        $price = $this->getPrice($craftedItemID);
        // ohne Angabe von Blizzard (0) ist es ein Stück
        $marketPrice = $price !== null ? $price * \max(1, $craftedQuantity) : null;

        return [
            'materialCost' => $materialCost,
            'marketPrice' => $marketPrice,
            'difference' => $materialCost !== null && $marketPrice !== null ? $marketPrice - $materialCost : null,
            'offers' => $this->getQuantity($craftedItemID),
        ];
    }

    /**
     * Zerlegt einen Betrag in Münzen. Ab einem Goldstück entfällt das Kupfer, es verstellt nur den Blick.
     *
     * @return array<'gold'|'silver'|'copper', int>
     */
    public static function getCoins(int $amount): array
    {
        $amount = \abs($amount);
        if ($amount >= 10000) {
            // erst runden, sonst ergäbe 1 G 99 S 99 K „1 G 100 S“
            $amount = (int)\round($amount / 100) * 100;
        }
        $coins = \array_filter([
            'gold' => \intdiv($amount, 10000),
            'silver' => \intdiv($amount, 100) % 100,
            'copper' => $amount % 100,
        ]);

        return $coins !== [] ? $coins : ['copper' => 0];
    }
}
