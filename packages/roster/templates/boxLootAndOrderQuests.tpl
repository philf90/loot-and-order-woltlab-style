{* Box „Quest-Gefährten“ (ab Roster 0.28.0, LootAndOrderQuestBoxController). Ohne guildHallLink (kein Recht) ist questAreas
   leer; dann steht nur die Anzahl da. *}
<div class="lootAndOrderQuestBox">
	{if $guildHallLink !== ''}
		<ul class="lootAndOrderQuestBox__areas">
			{foreach from=$questAreas item=questArea}
				<li>
					<strong>{if $questArea[name] !== ''}{$questArea[name]}{else}{lang}wcf.lootandorder.quests.noArea{/lang}{/if}</strong>
					<small>{lang quests=$questArea[quests] isDungeon=$questArea[isDungeon] mine=$questArea[mine]}wcf.lootandorder.questBox.area{/lang}</small>
				</li>
			{/foreach}
		</ul>
		<a href="{$guildHallLink}" class="button small">{lang}wcf.lootandorder.questBox.link{/lang}</a>
	{else}
		<p class="lootAndOrderQuestBox__count">{#$questCount}</p>
		<p>{lang questCount=$questCount}wcf.lootandorder.questBox.public{/lang}</p>
		{if !$__wcf->user->userID}<a href="{link controller='Login' url=$__wcf->getRequestURI()}{/link}" class="button small" rel="nofollow">{lang}wcf.user.button.login{/lang}</a>{/if}
	{/if}
</div>
