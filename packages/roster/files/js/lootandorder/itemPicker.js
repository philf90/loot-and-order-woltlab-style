/**
 * Dialog „Gegenstand einfügen“ des Editors (ab Roster 0.32.0): sucht im Verzeichnis des Forums und setzt das Kürzel
 * `[item=2840]Kupferbarren[/item]` an der Schreibmarke ein. Geladen von shared_lootAndOrderItemPickerScript beim ersten Klick auf den Knopf,
 * im Frontend und im ACP; das Stylesheet liegt deshalb daneben und nicht im Stil.
 *
 * @license MIT
 */
"use strict";

define(["require", "exports", "WoltLabSuite/Core/Ajax/Backend", "WoltLabSuite/Core/Component/Dialog", "WoltLabSuite/Core/Language"], (
	require,
	exports,
	{ prepareRequest },
	{ dialogFactory },
	{ getPhrase },
) => {
	const MIN_LENGTH = 2;
	const DELAY = 250;
	/** Pause nach den Treffern, bevor fehlende Symbole geladen werden: nicht für jeden Zwischenstand beim Tippen */
	const ICON_DELAY = 600;
	/** So lange wartet das Einfügen höchstens auf Werte und Symbol; danach holt sie der Server im Hintergrund */
	const PREPARE_TIMEOUT = 8000;
	const STYLESHEET = "lootAndOrderItemPicker";
	const ENDPOINT = `${window.WSC_RPC_API_URL}lootandorder/roster/items`;

	function create(tagName, className, text) {
		const element = document.createElement(tagName);
		if (className) {
			element.className = className;
		}
		if (text !== undefined) {
			element.textContent = text;
		}

		return element;
	}

	function loadStylesheet() {
		if (document.getElementById(STYLESHEET) !== null) {
			return;
		}
		const link = create("link");
		link.id = STYLESHEET;
		link.rel = "stylesheet";
		link.href = require.toUrl("lootandorder/itemPicker.css");
		document.head.append(link);
	}

	function showIcon(frame, url) {
		const image = create("img");
		image.src = url;
		image.alt = "";
		image.width = image.height = 36;
		frame.replaceChildren(image);
	}

	function createItem(item) {
		const button = create("button", `lootAndOrderItemPicker__item${item.quality ? ` lootAndOrderItemPicker__item--${item.quality}` : ""}`);
		button.type = "button";
		button.dataset.itemId = String(item.itemID);

		const icon = create("span", "lootAndOrderItemPicker__icon");
		if (item.iconUrl !== null) {
			showIcon(icon, item.iconUrl);
		}

		const text = create("span", "lootAndOrderItemPicker__text");
		const details = [item.qualityName, getPhrase("wcf.lootandorder.item.number", { itemID: String(item.itemID) })];
		text.append(create("span", "lootAndOrderItemPicker__name", item.name), create("small", "", details.filter(Boolean).join(", ")));
		button.append(icon, text);

		return button;
	}

	async function prepare(item) {
		const request = prepareRequest(`${ENDPOINT}/${item.itemID}/prepare`).post();
		const controller = request.getAbortController();
		const timer = window.setTimeout(() => controller.abort(), PREPARE_TIMEOUT);
		try {
			await request.fetchAsJson();
		} catch (error) {
			// Der Gegenstand lässt sich auch ohne Werte einfügen; der Server holt sie nach
			console.debug("item details could not be loaded", error);
		} finally {
			window.clearTimeout(timer);
		}
	}

	/** Symbole, die das Forum noch nicht gespeichert hat, für die gerade gezeigten Treffer nachladen */
	async function loadIcons(items, list) {
		const missing = items.filter((item) => item.iconUrl === null);
		try {
			const result = await prepareRequest(`${ENDPOINT}/icons`).post({ itemIDs: missing.map((item) => item.itemID) }).disableLoadingIndicator().fetchAsJson();
			for (const item of missing) {
				const url = result?.icons[item.itemID];
				const frame = list.querySelector(`[data-item-id="${item.itemID}"] .lootAndOrderItemPicker__icon`);
				if (url && frame !== null) {
					item.iconUrl = url;
					showIcon(frame, url);
				}
			}
		} catch (error) {
			// Ohne Symbol bleibt der Rahmen in der Farbe der Qualität
			console.debug("item icons could not be loaded", error);
		}
	}

	exports.open = (ckeditor) => {
		loadStylesheet();

		const content = create("div", "lootAndOrderItemPicker");
		const label = create("label", "lootAndOrderItemPicker__label", getPhrase("wcf.lootandorder.item.search"));
		const input = create("input", "lootAndOrderItemPicker__input long");
		input.type = "search";
		input.id = label.htmlFor = "lootAndOrderItemPickerQuery";
		input.autocomplete = "off";
		input.maxLength = 100;
		const status = create("p", "lootAndOrderItemPicker__status", getPhrase("wcf.lootandorder.item.search.description"));
		status.id = "lootAndOrderItemPickerStatus";
		status.setAttribute("role", "status");
		input.setAttribute("aria-describedby", status.id);
		const list = create("ul", "lootAndOrderItemPicker__list");
		content.append(label, input, status, list);

		const dialog = dialogFactory().fromHtml("<div></div>").withoutControls();
		dialog.content.replaceChildren(content);

		let request = null;
		let timer = undefined;
		let iconTimer = undefined;
		let isInserting = false;

		const buttons = () => [...list.querySelectorAll("button")];
		const insert = async (item) => {
			if (isInserting) {
				return;
			}
			isInserting = true;
			await prepare(item);
			if (!dialog.open) {
				// während des Wartens geschlossen: abgebrochen
				return;
			}
			dialog.close();
			ckeditor.insertText(`[item=${item.itemID}]${item.name}[/item]`);
		};
		const showResults = ({ items, hasMore, isReady }) => {
			list.replaceChildren(
				...items.map((item) => {
					const row = create("li");
					const button = createItem(item);
					button.addEventListener("click", () => void insert(item));
					row.append(button);

					return row;
				}),
			);
			if (items.some((item) => item.iconUrl === null)) {
				iconTimer = window.setTimeout(() => void loadIcons(items, list), ICON_DELAY);
			}
			if (items.length === 0) {
				status.textContent = getPhrase(isReady ? "wcf.lootandorder.item.search.empty" : "wcf.lootandorder.item.search.notReady");
			} else {
				status.textContent = getPhrase(hasMore ? "wcf.lootandorder.item.search.more" : "wcf.lootandorder.item.search.results", { count: items.length });
			}
		};
		const search = async () => {
			request?.getAbortController().abort();
			request = null;
			const query = input.value.trim();
			if (query.length < MIN_LENGTH) {
				list.replaceChildren();
				status.textContent = getPhrase("wcf.lootandorder.item.search.description");

				return;
			}
			// ohne „Suchmaschinenfreundliche URLs“ enthält die Adresse schon ein „?“
			const url = new URL(ENDPOINT);
			url.searchParams.set("query", query);
			const active = prepareRequest(url).get().disableLoadingIndicator();
			active.getAbortController();
			request = active;
			try {
				const result = await active.fetchAsJson();
				// undefined: abgebrochen, weil inzwischen weitergetippt wurde
				if (request === active && result !== undefined) {
					showResults(result);
				}
			} catch (error) {
				if (request === active) {
					list.replaceChildren();
					status.textContent = getPhrase("wcf.lootandorder.item.search.error");
					console.debug("item search failed", error);
				}
			}
		};

		input.addEventListener("input", () => {
			window.clearTimeout(timer);
			window.clearTimeout(iconTimer);
			timer = window.setTimeout(() => void search(), DELAY);
		});
		content.addEventListener("keydown", (event) => {
			const targets = [input, ...buttons()];
			const index = targets.indexOf(document.activeElement);
			let next = -1;
			if (event.key === "ArrowDown" || (event.key === "Enter" && index === 0)) {
				next = Math.min(index + 1, targets.length - 1);
			} else if (event.key === "ArrowUp") {
				next = Math.max(index - 1, 0);
			}
			if (index !== -1 && next !== -1) {
				event.preventDefault();
				targets[next].focus();
			}
		});

		dialog.show(getPhrase("wcf.lootandorder.item.insert"));
		input.focus();
	};
});
