{* Reiter „Ruhmeshalle“ der Gildenhalle (ab Roster 0.29.0, LootAndOrderGuildHallFamePage): fame aus HallOfFame::get(), fameMonth =
   Name des gezeigten Monats, fameSince = Beginn der Zählung, wenn sie erst in diesem Monat begann. Ab 0.29.1 eine
   Karte je Wert mit Bild; die Karten nutzen lootAndOrderArmory__panel wie die der Chronik. *}
{capture assign='contentDescription'}{if $lastStatisticUpdate}{lang}wcf.lootandorder.fame.lastUpdate{/lang} {time time=$lastStatisticUpdate}{else}{lang}wcf.lootandorder.guildHall.membersOnly{/lang}{/if}{/capture}

{include file='__lootAndOrderGuildHallHeader'}

{if $fame[hasData]}
	<div class="section lootAndOrderGuildHall__intro">
		<p>{lang}wcf.lootandorder.fame.description{/lang}</p>
		{if $otherMonthName !== ''}
			<a href="{if $fame[isPrevious]}{link controller='LootAndOrderGuildHallFame'}{/link}{else}{link controller='LootAndOrderGuildHallFame'}previousMonth=1{/link}{/if}" class="button">{lang}wcf.lootandorder.fame.otherMonth{/lang}</a>
		{/if}
	</div>

	<ul class="lootAndOrderHall lootAndOrderArmory__panels lootAndOrderHallCards">
		{foreach from=$fame[rows] item=fameRow}
			<li class="section lootAndOrderArmory__panel lootAndOrderHallCard lootAndOrderFame">
				<div class="lootAndOrderFame__header">
					<img src="{$__wcf->getPath()}images/lootandorder/statistics/{$fameRow[key]}.webp" width="72" height="72" alt="">
					<div class="lootAndOrderFame__sum">
						<h2 class="lootAndOrderFame__title">{lang}wcf.lootandorder.statistic.{$fameRow[key]}{/lang}</h2>
						<p class="lootAndOrderHallNumber">{#$fameRow[sum]}</p>
						<p class="lootAndOrderFame__gain">{lang gain=$fameRow[gain]}wcf.lootandorder.fame.gain{/lang}</p>
					</div>
				</div>
				{if $fameRow[totalBest] !== null}
					<dl class="plain lootAndOrderFame__best">
						{foreach from=$fameBestColumns item=fameColumn}
							<div>
								<dt>{if $fameColumn === 'monthBest'}{lang}wcf.lootandorder.fame.best.month{/lang}{else}{lang}wcf.lootandorder.fame.best.total{/lang}{/if}</dt>
								<dd>
									{if $fameRow[$fameColumn] !== null}
										{assign var=fameBest value=$fameRow[$fameColumn]}
										<ul class="lootAndOrderHallCharacters">{include file='__lootAndOrderGuildHallCharacters' hallCharacters=$fameBest[characters] hallLimit=$maxCharacters hallListID=''}</ul>
										<strong class="lootAndOrderFame__value">{#$fameBest[value]}</strong>
									{else}
										{lang}wcf.lootandorder.fame.best.none{/lang}
									{/if}
								</dd>
							</div>
						{/foreach}
					</dl>
				{/if}
			</li>
		{/foreach}
	</ul>
{else}
	<woltlab-core-notice type="info">{lang}wcf.lootandorder.fame.empty{/lang}</woltlab-core-notice>
{/if}

{include file='footer'}
