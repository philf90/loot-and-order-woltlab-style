{* Box „Dungeon-Siege“ (ab Roster 0.28.0, LootAndOrderBossKillBoxController), Aufbau wie die Box „Aufstiege“. parts ist null,
   wenn Blizzard den Namen anders aufbaut; dann steht er unverändert da. Ab 0.28.1 sind visibleKills Siege sichtbar, der Rest hinter „Mehr anzeigen“. *}
<ul class="lootAndOrderLevelUps">
	{foreach from=$bossKills item=bossKill name=bossKills}
		{assign var=bossKillCharacter value=$bossKill[character]}
		<li class="lootAndOrderLevelUps__item"{if $tpl[foreach][bossKills][iteration] > $visibleKills} data-more="bossKills{$box->boxID}" hidden{/if}>
			{include file='__lootAndOrderGameIcons' gameIconUrl=$bossKill[classIconUrl] gameIconTitle=$bossKillCharacter->getClassName()}
			<span class="lootAndOrderLevelUps__text">
				<span class="lootAndOrderLevelUps__name"><a href="{$bossKillCharacter->getLink()}">{$bossKillCharacter->getTitle()}</a>{unsafe:$bossKillCharacter->getRankBadgeHtml()}</span>
				<span class="lootAndOrderLevelUps__meta">{if $bossKill[parts] !== null}{lang boss=$bossKill[parts][boss] dungeon=$bossKill[parts][dungeon] quantity=$bossKill[quantity]}wcf.lootandorder.bossKills.item{/lang}{else}{$bossKill[name]}: {#$bossKill[quantity]}{/if} · {time time=$bossKill[time] type='plainDate'}</span>
			</span>
		</li>
	{/foreach}
</ul>
{if $bossKills|count > $visibleKills}
	{assign var=moreKills value=$bossKills|count}
	<p class="lootAndOrderMore__row"><button type="button" class="button small lootAndOrderMore" aria-expanded="false" data-more-target="bossKills{$box->boxID}" data-less="{lang}wcf.lootandorder.more.less{/lang}">{lang count=$moreKills-$visibleKills}wcf.lootandorder.more.entries{/lang}</button></p>
	{include file='__lootAndOrderMoreScript'}
{/if}
