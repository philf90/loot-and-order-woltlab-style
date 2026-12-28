{* Symbol und Name einer Ware (ab Roster 0.30.0); erwartet $marketItem (wcf\data\lootandorder\market\MarketItem). *}
<span class="lootAndOrderRecipe__item lootAndOrderMarketItem">
	<span class="lootAndOrderArmory__icon{if $marketItem->getIconUrl() === null} lootAndOrderArmory__icon--empty{/if}" aria-hidden="true">{if $marketItem->getIconUrl() !== null}<img src="{$marketItem->getIconUrl()}" alt="" width="40" height="40" loading="lazy">{/if}</span>
	<span class="lootAndOrderRecipe__itemText"><span class="lootAndOrderRecipe__itemName">{$marketItem->name}</span></span>
</span>
