{* Werte, Talente, Berufe, Quellenhinweis und Tooltip-Skript der Armory (seit Roster 0.8.3 eigenes Template, genutzt
   von lootAndOrderCharacter und dem Bewerbungspaket). Erwartet $armory, $statGroups und $professions (ArmoryView); das
   Skript versorgt alle Elemente mit data-armory-tooltip in der Ausrüstung und in den Bereichen. Ab 0.19.0 optional je Beruf `recipeUrl` und
   `recipeCount` sowie $recipeCountTotal und $recipeListUrl (LootAndOrderCharacterPage): Verweise auf „Rezepte von
   <Charakter>“; ohne diese Werte (Bewerbungspaket) bleibt der Berufe-Block wie bisher. Ab 0.20.0 die Talentbäume aus
   $talentTrees (ArmoryView::variables(), je Baum `iconUrl`: Symbol der Spezialisierung, Platzhalter ohne Symbol). Ab 0.27.0
   je Baum optional `grid`: der ganze Baum (__lootAndOrderArmoryTalentTree) statt nur der Punkte; Bäume ohne Punkte
   in der mobilen Ansicht eingeklappt, sonst offen daneben (ab 0.27.2; reines CSS: Der Baum folgt auf das leere <details>). Ab 0.38.0
   optional $reputationGroups: der Ruf (__lootAndOrderArmoryReputation), ab 0.39.0 optional $raidReadiness und
   $isOwnCharacter: die Raid-Vorbereitung (__lootAndOrderArmoryReadiness); ohne diese Werte (Bewerbungspaket) fehlen die Blöcke. *}
{if !$reputationGroups|isset}{assign var=reputationGroups value=[]}{/if}
{if !$raidReadiness|isset}{assign var=raidReadiness value=null}{/if}
{if $armory !== null && !$talentTrees|isset}{assign var=talentTrees value=$armory[talents]}{/if}
{if $armory !== null && ($statGroups|count || $armory[talents]|count || $professions|count || $reputationGroups|count || $raidReadiness !== null)}
	<div class="lootAndOrderArmory__panels">
		{if $statGroups|count}
			<section class="section lootAndOrderArmory__panel lootAndOrderArmory__panel--stats">
				<h2 class="sectionTitle">{lang}wcf.lootandorder.armory.stats{/lang}</h2>
				<div class="lootAndOrderArmory__statGroups">
					{foreach from=$statGroups key=group item=rows}
						<div class="lootAndOrderArmory__statGroup">
							<h3 class="lootAndOrderArmory__statGroupTitle">{lang}wcf.lootandorder.armory.statGroup.{$group}{/lang}</h3>
							<dl class="plain dataList">
								{foreach from=$rows item=row}
									<dt>{$row[label]}</dt>
									<dd>{$row[value]}{if $row[base] !== null} <small class="lootAndOrderArmory__base">({lang base=$row[base]}wcf.lootandorder.armory.statBase{/lang})</small>{/if}</dd>
								{/foreach}
							</dl>
						</div>
					{/foreach}
				</div>
			</section>
		{/if}

		{if $armory[talents]|count}
			{assign var=hasTalentGrid value=false}
			{foreach from=$talentTrees item=tree}{if $tree[grid]|isset}{assign var=hasTalentGrid value=true}{/if}{/foreach}
			<section class="section lootAndOrderArmory__panel{if $hasTalentGrid} lootAndOrderArmory__panel--talents{/if}">
				<h2 class="sectionTitle">{lang}wcf.lootandorder.armory.talents{/lang}</h2>
				{if $hasTalentGrid}
					<p class="lootAndOrderTalentTrees__hint">{lang}wcf.lootandorder.armory.talentHint{/lang}</p>
					<div class="lootAndOrderTalentTrees">
						{foreach from=$talentTrees item=tree}
							<div class="lootAndOrderTalentTrees__tree{if !$tree[points]} lootAndOrderTalentTrees__tree--empty{/if}">
								<h3 class="lootAndOrderTalentTrees__title">{include file='__lootAndOrderGameIcons' gameIconUrl=$tree[iconUrl] gameIconTitle=$tree[name]}<span>{$tree[name]}</span> <span class="lootAndOrderTalentTrees__points">{lang points=$tree[points]}wcf.lootandorder.armory.talentTreePoints{/lang}</span></h3>
								{if !$tree[points]}
									<details class="lootAndOrderTalentTrees__toggle">
										<summary>{include file='__lootAndOrderGameIcons' gameIconUrl=$tree[iconUrl] gameIconTitle=$tree[name]}<span>{$tree[name]}</span> <span class="lootAndOrderTalentTrees__points">{lang points=$tree[points]}wcf.lootandorder.armory.talentTreePoints{/lang}</span></summary>
									</details>
								{/if}
								{if $tree[grid]|isset}{include file='__lootAndOrderArmoryTalentTree'}{/if}
							</div>
						{/foreach}
					</div>
				{else}
				<dl class="plain dataList lootAndOrderArmory__talents">
					{foreach from=$talentTrees item=tree}
						{if $tree[iconUrl]|isset}{assign var=talentIconUrl value=$tree[iconUrl]}{else}{assign var=talentIconUrl value=null}{/if}
						<dt>{include file='__lootAndOrderGameIcons' gameIconUrl=$talentIconUrl gameIconTitle=$tree[name]}{$tree[name]}</dt>
						<dd>{lang points=$tree[points]}wcf.lootandorder.armory.talentTreePoints{/lang}</dd>
					{/foreach}
				</dl>
				{/if}
			</section>
		{/if}

		{if $professions|count}
			<section class="section lootAndOrderArmory__panel">
				<h2 class="sectionTitle">{lang}wcf.lootandorder.armory.professions{/lang}</h2>
				<ul class="lootAndOrderArmory__professions">
					{foreach from=$professions item=profession}
						<li class="lootAndOrderArmory__profession{if !$profession[primary]} lootAndOrderArmory__profession--secondary{/if}">
							{if $profession[recipeUrl]|isset}
								<a href="{$profession[recipeUrl]}" class="lootAndOrderArmory__professionName lootAndOrderArmory__professionLink">{include file='__lootAndOrderGameIcons' gameIconUrl=$profession[iconUrl] gameIconTitle=$profession[label]}{$profession[label]} <small>{lang count=$profession[recipeCount]}wcf.lootandorder.armory.professionRecipes{/lang}</small></a>
							{else}
								<span class="lootAndOrderArmory__professionName">{include file='__lootAndOrderGameIcons' gameIconUrl=$profession[iconUrl] gameIconTitle=$profession[label]}{$profession[label]}</span>
							{/if}
							<span class="lootAndOrderArmory__professionSkill">{lang skill=$profession[skill] max=$profession[max]}wcf.lootandorder.armory.professionSkill{/lang}</span>
							<span class="lootAndOrderArmory__bar" aria-hidden="true"><span style="width: {$profession[percent]}%"></span></span>
						</li>
					{/foreach}
				</ul>
				{if $recipeCountTotal|isset && $recipeCountTotal}
					<p class="lootAndOrderArmory__professionsLink"><a href="{$recipeListUrl}">{lang count=$recipeCountTotal}wcf.lootandorder.armory.allRecipes{/lang}</a></p>
				{/if}
			</section>
		{/if}
		{if $reputationGroups|count}{include file='__lootAndOrderArmoryReputation'}{/if}
		{if $raidReadiness !== null}{include file='__lootAndOrderArmoryReadiness' raidIsOwn=$isOwnCharacter}{/if}
	</div>
{/if}

<p class="lootAndOrderArmory__source"><small>{lang}wcf.lootandorder.armory.source{/lang}</small></p>

<script data-relocate="true">
	require(["WoltLabSuite/Core/Component/Dialog", "WoltLabSuite/Core/Ui/Alignment"], ({ dialogFactory }, UiAlignment) => {
		let popover = null;
		const hide = () => {
			if (popover !== null) {
				popover.hidden = true;
			}
		};

		// Ausrüstung und (ab 0.27.0) Talente
		document.querySelectorAll(".lootAndOrderArmory [data-armory-tooltip], .lootAndOrderArmory__panels [data-armory-tooltip]").forEach((button) => {
			const template = document.getElementById(button.dataset.armoryTooltip);
			if (template === null) {
				return;
			}

			// Maus: Tooltip neben dem Platz; Tippen, Klicken und Tastatur: als Dialog
			button.addEventListener("pointerenter", (event) => {
				if (event.pointerType !== "mouse") {
					return;
				}
				if (popover === null) {
					popover = document.createElement("div");
					popover.className = "lootAndOrderArmoryTooltip__popover";
					popover.setAttribute("aria-hidden", "true");
					document.body.append(popover);
				}
				popover.replaceChildren(template.content.cloneNode(true));
				popover.hidden = false;
				UiAlignment.set(popover, button, {
					horizontal: button.classList.contains("lootAndOrderArmory__slot--right") ? "right" : "left",
					vertical: "bottom",
					verticalOffset: 4,
				});
			});
			button.addEventListener("pointerleave", hide);
			button.addEventListener("click", () => {
				hide();
				const name = button.dataset.armoryTitle || button.querySelector(".lootAndOrderArmory__itemName")?.textContent.trim() || "";
				dialogFactory().fromElement(template).withoutControls().show(name);
			});
		});
		window.addEventListener("scroll", hide, { passive: true });
	});
</script>
