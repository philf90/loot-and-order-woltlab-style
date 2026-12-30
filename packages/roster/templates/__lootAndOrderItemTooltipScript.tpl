{* Lädt js/lootandorder/itemTooltip.js auf jeder Seite des Frontends, aber erst mit dem ersten Gegenstand (Template-Listener in
   headIncludeJavaScript, ab 0.32.0; vorher das Skript selbst in __lootAndOrderRecipeTooltipScript auf drei Seiten). Beiträge mit
   Gegenständen und Quests (ab 0.33.0) können überall stehen und nachgeladen werden. Ab 0.37.0 ebenso
   js/lootandorder/zoneMap.js mit der ersten Karte einer Zone. *}
<script data-relocate="true">
	require(["WoltLabSuite/Core/Helper/Selector"], ({ wheneverFirstSeen }) => {
		wheneverFirstSeen("[data-item-tooltip], [data-recipe-tooltip], [data-quest-tooltip]", () => {
			require(["lootandorder/itemTooltip"], ({ setup }) => setup());
		});
		wheneverFirstSeen("[data-zone-map]", () => {
			require(["lootandorder/zoneMap"], ({ setup }) => setup());
		});
	});
</script>
