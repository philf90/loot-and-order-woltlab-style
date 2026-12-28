{* Gegenstand eines Rezepts im Rezept-Verzeichnis (Roster 0.11.0); erwartet $recipe (wcf\data\lootandorder\recipe\Recipe).
   Ohne gespeichertes Symbol ein leerer Rahmen gleicher Größe; Verzauberungen (ohne Gegenstand) zeigen die Beschreibung.
   Reagenzien mit Menge 0 (Rezept 55455) ohne Menge, siehe RecipeData.
   Ab 0.18.0: Rahmen in der Qualitätsfarbe des Gegenstands und, sobald sein Tooltip abgerufen ist, das Symbol als
   Schaltfläche mit dem Tooltip der Armory (Vorlage direkt dahinter; Skript in lootAndOrderRecipeList).
   Ab 0.30.0: recipeNameFallback (Werkbank) zeigt ohne Gegenstand den Namen des Rezepts statt der Beschreibung. *}
{assign var=recipeTooltipSlot value=$recipe->getTooltipSlot()}
<div class="lootAndOrderRecipe__item">
	{if $recipeTooltipSlot !== null}
		<button type="button" class="lootAndOrderRecipe__iconButton" data-recipe-tooltip="{$recipeTooltipSlot[item][tooltip][name]}" aria-haspopup="dialog" aria-label="{lang name=$recipeTooltipSlot[item][tooltip][name]}wcf.lootandorder.recipe.showItem{/lang}">
	{/if}
	{if $recipe->getIconUrl() !== null}
		<span class="lootAndOrderArmory__icon{if $recipe->getQuality()} lootAndOrderArmory__icon--{$recipe->getQuality()}{/if}"><img src="{$recipe->getIconUrl()}" alt="" width="40" height="40" loading="lazy"></span>
	{elseif $recipeTooltipSlot !== null}
		<span class="lootAndOrderArmory__icon{if $recipe->getQuality()} lootAndOrderArmory__icon--{$recipe->getQuality()}{/if}"></span>
	{else}
		<span class="lootAndOrderArmory__icon lootAndOrderArmory__icon--empty" aria-hidden="true"></span>
	{/if}
	{if $recipeTooltipSlot !== null}
		</button>
		<template>{include file='__lootAndOrderArmoryTooltip' slot=$recipeTooltipSlot}</template>
	{/if}
	<span class="lootAndOrderRecipe__itemText">
		{if $recipe->isPending()}
			<span class="lootAndOrderRecipe__pending">{lang}wcf.lootandorder.recipe.pending{/lang}</span>
		{elseif $recipe->craftedItemID}
			<span class="lootAndOrderRecipe__itemName{if $recipe->getQuality()} lootAndOrderRecipe__itemName--{$recipe->getQuality()}{/if}">{if $recipe->craftedQuantity > 1}{#$recipe->craftedQuantity} × {/if}{$recipe->craftedItemName}</span>
		{elseif $recipeNameFallback|isset}
			<span class="lootAndOrderRecipe__itemName">{$recipe->name}</span>
		{elseif $recipe->description}
			<span class="lootAndOrderRecipe__description">{$recipe->description}</span>
		{/if}
		{if $recipe->getReagents()|count}
			<span class="lootAndOrderRecipe__reagents">{implode from=$recipe->getReagents() item=reagent}{if $reagent[quantity] > 0}{#$reagent[quantity]} × {/if}{$reagent[name]}{/implode}</span>
		{/if}
	</span>
</div>
