/**
 * Höhe der Artikel-Slideshow folgt dem gerade gezeigten Slide (docs/slideshow-package.md). „Teaser Slideshow Pro“ stellt
 * die Slides nebeneinander, ohne dieses Skript sind alle so hoch wie der höchste. Den gezeigten Slide verrät der
 * Auswahlbalken (Klasse „active“), den das Plugin bei jedem Wechsel umsetzt; dessen Skript bleibt unberührt.
 *
 * @license MIT
 */
(() => {
	"use strict";

	const DURATION = 0.3; // Sekunden
	const SHRINK_DELAY = 0.4; // erst kleiner werden, wenn der höhere Slide aus dem Bild geglitten ist
	const PAGE_HEADER = 60; // so viel verdeckt die mitlaufende Kopfzeile höchstens

	const list = document.getElementById(document.currentScript.dataset.slideshow);
	const indicator = list?.parentElement.querySelector(".slideshowProItemIndicator");
	if (!indicator || list.childElementCount < 2) {
		return;
	}

	const calm = matchMedia("(prefers-reduced-motion: reduce)");
	const slides = [...list.children];
	let current = slides[0];
	let height = 0;
	let visible = true;

	// Höhere Nachbarn begrenzen: Sonst ließe sich die Liste senkrecht verschieben, etwa beim Durchtabben
	const settle = () => {
		for (const slide of slides) {
			slide.style.maxHeight = slide === current || !height ? "" : `${height}px`;
		}
	};

	const fit = (animate) => {
		if (calm.matches) {
			// der Stil zeigt dann alle Slides gleichzeitig
			height = 0;
			settle();
			list.style.alignItems = list.style.height = list.style.transition = "";
			return;
		}

		for (const slide of slides) {
			slide.style.maxHeight = "";
			slide.style.overflow = "clip";
		}
		list.style.alignItems = "flex-start";
		const next = current.getBoundingClientRect().height;
		if (!next) {
			return; // ausgeblendet
		}
		const change = Math.abs(next - height) >= 0.5;
		if (change) {
			list.style.transition = animate && height ? `height ${DURATION}s ease ${next < height ? SHRINK_DELAY : 0}s` : "none";
			list.style.height = `${next}px`;
			height = next;
		}
		if (!change || !animate) {
			settle();
		}
	};

	const show = (slide) => {
		current = slide ?? current;
		// Ist die Slideshow aus dem Bild gescrollt, bleibt die Höhe stehen: Der Text darunter soll beim Lesen nicht springen
		if (visible) {
			fit(true);
		}
	};

	list.addEventListener("transitionend", (event) => {
		if (event.target === list && event.propertyName === "height") {
			settle();
		}
	});
	list.addEventListener("focusin", (event) => show(slides.find((slide) => slide.contains(event.target))));
	new MutationObserver(() => {
		show(slides[[...indicator.children].findIndex((button) => button.classList.contains("active"))]);
	}).observe(indicator, { attributeFilter: ["class"], subtree: true });
	new IntersectionObserver(([entry]) => {
		visible = entry.isIntersecting;
		show();
	}, { rootMargin: `-${PAGE_HEADER}px 0px 0px` }).observe(list);

	// Fensterbreite, nachgeladene Schrift. Beobachtet wird der Textblock, seine Höhe hängt nicht von der Liste ab
	const resize = new ResizeObserver(() => fit(false));
	for (const slide of slides) {
		resize.observe(slide.firstElementChild);
	}
	calm.addEventListener("change", () => fit(false));
	fit(false);
})();
