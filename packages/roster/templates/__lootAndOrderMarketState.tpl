{* Auktionshaus und Stand der Preise (ab Roster 0.30.0); erwartet $marketState aus MarketRefresh::getDataState(). *}
<p class="lootAndOrderMarketState">{if $marketState[houseName] !== ''}{$marketState[houseName]}. {/if}{lang}wcf.lootandorder.workbench.dataTime{/lang} {time time=$marketState[time]}{if $marketState[isStale]}. <strong>{lang}wcf.lootandorder.workbench.stale{/lang}</strong>{/if}</p>
