{* Raid-Roster auf der Terminseite (Template-Event afterMessageText, E7, E8, E12–E16).
   Variable: $lootAndOrderRaidRoster (RaidRosterView). Das Skript ersetzt den Block nach Änderungen
   (data-lootandorder-raid, data-lootandorder-raid-part). *}
<section class="section lootAndOrderRaidRoster" data-lootandorder-raid="{$lootAndOrderRaidRoster->eventDateID}" data-lootandorder-raid-part="roster">
	<header class="sectionHeader">
		<h2 class="sectionTitle">{lang}wcf.lootandorder.raid.roster.title{/lang} <span class="badge">{#$lootAndOrderRaidRoster->occupied}/{#$lootAndOrderRaidRoster->size}</span></h2>
		<p class="sectionDescription">{lang raid=$lootAndOrderRaidRoster->raid->getTitle() size=$lootAndOrderRaidRoster->size}wcf.lootandorder.raid.roster.description{/lang}{if $lootAndOrderRaidRoster->article !== null} · <a href="{$lootAndOrderRaidRoster->article->getLink()}">{lang}wcf.lootandorder.raid.roster.guide{/lang}</a>{/if}</p>
	</header>

	{if $lootAndOrderRaidRoster->warnings|count}
		<woltlab-core-notice type="warning">
			<ul class="lootAndOrderRaidRoster__warnings">
				{foreach from=$lootAndOrderRaidRoster->warnings item=lootAndOrderRaidWarning}
					<li>{lang count=$lootAndOrderRaidWarning->count role=$lootAndOrderRaidWarning->role}wcf.lootandorder.raid.roster.warning.{$lootAndOrderRaidWarning->key}{/lang}{if $lootAndOrderRaidWarning->key == 'leaderNotConfirmed' && $lootAndOrderRaidRoster->canManage} <a href="#" role="button" data-lootandorder-raid-mark="leader" data-user-id="0" data-event-date-id="{$lootAndOrderRaidRoster->eventDateID}">{lang}wcf.lootandorder.raid.mark.leader.remove{/lang}</a>{/if}</li>
				{/foreach}
			</ul>
		</woltlab-core-notice>
	{/if}

	<dl class="plain inlineDataList lootAndOrderRaidRoster__marks">
		<dt>{lang}wcf.lootandorder.raid.leader{/lang}</dt>
		<dd>{if $lootAndOrderRaidRoster->leader !== null}{user object=$lootAndOrderRaidRoster->leader}{else}{lang}wcf.lootandorder.raid.notSet{/lang}{/if}</dd>
		<dt>{lang}wcf.lootandorder.raid.mainTank{/lang}</dt>
		<dd>{if $lootAndOrderRaidRoster->mainTank !== null}{user object=$lootAndOrderRaidRoster->mainTank}{else}{lang}wcf.lootandorder.raid.notSet{/lang}{/if}</dd>
		<dt>{lang}wcf.lootandorder.raid.offTanks{/lang}</dt>
		<dd>{if $lootAndOrderRaidRoster->offTanks|count}{implode from=$lootAndOrderRaidRoster->offTanks item=lootAndOrderRaidOffTank}{user object=$lootAndOrderRaidOffTank}{/implode}{else}{lang}wcf.lootandorder.raid.notSet{/lang}{/if}</dd>
	</dl>

	<div class="lootAndOrderRaidRoster__groups">
		{foreach from=$lootAndOrderRaidRoster->groups item=lootAndOrderRaidGroup}
			<div class="lootAndOrderRaidRoster__group lootAndOrderRaidRoster__group--{$lootAndOrderRaidGroup->role}">
				<h3 class="lootAndOrderRaidRoster__groupTitle">
					{include file='__lootAndOrderRoleIcon' role=$lootAndOrderRaidGroup->role roleIconAlt=''}
					<span>{lang}wcf.lootandorder.role.{$lootAndOrderRaidGroup->role}{/lang}</span>
					<span class="lootAndOrderRaidRoster__count{if $lootAndOrderRaidGroup->over} lootAndOrderRaidRoster__count--over{/if}">{lang count=$lootAndOrderRaidGroup->count target=$lootAndOrderRaidGroup->target}wcf.lootandorder.raid.roster.count{/lang}</span>
				</h3>
				<ul class="lootAndOrderRaidRoster__list">
					{foreach from=$lootAndOrderRaidGroup->entries item=lootAndOrderRaidEntry}
						{include file='__lootAndOrderRaidRosterEntry'}
					{/foreach}
					{foreach from=$lootAndOrderRaidGroup->getOpenSlots() item=lootAndOrderRaidOpenSlot}
						<li class="lootAndOrderRaidRoster__slot lootAndOrderRaidRoster__slot--open">{lang}wcf.lootandorder.raid.roster.open{/lang}</li>
					{/foreach}
				</ul>
			</div>
		{/foreach}
	</div>

	{if $lootAndOrderRaidRoster->noRole|count}
		<div class="lootAndOrderRaidRoster__group lootAndOrderRaidRoster__group--none">
			<h3 class="lootAndOrderRaidRoster__groupTitle"><span>{lang}wcf.lootandorder.raid.roster.noRole{/lang}</span> <span class="lootAndOrderRaidRoster__count">{$lootAndOrderRaidRoster->noRole|count}</span></h3>
			<ul class="lootAndOrderRaidRoster__list lootAndOrderRaidRoster__list--inline">
				{foreach from=$lootAndOrderRaidRoster->noRole item=lootAndOrderRaidEntry}
					{include file='__lootAndOrderRaidRosterEntry'}
				{/foreach}
			</ul>
		</div>
	{/if}

	{if $lootAndOrderRaidRoster->maybe|count}
		<div class="lootAndOrderRaidRoster__group lootAndOrderRaidRoster__group--maybe">
			<h3 class="lootAndOrderRaidRoster__groupTitle"><span>{lang}wcf.lootandorder.raid.roster.maybe{/lang}</span> <span class="lootAndOrderRaidRoster__count">{$lootAndOrderRaidRoster->maybe|count}</span></h3>
			<ul class="lootAndOrderRaidRoster__list lootAndOrderRaidRoster__list--inline">
				{foreach from=$lootAndOrderRaidRoster->maybe item=lootAndOrderRaidEntry}
					{include file='__lootAndOrderRaidRosterEntry'}
				{/foreach}
			</ul>
		</div>
	{/if}
</section>
{include file='__lootAndOrderRaidScript'}
