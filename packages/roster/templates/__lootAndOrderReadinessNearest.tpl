{* Ohne sichtbare Charaktere ab der Mindeststufe (ab Roster 0.39.0): Reiter „Raid“ und Kachel im Überblick; raidNearest aus
   RaidReadiness::getNearest(), erwartet classIconUrls. *}
{if $raidNearest !== null}
	<p>{lang}wcf.lootandorder.readiness.none{/lang}</p>
	{if $raidNearest|count}
		<p class="lootAndOrderReadiness__nearest">{lang}wcf.lootandorder.readiness.nearest{/lang}</p>
		<ul class="lootAndOrderReadiness__nearestList">{foreach from=$raidNearest item=raidCharacter}<li>{include file='__lootAndOrderReadinessCharacter'}</li>{/foreach}</ul>
	{/if}
{else}
	<p>{lang}wcf.lootandorder.readiness.preparation.unknown{/lang}</p>
{/if}
