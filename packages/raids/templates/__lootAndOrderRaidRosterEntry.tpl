{* Ein Eintrag im Raid-Roster. Variablen: $lootAndOrderRaidRoster (RaidRosterView), $lootAndOrderRaidEntry
   (RaidRosterEntry). Kennzeichen RL/MT/OT nur bei Zusagen „ja“ (RaidRoster::build); Aktionen nur für Berechtigte.
   „vielleicht“ ohne berechtigten Charakter bekommt ab 0.2.0 das Abzeichen „nicht berechtigt“ (E20). Ab 0.2.1 steht vor
   der Spezialisierung ihr Symbol (Template __lootAndOrderGameIcons des Roster-Pakets ab 0.20.0). Ab 0.3.0 „Anmeldung
   bearbeiten“ für die Raidleitung (F6) und ausgeschriebene Abzeichen für Screenreader. *}
<li class="lootAndOrderRaidRoster__slot{if $lootAndOrderRaidEntry->decision == 'maybe'} lootAndOrderRaidRoster__slot--maybe{/if}" data-user-id="{$lootAndOrderRaidEntry->userID}">
	<span class="lootAndOrderRaidRoster__who">
		{user object=$lootAndOrderRaidEntry->profile type='avatar24' ariaHidden='true' tabindex='-1'}
		{user object=$lootAndOrderRaidEntry->profile}
		{if $lootAndOrderRaidEntry->isLeader}<span class="badge lootAndOrderRaidBadge lootAndOrderRaidBadge--leader" title="{lang}wcf.lootandorder.raid.leader{/lang}"><span aria-hidden="true">{lang}wcf.lootandorder.raid.leader.short{/lang}</span><span class="visuallyHidden">{lang}wcf.lootandorder.raid.leader{/lang}</span></span>{/if}
		{if $lootAndOrderRaidEntry->tankMark == 'main'}<span class="badge lootAndOrderRaidBadge lootAndOrderRaidBadge--main" title="{lang}wcf.lootandorder.raid.mainTank{/lang}"><span aria-hidden="true">{lang}wcf.lootandorder.raid.mainTank.short{/lang}</span><span class="visuallyHidden">{lang}wcf.lootandorder.raid.mainTank{/lang}</span></span>{/if}
		{if $lootAndOrderRaidEntry->tankMark == 'off'}<span class="badge lootAndOrderRaidBadge lootAndOrderRaidBadge--off" title="{lang}wcf.lootandorder.raid.offTank{/lang}"><span aria-hidden="true">{lang}wcf.lootandorder.raid.offTank.short{/lang}</span><span class="visuallyHidden">{lang}wcf.lootandorder.raid.offTank{/lang}</span></span>{/if}
		{if $lootAndOrderRaidEntry->decision == 'maybe' && !$lootAndOrderRaidEntry->eligible}<span class="badge lootAndOrderRaidBadge lootAndOrderRaidBadge--warning">{lang}wcf.lootandorder.raid.roster.ineligible.short{/lang}</span>{/if}
		{if $lootAndOrderRaidEntry->companions}<span class="badge lootAndOrderRaidBadge lootAndOrderRaidBadge--companions">{lang count=$lootAndOrderRaidEntry->companions}wcf.lootandorder.raid.roster.companions{/lang}</span>{/if}
		{if $lootAndOrderRaidEntry->isOverride}<span class="badge lootAndOrderRaidBadge lootAndOrderRaidBadge--override">{lang}wcf.lootandorder.raid.roster.override{/lang}</span>{/if}
	</span>
	{if $lootAndOrderRaidEntry->character !== null || $lootAndOrderRaidEntry->decision == 'maybe'}
		<small class="lootAndOrderRaidRoster__character">
			{if $lootAndOrderRaidEntry->decision == 'maybe' && $lootAndOrderRaidEntry->role !== null}{lang}wcf.lootandorder.role.{$lootAndOrderRaidEntry->role}{/lang}{if $lootAndOrderRaidEntry->character !== null} · {/if}{/if}
			{if $lootAndOrderRaidEntry->character !== null}{$lootAndOrderRaidEntry->character->getTitle()} · {$lootAndOrderRaidEntry->character->getClassName()}{if $lootAndOrderRaidEntry->specializationName !== ''} · {if $lootAndOrderRaidEntry->specializationIconUrl !== null}{include file='__lootAndOrderGameIcons' gameIconUrl=$lootAndOrderRaidEntry->specializationIconUrl gameIconTitle=$lootAndOrderRaidEntry->specializationName} {/if}{$lootAndOrderRaidEntry->specializationName}{/if}{/if}
		</small>
	{/if}
	{if $lootAndOrderRaidRoster->canEditSignups || $lootAndOrderRaidRoster->hasMarkActions($lootAndOrderRaidEntry)}
		<div class="dropdown lootAndOrderRaidRoster__actions">
			<button type="button" class="dropdownToggle button small jsTooltip" title="{lang username=$lootAndOrderRaidEntry->profile->username}wcf.lootandorder.raid.mark.actions{/lang}" aria-label="{lang username=$lootAndOrderRaidEntry->profile->username}wcf.lootandorder.raid.mark.actions{/lang}">{icon name='ellipsis-vertical'}</button>
			<ul class="dropdownMenu">
				{if $lootAndOrderRaidRoster->canEditSignups}
					<li><a href="#" role="button" data-lootandorder-raid-edit="{$lootAndOrderRaidRoster->getEditLink($lootAndOrderRaidEntry)}" data-user-id="{$lootAndOrderRaidEntry->userID}" data-event-date-id="{$lootAndOrderRaidRoster->eventDateID}">{lang}wcf.lootandorder.raid.edit{/lang}</a></li>
				{/if}
				{if $lootAndOrderRaidRoster->canManage && ($lootAndOrderRaidEntry->isLeader || $lootAndOrderRaidEntry->decision == 'yes')}
					{if $lootAndOrderRaidEntry->isLeader}
						<li><a href="#" role="button" data-lootandorder-raid-mark="leader" data-user-id="0" data-event-date-id="{$lootAndOrderRaidRoster->eventDateID}">{lang}wcf.lootandorder.raid.mark.leader.remove{/lang}</a></li>
					{elseif $lootAndOrderRaidEntry->eligible}
						<li><a href="#" role="button" data-lootandorder-raid-mark="leader" data-user-id="{$lootAndOrderRaidEntry->userID}" data-event-date-id="{$lootAndOrderRaidRoster->eventDateID}">{lang}wcf.lootandorder.raid.mark.leader.set{/lang}</a></li>
					{/if}
				{/if}
				{if $lootAndOrderRaidEntry->eligible && $lootAndOrderRaidEntry->role == 'tank' && $lootAndOrderRaidRoster->canSetTankMarks}
					{if $lootAndOrderRaidEntry->tankMark != 'main'}
						<li><a href="#" role="button" data-lootandorder-raid-mark="main" data-user-id="{$lootAndOrderRaidEntry->userID}" data-event-date-id="{$lootAndOrderRaidRoster->eventDateID}">{lang}wcf.lootandorder.raid.mark.main.set{/lang}</a></li>
					{/if}
					{if $lootAndOrderRaidEntry->tankMark != 'off'}
						<li><a href="#" role="button" data-lootandorder-raid-mark="off" data-user-id="{$lootAndOrderRaidEntry->userID}" data-event-date-id="{$lootAndOrderRaidRoster->eventDateID}">{lang}wcf.lootandorder.raid.mark.off.set{/lang}</a></li>
					{/if}
					{if $lootAndOrderRaidEntry->tankMark != ''}
						<li><a href="#" role="button" data-lootandorder-raid-mark="none" data-user-id="{$lootAndOrderRaidEntry->userID}" data-event-date-id="{$lootAndOrderRaidRoster->eventDateID}">{lang}wcf.lootandorder.raid.mark.tank.remove{/lang}</a></li>
					{/if}
				{/if}
			</ul>
		</div>
	{/if}
</li>
