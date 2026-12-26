<section class="box" data-static-box-identifier="de.pf90.lootandorder.roster.UserProfileMainCharacter">
	<h2 class="boxTitle">{lang}wcf.lootandorder.character.main.sidebar{/lang}</h2>

	<div class="boxContent">
		<dl class="plain dataList">
			<dt>{lang}wcf.lootandorder.character.name{/lang}</dt>
			<dd>{if $lootAndOrderMainCharacterCanView}<a href="{$lootAndOrderMainCharacter->getLink()}">{$lootAndOrderMainCharacter->getTitle()}</a>{else}{$lootAndOrderMainCharacter->getTitle()}{/if}{unsafe:$lootAndOrderMainCharacter->getRankBadgeHtml()}</dd>

			<dt>{lang}wcf.lootandorder.character.level{/lang}</dt>
			<dd><span{if $lootAndOrderMainCharacter->isMaxLevel()} class="lootAndOrderMaxLevel" title="{lang}wcf.lootandorder.character.maxLevel{/lang}"{/if}>{#$lootAndOrderMainCharacter->level}</span></dd>

			<dt>{lang}wcf.lootandorder.character.class{/lang}</dt>
			<dd>{$lootAndOrderMainCharacter->getClassName()}</dd>

			<dt>{lang}wcf.lootandorder.character.race{/lang}</dt>
			<dd>{$lootAndOrderMainCharacter->getRaceName()}</dd>

			<dt>{lang}wcf.lootandorder.character.guild{/lang}</dt>
			<dd>{if $lootAndOrderMainCharacter->isInGuild()}{$lootAndOrderMainCharacter->getGuildRankLabel()}{elseif !$lootAndOrderGuildSynced}{lang}wcf.lootandorder.character.guildUnknown{/lang}{else}{lang}wcf.lootandorder.character.notInGuild{/lang}{/if}</dd>
		</dl>

		<a href="{link controller='LootAndOrderRoster'}{/link}" class="button small more">{lang}wcf.lootandorder.roster.show{/lang}</a>
	</div>
</section>
