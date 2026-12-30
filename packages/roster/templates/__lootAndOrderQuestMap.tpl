{* Ausschnitt einer Karte im Quest-Tooltip (ab Roster 0.36.0); erwartet $mapCrop (QuestMapView::Crop) und $mapKinds („start“, „end“ oder „both“).
   Ein Klick öffnet die große Karte aus __lootAndOrderQuestMaps, siehe js/lootandorder/itemTooltip.js. *}
<button type="button" class="lootAndOrderQuestMap lootAndOrderQuestMap--{$mapCrop[size]}" data-quest-map="{$mapCrop[large]}" aria-haspopup="dialog" aria-label="{lang}wcf.lootandorder.quest.map.enlarge{/lang}: {lang}wcf.lootandorder.quest.map.{$mapKinds}{/lang}, {$mapCrop[zone]}" style="--x: {$mapCrop[x]}; --y: {$mapCrop[y]}">
	<span class="lootAndOrderQuestMap__area">
		<img src="{$mapCrop[url]}" alt="" width="1002" height="668">
		{foreach from=$mapCrop[markers] item=mapMarker}{include file='__lootAndOrderQuestMapMarker'}{/foreach}
	</span>
	<span class="lootAndOrderQuestMap__zone">{$mapCrop[zone]}</span>
	<span class="lootAndOrderQuestMap__enlarge">{icon name='expand'}</span>
</button>
