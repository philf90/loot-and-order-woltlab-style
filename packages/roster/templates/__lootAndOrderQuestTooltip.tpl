{* Tooltip einer Quest (ab Roster 0.33.0), aufgebaut wie der eines Gegenstands (__lootAndOrderArmoryTooltip); erwartet $linkedQuest *}
{assign var=questRewards value=$linkedQuest->getRewards()}
{assign var=questFacts value=$linkedQuest->getFacts()}
{assign var=questText value=$linkedQuest->getText()}
{* während eines Updates kann noch die Klasse vor 0.34.0, 0.35.0, 0.35.1 oder 0.36.0 im Opcache liegen *}
{if $linkedQuest|method_exists:'getPlaces'}{assign var=questPlaces value=$linkedQuest->getPlaces()}{else}{assign var=questPlaces value=[]}{/if}
{if $linkedQuest|method_exists:'getMapView'}{assign var=questMap value=$linkedQuest->getMapView()}{else}{assign var=questMap value=null}{/if}
<div class="lootAndOrderArmoryTooltip{if $questMap !== null} lootAndOrderArmoryTooltip--maps{/if}">
	<div class="lootAndOrderArmoryTooltip__head">
		<span class="lootAndOrderQuestTooltip__icon">{icon name='scroll' size=24}</span>
		<div class="lootAndOrderArmoryTooltip__title">
			<strong class="lootAndOrderArmoryTooltip__name">{$linkedQuest->name}</strong>
			<span>{$linkedQuest->getSubtitle()}</span>
		</div>
	</div>

	{if $questPlaces|count}
		{if $questMap[shared]|isset}{include file='__lootAndOrderQuestMap' mapCrop=$questMap[shared] mapKinds='both'}{/if}
		<dl class="plain lootAndOrderQuestTooltip__places{if $questMap !== null} lootAndOrderQuestTooltip__places--maps{/if}">
			{foreach from=$questPlaces key=placeKind item=questPlace}
				<div>
					<dt>{lang}wcf.lootandorder.quest.place.{$placeKind}{/lang}</dt>
					<dd>{if $questMap[crops][$placeKind]|isset}{foreach from=$questMap[crops][$placeKind] item=mapCrop}{include file='__lootAndOrderQuestMap' mapKinds=$placeKind}{/foreach}{/if}<strong>{$questPlace[name]}</strong>{foreach from=$questPlace[spots] key=spotIndex item=placeSpot}<span>{if $questPlace[urls][$spotIndex]|isset}<a href="{$questPlace[urls][$spotIndex]}" class="externalURL" title="{lang}wcf.lootandorder.quest.map.open{/lang}" rel="nofollow noopener"{if EXTERNAL_LINK_TARGET_BLANK} target="_blank"{/if}>{$placeSpot}</a>{else}{$placeSpot}{/if}</span>{/foreach}</dd>
				</div>
			{/foreach}
		</dl>
		{if $linkedQuest|method_exists:'getPlaceSource'}{assign var=questPlaceSource value=$linkedQuest->getPlaceSource()}{else}{assign var=questPlaceSource value=[]}{/if}
		{if $questPlaceSource[isLoaded]|isset}
			<p class="lootAndOrderQuestTooltip__source">{lang placeSource=$questPlaceSource}wcf.lootandorder.quest.place.source{/lang}{if $questMap !== null} · {lang}wcf.lootandorder.quest.map.copyright{/lang}{/if}</p>
		{/if}
		{if $questMap !== null}{include file='__lootAndOrderQuestMaps'}{/if}
	{/if}

	{if $questText !== ''}<p class="lootAndOrderArmoryTooltip__description">„{$questText}“</p>{/if}

	{foreach from=$questRewards key=rewardKind item=rewardItems}
		<div>
			<p class="lootAndOrderQuestTooltip__heading">{lang}wcf.lootandorder.quest.rewards.{$rewardKind}{/lang}</p>
			<ul class="lootAndOrderQuestTooltip__items">
				{foreach from=$rewardItems item=rewardItem}
					<li>{if $rewardItem[iconUrl] !== null}<img src="{$rewardItem[iconUrl]}" alt="" width="22" height="22" loading="lazy">{else}<span class="lootAndOrderQuestTooltip__noIcon"></span>{/if}<span{if $rewardItem[quality]} class="lootAndOrderItem--{$rewardItem[quality]}"{/if}>{$rewardItem[name]}</span></li>
				{/foreach}
			</ul>
		</div>
	{/foreach}

	{if $questFacts|count}
		<ul class="lootAndOrderArmoryTooltip__footer">
			{foreach from=$questFacts item=questFact}<li>{$questFact}</li>{/foreach}
		</ul>
	{/if}

	{if $linkedQuest->details === null}<p class="lootAndOrderArmoryTooltip__note">{lang}wcf.lootandorder.quest.noDetails{/lang}</p>{/if}
</div>
