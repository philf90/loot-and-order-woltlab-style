{* Ausrüstung um das Ganzkörperbild, Hinweis und Kennzahlen der Armory (seit Roster 0.8.3 eigenes Template, genutzt von
   lootAndOrderCharacter und dem Bewerbungspaket). Erwartet $armory, $slots, $figureUrl, $talentPoints (ArmoryView),
   $armoryName (Name für den Alternativtext) und $armoryLevel (Stufe). *}
{if $armory !== null}
	<div class="lootAndOrderArmory__doll">
		<div class="lootAndOrderArmory__column lootAndOrderArmory__column--left">
			{foreach from=$slots[left] item=slot}{include file='__lootAndOrderArmorySlot' side='left'}{/foreach}
		</div>
		<div class="lootAndOrderArmory__figure">
			{if $figureUrl !== null}<img src="{$figureUrl}" alt="{lang name=$armoryName}wcf.lootandorder.armory.figure{/lang}" loading="lazy">{/if}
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
		<li class="lootAndOrderArmory__tile"><span class="lootAndOrderArmory__tileValue">{#$armoryLevel}</span><span class="lootAndOrderArmory__tileLabel">{lang}wcf.lootandorder.character.level{/lang}</span></li>
		{if $talentPoints}<li class="lootAndOrderArmory__tile"><span class="lootAndOrderArmory__tileValue">{#$talentPoints}</span><span class="lootAndOrderArmory__tileLabel">{lang}wcf.lootandorder.armory.talentPoints{/lang}</span></li>{/if}
		{if $armory[profile][achievementPoints] !== null}<li class="lootAndOrderArmory__tile"><span class="lootAndOrderArmory__tileValue">{#$armory[profile][achievementPoints]}</span><span class="lootAndOrderArmory__tileLabel">{lang}wcf.lootandorder.armory.achievementPoints{/lang}</span></li>{/if}
		{if $armory[mounts] !== null}<li class="lootAndOrderArmory__tile"><span class="lootAndOrderArmory__tileValue">{#$armory[mounts]}</span><span class="lootAndOrderArmory__tileLabel">{lang}wcf.lootandorder.armory.mounts{/lang}</span></li>{/if}
		{if $armory[honorableKills] !== null}<li class="lootAndOrderArmory__tile"><span class="lootAndOrderArmory__tileValue">{#$armory[honorableKills]}</span><span class="lootAndOrderArmory__tileLabel">{lang}wcf.lootandorder.armory.honorableKills{/lang}</span></li>{/if}
	</ul>
{/if}
