{* Box „Dungeon-Siege“ (ab Roster 0.28.0, LootAndOrderBossKillBoxController), Aufbau wie die Box „Aufstiege“. parts ist null,
   wenn Blizzard den Namen anders aufbaut; dann steht er unverändert da. *}
<ul class="lootAndOrderLevelUps">
	{foreach from=$bossKills item=bossKill}
		{assign var=bossKillCharacter value=$bossKill[character]}
		<li class="lootAndOrderLevelUps__item">
			{include file='__lootAndOrderGameIcons' gameIconUrl=$bossKill[classIconUrl] gameIconTitle=$bossKillCharacter->getClassName()}
			<span class="lootAndOrderLevelUps__text">
				<span class="lootAndOrderLevelUps__name"><a href="{$bossKillCharacter->getLink()}">{$bossKillCharacter->getTitle()}</a>{unsafe:$bossKillCharacter->getRankBadgeHtml()}</span>
				<span class="lootAndOrderLevelUps__meta">{if $bossKill[parts] !== null}{lang boss=$bossKill[parts][boss] dungeon=$bossKill[parts][dungeon] quantity=$bossKill[quantity]}wcf.lootandorder.bossKills.item{/lang}{else}{$bossKill[name]}: {#$bossKill[quantity]}{/if} · {time time=$bossKill[time] type='plainDate'}</span>
			</span>
		</li>
	{/foreach}
</ul>
