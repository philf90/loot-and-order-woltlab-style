{* Box „Marktpreise“ (ab Roster 0.30.0, LootAndOrderMarketPriceBoxController) *}
<div class="lootAndOrderMarketBox">
	<ul class="lootAndOrderMarketBox__items">
		{foreach from=$marketItems item=marketEntry}
			<li>
				{include file='__lootAndOrderMarketItem' marketItem=$marketEntry[item]}
				{unsafe:$marketEntry[price]}
			</li>
		{/foreach}
	</ul>
	{include file='__lootAndOrderMarketState'}
	<a href="{$workbenchLink}" class="button small">{lang}wcf.lootandorder.workbench.link{/lang}</a>
</div>
