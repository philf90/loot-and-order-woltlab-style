{* Karte der Gefährten oben auf dem Reiter „Quest-Gefährten“ (ab Roster 0.37.0): je Zone eine Karte mit nummerierten Markierungen, daneben die
   Quests dazu. Erwartet $companionMap (LootAndOrderGuildHallQuestsPage::getCompanionMap()), $maxZones, $maxCharacters und $mapSource. Zonen und große
   Karte schaltet js/lootandorder/zoneMap.js; das Bild einer ausgeblendeten Zone lädt erst mit der Auswahl (loading="lazy"). *}
<section class="section lootAndOrderArmory__panel lootAndOrderCompanionMap">
	<h2 class="sectionTitle">{lang}wcf.lootandorder.guildHall.map{/lang}</h2>
	{if $companionMap|count > 1}
		<div class="lootAndOrderCompanionMap__zones" role="group" aria-label="{lang}wcf.lootandorder.guildHall.map.zones{/lang}">
			{foreach from=$companionMap key=zoneIndex item=companionZone}
				<button type="button" class="lootAndOrderCompanionMap__zone" data-companion-zone="{$zoneIndex}" aria-pressed="{if $zoneIndex === 0}true{else}false{/if}"{if $zoneIndex >= $maxZones} data-more="companionZones" hidden{/if}>{$companionZone[name]} <small>{#$companionZone[quests]|count}</small></button>
			{/foreach}
			{if $companionMap|count > $maxZones}
				{assign var=moreZones value=$companionMap|count}
				<button type="button" class="lootAndOrderCompanionMap__zone lootAndOrderMore" aria-expanded="false" data-more-target="companionZones" data-less="{lang}wcf.lootandorder.more.less{/lang}">{lang count=$moreZones-$maxZones}wcf.lootandorder.guildHall.map.moreZones{/lang}</button>
			{/if}
		</div>
	{/if}
	{foreach from=$companionMap key=zoneIndex item=companionZone}
		<div class="lootAndOrderCompanionMap__panel" data-companion-panel="{$zoneIndex}"{if $zoneIndex !== 0} hidden{/if}>
			<div>
				<div class="lootAndOrderZoneMap">
					<img src="{$companionZone[url]}" alt="" width="1002" height="668" loading="lazy">
					<button type="button" class="lootAndOrderZoneMap__open" data-zone-map="{$companionZone[name]}" aria-haspopup="dialog" aria-label="{lang}wcf.lootandorder.quest.map.enlarge{/lang}: {$companionZone[name]}"><span class="lootAndOrderZoneMap__icon">{icon name='expand'}</span></button>
					{foreach from=$companionZone[dots] item=companionDot}<span class="lootAndOrderZoneMap__dot lootAndOrderZoneMap__dot--{$companionDot[kind]}" style="left: {$companionDot[x]}%; top: {$companionDot[y]}%"></span>{/foreach}
					{foreach from=$companionZone[pins] item=companionPin}{assign var=companionKind value=$companionPin[kind]}<span class="lootAndOrderZoneMap__pin lootAndOrderZoneMap__pin--{$companionKind}" style="--x: {$companionPin[x]}%; --y: {$companionPin[y]}%; --narrow-x: {$companionPin[narrowX]}%; --narrow-y: {$companionPin[narrowY]}%">{foreach from=$companionPin[numbers] item=companionNumber}<a href="#companion-{$companionZone[map]}-{$companionNumber}" aria-label="{lang}wcf.lootandorder.guildHall.map.pin{/lang}, {lang}wcf.lootandorder.quest.place.{$companionKind}{/lang}">{$companionNumber}</a>{/foreach}{if $companionKind !== 'goal'}<span aria-hidden="true">{if $companionKind === 'start'}!{else}?{/if}</span>{/if}</span>{/foreach}
					<small class="lootAndOrderZoneMap__copyright">© Blizzard Entertainment</small>
				</div>
				<ul class="lootAndOrderCompanionMap__legend">
					{foreach from=$companionZone[kinds] item=companionKind}<li><span class="lootAndOrderZoneMap__sign lootAndOrderZoneMap__sign--{$companionKind}" aria-hidden="true">{if $companionKind === 'goal'}1{elseif $companionKind === 'end'}1 ?{else}1 !{/if}</span> <span>{lang}wcf.lootandorder.guildHall.map.legend.{$companionKind}{/lang}</span></li>{/foreach}
				</ul>
			</div>
			<ol class="lootAndOrderCompanionMap__quests">
				{foreach from=$companionZone[quests] item=companionQuest}
					{assign var=companionPlaces value=$companionQuest[quest]->getPlaces()}
					<li id="companion-{$companionZone[map]}-{$companionQuest[number]}" tabindex="-1">
						<span class="lootAndOrderCompanionMap__number">{$companionQuest[number]}</span>
						<div>
							<p class="lootAndOrderQuests__title">{include file='__lootAndOrderQuest' linkedQuest=$companionQuest[quest]}{if $companionQuest[typeName] !== ''} <span class="badge">{$companionQuest[typeName]}</span>{/if}</p>
							<p>{foreach from=$companionQuest[characters] item=companionEntry name=companionCharacters}{if $tpl[foreach][companionCharacters][iteration] <= $maxCharacters}{if !$tpl[foreach][companionCharacters][first]}, {/if}<a href="{$companionEntry[character]->getLink()}">{$companionEntry[character]->getTitle()}</a>{/if}{/foreach}{if $companionQuest[characters]|count > $maxCharacters}{assign var=moreCharacters value=$companionQuest[characters]|count} {lang count=$moreCharacters-$maxCharacters}wcf.lootandorder.guildHall.map.moreCharacters{/lang}{/if}</p>
							{if $companionQuest[goals] !== ''}<p>{lang}wcf.lootandorder.quest.place.goal{/lang}: {$companionQuest[goals]}</p>{/if}
							{if $companionQuest[hasStart] && $companionPlaces[start]|isset}<p>{lang}wcf.lootandorder.quest.place.start{/lang}: {$companionPlaces[start][name]}{foreach from=$companionPlaces[start][spots] item=companionSpot} · {$companionSpot}{/foreach}</p>{/if}
							{if $companionPlaces[end]|isset}<p>{lang}wcf.lootandorder.quest.place.end{/lang}: {$companionPlaces[end][name]}{foreach from=$companionPlaces[end][spots] item=companionSpot} · {$companionSpot}{/foreach}</p>{/if}
						</div>
					</li>
				{/foreach}
			</ol>
		</div>
	{/foreach}
	<p class="lootAndOrderCompanionMap__source">{lang}wcf.lootandorder.guildHall.map.source{/lang} · {lang}wcf.lootandorder.quest.map.copyright{/lang}</p>
</section>
