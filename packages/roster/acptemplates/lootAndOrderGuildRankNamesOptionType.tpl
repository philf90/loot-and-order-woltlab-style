{if $ranks|empty}
	<woltlab-core-notice type="info">{lang}wcf.acp.option.lootandorder_guild_rank_names.noRanks{/lang}</woltlab-core-notice>
{else}
	{foreach from=$ranks item=rank}
		<div class="inputAddon" style="margin-bottom: 5px">
			<label for="{$option->optionName}_{$rank[rank]}" class="inputPrefix" style="min-width: 6em">{lang rank=$rank[rank]}wcf.acp.option.lootandorder_guild_rank_names.rank{/lang}</label>
			<input type="text" id="{$option->optionName}_{$rank[rank]}" name="values[{$option->optionName}][{$rank[rank]}]" value="{$rank[name]}" maxlength="{$maxLength}" placeholder="{$rank[fallback]}" class="medium">
			<span class="inputSuffix" style="min-width: 11em">{lang members=$rank[members]}wcf.acp.option.lootandorder_guild_rank_names.members{/lang}</span>
		</div>
	{/foreach}
{/if}
