{* Überblick der Gildenhalle (ab Roster 0.29.0, LootAndOrderGuildHallPage): eine Kachel je Reiter. Die Kacheln nutzen die Bausteine der
   Armory (lootAndOrderArmory__panel), damit der Stil „Loot & Order“ sie ohne eigene Regeln auf Pergament setzt. *}
{capture assign='contentDescription'}{lang}wcf.lootandorder.guildHall.membersOnly{/lang}{/capture}

{include file='__lootAndOrderGuildHallHeader'}

<div class="lootAndOrderArmory__panels lootAndOrderGuildHall lootAndOrderGuildHall--overview">
	<section class="section lootAndOrderArmory__panel lootAndOrderHallTile lootAndOrderHallTile--wide">
		<h2 class="sectionTitle">{lang}wcf.lootandorder.guildHall.tab.quests{/lang}</h2>
		{if $questDungeons|count || $questShared[quests] || $questWanted[quests]}
			<ul class="lootAndOrderHallTile__rows">
				{foreach from=$questDungeons item=questDungeon}
					<li>
						<span class="lootAndOrderHallTile__text">
							<strong>{if $questDungeon[names][0] !== ''}{$questDungeon[names][0]}{else}{lang}wcf.lootandorder.quests.noArea{/lang}{/if}</strong>
							<small>{lang quests=$questDungeon[quests] isDungeon=true mine=0}wcf.lootandorder.questBox.area{/lang}</small>
						</span>
						<ul class="lootAndOrderHallCharacters">{include file='__lootAndOrderGuildHallCharacters' hallCharacters=$questDungeon[characters] hallLimit=3 hallListID=''}</ul>
					</li>
				{/foreach}
				{if $questShared[quests]}
					{assign var=sharedAreas value=$questShared[names]|count}
					<li>
						<span class="lootAndOrderHallTile__text">
							<strong>{if $questShared[names][0] !== ''}{$questShared[names][0]}{else}{lang}wcf.lootandorder.quests.noArea{/lang}{/if}{if $sharedAreas > 1}{lang count=$sharedAreas-1}wcf.lootandorder.guildHall.overview.moreAreas{/lang}{/if}</strong>
							<small>{lang quests=$questShared[quests] isDungeon=false mine=0}wcf.lootandorder.questBox.area{/lang}</small>
						</span>
						<span>{lang count=$questShared[characters]|count}wcf.lootandorder.guildHall.overview.characters{/lang}</span>
					</li>
				{/if}
				{if $questWanted[quests]}
					<li>
						<span class="lootAndOrderHallTile__text">
							<strong>{lang}wcf.lootandorder.guildHall.wanted{/lang}</strong>
							<small>{lang quests=$questWanted[quests]}wcf.lootandorder.guildHall.overview.wanted{/lang}</small>
						</span>
						<span>{lang count=$questWanted[characters]|count}wcf.lootandorder.guildHall.overview.characters{/lang}</span>
					</li>
				{/if}
			</ul>
		{else}
			<p>{lang}wcf.lootandorder.guildHall.empty{/lang}</p>
		{/if}
		<p class="lootAndOrderHallTile__link"><a href="{$guildHallTabs[quests][link]}" class="button small">{lang}wcf.lootandorder.guildHall.overview.quests{/lang}</a></p>
	</section>

	<section class="section lootAndOrderArmory__panel lootAndOrderHallTile">
		<h2 class="sectionTitle">{lang}wcf.lootandorder.guildHall.tab.chronicle{/lang}</h2>
		{if $newestBoss !== null}
			<p><span class="lootAndOrderHallNumber">{#$bossCount}</span> {lang count=$bossCount}wcf.lootandorder.guildHall.overview.bosses{/lang}</p>
			<ul class="lootAndOrderHallTile__rows">
				<li>
					<span class="lootAndOrderHallTile__text">
						<strong>{lang boss=$newestBoss[name]}wcf.lootandorder.guildHall.overview.newest{/lang}</strong>
						<small>{if $newestBoss[dungeon] !== ''}{$newestBoss[dungeon]}, {/if}{if !$newestBoss[exact]}{lang}wcf.lootandorder.chronicle.until{/lang} {/if}<time datetime="{$newestBoss[isoDate]}">{$newestBoss[date]}</time></small>
					</span>
					<ul class="lootAndOrderHallCharacters">{include file='__lootAndOrderGuildHallCharacters' hallCharacters=$newestBoss[first] hallLimit=3 hallListID=''}</ul>
				</li>
			</ul>
		{else}
			<p>{lang}wcf.lootandorder.chronicle.empty{/lang}</p>
		{/if}
		<p class="lootAndOrderHallTile__link"><a href="{$guildHallTabs[chronicle][link]}" class="button small">{lang}wcf.lootandorder.guildHall.overview.chronicle{/lang}</a></p>
	</section>

	<section class="section lootAndOrderArmory__panel lootAndOrderHallTile">
		<h2 class="sectionTitle">{lang}wcf.lootandorder.guildHall.tab.fame{/lang}</h2>
		{if $fameRows|count}
			<dl class="plain lootAndOrderHallSums lootAndOrderHallSums--small">
				{foreach from=$fameRows item=fameRow}
					<div>
						<dt>{lang}wcf.lootandorder.statistic.{$fameRow[key]}{/lang}</dt>
						<dd class="lootAndOrderHallNumber">{#$fameRow[sum]}</dd>
					</div>
				{/foreach}
			</dl>
		{else}
			<p>{lang}wcf.lootandorder.fame.empty{/lang}</p>
		{/if}
		<p class="lootAndOrderHallTile__link"><a href="{$guildHallTabs[fame][link]}" class="button small">{lang}wcf.lootandorder.guildHall.overview.fame{/lang}</a></p>
	</section>

	<section class="section lootAndOrderArmory__panel lootAndOrderHallTile lootAndOrderHallTile--wide">
		<h2 class="sectionTitle">{lang}wcf.lootandorder.guildHall.tab.workbench{/lang}</h2>
		{if $marketState === null}
			<p>{lang}wcf.lootandorder.workbench.noData{/lang}</p>
		{else}
			<p><span class="lootAndOrderHallNumber">{#$workbenchCount}</span> {lang count=$workbenchCount minOffers=$workbenchMinOffers}wcf.lootandorder.guildHall.overview.worthwhile{/lang}</p>
			{if $workbenchRecipes|count}
				<ul class="lootAndOrderHallTile__rows">
					{foreach from=$workbenchRecipes item=workbenchEntry}
						<li>
							<span class="lootAndOrderMarketItem">
								<span class="lootAndOrderArmory__icon{if $workbenchEntry[recipe]->getIconUrl() === null} lootAndOrderArmory__icon--empty{elseif $workbenchEntry[recipe]->getQuality()} lootAndOrderArmory__icon--{$workbenchEntry[recipe]->getQuality()}{/if}" aria-hidden="true">{if $workbenchEntry[recipe]->getIconUrl() !== null}<img src="{$workbenchEntry[recipe]->getIconUrl()}" alt="" width="40" height="40" loading="lazy">{/if}</span>
								<span class="lootAndOrderHallTile__text">
									<strong>{$workbenchEntry[recipe]->craftedItemName}</strong>
									<small>{lang}wcf.lootandorder.workbench.material{/lang} {unsafe:$workbenchEntry[materialCost]}, {lang}wcf.lootandorder.guildHall.overview.offeredFrom{/lang} {unsafe:$workbenchEntry[marketPrice]}</small>
								</span>
							</span>
							{unsafe:$workbenchEntry[difference]}
						</li>
					{/foreach}
				</ul>
			{/if}
			{include file='__lootAndOrderMarketState'}
		{/if}
		<p class="lootAndOrderHallTile__link"><a href="{$guildHallTabs[workbench][link]}" class="button small">{lang}wcf.lootandorder.workbench.link{/lang}</a></p>
	</section>

	<section class="section lootAndOrderArmory__panel lootAndOrderHallTile lootAndOrderHallTile--wide">
		<h2 class="sectionTitle">{lang}wcf.lootandorder.guildHall.tab.raid{/lang}</h2>
		{if $raidHasEntries}
			<h3 class="lootAndOrderReadiness__tileTitle">{lang}wcf.lootandorder.readiness.attunement{/lang}</h3>
			{include file='__lootAndOrderReadinessCount'}
		{else}
			{include file='__lootAndOrderReadinessNearest'}
		{/if}
		<p class="lootAndOrderHallTile__link"><a href="{$guildHallTabs[raid][link]}" class="button small">{lang}wcf.lootandorder.guildHall.overview.raid{/lang}</a></p>
	</section>
</div>

{include file='footer'}
