{if !$synced}
	<woltlab-core-notice type="info">{lang}wcf.acp.option.lootandorder_guild_rank_names.noRanks{/lang}</woltlab-core-notice>
{/if}
{foreach from=$ranks item=rank}
	<div class="inputAddon" style="margin-bottom: 5px">
		<label for="{$option->optionName}_{$rank[rank]}" class="inputPrefix" style="min-width: 6em">{lang rank=$rank[number]}wcf.acp.option.lootandorder_guild_rank_names.rank{/lang}</label>
		<input type="text" id="{$option->optionName}_{$rank[rank]}" name="values[{$option->optionName}][{$rank[rank]}]" value="{$rank[name]}" maxlength="{$maxLength}" placeholder="{$rank[fallback]}" class="medium">
		<span class="inputSuffix" style="min-width: 11em">{lang members=$rank[members]}wcf.acp.option.lootandorder_guild_rank_names.members{/lang}</span>
		{* ab 0.12.0: Badge des Rangs (GL bzw. Offi am Charakternamen) *}
		<label for="{$option->optionName}_badge_{$rank[rank]}" class="inputPrefix">{lang}wcf.acp.option.lootandorder_guild_rank_names.badge{/lang}</label>
		<select id="{$option->optionName}_badge_{$rank[rank]}" name="values[{$option->optionName}][badge][{$rank[rank]}]">
			{foreach from=$badges item=badge}
				<option value="{$badge}"{if $badge == $rank[badge]} selected{/if}>{lang}wcf.acp.option.lootandorder_guild_rank_names.badge.{$badge}{/lang}</option>
			{/foreach}
		</select>
	</div>
{/foreach}
