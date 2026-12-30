{* „3 von 8 Charakteren ab Stufe 55 sind eingestimmt“ (ab Roster 0.39.0): Reiter „Raid“ und Kachel im Überblick; raidCount aus
   RaidReadiness::count(). *}
{if $raidCount[known]}
	<p class="lootAndOrderReadiness__count"><span class="lootAndOrderHallNumber">{lang done=$raidCount[complete] total=$raidCount[known]}wcf.lootandorder.readiness.of{/lang}</span> {lang}wcf.lootandorder.readiness.count{/lang}</p>
{else}
	<p class="lootAndOrderReadiness__count">{lang}wcf.lootandorder.readiness.preparation.unknown{/lang}</p>
{/if}
