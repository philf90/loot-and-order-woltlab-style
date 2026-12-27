{include file='header'}

{if $noCharacters}
	<woltlab-core-notice type="warning">{lang}wcf.lootandorder.application.noCharacters{/lang}</woltlab-core-notice>
{/if}

{if $guildMemberOptions}
	{include file='__lootAndOrderApplicationGuildMembers'}
{/if}

{if $ownApplication}
	<woltlab-core-notice type="info">{lang}wcf.lootandorder.application.ownApplication{/lang} <a href="{link controller='LootAndOrderApplicationStatus'}{/link}">{lang}wcf.lootandorder.application.ownApplication.link{/lang}</a></woltlab-core-notice>
{/if}

{if $isConfigured && $nextApplicationTime}
	<woltlab-core-notice type="warning">{lang}wcf.lootandorder.application.error.limit{/lang} {lang}wcf.lootandorder.application.error.limit.existing{/lang}</woltlab-core-notice>
{/if}

<section class="section lootAndOrderApplicationApply">
	<header class="sectionHeader">
		<h2 class="sectionTitle">{lang}wcf.lootandorder.application.apply.title{/lang}</h2>
	</header>

	<div class="htmlContent">
		<p>{lang}wcf.lootandorder.application.apply.description{/lang}</p>
		{include file='__lootAndOrderApplicationNotice'}
	</div>

	{if !$isConfigured}
		<woltlab-core-notice type="info">{lang}wcf.lootandorder.application.notConfigured{/lang}</woltlab-core-notice>
	{else}
		<div class="formSubmit">
			<a href="{link controller='LootAndOrderApplicationAuth'}{/link}" class="button buttonPrimary">{icon size=24 name='battle-net' type='brand'} <span>{lang}wcf.lootandorder.application.apply.login{/lang}</span></a>
		</div>
	{/if}
</section>

{include file='footer'}
