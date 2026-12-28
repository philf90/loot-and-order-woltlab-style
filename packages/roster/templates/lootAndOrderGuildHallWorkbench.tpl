{* Reiter „Werkbank“ der Gildenhalle (ab Roster 0.30.0, LootAndOrderGuildHallWorkbenchPage). Die Zeilen setzt der Stil „Loot & Order“ ab
   1.1.9 über .lootAndOrderWorkbench auf Pergament; ohne ihn sehen sie aus wie im Rezept-Verzeichnis. Ab 0.31.0 Suchfeld, Ansicht
   „Auktionshaus“ und der Hinweis zu den Preisen über der Liste statt darunter. *}
{capture assign='contentDescription'}{lang}wcf.lootandorder.guildHall.membersOnly{/lang}{/capture}

{include file='__lootAndOrderGuildHallHeader'}

<div class="section lootAndOrderWorkbench">
	{if $marketState === null}
		<woltlab-core-notice type="info">{lang}wcf.lootandorder.workbench.noData{/lang}</woltlab-core-notice>
	{else}
		<form method="post" action="{link controller='LootAndOrderGuildHallWorkbench'}{/link}" class="lootAndOrderWorkbench__search" role="search" aria-label="{lang}wcf.lootandorder.workbench.search{/lang}">
			<input type="search" name="itemSearch" value="{$itemSearch}" class="long" maxlength="191" placeholder="{lang}wcf.lootandorder.workbench.search{/lang}" aria-label="{lang}wcf.lootandorder.workbench.search{/lang}" autocomplete="off">
			<button type="submit" class="button buttonPrimary">{lang}wcf.lootandorder.workbench.search.submit{/lang}</button>
			{csrfToken}
		</form>

		<nav class="lootAndOrderWorkbench__views" aria-label="{lang}wcf.lootandorder.workbench.views{/lang}">
			<ul>
				{foreach from=$workbenchViews key=workbenchViewName item=workbenchViewLink}
					<li><a href="{$workbenchViewLink}" class="button{if $workbenchViewName === $workbenchView} buttonPrimary{/if}"{if $workbenchViewName === $workbenchView} aria-current="page"{/if}>{lang}wcf.lootandorder.workbench.view.{$workbenchViewName}{/lang}</a></li>
				{/foreach}
			</ul>
		</nav>

		<div class="lootAndOrderWorkbench__hint">
			<p>
				{if $itemSearch !== ''}<strong>{lang count=$gridView->countRows()}wcf.lootandorder.workbench.hits{/lang}</strong>{/if}
				{if $marketState[houseName] !== ''}{$marketState[houseName]}.{/if}
				{lang}wcf.lootandorder.workbench.dataTime{/lang} {time time=$marketState[time]}.
				{if $marketState[isStale]}<strong>{lang}wcf.lootandorder.workbench.stale{/lang}</strong>{/if}
				{lang}wcf.lootandorder.workbench.hint.{$workbenchView}{/lang}
			</p>
			{if $itemCounts !== null && $itemCounts[pending]}<p>{lang}wcf.lootandorder.workbench.pending{/lang}</p>{/if}
			<details>
				<summary>{lang}wcf.lootandorder.workbench.explain{/lang}</summary>
				<ul>
					{if $workbenchView === 'worthwhile' || $workbenchView === 'all'}<li>{lang}wcf.lootandorder.workbench.explain.recipes{/lang}</li>{/if}
					{if $workbenchView === 'all'}<li>{lang}wcf.lootandorder.workbench.explain.missing{/lang}</li>{/if}
					<li>{lang}wcf.lootandorder.workbench.explain.offer{/lang}</li>
					<li>{lang}wcf.lootandorder.workbench.explain.time{/lang}</li>
					{if $workbenchView === 'auctions'}
						<li>{lang}wcf.lootandorder.workbench.explain.variants{/lang}</li>
						<li>{lang}wcf.lootandorder.workbench.explain.names{/lang}</li>
					{/if}
					<li>{lang}wcf.lootandorder.workbench.explain.vendors{/lang}</li>
				</ul>
			</details>
		</div>

		{unsafe:$gridView->render()}

		{if $__wcf->session->getPermission('user.lootandorder.canViewRoster')}<p class="lootAndOrderWorkbench__notes"><a href="{link controller='LootAndOrderRecipeList'}{/link}">{lang}wcf.lootandorder.workbench.recipes{/lang}</a></p>{/if}
	{/if}
</div>

{include file='__lootAndOrderRecipeTooltipScript'}

{include file='footer'}
