{* Lädt js/lootandorder/itemTooltip.js auf jeder Seite des Frontends, aber erst mit dem ersten Gegenstand (Template-Listener in
   headIncludeJavaScript, ab 0.32.0; vorher das Skript selbst in __lootAndOrderRecipeTooltipScript auf drei Seiten). Beiträge mit
   Gegenständen können überall stehen und nachgeladen werden. *}
<script data-relocate="true">
	require(["WoltLabSuite/Core/Helper/Selector"], ({ wheneverFirstSeen }) => {
		wheneverFirstSeen("[data-item-tooltip], [data-recipe-tooltip]", () => {
			require(["lootandorder/itemTooltip"], ({ setup }) => setup());
		});
	});
</script>
