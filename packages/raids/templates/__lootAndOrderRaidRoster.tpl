{* Raid-Roster auf der Terminseite (Template-Event afterMessageText, E7, E8, E12–E16; ab 0.2.0 E19–E25).
   Variable: $lootAndOrderRaidRoster (RaidRosterView). Das Skript ersetzt den Block nach Änderungen
   (data-lootandorder-raid, data-lootandorder-raid-part). *}
<section class="section lootAndOrderRaidRoster" data-lootandorder-raid="{$lootAndOrderRaidRoster->eventDateID}" data-lootandorder-raid-part="roster">
	<header class="sectionHeader">
		<h2 class="sectionTitle" tabindex="-1">{lang}wcf.lootandorder.raid.roster.title{/lang} <span class="badge">{#$lootAndOrderRaidRoster->occupied}/{#$lootAndOrderRaidRoster->size}</span></h2>
		<p class="sectionDescription">{lang raid=$lootAndOrderRaidRoster->raid->getTitle() size=$lootAndOrderRaidRoster->size}wcf.lootandorder.raid.roster.description{/lang}{if $lootAndOrderRaidRoster->article !== null} · <a href="{$lootAndOrderRaidRoster->article->getLink()}">{lang}wcf.lootandorder.raid.roster.guide{/lang}</a>{/if}</p>
	</header>

	{* F6: Nach dem Anmeldeschluss ändert nur noch die Raidleitung *}
	{if $lootAndOrderRaidRoster->isClosed()}
		<woltlab-core-notice type="info" class="lootAndOrderRaidRoster__closed">{lang}wcf.lootandorder.raid.roster.closed{/lang}</woltlab-core-notice>
	{/if}
	{if $lootAndOrderRaidRoster->canEditSignups}
		{if $lootAndOrderRaidRoster->hasCandidates}
			<p class="lootAndOrderRaidRoster__tools"><button type="button" class="button small" data-lootandorder-raid-edit="{$lootAndOrderRaidRoster->getEditLink()}" data-user-id="0" data-event-date-id="{$lootAndOrderRaidRoster->eventDateID}">{icon name='plus'} <span>{lang}wcf.lootandorder.raid.edit.add{/lang}</span></button></p>
		{else}
			<p class="lootAndOrderRaidRoster__tools lootAndOrderRaidRoster__hint">{lang minLevel=$lootAndOrderRaidRoster->raid->getMinLevel()}wcf.lootandorder.raid.edit.add.noCandidates{/lang}</p>
		{/if}
	{/if}

	{if $lootAndOrderRaidRoster->warnings|count}
		<woltlab-core-notice type="warning">
			<ul class="lootAndOrderRaidRoster__warnings">
				{foreach from=$lootAndOrderRaidRoster->warnings item=lootAndOrderRaidWarning}
					<li>{lang count=$lootAndOrderRaidWarning->count role=$lootAndOrderRaidWarning->role minLevel=$lootAndOrderRaidRoster->raid->getMinLevel()}wcf.lootandorder.raid.roster.warning.{$lootAndOrderRaidWarning->key}{/lang}{if $lootAndOrderRaidWarning->key == 'leaderNotConfirmed' && $lootAndOrderRaidRoster->canManage} <button type="button" class="button small" data-lootandorder-raid-mark="leader" data-user-id="0" data-event-date-id="{$lootAndOrderRaidRoster->eventDateID}">{lang}wcf.lootandorder.raid.mark.leader.remove{/lang}</button>{/if}</li>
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
					{if $lootAndOrderRaidGroup->open}
						<li class="lootAndOrderRaidRoster__slot lootAndOrderRaidRoster__slot--open">{lang count=$lootAndOrderRaidGroup->open}wcf.lootandorder.raid.roster.open{/lang}</li>
					{/if}
				</ul>
			</div>
		{/foreach}
	</div>

	{if $lootAndOrderRaidRoster->ineligible|count}
		<div class="lootAndOrderRaidRoster__group lootAndOrderRaidRoster__group--none">
			<h3 class="lootAndOrderRaidRoster__groupTitle"><span>{lang}wcf.lootandorder.raid.roster.ineligible{/lang}</span> <span class="lootAndOrderRaidRoster__count">{$lootAndOrderRaidRoster->ineligible|count}</span></h3>
			<p class="lootAndOrderRaidRoster__hint">{lang minLevel=$lootAndOrderRaidRoster->raid->getMinLevel()}wcf.lootandorder.raid.roster.ineligible.description{/lang}</p>
			<ul class="lootAndOrderRaidRoster__list lootAndOrderRaidRoster__list--inline">
				{foreach from=$lootAndOrderRaidRoster->ineligible item=lootAndOrderRaidEntry}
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

	{* E21–E25: Buffs und Werkzeuge aus den Zusagen „ja“ mit berechtigtem Charakter; nur Hinweis *}
	<div class="lootAndOrderRaidRoster__effects" data-lootandorder-raid-effects>
		{foreach from=$lootAndOrderRaidRoster->getEffectKinds() item=lootAndOrderRaidKind}
			<h3 class="lootAndOrderRaidRoster__groupTitle"><span>{lang}wcf.lootandorder.raid.effects.{$lootAndOrderRaidKind}{/lang}</span></h3>
			<ul class="lootAndOrderRaidRoster__chips">
				{foreach from=$lootAndOrderRaidRoster->getEffects($lootAndOrderRaidKind) item=lootAndOrderRaidEffect}
					<li class="lootAndOrderRaidChip lootAndOrderRaidChip--{$lootAndOrderRaidEffect->state}{if $lootAndOrderRaidEffect->source == 'community'} lootAndOrderRaidChip--community{/if}" data-effect="{$lootAndOrderRaidEffect->key}" data-state="{$lootAndOrderRaidEffect->state}" title="{lang}wcf.lootandorder.raid.effects.source.{$lootAndOrderRaidEffect->source}{/lang}">{lang name=$lootAndOrderRaidEffect->key count=$lootAndOrderRaidEffect->count unclear=$lootAndOrderRaidEffect->unclear}wcf.lootandorder.raid.effects.state.{$lootAndOrderRaidEffect->state}{/lang}{if $lootAndOrderRaidEffect->source == 'community'}<span class="visuallyHidden"> ({lang}wcf.lootandorder.raid.effects.source.community{/lang})</span>{/if}</li>
				{/foreach}
			</ul>
		{/foreach}
		<p class="lootAndOrderRaidRoster__hint">{lang}wcf.lootandorder.raid.effects.description{/lang}{if $lootAndOrderRaidRoster->hasCommunityEffects()} {lang}wcf.lootandorder.raid.effects.communityHint{/lang}{/if}</p>
	</div>
</section>
{include file='__lootAndOrderRaidScript'}
