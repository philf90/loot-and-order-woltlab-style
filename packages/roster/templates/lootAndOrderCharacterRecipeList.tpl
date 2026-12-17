{* Rezepte eines Charakters (Roster 0.19.0), verlinkt aus dem Berufe-Block der Armory; Daten: LootAndOrderCharacterRecipeListPage.
   Gleiche Tabelle und gleicher Tooltip wie lootAndOrderRecipeList, fest auf den Charakter beschränkt. *}
{capture assign='pageTitle'}{lang name=$character->getTitle()}wcf.lootandorder.characterRecipes.title{/lang}{if $gridView->getPageNo() > 1} - {lang pageNo=$gridView->getPageNo()}wcf.page.pageNo{/lang}{/if}{/capture}

{capture assign='contentTitle'}{lang name=$character->getTitle()}wcf.lootandorder.characterRecipes.title{/lang}{/capture}

{capture assign='contentDescription'}<a href="{$character->getLink()}">{lang}wcf.lootandorder.characterRecipes.armory{/lang}</a>{/capture}

{include file='header'}

<div class="section">
	<p class="lootAndOrderRoster__hint">{lang}wcf.lootandorder.characterRecipes.description{/lang}</p>
	{if !$gridView->countRows() && !$gridView->getActiveFilters()|count}
		<woltlab-core-notice type="info">{lang}wcf.lootandorder.characterRecipes.noData{/lang}</woltlab-core-notice>
	{else}
		{unsafe:$gridView->render()}
	{/if}
</div>

{include file='__lootAndOrderRecipeTooltipScript'}

{include file='footer'}
