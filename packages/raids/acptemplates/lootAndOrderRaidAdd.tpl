{include file='header' pageTitle='wcf.acp.lootandorder.raid.'|concat:$action}

<header class="contentHeader">
	<div class="contentHeaderTitle">
		<h1 class="contentTitle">{lang}wcf.acp.lootandorder.raid.{$action}{/lang}</h1>
	</div>

	<nav class="contentHeaderNavigation">
		<ul>
			{if $action == 'edit'}
				<li>
					{unsafe:$interactionContextMenu->render()}
				</li>
			{/if}
			<li><a href="{link controller='LootAndOrderRaidList'}{/link}" class="button">{icon name='list'} <span>{lang}wcf.acp.lootandorder.raid.list{/lang}</span></a></li>
			{event name='contentHeaderNavigation'}
		</ul>
	</nav>
</header>

{unsafe:$form->getHtml()}

{include file='footer'}
