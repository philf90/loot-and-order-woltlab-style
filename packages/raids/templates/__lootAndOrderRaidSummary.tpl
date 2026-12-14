{* Kurzfassung in der Box „Termin-Informationen“ (Template-Event eventData, innerhalb eines <dl>; E8, E16).
   Variable: $lootAndOrderRaidRoster (RaidRosterView). <div> um dt/dd ist in <dl> erlaubt (HTML). *}
<div class="lootAndOrderRaidSummary" data-lootandorder-raid="{$lootAndOrderRaidRoster->eventDateID}" data-lootandorder-raid-part="summary">
	<dt>{lang}wcf.lootandorder.raid.summary.raid{/lang}</dt>
	<dd>{$lootAndOrderRaidRoster->raid->getTitle()} · {#$lootAndOrderRaidRoster->occupied}/{#$lootAndOrderRaidRoster->size}</dd>
	<dt>{lang}wcf.lootandorder.raid.summary.roles{/lang}</dt>
	<dd class="lootAndOrderRaidSummary__roles">
		{foreach from=$lootAndOrderRaidRoster->groups item=lootAndOrderRaidGroup}
			<span class="lootAndOrderRaidSummary__role{if $lootAndOrderRaidGroup->over} lootAndOrderRaidRoster__count--over{/if}">{include file='__lootAndOrderRoleIcon' role=$lootAndOrderRaidGroup->role roleIconSize=16 roleIconAlt=$lootAndOrderRaidGroup->getRoleLabel()} {#$lootAndOrderRaidGroup->count}/{#$lootAndOrderRaidGroup->target}</span>
		{/foreach}
	</dd>
	<dt>{lang}wcf.lootandorder.raid.leader{/lang}</dt>
	<dd>{if $lootAndOrderRaidRoster->leader !== null}{user object=$lootAndOrderRaidRoster->leader}{if !$lootAndOrderRaidRoster->leaderConfirmed} <span class="badge lootAndOrderRaidBadge lootAndOrderRaidBadge--warning">{lang}wcf.lootandorder.raid.leader.notConfirmed{/lang}</span>{/if}{else}{lang}wcf.lootandorder.raid.notSet{/lang}{/if}</dd>
	<dt>{lang}wcf.lootandorder.raid.mainTank{/lang}</dt>
	<dd>{if $lootAndOrderRaidRoster->mainTank !== null}{user object=$lootAndOrderRaidRoster->mainTank}{else}{lang}wcf.lootandorder.raid.notSet{/lang}{/if}</dd>
	<dt>{lang}wcf.lootandorder.raid.offTanks{/lang}</dt>
	<dd>{if $lootAndOrderRaidRoster->offTanks|count}{implode from=$lootAndOrderRaidRoster->offTanks item=lootAndOrderRaidOffTank}{user object=$lootAndOrderRaidOffTank}{/implode}{else}{lang}wcf.lootandorder.raid.notSet{/lang}{/if}</dd>
</div>
