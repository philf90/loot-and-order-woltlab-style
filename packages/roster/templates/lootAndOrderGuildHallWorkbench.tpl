{* Reiter „Werkbank“ der Gildenhalle (ab Roster 0.30.0, LootAndOrderGuildHallWorkbenchPage). Die Zeilen setzt der Stil „Loot & Order“ ab
   1.1.9 über .lootAndOrderWorkbench auf Pergament; ohne ihn sehen sie aus wie im Rezept-Verzeichnis. *}
{capture assign='contentDescription'}{lang}wcf.lootandorder.guildHall.membersOnly{/lang}{/capture}

{include file='__lootAndOrderGuildHallHeader'}

<div class="section lootAndOrderWorkbench">
	{if $marketState === null}
		<woltlab-core-notice type="info">{lang}wcf.lootandorder.workbench.noData{/lang}</woltlab-core-notice>
	{else}
		<nav class="lootAndOrderWorkbench__views" aria-label="{lang}wcf.lootandorder.workbench.views{/lang}">
			<ul>
				{foreach from=$workbenchViews key=workbenchViewName item=workbenchViewLink}
					<li><a href="{$workbenchViewLink}" class="button{if $workbenchViewName === $workbenchView} buttonPrimary{/if}"{if $workbenchViewName === $workbenchView} aria-current="page"{/if}>{lang}wcf.lootandorder.workbench.view.{$workbenchViewName}{/lang}</a></li>
				{/foreach}
			</ul>
		</nav>

		{unsafe:$gridView->render()}

		<div class="lootAndOrderWorkbench__notes">
			{include file='__lootAndOrderMarketState'}
			<p>{lang}wcf.lootandorder.workbench.notes.{$workbenchView}{/lang}</p>
			{if $__wcf->session->getPermission('user.lootandorder.canViewRoster')}<p><a href="{link controller='LootAndOrderRecipeList'}{/link}">{lang}wcf.lootandorder.workbench.recipes{/lang}</a></p>{/if}
		</div>
	{/if}
</div>

{include file='__lootAndOrderRecipeTooltipScript'}

{include file='footer'}
