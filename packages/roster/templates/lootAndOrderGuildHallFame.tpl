{* Reiter „Ruhmeshalle“ der Gildenhalle (ab Roster 0.29.0, LootAndOrderGuildHallFamePage): fame aus HallOfFame::get(), fameMonth =
   Name des gezeigten Monats, fameSince = Beginn der Zählung, wenn sie erst in diesem Monat begann. *}
{capture assign='contentDescription'}{if $lastStatisticUpdate}{lang}wcf.lootandorder.fame.lastUpdate{/lang} {time time=$lastStatisticUpdate}{else}{lang}wcf.lootandorder.guildHall.membersOnly{/lang}{/if}{/capture}

{include file='__lootAndOrderGuildHallHeader'}

{if $fame[hasData]}
	<div class="section lootAndOrderGuildHall__intro">
		<p>{lang}wcf.lootandorder.fame.description{/lang}</p>
		{if $otherMonthName !== ''}
			<a href="{if $fame[isPrevious]}{link controller='LootAndOrderGuildHallFame'}{/link}{else}{link controller='LootAndOrderGuildHallFame'}previousMonth=1{/link}{/if}" class="button">{lang}wcf.lootandorder.fame.otherMonth{/lang}</a>
		{/if}
	</div>

	<div class="lootAndOrderArmory__panels lootAndOrderGuildHall">
		<section class="section lootAndOrderArmory__panel">
			<h2 class="sectionTitle">{lang}wcf.lootandorder.fame.sums{/lang}</h2>
			<dl class="plain lootAndOrderHallSums">
				{foreach from=$fame[rows] item=fameRow}
					<div>
						<dt>{lang}wcf.lootandorder.statistic.{$fameRow[key]}{/lang}</dt>
						<dd class="lootAndOrderHallNumber">{#$fameRow[sum]}</dd>
						<dd class="lootAndOrderHallSums__gain">{lang gain=$fameRow[gain]}wcf.lootandorder.fame.gain{/lang}</dd>
					</div>
				{/foreach}
			</dl>
		</section>

		<section class="section lootAndOrderArmory__panel">
			<h2 class="sectionTitle">{lang}wcf.lootandorder.fame.best{/lang}</h2>
			<div class="lootAndOrderBest" role="table" aria-label="{lang}wcf.lootandorder.fame.best{/lang}">
				<div class="lootAndOrderBest__row lootAndOrderBest__row--head" role="row">
					<span role="columnheader">{lang}wcf.lootandorder.fame.best.value{/lang}</span>
					<span role="columnheader">{lang}wcf.lootandorder.fame.best.month{/lang}</span>
					<span role="columnheader">{lang}wcf.lootandorder.fame.best.total{/lang}</span>
				</div>
				{foreach from=$fame[rows] item=fameRow}
					{if $fameRow[totalBest] !== null}
						<div class="lootAndOrderBest__row" role="row">
							<strong role="rowheader">{lang}wcf.lootandorder.statistic.{$fameRow[key]}{/lang}</strong>
							{foreach from=$fameBestColumns item=fameColumn}
								<div class="lootAndOrderBest__cell" role="cell">
									<span class="lootAndOrderBest__label" aria-hidden="true">{lang}wcf.lootandorder.fame.best.{if $fameColumn === 'monthBest'}month{else}total{/if}{/lang}</span>
									{if $fameRow[$fameColumn] !== null}
										{assign var=fameBest value=$fameRow[$fameColumn]}
										<ul class="lootAndOrderHallCharacters">{include file='__lootAndOrderGuildHallCharacters' hallCharacters=$fameBest[characters] hallLimit=$maxCharacters hallListID=''}</ul>
										<strong class="lootAndOrderBest__value">{#$fameBest[value]}</strong>
									{else}
										<span>{lang}wcf.lootandorder.fame.best.none{/lang}</span>
									{/if}
								</div>
							{/foreach}
						</div>
					{/if}
				{/foreach}
			</div>
		</section>
	</div>
{else}
	<woltlab-core-notice type="info">{lang}wcf.lootandorder.fame.empty{/lang}</woltlab-core-notice>
{/if}

{include file='footer'}
