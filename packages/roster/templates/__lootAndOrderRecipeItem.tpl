{* Gegenstand eines Rezepts im Rezept-Verzeichnis (Roster 0.11.0); erwartet $recipe (wcf\data\lootandorder\recipe\Recipe).
   Ohne gespeichertes Symbol ein leerer Rahmen gleicher Größe; Verzauberungen (ohne Gegenstand) zeigen die Beschreibung.
   Reagenzien mit Menge 0 (Rezept 55455) ohne Menge, siehe RecipeData. *}
<div class="lootAndOrderRecipe__item">
	{if $recipe->getIconUrl() !== null}
		<span class="lootAndOrderArmory__icon"><img src="{$recipe->getIconUrl()}" alt="" width="40" height="40" loading="lazy"></span>
	{else}
		<span class="lootAndOrderArmory__icon lootAndOrderArmory__icon--empty" aria-hidden="true"></span>
	{/if}
	<span class="lootAndOrderRecipe__itemText">
		{if $recipe->isPending()}
			<span class="lootAndOrderRecipe__pending">{lang}wcf.lootandorder.recipe.pending{/lang}</span>
		{elseif $recipe->craftedItemID}
			<span class="lootAndOrderRecipe__itemName">{if $recipe->craftedQuantity > 1}{#$recipe->craftedQuantity} × {/if}{$recipe->craftedItemName}</span>
		{elseif $recipe->description}
			<span class="lootAndOrderRecipe__description">{$recipe->description}</span>
		{/if}
		{if $recipe->getReagents()|count}
			<span class="lootAndOrderRecipe__reagents">{implode from=$recipe->getReagents() item=reagent}{if $reagent[quantity] > 0}{#$reagent[quantity]} × {/if}{$reagent[name]}{/implode}</span>
		{/if}
	</span>
</div>
