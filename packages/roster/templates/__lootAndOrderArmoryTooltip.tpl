{* Item-Tooltip wie im Spiel (Roster 0.8.0, nach HA-WOW `_tooltip()`); erwartet $slot aus LootAndOrderCharacterPage; ab 0.32.0
   mit `note`, einem Hinweis statt der Werte (Item::getTooltipSlot()) *}
{assign var=tip value=$slot[item][tooltip]}
<div class="lootAndOrderArmoryTooltip">
	<div class="lootAndOrderArmoryTooltip__head">
		<span class="lootAndOrderArmory__icon lootAndOrderArmory__icon--{if $slot[quality]}{$slot[quality]}{else}none{/if}">{if $slot[iconUrl] !== null}<img src="{$slot[iconUrl]}" alt="" width="40" height="40" loading="lazy">{/if}</span>
		<div class="lootAndOrderArmoryTooltip__title">
			<strong class="lootAndOrderArmoryTooltip__name">{if $tip[name]|isset}{$tip[name]}{/if}</strong>
			{if $tip[qualityName]|isset}<span class="lootAndOrderArmory__quality lootAndOrderArmory__quality--{if $slot[quality]}{$slot[quality]}{else}none{/if}">{$tip[qualityName]}</span>{/if}
			{if $tip[level]|isset} <span>{$tip[level]}</span>{/if}
			{if $tip[nameDescription]|isset}<span class="lootAndOrderArmoryTooltip__bonus">{$tip[nameDescription]}</span>{/if}
		</div>
	</div>

	{if $tip[binding]|isset || $tip[unique]|isset || $tip[slot]|isset || $tip[subclass]|isset || $tip[damage]|isset || $tip[dps]|isset || $tip[armor]|isset}
		<ul class="lootAndOrderArmoryTooltip__block">
			{if $tip[binding]|isset}<li>{$tip[binding]}</li>{/if}
			{if $tip[unique]|isset}<li>{$tip[unique]}</li>{/if}
			{if $tip[slot]|isset || $tip[subclass]|isset}<li class="lootAndOrderArmoryTooltip__pair"><span>{if $tip[slot]|isset}{$tip[slot]}{/if}</span>{if $tip[subclass]|isset}<span>{$tip[subclass]}</span>{/if}</li>{/if}
			{if $tip[damage]|isset}<li class="lootAndOrderArmoryTooltip__pair"><span>{$tip[damage]}</span>{if $tip[speed]|isset}<span>{$tip[speed]}</span>{/if}</li>{/if}
			{if $tip[dps]|isset}<li>{$tip[dps]}</li>{/if}
			{if $tip[armor]|isset}<li>{$tip[armor]}</li>{/if}
		</ul>
	{/if}

	{if $tip[stats]|isset || $tip[enchantments]|isset || $tip[sockets]|isset || $tip[spells]|isset}
		<ul class="lootAndOrderArmoryTooltip__block">
			{if $tip[stats]|isset}{foreach from=$tip[stats] item=stat}<li{if $stat[negated]} class="lootAndOrderArmoryTooltip__dimmed"{elseif $stat[bonus]} class="lootAndOrderArmoryTooltip__bonus"{/if}>{$stat[text]}</li>{/foreach}{/if}
			{if $tip[enchantments]|isset}{foreach from=$tip[enchantments] item=enchantment}<li class="lootAndOrderArmoryTooltip__bonus">{$enchantment}</li>{/foreach}{/if}
			{if $tip[sockets]|isset}{foreach from=$tip[sockets] item=socket}<li>{$socket}</li>{/foreach}{/if}
			{if $tip[spells]|isset}{foreach from=$tip[spells] item=spell}<li class="lootAndOrderArmoryTooltip__bonus">{$spell}</li>{/foreach}{/if}
		</ul>
	{/if}

	{if $tip[set]|isset}
		<ul class="lootAndOrderArmoryTooltip__block">
			<li><strong>{$tip[set][name]}</strong></li>
			{foreach from=$tip[set][items] item=setItem}<li{if !$setItem[equipped]} class="lootAndOrderArmoryTooltip__dimmed"{/if}>{$setItem[name]}</li>{/foreach}
			{foreach from=$tip[set][effects] item=effect}<li class="{if $effect[active]}lootAndOrderArmoryTooltip__bonus{else}lootAndOrderArmoryTooltip__dimmed{/if}">{$effect[text]}</li>{/foreach}
		</ul>
	{/if}

	{if $slot[note]|isset}<p class="lootAndOrderArmoryTooltip__note">{$slot[note]}</p>{/if}

	{if $tip[description]|isset}<p class="lootAndOrderArmoryTooltip__description">„{$tip[description]}“</p>{/if}

	{if $tip[durability]|isset || $tip[requirements]|isset || $tip[sellPrice]|isset}
		<ul class="lootAndOrderArmoryTooltip__footer">
			{if $tip[durability]|isset}<li>{$tip[durability]}</li>{/if}
			{if $tip[requirements]|isset}{foreach from=$tip[requirements] item=requirement}<li>{$requirement}</li>{/foreach}{/if}
			{if $tip[sellPrice]|isset}<li>{if $tip[sellPrice][header] !== null}{$tip[sellPrice][header]} {/if}{if $tip[sellPrice][gold] !== null && $tip[sellPrice][gold] !== '0'}{$tip[sellPrice][gold]}&nbsp;{lang}wcf.lootandorder.armory.gold{/lang} {/if}{if $tip[sellPrice][silver] !== null && $tip[sellPrice][silver] !== '0'}{$tip[sellPrice][silver]}&nbsp;{lang}wcf.lootandorder.armory.silver{/lang} {/if}{if $tip[sellPrice][copper] !== null && $tip[sellPrice][copper] !== '0'}{$tip[sellPrice][copper]}&nbsp;{lang}wcf.lootandorder.armory.copper{/lang}{/if}</li>{/if}
		</ul>
	{/if}
</div>
