{* Skript des Raid-Pakets (einmal je Seite; eingebunden vom Roster und von den Dialog-Feldern). Ablauf (docs/raids-plan.md §5):
   1. Kalender-Ereignis „validate“ (Calendar.Event.Date.Participation.Manager, Calendar.min.js 6.2.9): Rolle Pflicht
      bei „ja“/„vielleicht“ (E4), ohne berechtigten Charakter nur „nein“ (E20), Begleiter auf 0 (E12), nichts für
      fremde Benutzer (E6); Auswahl merken.
   2. Nach dem Speichern durch den Kalender (MutationObserver auf #calendarParticipationContainer, sonst Wiederholung)
      die Auswahl an api/rpc/lootandorder/raids/dates/<id>/signup senden. Der Server speichert nur, wenn die
      Entscheidung des Kalenders zur gesendeten passt.
   3. Roster und Kurzfassung durch die frisch geladene Seite ersetzen.
   Kennzeichen (Raidleiter, Main/Off Tank) über api/rpc/lootandorder/raids/dates/<id>/marks. *}
<script data-relocate="true">
(function () {
	"use strict";
	if (window.LootAndOrderRaid) {
		return;
	}
	const api = (window.LootAndOrderRaid = {});
	const MAX_ATTEMPTS = 8;
	let pending = null;
	let attempts = 0;
	let timer = undefined;
	/* Höchstens eine Anfrage zugleich: Zeitgeber und MutationObserver können send() kurz nacheinander auslösen */
	let inFlight = false;

	function endpoint(eventDateId, action) {
		return window.WSC_RPC_API_URL + "lootandorder/raids/dates/" + eventDateId + "/" + action;
	}

	function post(url, body) {
		return new Promise(function (resolve, reject) {
			require(["WoltLabSuite/Core/Ajax/Backend"], function (Backend) {
				Backend.prepareRequest(url).post(body).fetchAsJson().then(resolve, reject);
			}, reject);
		});
	}

	function selected(select) {
		return select && select.selectedIndex >= 0 ? select.options[select.selectedIndex] : null;
	}

	/* E24: „Dein Charakter bringt …“ aus der Liste der Effekte (data-providers „Klasse:Spezialisierung“, 0 = jede) */
	function showBrings(box, classId, specializationId) {
		const target = box.querySelector(".lootAndOrderRaidSignup__brings");
		if (!target) {
			return;
		}
		const names = [];
		box.querySelectorAll(".lootAndOrderRaidSignup__effectList li[data-providers]").forEach(function (item) {
			const providers = item.dataset.providers.split(",");
			if (providers.indexOf(classId + ":0") !== -1 || (specializationId !== "0" && providers.indexOf(classId + ":" + specializationId) !== -1)) {
				names.push(item.textContent.trim());
			}
		});
		target.querySelector("span").textContent = names.join(" · ");
		target.hidden = names.length === 0;
	}

	/* Spezialisierungen der Klasse des Charakters, Rollen der Spezialisierung (Regeln aus GameData) */
	function sync(box, characterChanged) {
		const character = box.querySelector("#lootAndOrderRaidCharacter");
		const specialization = box.querySelector("#lootAndOrderRaidSpecialization");
		const role = box.querySelector("#lootAndOrderRaidRole");
		if (!character || !role) {
			/* E20: kein berechtigter Charakter, nur der Hinweis wird angezeigt */
			return;
		}
		const characterOption = selected(character);
		const classId = characterOption ? characterOption.dataset.classId : "0";

		if (characterChanged && characterOption && specialization) {
			specialization.value = characterOption.dataset.specializationId || "0";
			if (characterOption.dataset.role) {
				role.value = characterOption.dataset.role;
			}
		}

		let allowed = ["tank", "healer", "damage"];
		if (specialization) {
			const container = box.querySelector(".lootAndOrderRaidSignup__specialization");
			container.hidden = classId === "0";
			const classRoles = [];
			Array.from(specialization.options).forEach(function (option) {
				if (option.value === "0") {
					return;
				}
				const matches = option.dataset.classId === classId;
				option.hidden = !matches;
				option.disabled = !matches;
				if (!matches && option.selected) {
					specialization.value = "0";
				}
				if (matches) {
					option.dataset.roles.split(",").forEach(function (r) {
						if (r && classRoles.indexOf(r) === -1) {
							classRoles.push(r);
						}
					});
				}
			});
			if (classId !== "0") {
				const specializationOption = selected(specialization);
				allowed = specialization.value !== "0" && specializationOption
					? specializationOption.dataset.roles.split(",")
					: classRoles;
			}
		}

		Array.from(role.options).forEach(function (option) {
			if (option.value === "") {
				return;
			}
			option.disabled = allowed.indexOf(option.value) === -1;
			if (option.disabled && option.selected) {
				role.value = "";
			}
		});
		if (role.value === "" && allowed.length === 1) {
			role.value = allowed[0];
		}
		showBrings(box, classId, specialization ? specialization.value : "0");
	}

	function forOtherUser() {
		const radio = document.querySelector('input[name="eventDateParticipationUsername"]:checked');
		return radio !== null && radio.value === "1";
	}

	function toggleForOther(box) {
		box.hidden = forOtherUser();
	}

	api.initFields = function (box) {
		if (!box || box.dataset.initialized) {
			return;
		}
		box.dataset.initialized = "true";
		/* E12: Feld „Begleiter“ in Raid-Terminen ausblenden (Stil lootAndOrderRaid.scss) */
		const section = box.closest("section");
		if (section) {
			section.classList.add("lootAndOrderRaidSection");
		}
		const character = box.querySelector("#lootAndOrderRaidCharacter");
		if (character) {
			character.addEventListener("change", function () {
				sync(box, true);
			});
		}
		const specialization = box.querySelector("#lootAndOrderRaidSpecialization");
		if (specialization) {
			specialization.addEventListener("change", function () {
				sync(box, false);
			});
		}
		sync(box, false);

		/* E6: Für einen anderen Benutzer gilt die Rolle nicht; die Suche wählt den Knopf ohne change-Ereignis */
		document.querySelectorAll('input[name="eventDateParticipationUsername"]').forEach(function (radio) {
			radio.addEventListener("change", function () {
				toggleForOther(box);
			});
		});
		const search = document.getElementById("eventDateParticipationUsernameSearchField");
		if (search) {
			search.addEventListener("focus", function () {
				window.setTimeout(function () {
					toggleForOther(box);
				}, 0);
			});
		}
		toggleForOther(box);
	};

	function schedule(delay) {
		window.clearTimeout(timer);
		timer = window.setTimeout(send, delay);
	}

	function send() {
		if (pending === null || inFlight) {
			/* läuft schon eine Anfrage, entscheidet deren Antwort über eine Wiederholung */
			return;
		}
		const job = pending;
		attempts++;
		inFlight = true;
		post(endpoint(job.eventDateId, "signup"), job.body).then(function (result) {
			inFlight = false;
			if (pending !== job) {
				/* inzwischen neu abgesendet: den neuen Auftrag senden */
				if (pending !== null) {
					schedule(0);
				}
				return;
			}
			if (result && result.saved) {
				pending = null;
				api.refresh(job.eventDateId);
			} else if (attempts < MAX_ATTEMPTS) {
				schedule(1500);
			} else {
				pending = null;
			}
		}, function (error) {
			inFlight = false;
			pending = null;
			throw error;
		});
	}

	WCF.System.Event.addListener("Calendar.Event.Date.Participation.Manager", "validate", function (data) {
		const box = document.getElementById("lootAndOrderRaidSignup");
		if (!box) {
			return;
		}
		const ui = data.api._ui.element;
		/* E12: Begleiter in Raid-Terminen immer 0 */
		ui.companions.val(0);
		pending = null;
		if (forOtherUser()) {
			return;
		}
		const decision = ui.decision.val();
		const accepting = decision === "yes" || decision === "maybe";
		box.querySelectorAll("small.innerError").forEach(function (element) {
			element.remove();
		});
		if (box.dataset.eligible !== "1") {
			/* E20: ohne berechtigten Charakter ist nur eine Absage möglich */
			if (accepting) {
				const error = document.createElement("small");
				error.className = "innerError";
				error.textContent = box.querySelector(".lootAndOrderRaidSignup__errorText").textContent;
				box.querySelector(".lootAndOrderRaidSignup__notEligible").insertAdjacentElement("afterend", error);
				data.isValid = false;
				return;
			}
			if (decision === "no") {
				pending = {
					eventDateId: parseInt(box.dataset.eventDateId, 10),
					body: { decision: decision, role: "", characterID: 0, specializationID: 0 },
				};
				attempts = 0;
				schedule(1000);
			}
			return;
		}
		const role = box.querySelector("#lootAndOrderRaidRole");
		if (accepting && role.value === "") {
			const error = document.createElement("small");
			error.className = "innerError";
			error.textContent = box.querySelector(".lootAndOrderRaidSignup__errorText").textContent;
			role.insertAdjacentElement("afterend", error);
			data.isValid = false;
			return;
		}
		if (decision === "") {
			return;
		}
		const character = box.querySelector("#lootAndOrderRaidCharacter");
		const specialization = box.querySelector("#lootAndOrderRaidSpecialization");
		const characterId = accepting && character ? parseInt(character.value, 10) || 0 : 0;
		pending = {
			eventDateId: parseInt(box.dataset.eventDateId, 10),
			body: {
				decision: decision,
				role: accepting ? role.value : "",
				characterID: characterId,
				specializationID: characterId > 0 && specialization ? parseInt(specialization.value, 10) || 0 : 0,
			},
		};
		attempts = 0;
		schedule(1000);
	});

	/* Erfolg des Kalenders: er ersetzt den Inhalt der Teilnehmerliste (Calendar.min.js, save → _success) */
	function observeParticipation() {
		const container = document.getElementById("calendarParticipationContainer");
		if (!container || container.dataset.lootAndOrderRaidObserved) {
			return;
		}
		container.dataset.lootAndOrderRaidObserved = "true";
		new MutationObserver(function () {
			if (pending !== null) {
				schedule(0);
			}
		}).observe(container, { childList: true });
	}
	observeParticipation();

	/* Roster und Kurzfassung aus der frisch geladenen Terminseite übernehmen */
	api.refresh = function (eventDateId) {
		const selector = '[data-lootandorder-raid="' + eventDateId + '"]';
		if (document.querySelectorAll(selector).length === 0) {
			return;
		}
		window.fetch(window.location.href, { credentials: "same-origin", cache: "no-store" }).then(function (response) {
			return response.ok ? response.text() : Promise.reject(new Error(String(response.status)));
		}).then(function (html) {
			const fresh = new DOMParser().parseFromString(html, "text/html");
			require(["WoltLabSuite/Core/Dom/Change/Listener", "WoltLabSuite/Core/Ui/Dropdown/Simple"], function (DomChangeListener, UiDropdownSimple) {
				document.querySelectorAll(selector).forEach(function (element) {
					const replacement = fresh.querySelector(selector + '[data-lootandorder-raid-part="' + element.dataset.lootandorderRaidPart + '"]');
					if (!replacement) {
						return;
					}
					/* Menüs der alten Einträge liegen im globalen Dropdown-Container des Kerns; vor dem Ersetzen abmelden */
					element.querySelectorAll(".dropdownToggle[data-target]").forEach(function (toggle) {
						UiDropdownSimple.destroy(toggle.dataset.target);
					});
					element.replaceWith(document.importNode(replacement, true));
				});
				DomChangeListener.trigger();
			});
		}).catch(function () {
			/* Anzeige bleibt bis zum nächsten Laden der Seite auf dem alten Stand */
		});
	};

	/* Kennzeichen setzen (E13–E16); der Server prüft Recht, Zusage und Rolle */
	document.addEventListener("click", function (event) {
		const button = event.target.closest("[data-lootandorder-raid-mark]");
		if (!button) {
			return;
		}
		event.preventDefault();
		const eventDateId = parseInt(button.dataset.eventDateId, 10);
		post(endpoint(eventDateId, "marks"), {
			mark: button.dataset.lootandorderRaidMark,
			userID: parseInt(button.dataset.userId, 10) || 0,
		}).then(function () {
			api.refresh(eventDateId);
		});
	});
})();
</script>
