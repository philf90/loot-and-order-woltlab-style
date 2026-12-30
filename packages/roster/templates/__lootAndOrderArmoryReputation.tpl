{* Ruf eines Charakters (ab Roster 0.38.0, __lootAndOrderArmoryPanels); erwartet $reputationGroups aus CharacterReputation::getGroups().
   Auf dem Telefon ist nur die erste Gruppe offen: Die Liste folgt wie beim Talentbaum auf das leere <details>, so entscheidet
   allein das CSS. Rufstufe und Punkte stehen als Text da, Balken und Farbe sind nur Beiwerk. *}
<section class="section lootAndOrderArmory__panel lootAndOrderArmory__panel--reputation">
	<h2 class="sectionTitle">{lang}wcf.lootandorder.armory.reputation{/lang}</h2>
	<p class="lootAndOrderReputation__hint">{lang}wcf.lootandorder.armory.reputation.hint{/lang}</p>
	<div class="lootAndOrderReputation">
		{foreach from=$reputationGroups item=group name=reputationGroups}
			<div class="lootAndOrderReputation__group{if !$tpl[foreach][reputationGroups][first]} lootAndOrderReputation__group--folded{/if}">
				<h3 class="lootAndOrderReputation__title">{lang}wcf.lootandorder.armory.reputation.group.{$group[key]}{/lang} <span class="lootAndOrderReputation__count">{#$group[factions]|count}</span></h3>
				{if !$tpl[foreach][reputationGroups][first]}
					<details class="lootAndOrderReputation__toggle">
						<summary>{lang}wcf.lootandorder.armory.reputation.group.{$group[key]}{/lang} <span class="lootAndOrderReputation__count">{#$group[factions]|count}</span></summary>
					</details>
				{/if}
				<ul class="lootAndOrderReputation__factions">
					{foreach from=$group[factions] item=faction}
						<li class="lootAndOrderReputation__faction lootAndOrderReputation__faction--{$faction[standing]}">
							<span class="lootAndOrderReputation__name">{$faction[name]}</span>
							<span class="lootAndOrderReputation__tier">{$faction[tierName]}</span>
							<span class="lootAndOrderArmory__bar" aria-hidden="true"><span style="width: {$faction[percent]}%"></span></span>
							{if $faction[tier] < 7}<span class="lootAndOrderReputation__value">{#$faction[value]} / {#$faction[max]}</span>{/if}
						</li>
					{/foreach}
				</ul>
			</div>
		{/foreach}
	</div>
</section>
