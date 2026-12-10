{* Ein Ausrüstungsplatz der Armory (Roster 0.8.0); erwartet $slot und $side (left, right, bottom) *}
{if $slot[item] !== null}
	<button type="button" class="lootAndOrderArmory__slot lootAndOrderArmory__slot--{$side}" data-armory-tooltip="lootAndOrderArmoryTip-{$slot[id]}" aria-haspopup="dialog">
		<span class="lootAndOrderArmory__icon lootAndOrderArmory__icon--{if $slot[quality]}{$slot[quality]}{else}none{/if}">
			{if $slot[iconUrl] !== null}<img src="{$slot[iconUrl]}" alt="" width="40" height="40" loading="lazy">{/if}
			{if $slot[item][tooltip][emptySockets]|isset}<span class="lootAndOrderArmory__socket" title="{lang}wcf.lootandorder.armory.emptySocket{/lang}"></span>{/if}
		</span>
		<span class="lootAndOrderArmory__slotText">
			<span class="lootAndOrderArmory__itemName">{if $slot[item][name] !== null}{$slot[item][name]}{else}{$slot[label]}{/if}</span>
			<span class="lootAndOrderArmory__slotName">{$slot[label]}</span>
		</span>
	</button>
	<template id="lootAndOrderArmoryTip-{$slot[id]}">{include file='__lootAndOrderArmoryTooltip'}</template>
{else}
	<div class="lootAndOrderArmory__slot lootAndOrderArmory__slot--{$side} lootAndOrderArmory__slot--empty">
		<span class="lootAndOrderArmory__icon lootAndOrderArmory__icon--empty" aria-hidden="true"></span>
		<span class="lootAndOrderArmory__slotText">
			<span class="lootAndOrderArmory__itemName">{lang}wcf.lootandorder.armory.emptySlot{/lang}</span>
			<span class="lootAndOrderArmory__slotName">{$slot[label]}</span>
		</span>
	</div>
{/if}
