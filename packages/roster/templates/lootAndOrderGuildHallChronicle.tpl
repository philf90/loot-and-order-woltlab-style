{* Reiter „Dungeon-Chronik“ der Gildenhalle (ab Roster 0.29.0, LootAndOrderGuildHallChroniclePage): chronicleMonths = Name des
   Monats => Einträge aus DungeonChronicle mit date und isoDate. *}
{capture assign='contentDescription'}{lang}wcf.lootandorder.guildHall.membersOnly{/lang}{/capture}

{include file='__lootAndOrderGuildHallHeader'}

{if $bossCount}
	<div class="section lootAndOrderGuildHall__intro">
		<p>{lang}wcf.lootandorder.chronicle.description{/lang}{if $hasInexact} {lang}wcf.lootandorder.chronicle.description.until{/lang}{/if}</p>
	</div>

	<div class="lootAndOrderArmory__panels lootAndOrderGuildHall">
		<section class="section lootAndOrderArmory__panel">
			<h2 class="sectionTitle">{lang}wcf.lootandorder.chronicle.count{/lang}</h2>
			{foreach from=$chronicleMonths key=chronicleMonth item=chronicleEntries}
				<section class="lootAndOrderChronicle">
					<h3 class="lootAndOrderChronicle__month">{$chronicleMonth}</h3>
					<ol class="lootAndOrderChronicle__list">
						{foreach from=$chronicleEntries item=chronicleEntry}
							<li class="lootAndOrderChronicle__entry">
								<span class="lootAndOrderChronicle__date">{if !$chronicleEntry[exact]}{lang}wcf.lootandorder.chronicle.until{/lang} {/if}<time datetime="{$chronicleEntry[isoDate]}">{$chronicleEntry[date]}</time></span>
								<span class="lootAndOrderChronicle__boss"><strong>{$chronicleEntry[name]}</strong>{if $chronicleEntry[dungeon] !== ''} <small>{$chronicleEntry[dungeon]}</small>{/if}</span>
								<div class="lootAndOrderChronicle__characters">
									<ul class="lootAndOrderHallCharacters">{include file='__lootAndOrderGuildHallCharacters' hallCharacters=$chronicleEntry[first] hallLimit=$maxCharacters hallListID='first'|concat:$chronicleEntry[statisticID]}</ul>
									{if $chronicleEntry[others]|count}
										<div class="lootAndOrderChronicle__others">
											<span>{lang}wcf.lootandorder.chronicle.others{/lang}</span>
											<ul class="lootAndOrderHallCharacters">{include file='__lootAndOrderGuildHallCharacters' hallCharacters=$chronicleEntry[others] hallLimit=$maxCharacters hallListID='others'|concat:$chronicleEntry[statisticID]}</ul>
										</div>
									{/if}
								</div>
								<span class="lootAndOrderChronicle__kills">{lang kills=$chronicleEntry[kills]}wcf.lootandorder.chronicle.kills{/lang}</span>
							</li>
						{/foreach}
					</ol>
				</section>
			{/foreach}
		</section>
	</div>
	{include file='__lootAndOrderMoreScript'}
{else}
	<woltlab-core-notice type="info">{lang}wcf.lootandorder.chronicle.empty{/lang}</woltlab-core-notice>
{/if}

{include file='footer'}
