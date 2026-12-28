{* „Mehr anzeigen“ (ab Roster 0.28.1) für lange Listen: Ein Knopf .lootAndOrderMore blendet alle Elemente [data-more="<ID>"] mit
   dem Attribut hidden ein und wieder aus. Erwartet am Knopf aria-expanded, data-more-target="<ID>" und data-less (Beschriftung zum
   Einklappen). Darf mehrfach auf einer Seite stehen. *}
<script data-relocate="true">
	(() => {
		if (document.documentElement.dataset.lootAndOrderMore) return;
		document.documentElement.dataset.lootAndOrderMore = "true";

		document.addEventListener("click", (event) => {
			const button = event.target instanceof Element ? event.target.closest(".lootAndOrderMore") : null;
			if (button === null) return;

			const expand = button.getAttribute("aria-expanded") !== "true";
			const top = button.getBoundingClientRect().top;
			const items = [...document.querySelectorAll(`[data-more="${ button.dataset.moreTarget }"]`)];
			items.forEach((item) => { item.hidden = !expand; });
			const label = button.textContent;
			button.textContent = button.dataset.less;
			button.dataset.less = label;
			button.setAttribute("aria-expanded", String(expand));

			if (expand) {
				// Der neue Inhalt steht vor dem Knopf: Fokus dorthin, sonst müsste man mit der Tastatur zurück
				items[0]?.querySelector("a")?.focus({ preventScroll: true });
			} else {
				// Der Knopf bleibt beim Einklappen an seiner Stelle im Fenster, auch wenn der Browser das nicht selbst ausgleicht;
				// im nächsten Bild noch einmal, falls dessen Ausgleich (Scroll Anchoring) dazukommt
				const keepPosition = () => window.scrollBy({ top: button.getBoundingClientRect().top - top, behavior: "instant" });
				keepPosition();
				requestAnimationFrame(keepPosition);
			}
		});
	})();
</script>
