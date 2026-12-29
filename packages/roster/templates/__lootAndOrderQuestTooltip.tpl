{* Tooltip einer Quest (ab Roster 0.33.0), aufgebaut wie der eines Gegenstands (__lootAndOrderArmoryTooltip); erwartet $linkedQuest *}
{assign var=questRewards value=$linkedQuest->getRewards()}
{assign var=questFacts value=$linkedQuest->getFacts()}
{assign var=questText value=$linkedQuest->getText()}
<div class="lootAndOrderArmoryTooltip">
	<div class="lootAndOrderArmoryTooltip__head">
		<span class="lootAndOrderQuestTooltip__icon">{icon name='scroll' size=24}</span>
		<div class="lootAndOrderArmoryTooltip__title">
			<strong class="lootAndOrderArmoryTooltip__name">{$linkedQuest->name}</strong>
			<span>{$linkedQuest->getSubtitle()}</span>
		</div>
	</div>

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
