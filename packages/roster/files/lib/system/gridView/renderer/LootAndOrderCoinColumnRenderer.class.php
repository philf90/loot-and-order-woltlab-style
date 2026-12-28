<?php

namespace wcf\system\gridView\renderer;

use wcf\data\DatabaseObject;
use wcf\system\lootandorder\MarketView;

/**
 * Betrag in Kupfer als Münzen, ohne Wert ein Strich (ab Roster 0.30.0).
 *
 * @license MIT
 */
final class LootAndOrderCoinColumnRenderer extends AbstractColumnRenderer
{
    /**
     * @param bool $isDifference mit Vorzeichen und farbig
     */
    public function __construct(private readonly bool $isDifference = false)
    {
    }

    #[\Override]
    public function render(mixed $value, DatabaseObject $row): string
    {
        if ($value === null || $value === '') {
            return '–';
        }

        return $this->isDifference ? MarketView::difference((int)$value) : MarketView::coins((int)$value);
    }
}
