{* Kopf der Seiten der Gildenhalle (ab Roster 0.29.0): gleiche Überschrift auf jedem Reiter, der Name des Reiters steht im
   Fenstertitel. guildHallTabs aus AbstractLootAndOrderGuildHallPage; contentDescription setzt die Seite vorher. Schmale
   Fenster blättern die Reiter seitlich (Core), das Skript holt den aktiven in den sichtbaren Bereich. *}
{capture assign='contentTitle'}{lang}wcf.lootandorder.guildHall.title{/lang}{/capture}

{include file='header'}

<nav class="tabMenu lootAndOrderGuildHall__tabs" aria-label="{lang}wcf.lootandorder.guildHall.title{/lang}">
	<ul>
		{foreach from=$guildHallTabs key=guildHallTabName item=guildHallTab}
			<li{if $guildHallTab[active]} class="active"{/if}><a href="{$guildHallTab[link]}"{if $guildHallTab[active]} aria-current="page"{/if}>{lang}wcf.lootandorder.guildHall.tab.{$guildHallTabName}{/lang}</a></li>
		{/foreach}
	</ul>
</nav>
<script data-relocate="true">
	(() => {
		const list = document.querySelector(".lootAndOrderGuildHall__tabs > ul");
		const active = list.querySelector(".active");
		list.scrollLeft += active.getBoundingClientRect().left - list.getBoundingClientRect().left - 15;
	})();
</script>
