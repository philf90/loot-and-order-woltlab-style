<?php

namespace wcf\system\lootandorder;

use wcf\data\lootandorder\market\MarketItem;
use wcf\data\lootandorder\market\MarketItemList;
use wcf\system\gridView\user\LootAndOrderRecipeGridView;
use wcf\system\WCF;
use wcf\util\StringUtil;

/**
 * Anzeige von Preisen (ab Roster 0.30.0).
 *
 * @license MIT
 */
final class MarketView
{
    /**
     * Betrag in Kupfer als HTML, z. B. „13 S 74 K“.
     */
    public static function coins(int $amount): string
    {
        $html = [];
        foreach (MarketPrices::getCoins($amount) as $coin => $count) {
            $html[] = StringUtil::formatInteger($count) . '<span class="lootAndOrderCoins__coin lootAndOrderCoins__coin--' . $coin . '">'
                . WCF::getLanguage()->get('wcf.lootandorder.coin.' . $coin) . '</span>';
        }

        return '<span class="lootAndOrderCoins">' . \implode(' ', $html) . '</span>';
    }

    /**
     * Betrag mit Vorzeichen als HTML, über null hervorgehoben.
     */
    public static function difference(int $amount): string
    {
        $sign = $amount > 0 ? '+ ' : ($amount < 0 ? '− ' : '');

        return '<span class="lootAndOrderDifference' . ($amount > 0 ? ' lootAndOrderDifference--positive' : '') . '">'
            . $sign . self::coins($amount) . '</span>';
    }

    /**
     * Günstigstes Angebot eines Gegenstands als HTML. Gibt es ihn nur als Variante, steht „ab“ davor; gibt es beides, folgen die Varianten
     * in einer zweiten Zeile. Seit 0.31.0.
     */
    public static function auctionPrice(MarketItem $item): string
    {
        if ($item->variantPrice === null) {
            return $item->price !== null ? self::coins($item->price) : '–';
        }

        $variant = self::coins($item->variantPrice);
        if ($item->price === null) {
            return WCF::getLanguage()->getDynamicVariable('wcf.lootandorder.workbench.priceFrom', ['price' => $variant]);
        }

        return self::coins($item->price) . '<span class="lootAndOrderMarketItem__variants">'
            . WCF::getLanguage()->getDynamicVariable('wcf.lootandorder.workbench.variants', [
                'price' => $variant,
                'quantity' => $item->variantQuantity,
            ]) . '</span>';
    }

    /**
     * Wer in der Gilde einen Gegenstand herstellen kann und für wie viele Rezepte er Material ist, als HTML. Seit 0.31.0.
     */
    public static function guildUse(MarketItem $item): string
    {
        $html = $item->getCraftableBy() !== [] ? LootAndOrderRecipeGridView::renderCharacters($item->getCraftableBy(), true) : '';
        if ($item->recipeCount > 0) {
            $html .= '<span class="lootAndOrderMarketItem__use">'
                . WCF::getLanguage()->getDynamicVariable('wcf.lootandorder.workbench.materialFor', ['count' => $item->recipeCount]) . '</span>';
        }

        return $html !== '' ? $html : '–';
    }

    /**
     * Waren der Box in der Reihenfolge der Einstellung; Waren ohne abgerufenen Namen fehlen.
     *
     * @return list<MarketItem>
     */
    public static function getBoxItems(): array
    {
        $itemIDs = MarketRefresh::getBoxItemIDs();
        if ($itemIDs === []) {
            return [];
        }
        $list = new MarketItemList();
        $list->getConditionBuilder()->add('itemID IN (?)', [$itemIDs]);
        $list->getConditionBuilder()->add('name <> ?', ['']);
        $list->readObjects();

        return \array_values(\array_filter(\array_map(static fn (int $itemID) => $list->search($itemID), $itemIDs)));
    }
}
