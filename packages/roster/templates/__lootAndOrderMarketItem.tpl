{* Symbol und Name einer Ware (ab Roster 0.30.0); erwartet $marketItem (wcf\data\lootandorder\market\MarketItem). Ab 0.31.0 in der Farbe der
   Qualität wie bei den Rezepten, sobald sie bekannt ist. *}
<span class="lootAndOrderRecipe__item lootAndOrderMarketItem">
	<span class="lootAndOrderArmory__icon{if $marketItem->getIconUrl() === null} lootAndOrderArmory__icon--empty{elseif $marketItem->getQuality()} lootAndOrderArmory__icon--{$marketItem->getQuality()}{/if}" aria-hidden="true">{if $marketItem->getIconUrl() !== null}<img src="{$marketItem->getIconUrl()}" alt="" width="40" height="40" loading="lazy">{/if}</span>
	<span class="lootAndOrderRecipe__itemText"><span class="lootAndOrderRecipe__itemName{if $marketItem->getQuality()} lootAndOrderRecipe__itemName--{$marketItem->getQuality()}{/if}">{$marketItem->name}</span></span>
</span>
