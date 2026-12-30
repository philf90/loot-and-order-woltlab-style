{* Reiter „Raid“ der Gildenhalle (ab Roster 0.39.0, LootAndOrderGuildHallRaidPage): Einstimmung, „Gemeinsam weiter“ und, nur für die
   Raidleitung, die Ausrüstung. Die Abschnitte nutzen lootAndOrderArmory__panel, damit der Stil „Loot & Order“ sie auf Pergament setzt. Bis 768 px
   steht jede Zeile der Tabellen als Block, die Beschriftung kommt dann aus data-label. *}
{capture assign='contentDescription'}{lang}wcf.lootandorder.guildHall.membersOnly{/lang}{/capture}

{include file='__lootAndOrderGuildHallHeader'}

<div class="lootAndOrderArmory__panels lootAndOrderGuildHall lootAndOrderReadiness">
	<section class="section lootAndOrderArmory__panel">
		<h2 class="sectionTitle">{lang}wcf.lootandorder.readiness.attunement{/lang}</h2>
		{if $raidEntries|count}
			{include file='__lootAndOrderReadinessCount'}
			<table class="lootAndOrderReadiness__table">
				<thead>
					<tr>
						<th scope="col">{lang}wcf.lootandorder.readiness.character{/lang}</th>
						<th scope="col" class="lootAndOrderReadiness__progressColumn">{lang}wcf.lootandorder.readiness.progress{/lang}</th>
						<th scope="col">{lang}wcf.lootandorder.readiness.steps{/lang}</th>
						<th scope="col">{lang}wcf.lootandorder.readiness.next{/lang}</th>
					</tr>
				</thead>
				<tbody>
					{foreach from=$raidEntries item=raidEntry}
						{assign var=raidAttunement value=$raidEntry[attunement]}
						<tr>
							<th scope="row">{include file='__lootAndOrderReadinessCharacter' raidCharacter=$raidEntry[character]}</th>
							{if $raidAttunement !== null}
								<td class="lootAndOrderReadiness__wide">
									<span class="lootAndOrderReadiness__bar{if $raidAttunement[isComplete]} lootAndOrderReadiness__bar--complete{/if}" aria-hidden="true">{foreach from=$raidAttunement[stages] item=raidStage}<span style="flex-grow: {$raidStage[total]}"><span style="width: {$raidStage[percent]}%"></span></span>{/foreach}</span>
								</td>
								<td class="lootAndOrderReadiness__steps">{#$raidAttunement[count]} / {#$raidAttunement[total]}</td>
								<td class="lootAndOrderReadiness__wide">
									{if $raidAttunement[isComplete]}
										<span class="lootAndOrderReadiness__good">{icon name='circle-check' type='solid'} {lang}wcf.lootandorder.readiness.complete{/lang}</span>
									{else}
										<ul class="lootAndOrderReadiness__quests">{foreach from=$raidAttunement[next] item=raidQuestID}<li>{include file='__lootAndOrderReadinessQuest'}</li>{/foreach}</ul>
									{/if}
								</td>
							{else}
								<td class="lootAndOrderReadiness__wide" colspan="3">{lang}wcf.lootandorder.readiness.unknown{/lang}{if $raidEntry[isHidden]} <small>{lang}wcf.lootandorder.readiness.unknown.hidden{/lang}</small>{/if}</td>
							{/if}
						</tr>
					{/foreach}
				</tbody>
			</table>
		{else}
			{include file='__lootAndOrderReadinessNearest'}
		{/if}
	</section>

	{if $raidCompanions|count}
		<section class="section lootAndOrderArmory__panel">
			<h2 class="sectionTitle">{lang}wcf.lootandorder.readiness.companions{/lang}</h2>
			<p class="lootAndOrderReadiness__hint">{lang}wcf.lootandorder.readiness.companions.description{/lang}</p>
			<ul class="lootAndOrderReadiness__companions">
				{foreach from=$raidCompanions item=raidGroup}
					<li>
						<ul class="lootAndOrderReadiness__quests">
							{foreach from=$raidGroup[questIDs] item=raidQuestID}
								<li>{include file='__lootAndOrderReadinessQuest'}{if $raidQuests[$raidQuestID]|isset}<small>{$raidQuests[$raidQuestID]->getSubtitle()}</small>{/if}</li>
							{/foreach}
						</ul>
						<ul class="lootAndOrderHallCharacters">{include file='__lootAndOrderGuildHallCharacters' hallCharacters=$raidGroup[characters] hallLimit=0 hallListID=''}</ul>
					</li>
				{/foreach}
			</ul>
		</section>
	{/if}

	{if $raidIsLead && $raidEntries|count}
		<section class="section lootAndOrderArmory__panel lootAndOrderReadiness__gear">
			<h2 class="sectionTitle">{lang}wcf.lootandorder.readiness.gear{/lang}</h2>
			<p class="lootAndOrderReadiness__hint">{lang}wcf.lootandorder.readiness.gear.description{/lang}</p>
			<table class="lootAndOrderReadiness__table">
				<thead>
					<tr>
						<th scope="col">{lang}wcf.lootandorder.readiness.character{/lang}</th>
						<th scope="col">{lang}wcf.lootandorder.readiness.enchantments{/lang}</th>
						<th scope="col">{lang}wcf.lootandorder.readiness.empty{/lang}</th>
						<th scope="col">{lang}wcf.lootandorder.readiness.durability{/lang}</th>
						<th scope="col">{lang}wcf.lootandorder.readiness.fireResistance{/lang}</th>
						<th scope="col">{lang}wcf.lootandorder.readiness.lastLogin{/lang}</th>
					</tr>
				</thead>
				<tbody>
					{foreach from=$raidEntries item=raidEntry}
						{assign var=raidGear value=$raidEntry[gear]}
						<tr>
							<th scope="row" class="lootAndOrderReadiness__wide">{include file='__lootAndOrderReadinessCharacter' raidCharacter=$raidEntry[character]}</th>
							{if $raidGear !== null}
								<td data-label="{lang}wcf.lootandorder.readiness.enchantments{/lang}"><span class="lootAndOrderReadiness__{if $raidGear[missing]|count}warning{else}good{/if}">{lang done=$raidGear[enchanted] total=$raidGear[enchantable]}wcf.lootandorder.readiness.of{/lang}</span>{if $raidGear[missing]|count} <small>{lang}wcf.lootandorder.readiness.missing{/lang} {include file='__lootAndOrderReadinessSlots' raidSlots=$raidGear[missing]}</small>{/if}</td>
								<td data-label="{lang}wcf.lootandorder.readiness.empty{/lang}">{if $raidGear[empty]|count}<span class="lootAndOrderReadiness__warning">{include file='__lootAndOrderReadinessSlots' raidSlots=$raidGear[empty]}</span>{else}{lang}wcf.lootandorder.readiness.empty.none{/lang}{/if}</td>
								<td data-label="{lang}wcf.lootandorder.readiness.durability{/lang}">{if $raidGear[durability] !== null}<span{if $raidGear[needsRepair]} class="lootAndOrderReadiness__bad"{/if}>{$raidGear[durability]} %</span>{if $raidGear[needsRepair]} <small>{lang}wcf.lootandorder.readiness.repair{/lang}{if $raidGear[lowest] !== null}{assign var=raidSlot value=$raidGear[lowest][slot]} ({lang}wcf.lootandorder.readiness.slot.{$raidSlot}{/lang}: {$raidGear[lowest][percent]} %){/if}</small>{/if}{else}–{/if}</td>
								<td data-label="{lang}wcf.lootandorder.readiness.fireResistance{/lang}">{if $raidGear[fireResistance] !== null}{#$raidGear[fireResistance]}{else}–{/if}</td>
							{else}
								<td colspan="4">{lang}wcf.lootandorder.readiness.unknown{/lang}</td>
							{/if}
							<td data-label="{lang}wcf.lootandorder.readiness.lastLogin{/lang}">{if $raidEntry[character]->lastLogin}{time time=$raidEntry[character]->lastLogin}{if $raidEntry[isStale]} <small class="lootAndOrderReadiness__warning">{lang}wcf.lootandorder.readiness.stale{/lang}</small>{/if}{else}–{/if}</td>
						</tr>
					{/foreach}
				</tbody>
			</table>
		</section>
	{/if}
</div>

{include file='footer'}
