{* Reiter „Dungeon-Chronik“ der Gildenhalle (ab Roster 0.29.0, LootAndOrderGuildHallChroniclePage): chronicleMonths = Name des
   Monats => Einträge aus DungeonChronicle mit date und isoDate. Ab 0.29.1 Banner mit dem neuesten Erstsieg und je Endgegner
   eine Karte; die Karten nutzen lootAndOrderArmory__panel, damit der Stil „Loot & Order“ sie auf Pergament setzt. *}
{capture assign='contentDescription'}{if $bossCount}{lang}wcf.lootandorder.chronicle.count{/lang}{else}{lang}wcf.lootandorder.guildHall.membersOnly{/lang}{/if}{/capture}

{include file='__lootAndOrderGuildHallHeader'}

{if $bossCount}
	<div class="section lootAndOrderGuildHall__intro">
		<p>{lang}wcf.lootandorder.chronicle.description{/lang}{if $hasInexact} {lang}wcf.lootandorder.chronicle.description.until{/lang}{/if}</p>
	</div>

	<div class="lootAndOrderHall">
		<section class="lootAndOrderHallBanner">
			<img src="{$__wcf->getPath()}images/lootandorder/statistics/dungeons.webp" width="72" height="72" alt="">
			<div>
				<h2 class="lootAndOrderHallBanner__title">{lang boss=$newestBoss[name]}wcf.lootandorder.chronicle.newest{/lang}</h2>
				<p>{if $newestBoss[dungeon] !== ''}{$newestBoss[dungeon]}, {/if}{if !$newestBoss[exact]}{lang}wcf.lootandorder.chronicle.until{/lang} {/if}<time datetime="{$newestBoss[isoDate]}">{$newestBoss[date]}</time></p>
				<ul class="lootAndOrderHallCharacters">{include file='__lootAndOrderGuildHallCharacters' hallCharacters=$newestBoss[first] hallLimit=$maxCharacters hallListID=''}</ul>
			</div>
		</section>

		{foreach from=$chronicleMonths key=chronicleMonth item=chronicleEntries}
			<section class="lootAndOrderChronicle">
				<h2 class="sectionTitle lootAndOrderChronicle__month">{$chronicleMonth}</h2>
				<ol class="lootAndOrderArmory__panels lootAndOrderHallCards lootAndOrderHallCards--bosses">
					{foreach from=$chronicleEntries item=chronicleEntry}
						<li class="section lootAndOrderArmory__panel lootAndOrderHallCard lootAndOrderChronicle__entry">
							<h3 class="lootAndOrderChronicle__dungeon">{if $chronicleEntry[dungeon] !== ''}{$chronicleEntry[dungeon]}{else}{$chronicleEntry[name]}{/if}</h3>
							{if $chronicleEntry[dungeon] !== ''}<p class="lootAndOrderChronicle__boss">{$chronicleEntry[name]}</p>{/if}
							<p class="lootAndOrderChronicle__facts">
								<strong class="lootAndOrderChronicle__kills">{lang kills=$chronicleEntry[kills]}wcf.lootandorder.chronicle.kills{/lang}</strong>
								<span>{if !$chronicleEntry[exact]}{lang}wcf.lootandorder.chronicle.until{/lang} {/if}<time datetime="{$chronicleEntry[isoDate]}">{$chronicleEntry[date]}</time></span>
							</p>
							<ul class="lootAndOrderHallCharacters">{include file='__lootAndOrderGuildHallCharacters' hallCharacters=$chronicleEntry[first] hallLimit=$maxCharacters hallListID='first'|concat:$chronicleEntry[statisticID]}</ul>
							{if $chronicleEntry[others]|count}
								<div class="lootAndOrderChronicle__others">
									<span>{lang}wcf.lootandorder.chronicle.others{/lang}</span>
									<ul class="lootAndOrderHallCharacters">{include file='__lootAndOrderGuildHallCharacters' hallCharacters=$chronicleEntry[others] hallLimit=$maxCharacters hallListID='others'|concat:$chronicleEntry[statisticID]}</ul>
								</div>
							{/if}
						</li>
					{/foreach}
				</ol>
			</section>
		{/foreach}
	</div>
	{include file='__lootAndOrderMoreScript'}
{else}
	<woltlab-core-notice type="info">{lang}wcf.lootandorder.chronicle.empty{/lang}</woltlab-core-notice>
{/if}

{include file='footer'}
