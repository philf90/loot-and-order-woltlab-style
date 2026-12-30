{* Karte einer Zone mit Punkten im Beitrag (BBCode `karte`, ab Roster 0.37.0); erwartet $placeMapZone, $placeMapUrl, $placeMapSourceName und $placeMapSpots
   (PlaceMap::parse(), dazu label und url). Der erste Punkt ist der wichtigste. Große Karte: js/lootandorder/zoneMap.js. *}
<div class="lootAndOrderPlaceMap">
	<div class="lootAndOrderZoneMap">
		<img src="{$placeMapUrl}" alt="" width="1002" height="668" loading="lazy">
		<button type="button" class="lootAndOrderZoneMap__open" data-zone-map="{$placeMapZone}" aria-haspopup="dialog" aria-label="{lang}wcf.lootandorder.quest.map.enlarge{/lang}: {$placeMapZone}"><span class="lootAndOrderZoneMap__icon">{icon name='expand'}</span></button>
		{foreach from=$placeMapSpots key=placeIndex item=placeSpot}<span class="lootAndOrderZoneMap__spot{if $placeIndex > 0} lootAndOrderZoneMap__spot--minor{/if}" style="left: {$placeSpot[x]}%; top: {$placeSpot[y]}%" aria-hidden="true"></span>{if $placeSpot[name] !== ''}<span class="lootAndOrderZoneMap__label lootAndOrderZoneMap__label--{$placeSpot[side]}" style="--x: {$placeSpot[x]}%; top: {$placeSpot[y]}%" aria-hidden="true">{$placeSpot[name]}</span>{/if}{/foreach}
		<small class="lootAndOrderZoneMap__copyright">© Blizzard Entertainment</small>
	</div>
	<div class="lootAndOrderPlaceMap__info">
		<p class="lootAndOrderPlaceMap__zone">{$placeMapZone}</p>
		<ul>
			{foreach from=$placeMapSpots item=placeSpot}
				<li>{if $placeSpot[name] !== ''}<span>{$placeSpot[name]}</span>{/if}<strong>{$placeSpot[label]}</strong><a href="{$placeSpot[url]}" class="externalURL" rel="nofollow noopener"{if EXTERNAL_LINK_TARGET_BLANK} target="_blank"{/if}>{lang}wcf.lootandorder.quest.map.open{/lang}</a></li>
			{/foreach}
		</ul>
	</div>
</div>
