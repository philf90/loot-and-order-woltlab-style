/**
 * Tooltip eines Gegenstands (Rezept-Verzeichnis und Werkbank seit 0.18.0, Beiträge ab 0.32.0) oder einer Quest (ab 0.33.0): Maus als Einblendung neben der
 * Schaltfläche, Tippen, Klicken und Tastatur als Dialog. Den Inhalt liefert das <template> direkt hinter der Schaltfläche. Über Ereignisse
 * am Dokument statt an den Schaltflächen, weil Listen, Kommentare und Vorschauen Inhalte nachladen und ersetzen.
 *
 * Geladen von __lootAndOrderItemTooltipScript, sobald die erste Schaltfläche auf der Seite steht.
 *
 * @license MIT
 */
"use strict";

define(["require", "exports", "WoltLabSuite/Core/Component/Dialog"], (require, exports, { dialogFactory }) => {
	const SELECTOR = "[data-item-tooltip], [data-recipe-tooltip], [data-quest-tooltip]";
	const DISTANCE = 4;
	let popover = null;
	let current = null;

	const hide = () => {
		current = null;
		if (popover !== null) {
			popover.hidePopover?.();
			popover.hidden = true;
		}
	};
	const templateOf = (button) => {
		const template = button.nextElementSibling;
		return template instanceof HTMLTemplateElement ? template : null;
	};

	/** Unter der Schaltfläche, sonst darüber, notfalls so, dass alles im Fenster steht. UiAlignment rechnet mit der Seite statt dem Fenster. */
	const place = (button) => {
		const anchor = button.getBoundingClientRect();
		const { width, height } = popover.getBoundingClientRect();
		const { clientWidth, clientHeight } = document.documentElement;
		let top = anchor.bottom + DISTANCE;
		if (top + height > clientHeight) {
			top = anchor.top - DISTANCE - height;
			if (top < 0) {
				top = Math.max(0, clientHeight - height - DISTANCE);
			}
		}
		popover.style.top = `${top}px`;
		popover.style.left = `${Math.max(DISTANCE, Math.min(anchor.left, clientWidth - width - DISTANCE))}px`;
	};

	const show = (button, template) => {
		if (popover === null) {
			popover = document.createElement("div");
			popover.className = "lootAndOrderArmoryTooltip__popover";
			popover.setAttribute("aria-hidden", "true");
			popover.setAttribute("popover", "manual");
			// Links darin (ab 0.35.0) öffnet der Dialog
			popover.inert = true;
			document.body.append(popover);
		}
		current = button;
		popover.replaceChildren(template.content.cloneNode(true));
		popover.hidden = false;
		// über einen offenen Dialog wie die Vorschau; vorher schließen, damit sie auch über einen inzwischen geöffneten kommt
		popover.hidePopover?.();
		popover.showPopover?.();
		place(button);
	};

	let isReady = false;
	exports.setup = () => {
		if (isReady) {
			return;
		}
		isReady = true;

		document.addEventListener("pointerover", (event) => {
			if (event.pointerType !== "mouse" || !(event.target instanceof Element)) {
				return;
			}
			const button = event.target.closest(SELECTOR);
			const template = button !== null && button !== current ? templateOf(button) : null;
			if (template !== null) {
				show(button, template);
			}
		});
		document.addEventListener("pointerout", (event) => {
			if (current === null || !(event.target instanceof Element) || event.target.closest(SELECTOR) !== current) {
				return;
			}
			if (event.relatedTarget instanceof Node && current.contains(event.relatedTarget)) {
				return;
			}
			hide();
		});
		document.addEventListener("click", (event) => {
			if (!(event.target instanceof Element)) {
				return;
			}
			const button = event.target.closest(SELECTOR);
			const template = button !== null ? templateOf(button) : null;
			if (template === null) {
				return;
			}
			hide();
			dialogFactory().fromElement(template).withoutControls().show(button.dataset.itemTooltip || button.dataset.recipeTooltip || button.dataset.questTooltip || "");
		});
		window.addEventListener("scroll", hide, { passive: true });

		// Ab 0.32.1: Liegt die Maus schon auf einem Gegenstand, während dieses Skript lädt, kommt kein `pointerover` mehr. Auf Touchgeräten
		// bliebe `:hover` nach dem Tippen stehen, deshalb nur mit Maus.
		if (window.matchMedia("(hover: hover)").matches) {
			const button = [...document.querySelectorAll(SELECTOR)].find((element) => element.matches(":hover"));
			const template = button !== undefined ? templateOf(button) : null;
			if (template !== null) {
				show(button, template);
			}
		}
	};
});
