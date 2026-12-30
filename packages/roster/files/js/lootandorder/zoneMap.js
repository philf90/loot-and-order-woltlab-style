/**
 * Karten ganzer Zonen (ab Roster 0.37.0): Karte der Gefährten in der Gildenhalle (__lootAndOrderCompanionMap) und BBCode `karte`
 * (__lootAndOrderPlaceMap). Ein Klick auf die Karte öffnet sie groß im Dialog, die Knöpfe über der Karte der Gefährten wechseln die Zone.
 *
 * Geladen von __lootAndOrderItemTooltipScript, sobald die erste Karte auf der Seite steht. Ereignisse am Dokument, weil Beiträge nachladen.
 *
 * @license MIT
 */
"use strict";

define(["require", "exports", "WoltLabSuite/Core/Component/Dialog"], (require, exports, { dialogFactory }) => {
	const open = (button) => {
		const map = button.closest(".lootAndOrderZoneMap").cloneNode(true);
		map.classList.add("lootAndOrderZoneMap--large");
		map.querySelector(".lootAndOrderZoneMap__open").remove();
		const dialog = dialogFactory().fromElement(map).withoutControls();
		dialog.show(button.dataset.zoneMap);
		// Eine Nummer führt zur Quest auf der Seite: erst schließen, dann springt der Browser
		dialog.content.addEventListener("click", (event) => {
			if (event.target instanceof Element && event.target.closest("a") !== null) {
				dialog.close();
			}
		});
	};
	const select = (button) => {
		const container = button.closest(".lootAndOrderCompanionMap");
		container.querySelectorAll("[data-companion-zone]").forEach((other) => {
			other.setAttribute("aria-pressed", String(other === button));
		});
		container.querySelectorAll("[data-companion-panel]").forEach((panel) => {
			panel.hidden = panel.dataset.companionPanel !== button.dataset.companionZone;
		});
	};

	let isReady = false;
	exports.setup = () => {
		if (isReady) {
			return;
		}
		isReady = true;

		document.addEventListener("click", (event) => {
			if (!(event.target instanceof Element)) {
				return;
			}
			const map = event.target.closest("[data-zone-map]");
			const zone = event.target.closest("[data-companion-zone]");
			if (map !== null) {
				open(map);
			} else if (zone !== null) {
				select(zone);
			}
		});
	};
});
