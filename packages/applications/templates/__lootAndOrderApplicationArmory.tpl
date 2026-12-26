{* Armory des Charakters einer Bewerbung (E17, ab 0.2.0) auf der Statusseite und der Detailseite der Gilde. Variablen aus
   ApplicationArmory::getTemplateVariables(); Ausrüstung und Werte über die Templates des Roster-Pakets (ab 0.8.3).
   Nach der Übernahme ins Benutzerkonto gibt es keine Armory mehr (E16). *}
{if !$application->isClaimed()}
	<section class="section lootAndOrderArmory lootAndOrderApplicationArmory">
		<header class="sectionHeader lootAndOrderApplicationArmory__header">
			{if $armoryAvatarUrl !== null}<span class="lootAndOrderArmory__avatar"><img src="{$armoryAvatarUrl}" alt="" width="64" height="64"></span>{/if}
			<div>
				<h2 class="sectionTitle">{lang}wcf.lootandorder.application.section.armory{/lang}</h2>
				<p class="sectionDescription">{lang}wcf.lootandorder.application.armory.description{/lang}</p>
			</div>
		</header>

		{if $armory === null}
			{if $armoryPending}
				<woltlab-core-notice type="info">{lang}wcf.lootandorder.application.armory.pending{/lang}</woltlab-core-notice>
			{elseif $armoryStatus === 'notConfigured'}
				<woltlab-core-notice type="info">{lang}wcf.lootandorder.armory.status.notConfigured{/lang}</woltlab-core-notice>
			{elseif $armoryStatus === 'error'}
				<woltlab-core-notice type="error">{lang}wcf.lootandorder.armory.status.error{/lang}</woltlab-core-notice>
			{elseif $armoryStatus === ''}
				<woltlab-core-notice type="info">{lang}wcf.lootandorder.application.armory.none{/lang}</woltlab-core-notice>
			{elseif $armoryLevel < $armoryMinLevel}
				<woltlab-core-notice type="info">{lang}wcf.lootandorder.application.armory.minLevel{/lang}</woltlab-core-notice>
			{else}
				<woltlab-core-notice type="info">{lang}wcf.lootandorder.application.armory.notFound{/lang}</woltlab-core-notice>
			{/if}
		{else}
			{if $armoryStatus !== 'ok'}
				<woltlab-core-notice type="warning">{lang time=$armoryLastFetch}wcf.lootandorder.armory.status.stale{/lang}</woltlab-core-notice>
			{/if}

			<ul class="lootAndOrderArmory__facts">
				{if $armory[profile][factionName] !== null}<li>{$armory[profile][factionName]}</li>{/if}
				{if $armory[profile][rulesetName] !== null}<li>{lang}wcf.lootandorder.armory.ruleset{/lang}: <strong>{$armory[profile][rulesetName]}</strong></li>{/if}
				{if $armory[profile][guildName] !== null}<li>{lang}wcf.lootandorder.character.guild{/lang}: <strong>{$armory[profile][guildName]}</strong></li>{/if}
				{if $armoryLastFetch}<li>{lang}wcf.lootandorder.armory.lastFetch{/lang}: {time time=$armoryLastFetch}</li>{/if}
			</ul>

			{include file='__lootAndOrderArmoryDoll'}
		{/if}
	</section>

	{if $armory !== null}
		{include file='__lootAndOrderArmoryPanels'}
	{/if}
{/if}
