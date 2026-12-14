{include file='header' pageTitle='wcf.acp.lootandorder.raid.list'}

<header class="contentHeader">
	<div class="contentHeaderTitle">
		<h1 class="contentTitle">{lang}wcf.acp.lootandorder.raid.list{/lang}</h1>
		<p class="contentHeaderDescription">{lang}wcf.acp.lootandorder.raid.list.description{/lang}</p>
	</div>

	<nav class="contentHeaderNavigation">
		<ul>
			<li><a href="{link controller='LootAndOrderRaidAdd'}{/link}" class="button">{icon name='plus'} <span>{lang}wcf.acp.lootandorder.raid.add{/lang}</span></a></li>
			{event name='contentHeaderNavigation'}
		</ul>
	</nav>
</header>

{if !$calendarAvailable}
	<woltlab-core-notice type="error">{lang}wcf.acp.lootandorder.raid.calendarUnavailable{/lang}</woltlab-core-notice>
{/if}

<div class="section">
	{unsafe:$gridView->render()}
</div>

{include file='footer'}
