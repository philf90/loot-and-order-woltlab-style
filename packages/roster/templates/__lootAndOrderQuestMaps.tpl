{* Große Karten einer Quest für den Dialog (ab Roster 0.36.0), je Zone ein Reiter; erwartet $questMap (Quest::getMapView()), $questPlaces und
   $linkedQuest. Reiter schaltet js/lootandorder/itemTooltip.js. *}
<template class="lootAndOrderQuestMaps__template">
	<div class="lootAndOrderQuestMaps">
		{if $questMap[large]|count > 1}
			<div class="lootAndOrderQuestMaps__tabs" role="tablist" aria-label="{lang}wcf.lootandorder.quest.map.tabs{/lang}">
				{foreach from=$questMap[large] key=mapIndex item=largeMap}<button type="button" role="tab" id="lootAndOrderQuestMapTab{$linkedQuest->questID}-{$mapIndex}" aria-controls="lootAndOrderQuestMap{$linkedQuest->questID}-{$mapIndex}" aria-selected="{if $mapIndex === 0}true{else}false{/if}" tabindex="{if $mapIndex === 0}0{else}-1{/if}">{lang}wcf.lootandorder.quest.map.{$largeMap[kinds]}{/lang} · {$largeMap[zone]}</button>{/foreach}
			</div>
		{/if}
		{foreach from=$questMap[large] key=mapIndex item=largeMap}
			<div class="lootAndOrderQuestMaps__panel" id="lootAndOrderQuestMap{$linkedQuest->questID}-{$mapIndex}"{if $questMap[large]|count > 1} role="tabpanel" aria-labelledby="lootAndOrderQuestMapTab{$linkedQuest->questID}-{$mapIndex}"{/if}{if $mapIndex !== 0} hidden{/if}>
				<div class="lootAndOrderQuestMap lootAndOrderQuestMap--large">
					<span class="lootAndOrderQuestMap__area">
						<img src="{$largeMap[url]}" alt="{lang}wcf.lootandorder.quest.map.alt{/lang}" width="1002" height="668" loading="lazy">
						{foreach from=$largeMap[markers] item=mapMarker}{include file='__lootAndOrderQuestMapMarker'}{/foreach}
					</span>
					<small class="lootAndOrderQuestMap__copyright">© Blizzard Entertainment</small>
				</div>
				<ul class="lootAndOrderQuestMaps__places">
					{foreach from=$largeMap[places] item=mapPlace}
						{assign var=mapPlaceKind value=$mapPlace[kind]}
						{assign var=mapPlaceIndex value=$mapPlace[index]}
						<li><span class="lootAndOrderQuestMaps__kind">{lang}wcf.lootandorder.quest.place.{$mapPlaceKind}{/lang}</span> <strong>{$questPlaces[$mapPlaceKind][name]}</strong> <span>{$questPlaces[$mapPlaceKind][spots][$mapPlaceIndex]}</span>{if $questPlaces[$mapPlaceKind][urls][$mapPlaceIndex]|isset} <a href="{$questPlaces[$mapPlaceKind][urls][$mapPlaceIndex]}" class="externalURL" rel="nofollow noopener"{if EXTERNAL_LINK_TARGET_BLANK} target="_blank"{/if}>{lang}wcf.lootandorder.quest.map.open{/lang}</a>{/if}</li>
					{/foreach}
				</ul>
			</div>
		{/foreach}
	</div>
</template>
