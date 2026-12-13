<select id="{$option->optionName}" name="values[{$option->optionName}]">
	<option value="0"{if $value == 0} selected{/if}>{lang}wcf.acp.option.lootandorder_guild_member_group.none{/lang}</option>
	{foreach from=$groups key=groupID item=group}
		<option value="{$groupID}"{if $value == $groupID} selected{/if}>{$group->getName()}</option>
	{/foreach}
	{if $current !== null}
		<option value="{$current[groupID]}" selected>{lang name=$current[name] groupID=$current[groupID]}wcf.acp.option.lootandorder_guild_member_group.invalid{/lang}</option>
	{/if}
</select>
{if $current !== null}
	<small class="innerError">{lang}wcf.acp.option.lootandorder_guild_member_group.invalid.{$current[reason]}{/lang}</small>
{/if}
