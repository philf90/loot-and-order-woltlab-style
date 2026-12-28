<?php

namespace wcf\system\lootandorder;

use wcf\data\lootandorder\market\MarketItem;
use wcf\data\lootandorder\market\MarketItemList;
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
