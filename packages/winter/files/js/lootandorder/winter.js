/**
 * Schneefall im Kopfbild (docs/winter-package.md): ein Canvas, keine Bibliothek. Kein Schneefall bei „weniger Bewegung“
 * (prefers-reduced-motion); Pause, solange der Tab verborgen oder der Kopf aus dem Bild gescrollt ist. Besucher können
 * ihn abschalten, die Wahl bleibt im Browser gespeichert (localStorage „loWinterSnow“).
 *
 * @license MIT
 */
(() => {
	"use strict";

	const FLAKES = 70; // bei 1440 px Breite, schmaler anteilig weniger
	const FRAME_MS = 32; // höchstens rund 30 Bilder pro Sekunde
	const STORAGE_KEY = "loWinterSnow";

	const { stop: stopLabel, start: startLabel } = document.currentScript.dataset;
	const host = document.getElementById("pageHeaderContainer");
	if (!host) {
		return;
	}

	const calm = matchMedia("(prefers-reduced-motion: reduce)");
	const canvas = document.createElement("canvas");
	const context = canvas.getContext("2d");
	const button = document.createElement("button");
	const flakes = [];
	let enabled = true;
	let visible = true;
	let width = 0;
	let height = 0;
	let frame = 0;
	let last = 0;

	try {
		enabled = localStorage.getItem(STORAGE_KEY) !== "0";
	} catch {
		// Speicher gesperrt: Schneefall an, die Wahl gilt dann nur für diese Seite
	}

	const resize = () => {
		const ratio = Math.min(devicePixelRatio || 1, 2);
		width = host.clientWidth;
		// Desktop: nur das Kopfbild, nicht das Menü darunter. Mobil ist die Facade ausgeblendet; dort liegt die fixierte
		// Kopfleiste oben auf dem Kopfbild und bleibt frei (ab 0.1.4)
		const facade = document.getElementById("pageHeaderFacade")?.offsetHeight || 0;
		const bar = facade ? 0 : document.getElementById("pageHeader")?.offsetHeight || 0;
		height = facade || Math.max(0, host.clientHeight - bar);
		canvas.style.top = `${bar}px`;
		canvas.width = width * ratio;
		canvas.height = height * ratio;
		canvas.style.width = `${width}px`;
		canvas.style.height = `${height}px`;
		context.setTransform(ratio, 0, 0, ratio, 0, 0);

		const count = Math.round(FLAKES * Math.min(1, Math.max(0.35, width / 1440)));
		while (flakes.length < count) {
			const depth = Math.random();
			flakes.push({
				x: Math.random() * width,
				y: Math.random() * height,
				radius: 0.8 + depth * 2.4,
				speed: 14 + depth * 34,
				phase: Math.random() * 2 * Math.PI,
			});
		}
		flakes.length = count;
	};

	const draw = (time) => {
		frame = requestAnimationFrame(draw);
		if (time - last < FRAME_MS) {
			return;
		}
		const seconds = Math.min(0.1, (time - last) / 1000);
		last = time;

		context.clearRect(0, 0, width, height);
		context.fillStyle = "#fff";
		for (const flake of flakes) {
			flake.y += flake.speed * seconds;
			flake.x += Math.sin(time / 1400 + flake.phase) * flake.speed * 0.35 * seconds;
			if (flake.y > height + 4) {
				flake.y = -4;
				flake.x = Math.random() * width;
			}
			// zum unteren Rand hin ausblenden, sonst entstünde dort eine Kante
			context.globalAlpha = (0.35 + flake.radius / 6) * Math.min(1, Math.max(0, (height - flake.y) / 50));
			context.beginPath();
			context.arc(flake.x, flake.y, flake.radius, 0, 2 * Math.PI);
			context.fill();
		}
	};

	const update = () => {
		cancelAnimationFrame(frame);
		button.hidden = calm.matches;
		button.textContent = enabled ? stopLabel : startLabel;
		canvas.hidden = calm.matches || !enabled;
		if (!canvas.hidden && visible && !document.hidden) {
			frame = requestAnimationFrame(draw);
		}
	};

	canvas.className = "loWinterSnow";
	canvas.setAttribute("aria-hidden", "true");
	button.type = "button";
	button.className = "loWinterToggle";
	button.addEventListener("click", () => {
		enabled = !enabled;
		try {
			localStorage.setItem(STORAGE_KEY, enabled ? "1" : "0");
		} catch {
			// siehe oben
		}
		update();
	});

	host.append(canvas, button);
	resize();
	update();

	new ResizeObserver(resize).observe(host);
	new IntersectionObserver((entries) => {
		visible = entries[entries.length - 1].isIntersecting;
		update();
	}).observe(canvas);
	document.addEventListener("visibilitychange", update);
	calm.addEventListener("change", update);
})();
