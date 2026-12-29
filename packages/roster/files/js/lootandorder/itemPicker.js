/**
 * Dialog „Gegenstand einfügen“ (ab Roster 0.32.0) und „Quest einfügen“ (ab 0.33.0) des Editors: sucht im Verzeichnis des Forums und setzt
 * das Kürzel, z. B. `[item=2840]Kupferbarren[/item]`, an der Schreibmarke ein. Geladen von shared_lootAndOrderItemPickerScript beim ersten
 * Klick auf den Knopf, im Frontend und im ACP; das Stylesheet liegt deshalb daneben und nicht im Stil.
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
	/** Pause nach den Treffern, bevor fehlende Symbole oder Belohnungen geladen werden: nicht für jeden Zwischenstand beim Tippen */
	const COMPLETE_DELAY = 600;
	/** So lange wartet das Einfügen höchstens auf die Angaben für den Tooltip; danach holt sie der Server im Hintergrund */
	const PREPARE_TIMEOUT = 8000;
	const STYLESHEET = "lootAndOrderItemPicker";
	const ENDPOINT = `${window.WSC_RPC_API_URL}lootandorder/roster/`;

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

	/**
	 * Was die beiden Arten unterscheidet. `results`: Feld der Antwort mit den Treffern; `describe`: Zeile unter dem Namen, ohne die Nummer;
	 * `isIncomplete` und `complete`: Angaben, die das Forum noch nicht gespeichert hat, für die gezeigten Treffer nachladen.
	 */
	const KINDS = {
		item: {
			results: "items",
			idName: "itemID",
			describe: (item) => item.qualityName,
			decorate(button, icon, item) {
				if (item.quality) {
					button.classList.add(`lootAndOrderItemPicker__item--${item.quality}`);
				}
				if (item.iconUrl !== null) {
					showIcon(icon, item.iconUrl);
				}
			},
			isIncomplete: (item) => item.iconUrl === null,
			async complete(items, findButton) {
				const result = await load("items/icons", { itemIDs: items.map((item) => item.itemID) });
				for (const item of items) {
					const url = result?.icons[item.itemID];
					const frame = findButton(item.itemID)?.querySelector(".lootAndOrderItemPicker__icon");
					if (url && frame) {
						item.iconUrl = url;
						showIcon(frame, url);
					}
				}
			},
		},
		quest: {
			results: "quests",
			idName: "questID",
			describe: (quest) => quest.summary,
			decorate(button, icon) {
				button.classList.add("lootAndOrderItemPicker__item--quest");
				const symbol = create("fa-icon");
				symbol.size = 24;
				symbol.setIcon("scroll");
				icon.append(symbol);
			},
			// gleicher Name, gleiches Gebiet: erst die Belohnung unterscheidet sie
			isIncomplete: (quest) => quest.needsDetails,
			async complete(quests, findButton) {
				const result = await load("quests/details", { questIDs: quests.map((quest) => quest.questID) });
				for (const quest of quests) {
					const summary = result?.summaries[quest.questID];
					const text = findButton(quest.questID)?.querySelector("small");
					if (summary && text) {
						Object.assign(quest, { summary, needsDetails: false });
						text.textContent = describe("quest", quest);
					}
				}
			},
		},
	};

	function load(route, body) {
		return prepareRequest(`${ENDPOINT}${route}`).post(body).disableLoadingIndicator().fetchAsJson();
	}

	function describe(kind, entry) {
		const { idName, describe: text } = KINDS[kind];

		return [text(entry), getPhrase(`wcf.lootandorder.${kind}.number`, { [idName]: String(entry[idName]) })].filter(Boolean).join(", ");
	}

	function createEntry(kind, entry) {
		const button = create("button", "lootAndOrderItemPicker__item");
		button.type = "button";
		button.dataset.id = String(entry[KINDS[kind].idName]);

		const icon = create("span", "lootAndOrderItemPicker__icon");
		KINDS[kind].decorate(button, icon, entry);
		const text = create("span", "lootAndOrderItemPicker__text");
		text.append(create("span", "lootAndOrderItemPicker__name", entry.name), create("small", "", describe(kind, entry)));
		button.append(icon, text);

		return button;
	}

	async function prepare(kind, id) {
		const request = prepareRequest(`${ENDPOINT}${KINDS[kind].results}/${id}/prepare`).post();
		const controller = request.getAbortController();
		const timer = window.setTimeout(() => controller.abort(), PREPARE_TIMEOUT);
		try {
			await request.fetchAsJson();
		} catch (error) {
			// Einfügen geht auch ohne die Angaben für den Tooltip; der Server holt sie nach
			console.debug("details could not be loaded", error);
		} finally {
			window.clearTimeout(timer);
		}
	}

	async function complete(kind, entries, list) {
		try {
			await KINDS[kind].complete(
				entries.filter((entry) => KINDS[kind].isIncomplete(entry)),
				(id) => list.querySelector(`[data-id="${id}"]`),
			);
		} catch (error) {
			// Die Treffer bleiben auch ohne Symbol oder Belohnung auswählbar
			console.debug("search results could not be completed", error);
		}
	}

	/**
	 * @param {"item"|"quest"} kind Name des BBCodes
	 */
	exports.open = (ckeditor, kind) => {
		const { results, idName, isIncomplete } = KINDS[kind];
		const phrase = (name, parameters) => getPhrase(`wcf.lootandorder.${kind}.${name}`, parameters);
		loadStylesheet();

		const content = create("div", "lootAndOrderItemPicker");
		const label = create("label", "lootAndOrderItemPicker__label", phrase("search"));
		const input = create("input", "lootAndOrderItemPicker__input long");
		input.type = "search";
		input.id = label.htmlFor = "lootAndOrderItemPickerQuery";
		input.autocomplete = "off";
		input.maxLength = 100;
		const status = create("p", "lootAndOrderItemPicker__status", phrase("search.description"));
		status.id = "lootAndOrderItemPickerStatus";
		status.setAttribute("role", "status");
		input.setAttribute("aria-describedby", status.id);
		const list = create("ul", "lootAndOrderItemPicker__list");
		content.append(label, input, status, list);

		const dialog = dialogFactory().fromHtml("<div></div>").withoutControls();
		dialog.content.replaceChildren(content);

		let request = null;
		let timer = undefined;
		let completeTimer = undefined;
		let isInserting = false;

		const buttons = () => [...list.querySelectorAll("button")];
		const insert = async (entry) => {
			if (isInserting) {
				return;
			}
			isInserting = true;
			await prepare(kind, entry[idName]);
			if (!dialog.open) {
				// während des Wartens geschlossen: abgebrochen
				return;
			}
			dialog.close();
			ckeditor.insertText(`[${kind}=${entry[idName]}]${entry.name}[/${kind}]`);
		};
		const showResults = ({ [results]: entries, hasMore, isReady }) => {
			list.replaceChildren(
				...entries.map((entry) => {
					const row = create("li");
					const button = createEntry(kind, entry);
					button.addEventListener("click", () => void insert(entry));
					row.append(button);

					return row;
				}),
			);
			if (entries.some(isIncomplete)) {
				completeTimer = window.setTimeout(() => void complete(kind, entries, list), COMPLETE_DELAY);
			}
			if (entries.length === 0) {
				status.textContent = phrase(isReady ? "search.empty" : "search.notReady");
			} else {
				status.textContent = phrase(hasMore ? "search.more" : "search.results", { count: entries.length });
			}
		};
		const search = async () => {
			request?.getAbortController().abort();
			request = null;
			const query = input.value.trim();
			if (query.length < MIN_LENGTH) {
				list.replaceChildren();
				status.textContent = phrase("search.description");

				return;
			}
			// ohne „Suchmaschinenfreundliche URLs“ enthält die Adresse schon ein „?“
			const url = new URL(`${ENDPOINT}${results}`);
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
					status.textContent = phrase("search.error");
					console.debug("search failed", error);
				}
			}
		};

		input.addEventListener("input", () => {
			window.clearTimeout(timer);
			window.clearTimeout(completeTimer);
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

		dialog.show(phrase("insert"));
		input.focus();
	};
});
