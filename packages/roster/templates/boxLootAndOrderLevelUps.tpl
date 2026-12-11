{* Box „Aufstiege“ (ab Roster 0.10.0, LootAndOrderLevelUpBoxController): levelUps = Liste mit character (Character),
   oldLevel, newLevel, time, classIconUrl (null = kein Symbol gespeichert). *}
<ul class="lootAndOrderLevelUps">
	{foreach from=$levelUps item=levelUp}
		{assign var=levelUpCharacter value=$levelUp[character]}
		<li class="lootAndOrderLevelUps__item">
			{include file='__lootAndOrderGameIcons' gameIconUrl=$levelUp[classIconUrl] gameIconTitle=$levelUpCharacter->getClassName()}
			<span class="lootAndOrderLevelUps__text">
				<a href="{$levelUpCharacter->getLink()}">{$levelUpCharacter->getTitle()}</a>
				<span class="lootAndOrderLevelUps__meta">{lang oldLevel=$levelUp[oldLevel] newLevel=$levelUp[newLevel]}wcf.lootandorder.levelUps.item{/lang} · {time time=$levelUp[time]}</span>
			</span>
		</li>
	{/foreach}
</ul>
