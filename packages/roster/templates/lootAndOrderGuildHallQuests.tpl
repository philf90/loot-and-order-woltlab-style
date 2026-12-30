{* Reiter „Quest-Gefährten“ der Gildenhalle (LootAndOrderGuildHallQuestsPage; bis 0.28.1 lootAndOrderGuildHall). Die Abschnitte nutzen die Bausteine der Armory
   (lootAndOrderArmory__panel), damit der Stil „Loot & Order“ sie ohne eigene Regeln auf Pergament setzt. *}
{capture assign='contentDescription'}{if $lastQuestUpdate}{lang}wcf.lootandorder.guildHall.lastUpdate{/lang} {time time=$lastQuestUpdate}{/if}{/capture}

{include file='__lootAndOrderGuildHallHeader'}

<div class="section lootAndOrderGuildHall__intro">
	<p>{lang maxLoginDays=$maxLoginDays}wcf.lootandorder.guildHall.description{/lang}</p>
	{if $onlyMine}
		<a href="{link controller='LootAndOrderGuildHallQuests'}{/link}" class="button">{lang}wcf.lootandorder.guildHall.showAll{/lang}</a>
	{elseif $companions[hasOwn]}
		<a href="{link controller='LootAndOrderGuildHallQuests'}onlyMine=1{/link}" class="button">{lang}wcf.lootandorder.guildHall.onlyMine{/lang}</a>
	{/if}
</div>

{if !$lastQuestUpdate}
	<woltlab-core-notice type="info">{lang}wcf.lootandorder.guildHall.noData{/lang}</woltlab-core-notice>
{elseif !$companions[sharedQuests] && !$companions[wanted]|count}
	<woltlab-core-notice type="info">{if $onlyMine}{lang}wcf.lootandorder.guildHall.emptyMine{/lang}{else}{lang}wcf.lootandorder.guildHall.empty{/lang}{/if}</woltlab-core-notice>
{else}
	<div class="lootAndOrderArmory__panels lootAndOrderGuildHall">
		{if $companionMap|isset && $companionMap|count}{include file='__lootAndOrderCompanionMap'}{/if}
		{if $companions[dungeons]|count}
			<section class="section lootAndOrderArmory__panel">
				<h2 class="sectionTitle">{lang}wcf.lootandorder.guildHall.dungeons{/lang}</h2>
				<p>{lang}wcf.lootandorder.guildHall.dungeons.description{/lang}</p>
				{include file='__lootAndOrderQuestAreas' questAreas=$companions[dungeons] questListID='dungeons'}
			</section>
		{/if}
		{if $companions[shared]|count}
			<section class="section lootAndOrderArmory__panel">
				<h2 class="sectionTitle">{lang}wcf.lootandorder.guildHall.shared{/lang}</h2>
				{include file='__lootAndOrderQuestAreas' questAreas=$companions[shared] questListID='shared'}
			</section>
		{/if}
		{if $companions[wanted]|count}
			<section class="section lootAndOrderArmory__panel">
				<h2 class="sectionTitle">{lang}wcf.lootandorder.guildHall.wanted{/lang}</h2>
				<p>{lang}wcf.lootandorder.guildHall.wanted.description{/lang}</p>
				{include file='__lootAndOrderQuestAreas' questAreas=$companions[wanted] questListID='wanted'}
			</section>
		{/if}
	</div>
{/if}

{include file='__lootAndOrderMoreScript'}

{include file='footer'}
