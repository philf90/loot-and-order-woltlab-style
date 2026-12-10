{* Armory eines Charakters (Roster 0.8.0), Aufbau nach der Karte „WoW Arsenal“ von HA-WOW; Daten: LootAndOrderCharacterPage *}
{capture assign='pageTitle'}{$character->getTitle()} – {lang}wcf.lootandorder.armory{/lang}{/capture}

{capture assign='contentHeader'}
	<header class="contentHeader lootAndOrderArmory__header">
		<div class="contentHeaderIcon">
			<span class="lootAndOrderArmory__avatar">{if $avatarUrl !== null}<img src="{$avatarUrl}" alt="" width="64" height="64">{/if}</span>
		</div>

		<div class="contentHeaderTitle">
			<h1 class="contentTitle">{$character->getTitle()}</h1>
			<ul class="inlineList contentHeaderMetaData">
				<li>{lang}wcf.lootandorder.armory.gameVersion{/lang}</li>
				{if $character->level}<li>{lang level=$character->level}wcf.lootandorder.armory.level{/lang}</li>{/if}
				{if $character->getRaceName() !== ''}<li>{$character->getRaceName()}</li>{/if}
				{if $character->getClassName() !== ''}<li>{$character->getClassName()}</li>{/if}
			</ul>
		</div>
	</header>
{/capture}

{include file='header'}

{if $armory === null}
	{if $armoryStatus === 'notConfigured'}
		<woltlab-core-notice type="info">{lang}wcf.lootandorder.armory.status.notConfigured{/lang}</woltlab-core-notice>
	{elseif $armoryStatus === 'error'}
		<woltlab-core-notice type="error">{lang}wcf.lootandorder.armory.status.error{/lang}</woltlab-core-notice>
	{else}
		<woltlab-core-notice type="info">{lang}wcf.lootandorder.armory.status.notFound{/lang}</woltlab-core-notice>
	{/if}
{elseif $armoryStatus !== 'ok'}
	<woltlab-core-notice type="warning">{lang time=$armoryLastFetch}wcf.lootandorder.armory.status.stale{/lang}</woltlab-core-notice>
{/if}

<div class="section lootAndOrderArmory">
	<ul class="lootAndOrderArmory__facts">
		{if $armory !== null && $armory[profile][factionName] !== null}<li>{$armory[profile][factionName]}</li>{/if}
		{if $armory !== null && $armory[profile][rulesetName] !== null}<li>{lang}wcf.lootandorder.armory.ruleset{/lang}: <strong>{$armory[profile][rulesetName]}</strong></li>{/if}
		<li>{lang}wcf.lootandorder.character.guild{/lang}: <strong>{if $character->isInGuild()}{if $armory !== null && $armory[profile][guildName] !== null}{$armory[profile][guildName]} · {/if}{$character->getGuildRankLabel()}{elseif !$guildSynced}{lang}wcf.lootandorder.character.guildUnknown{/lang}{else}{lang}wcf.lootandorder.character.notInGuild{/lang}{/if}</strong></li>
		{if $owner !== null}<li>{lang}wcf.lootandorder.character.player{/lang}: {user object=$owner}</li>{/if}
		{if $armoryLastFetch}<li>{lang}wcf.lootandorder.armory.lastFetch{/lang}: {time time=$armoryLastFetch}</li>{/if}
	</ul>

	{if $armory !== null}
		<div class="lootAndOrderArmory__doll">
			<div class="lootAndOrderArmory__column lootAndOrderArmory__column--left">
				{foreach from=$slots[left] item=slot}{include file='__lootAndOrderArmorySlot' side='left'}{/foreach}
			</div>
			<div class="lootAndOrderArmory__figure">
				{if $figureUrl !== null}<img src="{$figureUrl}" alt="{lang name=$character->getTitle()}wcf.lootandorder.armory.figure{/lang}" loading="lazy">{/if}
			</div>
			<div class="lootAndOrderArmory__column lootAndOrderArmory__column--right">
				{foreach from=$slots[right] item=slot}{include file='__lootAndOrderArmorySlot' side='right'}{/foreach}
			</div>
			<div class="lootAndOrderArmory__weapons">
				{foreach from=$slots[bottom] item=slot}{include file='__lootAndOrderArmorySlot' side='bottom'}{/foreach}
			</div>
		</div>
		<p class="lootAndOrderArmory__hint">{lang}wcf.lootandorder.armory.tooltipHint{/lang}</p>

		<ul class="lootAndOrderArmory__tiles">
			<li class="lootAndOrderArmory__tile"><span class="lootAndOrderArmory__tileValue">{#$character->level}</span><span class="lootAndOrderArmory__tileLabel">{lang}wcf.lootandorder.character.level{/lang}</span></li>
			{if $talentPoints}<li class="lootAndOrderArmory__tile"><span class="lootAndOrderArmory__tileValue">{#$talentPoints}</span><span class="lootAndOrderArmory__tileLabel">{lang}wcf.lootandorder.armory.talentPoints{/lang}</span></li>{/if}
			{if $armory[profile][achievementPoints] !== null}<li class="lootAndOrderArmory__tile"><span class="lootAndOrderArmory__tileValue">{#$armory[profile][achievementPoints]}</span><span class="lootAndOrderArmory__tileLabel">{lang}wcf.lootandorder.armory.achievementPoints{/lang}</span></li>{/if}
			{if $armory[mounts] !== null}<li class="lootAndOrderArmory__tile"><span class="lootAndOrderArmory__tileValue">{#$armory[mounts]}</span><span class="lootAndOrderArmory__tileLabel">{lang}wcf.lootandorder.armory.mounts{/lang}</span></li>{/if}
			{if $armory[honorableKills] !== null}<li class="lootAndOrderArmory__tile"><span class="lootAndOrderArmory__tileValue">{#$armory[honorableKills]}</span><span class="lootAndOrderArmory__tileLabel">{lang}wcf.lootandorder.armory.honorableKills{/lang}</span></li>{/if}
		</ul>
	{/if}
</div>

{if $armory !== null && ($statGroups|count || $armory[talents]|count || $professions|count)}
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
			<section class="section lootAndOrderArmory__panel">
				<h2 class="sectionTitle">{lang}wcf.lootandorder.armory.talents{/lang}</h2>
				<dl class="plain dataList">
					{foreach from=$armory[talents] item=tree}
						<dt>{$tree[name]}</dt>
						<dd>{lang points=$tree[points]}wcf.lootandorder.armory.talentTreePoints{/lang}</dd>
					{/foreach}
				</dl>
			</section>
		{/if}

		{if $professions|count}
			<section class="section lootAndOrderArmory__panel">
				<h2 class="sectionTitle">{lang}wcf.lootandorder.armory.professions{/lang}</h2>
				<ul class="lootAndOrderArmory__professions">
					{foreach from=$professions item=profession}
						<li class="lootAndOrderArmory__profession{if !$profession[primary]} lootAndOrderArmory__profession--secondary{/if}">
							<span class="lootAndOrderArmory__professionName">{$profession[name]}</span>
							<span class="lootAndOrderArmory__professionSkill">{lang skill=$profession[skill] max=$profession[max]}wcf.lootandorder.armory.professionSkill{/lang}</span>
							<span class="lootAndOrderArmory__bar" aria-hidden="true"><span style="width: {$profession[percent]}%"></span></span>
						</li>
					{/foreach}
				</ul>
			</section>
		{/if}
	</div>
{/if}

<p class="lootAndOrderArmory__source"><small>{lang}wcf.lootandorder.armory.source{/lang}</small></p>

<script data-relocate="true">
	require(["WoltLabSuite/Core/Component/Dialog", "WoltLabSuite/Core/Ui/Alignment"], ({ dialogFactory }, UiAlignment) => {
		const armory = document.querySelector(".lootAndOrderArmory");
		if (armory === null) {
			return;
		}

		let popover = null;
		const hide = () => {
			if (popover !== null) {
				popover.hidden = true;
			}
		};

		armory.querySelectorAll("[data-armory-tooltip]").forEach((button) => {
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
				const name = button.querySelector(".lootAndOrderArmory__itemName")?.textContent.trim() || "";
				dialogFactory().fromElement(template).withoutControls().show(name);
			});
		});
		window.addEventListener("scroll", hide, { passive: true });
	});
</script>

{include file='footer'}
