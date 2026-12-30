{* Block „Raid-Vorbereitung“ (ab Roster 0.39.0, __lootAndOrderArmoryPanels); erwartet $raidReadiness aus RaidReadiness::getForCharacter() und
   $raidIsOwn. Auf dem Telefon ist nur die laufende Etappe offen: Die Liste folgt wie beim Ruf auf das leere <details>, so entscheidet allein das
   CSS. *}
{assign var=raidAttunement value=$raidReadiness[attunement]}
{assign var=raidQuests value=$raidReadiness[quests]}
{assign var=raidGear value=$raidReadiness[gear]}
<section class="section lootAndOrderArmory__panel lootAndOrderArmory__panel--readiness lootAndOrderReadiness">
	<h2 class="sectionTitle">{lang}wcf.lootandorder.readiness.preparation{/lang}</h2>
	{if $raidAttunement !== null}
		<div class="lootAndOrderReadiness__count">
			<span class="lootAndOrderHallNumber">{lang done=$raidAttunement[count] total=$raidAttunement[total]}wcf.lootandorder.readiness.of{/lang}</span>
			{lang}wcf.lootandorder.readiness.preparation.steps{/lang}
			{if $raidAttunement[isComplete]}
				<span class="lootAndOrderReadiness__good">{icon name='circle-check' type='solid'} {lang}wcf.lootandorder.readiness.complete{/lang}</span>
			{else}
				<span class="lootAndOrderReadiness__next">{lang}wcf.lootandorder.readiness.next{/lang}: {foreach from=$raidAttunement[next] item=raidQuestID}{include file='__lootAndOrderReadinessQuest'}{/foreach}</span>
			{/if}
		</div>
		<div class="lootAndOrderReadiness__stages">
			{foreach from=$raidAttunement[stages] item=raidStage}
				<div class="lootAndOrderReadiness__stage{if !$raidStage[isCurrent]} lootAndOrderReadiness__stage--folded{/if}">
					<h3 class="lootAndOrderReadiness__stageTitle">{lang}wcf.lootandorder.readiness.stage.{$raidStage[key]}{/lang} <small>{#$raidStage[done]} / {#$raidStage[total]}</small></h3>
					{if !$raidStage[isCurrent]}
						<details class="lootAndOrderReadiness__toggle">
							<summary>{lang}wcf.lootandorder.readiness.stage.{$raidStage[key]}{/lang} <small>{#$raidStage[done]} / {#$raidStage[total]}</small></summary>
						</details>
					{/if}
					<ol class="lootAndOrderReadiness__checklist">
						{foreach from=$raidStage[quests] item=raidStep}
							{assign var=raidQuestID value=$raidStep[questID]}
							<li class="lootAndOrderReadiness__step lootAndOrderReadiness__step--{$raidStep[state]}">
								{if $raidStep[state] === 'done'}{icon name='circle-check' type='solid'}{elseif $raidStep[state] === 'next'}{icon name='circle-chevron-right' type='solid'}{else}{icon name='circle'}{/if}
								<span><span class="lootAndOrderReadiness__state">{lang}wcf.lootandorder.readiness.step.{$raidStep[state]}{/lang}: </span>{if $raidStep[state] === 'next'}{include file='__lootAndOrderReadinessQuest'}{elseif $raidQuests[$raidQuestID]|isset}{$raidQuests[$raidQuestID]->name}{else}{lang}wcf.lootandorder.quest.type{/lang} {$raidQuestID}{/if}</span>
							</li>
						{/foreach}
					</ol>
				</div>
			{/foreach}
		</div>
	{else}
		<p>{lang}wcf.lootandorder.readiness.preparation.unknown{/lang}{if $raidReadiness[isHidden]} {lang}wcf.lootandorder.readiness.unknown.hidden{/lang}{/if}</p>
	{/if}

	{if $raidReadiness[showGear]}
		<div class="lootAndOrderReadiness__gearFacts">
			<p class="lootAndOrderReadiness__hint">
				{if $raidIsOwn}{lang}wcf.lootandorder.readiness.preparation.gearOwn{/lang}{else}{lang}wcf.lootandorder.readiness.preparation.gearLead{/lang}{/if}
				{if $character->lastLogin}{lang}wcf.lootandorder.readiness.lastLogin{/lang}: {time time=$character->lastLogin}{if $raidReadiness[isStale]} <span class="lootAndOrderReadiness__warning">({lang}wcf.lootandorder.readiness.stale{/lang})</span>{/if}{/if}
			</p>
			{if $raidGear !== null}
				<dl class="plain lootAndOrderReadiness__facts">
					<div>
						<dt>{lang}wcf.lootandorder.readiness.enchantments{/lang}</dt>
						<dd>
							<strong{if $raidGear[missing]|count} class="lootAndOrderReadiness__warning"{/if}>{lang done=$raidGear[enchanted] total=$raidGear[enchantable]}wcf.lootandorder.readiness.of{/lang}</strong>
							{if $raidGear[missing]|count}<small>{lang}wcf.lootandorder.readiness.missing{/lang} {include file='__lootAndOrderReadinessSlots' raidSlots=$raidGear[missing]}</small>{/if}
							{if $raidGear[optional]|count}<small>{lang}wcf.lootandorder.readiness.optional{/lang} {include file='__lootAndOrderReadinessSlots' raidSlots=$raidGear[optional]}</small>{/if}
						</dd>
					</div>
					<div>
						<dt>{lang}wcf.lootandorder.readiness.empty{/lang}</dt>
						<dd>
							<strong{if $raidGear[empty]|count} class="lootAndOrderReadiness__warning"{/if}>{#$raidGear[empty]|count}</strong>
							{if $raidGear[empty]|count}<small>{include file='__lootAndOrderReadinessSlots' raidSlots=$raidGear[empty]}</small>{/if}
						</dd>
					</div>
					<div>
						<dt>{lang}wcf.lootandorder.readiness.durability{/lang}</dt>
						<dd>
							<strong{if $raidGear[needsRepair]} class="lootAndOrderReadiness__bad"{/if}>{if $raidGear[durability] !== null}{$raidGear[durability]} %{else}–{/if}</strong>
							{if $raidGear[needsRepair]}<small>{lang}wcf.lootandorder.readiness.repair{/lang}</small>{/if}
							{if $raidGear[lowest] !== null}{assign var=raidSlot value=$raidGear[lowest][slot]}<small>{lang}wcf.lootandorder.readiness.lowest{/lang} {lang}wcf.lootandorder.readiness.slot.{$raidSlot}{/lang}, {$raidGear[lowest][percent]} %</small>{/if}
						</dd>
					</div>
					<div>
						<dt>{lang}wcf.lootandorder.readiness.fireResistance{/lang}</dt>
						<dd>
							<strong>{if $raidGear[fireResistance] !== null}{#$raidGear[fireResistance]}{else}–{/if}</strong>
							<small>{lang}wcf.lootandorder.readiness.fireResistance.description{/lang}</small>
						</dd>
					</div>
				</dl>
			{else}
				<p>{lang}wcf.lootandorder.readiness.preparation.gearUnknown{/lang}</p>
			{/if}
		</div>
	{/if}
</section>
