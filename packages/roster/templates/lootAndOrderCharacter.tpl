{* Armory eines Charakters (Roster 0.8.0), Aufbau nach der Karte „WoW Arsenal“ von HA-WOW; Daten: LootAndOrderCharacterPage.
   Ausrüstung und Werte seit 0.8.3 in __lootAndOrderArmoryDoll und __lootAndOrderArmoryPanels (auch im Bewerbungspaket).
   Seit 0.9.0 im Kopf Volks- und Klassen-Symbol sowie Rolle und Spezialisierung des Besitzers, ab 0.20.0 mit Symbol
   der Spezialisierung. *}
{capture assign='pageTitle'}{$character->getTitle()} – {lang}wcf.lootandorder.armory{/lang}{/capture}

{capture assign='contentHeader'}
	<header class="contentHeader lootAndOrderArmory__header">
		<div class="contentHeaderIcon">
			<span class="lootAndOrderArmory__avatar">{if $avatarUrl !== null}<img src="{$avatarUrl}" alt="" width="64" height="64">{/if}</span>
		</div>

		<div class="contentHeaderTitle">
			<h1 class="contentTitle">{$character->getTitle()}{unsafe:$character->getRankBadgeHtml()}</h1>
			<ul class="inlineList contentHeaderMetaData">
				<li>{lang}wcf.lootandorder.armory.gameVersion{/lang}</li>
				{if $character->level}<li{if $character->isMaxLevel()} class="lootAndOrderMaxLevel" title="{lang}wcf.lootandorder.character.maxLevel{/lang}"{/if}>{lang level=$character->level}wcf.lootandorder.armory.level{/lang}</li>{/if}
				{if $character->getRaceName() !== ''}<li class="lootAndOrderGameIconText">{include file='__lootAndOrderGameIcons' gameIconUrl=$raceIconUrl gameIconTitle=$character->getRaceName()}{$character->getRaceName()}</li>{/if}
				{if $character->getClassName() !== ''}<li class="lootAndOrderGameIconText">{include file='__lootAndOrderGameIcons' gameIconUrl=$classIconUrl gameIconTitle=$character->getClassName()}{$character->getClassName()}</li>{/if}
				{if $character->getRole() !== null || $character->getSpecializationName() !== ''}<li class="lootAndOrderGameIconText">{include file='__lootAndOrderRoleText' role=$character->getRole() roleLabel=$character->getRoleLabel() specialization=$character->getSpecializationName() specializationIconUrl=$character->getSpecializationIconUrl()}</li>{/if}
			</ul>
		</div>
	</header>
{/capture}

{include file='header'}

{if $armory === null}
	{if $armoryStatus === 'notConfigured'}
		<woltlab-core-notice type="info">{lang}wcf.lootandorder.armory.status.notConfigured{/lang}</woltlab-core-notice>
	{elseif $armoryStatus === 'busy'}
		<woltlab-core-notice type="info">{lang}wcf.lootandorder.armory.status.busy{/lang}</woltlab-core-notice>
	{elseif $armoryStatus === 'error' || $armoryStatus === 'throttled'}
		<woltlab-core-notice type="error">{lang}wcf.lootandorder.armory.status.error{/lang}</woltlab-core-notice>
	{else}
		<woltlab-core-notice type="info">{lang}wcf.lootandorder.armory.status.notFound{/lang}</woltlab-core-notice>
	{/if}
{elseif $armoryStatus !== 'ok'}
	<woltlab-core-notice type="warning">{lang time=$armoryLastFetch}wcf.lootandorder.armory.status.stale{/lang}</woltlab-core-notice>
{/if}

<div class="section lootAndOrderArmory">
	<ul class="lootAndOrderArmory__facts">
		{if $armory !== null && $armory[profile][factionName] !== null}<li>{$armory[profile][factionName]}</li>{/if}
		{if $armory !== null && $armory[profile][rulesetName] !== null}<li>{lang}wcf.lootandorder.armory.ruleset{/lang}: <strong>{$armory[profile][rulesetName]}</strong></li>{/if}
		<li>{lang}wcf.lootandorder.character.guild{/lang}: <strong>{if $character->isInGuild()}{if $armory !== null && $armory[profile][guildName] !== null}{$armory[profile][guildName]} · {/if}{$character->getGuildRankLabel()}{elseif !$guildSynced}{lang}wcf.lootandorder.character.guildUnknown{/lang}{else}{lang}wcf.lootandorder.character.notInGuild{/lang}{/if}</strong></li>
		{if $owner !== null}<li>{lang}wcf.lootandorder.character.player{/lang}: {user object=$owner}</li>{/if}
		{if $armoryLastFetch}<li>{lang}wcf.lootandorder.armory.lastFetch{/lang}: {time time=$armoryLastFetch}</li>{/if}
	</ul>

	{include file='__lootAndOrderArmoryDoll' armoryName=$character->getTitle() armoryLevel=$character->level}
</div>

{include file='__lootAndOrderArmoryPanels'}

{include file='footer'}
