{capture assign='pageTitle'}{$__wcf->getActivePage()->getTitle()}{if $gridView->getPageNo() > 1} - {lang pageNo=$gridView->getPageNo()}wcf.page.pageNo{/lang}{/if}{/capture}

{capture assign='contentDescription'}{if $lastProfessionUpdate}{lang}wcf.lootandorder.professions.lastUpdate{/lang} {time time=$lastProfessionUpdate}{/if}{/capture}

{include file='header'}

<div class="section">
	<p class="lootAndOrderRoster__hint">{lang}wcf.lootandorder.professions.description{/lang}</p>
	<p class="lootAndOrderRoster__link"><a href="{link controller='LootAndOrderRecipeList'}{/link}">{lang}wcf.lootandorder.professions.recipes{/lang}</a></p>
	{if !$lastProfessionUpdate}
		<woltlab-core-notice type="info">{lang}wcf.lootandorder.professions.noData{/lang}</woltlab-core-notice>
	{else}
		{unsafe:$gridView->render()}
	{/if}
</div>

{include file='footer'}
