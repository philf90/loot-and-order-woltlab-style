{* Statt des Raid-Rosters, wenn die Aufbewahrung der Anmeldungen abgelaufen ist (F7, ab 0.4.0). Variable: $lootAndOrderRaid (title, days). *}
<section class="section lootAndOrderRaidRoster">
	<header class="sectionHeader">
		<h2 class="sectionTitle">{lang}wcf.lootandorder.raid.roster.title{/lang}</h2>
		<p class="sectionDescription">{$lootAndOrderRaid->title}</p>
	</header>

	<woltlab-core-notice type="info">{lang days=$lootAndOrderRaid->days}wcf.lootandorder.raid.roster.expired{/lang}</woltlab-core-notice>
</section>
