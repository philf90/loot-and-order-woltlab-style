{* Ein Talentbaum der Armory (ab Roster 0.27.0, __lootAndOrderArmoryPanels); erwartet $tree aus ArmoryView::talentTrees()
   mit `grid`. Tooltip und Dialog wie bei der Ausrüstung (Skript in __lootAndOrderArmoryPanels). Der Rang steht für
   Screenreader ausgeschrieben im Namen, die Zahl am Symbol ist dafür ausgeblendet. *}
<div class="lootAndOrderTalentTree" role="group" aria-label="{$tree[name]}">
	{foreach from=$tree[grid][links] item=link}
		<span class="lootAndOrderTalentTree__link lootAndOrderTalentTree__link--{if $link[vertical]}vertical{else}horizontal{/if}{if $link[active]} lootAndOrderTalentTree__link--active{/if}" style="grid-area: {$link[area]}" aria-hidden="true"></span>
	{/foreach}
	{foreach from=$tree[grid][talents] item=talent}
		<button type="button" class="lootAndOrderTalent lootAndOrderTalent--{$talent[state]}" style="grid-area: {$talent[area]}" data-armory-tooltip="lootAndOrderTalentTip-{$talent[id]}" data-armory-title="{$talent[name]}" aria-haspopup="dialog">
			{if $talent[iconUrl] !== null}<img class="lootAndOrderTalent__icon" src="{$talent[iconUrl]}" alt="" width="48" height="48" loading="lazy">{else}<span class="lootAndOrderTalent__icon lootAndOrderTalent__icon--missing"></span>{/if}
			<span class="lootAndOrderTalent__label">{$talent[name]}, {lang rank=$talent[rank] max=$talent[max]}wcf.lootandorder.armory.talentRank{/lang}</span>
			<span class="lootAndOrderTalent__rank" aria-hidden="true">{$talent[rank]}/{$talent[max]}</span>
		</button>
		<template id="lootAndOrderTalentTip-{$talent[id]}">
			<div class="lootAndOrderArmoryTooltip lootAndOrderTalentTooltip">
				<div class="lootAndOrderArmoryTooltip__title">
					<strong class="lootAndOrderArmoryTooltip__name">{$talent[name]}</strong>
					<span>{lang rank=$talent[rank] max=$talent[max]}wcf.lootandorder.armory.talentRank{/lang}</span>
					{if $talent[requires] !== ''}<span class="lootAndOrderArmoryTooltip__dimmed">{lang talents=$talent[requires]}wcf.lootandorder.armory.talentRequires{/lang}</span>{/if}
				</div>
				{if $talent[current] !== null}<p class="lootAndOrderTalentTooltip__text">{$talent[current]}</p>{/if}
				{if $talent[next] !== null}
					<div class="lootAndOrderArmoryTooltip__dimmed">
						<p>{if $talent[current] === null}{lang}wcf.lootandorder.armory.talentFirstRank{/lang}{else}{lang}wcf.lootandorder.armory.talentNextRank{/lang}{/if}</p>
						<p class="lootAndOrderTalentTooltip__text">{$talent[next]}</p>
					</div>
				{/if}
			</div>
		</template>
	{/foreach}
</div>
