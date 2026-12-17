{capture assign='pageTitle'}{$__wcf->getActivePage()->getTitle()}{if $gridView->getPageNo() > 1} - {lang pageNo=$gridView->getPageNo()}wcf.page.pageNo{/lang}{/if}{/capture}

{capture assign='contentDescription'}{if $recipeProgress[total]}{lang loaded=$recipeProgress[loaded] total=$recipeProgress[total]}wcf.lootandorder.recipes.progress{/lang}{/if}{/capture}

{include file='header'}

<div class="section">
	<p class="lootAndOrderRoster__hint">{lang}wcf.lootandorder.recipes.description{/lang}</p>
	{if !$recipeProgress[total]}
		<woltlab-core-notice type="info">{lang}wcf.lootandorder.recipes.noData{/lang}</woltlab-core-notice>
	{else}
		{unsafe:$gridView->render()}
	{/if}
</div>

{include file='__lootAndOrderRecipeTooltipScript'}

{include file='footer'}
