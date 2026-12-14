# Raid-Paket 0.2.0: Klärung und Plan

**Freigegeben** vom Inhaber am 2026-12-14: „Freigegeben wie empfohlen.“ (E19–E26 wie unten empfohlen). Umgesetzt in
0.2.0, lokal getestet (`docs/raids-package.md`, „Versionshinweise 0.2.0“, „Tests 0.2.0“). E20 Punkt 5 (serverseitige
Sperre der Kalender-Teilnahme) nach der freigegebenen lesenden Prüfung auf der Testinstanz als Event-Listener am
Ajax-Proxy umgesetzt; 0.2.0 auf der Testinstanz installiert und geprüft („0.2.0 auf der Testinstanz“).

Auftrag des Inhabers (2026-12-14): „Ein echter Raid Termin ist noch in weiter Ferne. Daher erst alle Entscheidungen und
damit 0.2.0 abarbeiten. Ergänzung dazu: es können sich für einen raid nur Charaktere der maximalstufe 60 anmelden“.

Grundlage: `docs/raids-plan.md` (E1–E18), `docs/raids-package.md`. Kennzeichen wie dort: **geprüft**, **abgeleitet**,
**offen**, **Community** (nur Drittquelle).

## 1. Was aus E1–E18 noch offen ist

| Punkt | Stand | Weg |
|---|---|---|
| E9 Buff-Prüfung | nicht begonnen | Kern von 0.2.0 (§3, E21–E25) |
| E10 Guide-Artikel | im Paket umgesetzt (optionaler Artikel je Vorlage); ob Artikel in „Dungeons & Raids“ existieren und zugeordnet sind, ist nicht geprüft | Inhalt schreibt die Gilde; keine Paketänderung nötig. Fremde Taktiktexte nennen keine Lizenz, Übernahme ausgeschlossen (E10) |
| Alle übrigen | umgesetzt in 0.1.0–0.1.2 | – |

Neu: Stufengrenze (§2, E19–E20). Aus „Offen und Grenzen“ in `docs/raids-package.md` als Wahlpunkt: Aufräumen
verwaister Einträge (E26).

## 2. Stufengrenze

### Befunde (geprüft im Repository)

- Stufe je Charakter: Spalte `level` in `wcf1_lootandorder_character` (Roster).
- Höchststufe: Roster-Option `lootandorder_max_level` (ACP „Höchststufe“, Vorgabe 60, auf Testinstanz und Zielseite
  60 laut Prüfungen vom 2026-12-11).
- Aktualität:
  - Gildencharaktere: Gilden-Abgleich stündlich (`@hourly`), übernimmt die Stufe aus dem Gilden-Roster der API.
  - Verknüpfte Charaktere außerhalb der Gilde: Profil-Abgleich frühestens nach 7 Tagen (`REFRESH_AGE`), höchstens 10
    Charaktere je Lauf. Ihre Stufe kann also tagelang alt sein.
- Heute (E5): Auswahl aus den eigenen verknüpften Charakteren, Vorgabe Main; ohne Charakter nur Rolle.
- Gespeichert wird die Teilnahme vom Kalender selbst; das Paket speichert die Rolle erst danach (Plan §5). Eine
  serverseitige Sperre der Kalender-Teilnahme bräuchte einen PHP-Ereignis-Listener an der Teilnahme-Aktion des
  Kalenders (`calendar\data\event\date\participation\EventDateParticipationAction`). Ob diese Aktion dafür ein Ereignis
  auslöst, ist **offen** (Frage 1 in `docs/raids-plan.md` §2, nicht prüfbar ohne Kalender-PHP).

### E19 Welche Stufe gilt

- **Empfehlung:** Neues Feld „Mindeststufe“ je Raid-Vorlage, bei Installation und Update mit der Roster-Option
  „Höchststufe“ (60) vorbelegt. Die drei Raids verlangen damit Stufe 60; künftige Raids können anders sein.
- Alternative: immer die Roster-Option „Höchststufe“, ohne Feld in der Vorlage. Steigt die Höchststufe, gelten alle
  Raids sofort mit der neuen Stufe.

### E20 Wer sich anmelden darf und wie das durchgesetzt wird

- **Empfehlung:**
  1. In Raid-Terminen ist bei „ja“ und „vielleicht“ ein Charakter Pflicht (ändert E5: „ohne Charakter nur Rolle“
     entfällt dort). Wählbar sind nur eigene **Gildencharaktere** mit Stufe ≥ Mindeststufe; Main zuerst, wenn er
     passt.
  2. Hat jemand keinen solchen Charakter, zeigt der Dialog den Grund („Für diesen Raid brauchst du einen
     Gildencharakter der Stufe 60“) und lässt nur „nein“ zu (Sperre im Browser über `validate`, wie E4).
  3. Der Endpunkt speichert keine Anmeldung mit einem Charakter unter der Mindeststufe oder außerhalb der Gilde.
  4. Das Roster prüft bei jeder Anzeige neu und führt Zusagen ohne passenden Charakter unter „nicht berechtigt“ (statt
     „ohne Rolle“), z. B. nach Umgehen des Skripts oder wenn ein Charakter die Gilde verlässt.
  5. Vor der Umsetzung (eigene Freigabe, Testinstanz nur lesend): prüfen, ob die Teilnahme-Aktion des Kalenders ein
     Ereignis für einen PHP-Listener auslöst. Wenn ja, sperrt 0.2.0 auch serverseitig; wenn nein, bleibt es bei 2–4
     und ist in „Offen und Grenzen“ dokumentiert.
- Alternative A: verknüpfte Charaktere außerhalb der Gilde ebenfalls zulassen (Stufe kann bis zu 7 Tage alt sein).
- Alternative B: nur Hinweis im Roster, keine Sperre im Dialog.
- Organisator trägt andere ein (E6): Für sie gilt dieselbe Regel im Roster (Punkt 4); im Dialog wählt der Organisator
  keinen Charakter für andere.

## 3. Buff-Prüfung (E9)

### Befunde (2026-12-14)

- Die Blizzard-API liefert keine Zauber (geprüft 2026-12-13, `docs/raids-plan.md` §3).
- Die Blizzard-Entwicklernotizen, aus denen die Liste der raidweiten Effekte stammte (Forum-Thread „WoW Forever Beta
  Development Notes“), antworten jetzt mit **HTTP 404**. Die Liste ist damit nur noch über Drittseiten belegt, die
  diese Notizen zitieren (RankedBoost, ConquestCapped, wowdee, kickegg u. a.); sie nennen teils 15.10., teils 16.10.
- Von Blizzard lesbar belegt:
  - Deep-Dive-Rückblick (13.09., en und de): „Göttlicher Wille“, „Segen der Könige“ und „Verbessertes Mal der
    Wildnis“ sind ohne Talent verfügbar („now baseline“). Lagerfeuer-Effekte stapeln sich nicht mit Klassen-Buffs.
  - Hotfixes (04.12.): „Trueshot Aura now grants 90 Ranged Attack Power at max rank (was 100)“; welche
    Spezialisierung sie bringt, steht dort nicht.
  - Klassen-Völker-Tabelle (22.09.): Paladin bei der Horde nur Untote, Schamane bei der Horde Orc, Tauren, Troll,
    Himmelsgeborene.
- Die Hotfix-Liste vom 11.12. ist nur zum Teil gelesen (rund ein Viertel wörtlich); weitere Änderungen an Buffs sind
  dort möglich.
- Deutsche Namen von Blizzard gesehen: nur die drei oben. Alle anderen deutschen Namen sind **nicht belegt**.

### E21 Woher die Daten kommen

- **Empfehlung:** Feste Tabelle im Paket (wie `GameData` im Roster). Jeder Eintrag trägt seine Quelle („Blizzard“ mit
  Datum oder „Community“). Ändert Blizzard etwas, gibt es eine neue Paketversion.
- Alternative: Effekte im ACP pflegbar wie die Raid-Vorlagen. Mehr Aufwand (Formular für Klasse, Spezialisierung,
  Ausschluss-Gruppen), dafür ohne neue Version änderbar.

### E22 Welche Effekte geprüft werden (Startliste)

| Effekt | Wer | Bedingung | Quelle |
|---|---|---|---|
| Göttlicher Wille (Divine Spirit) | Priester | ohne Talent | Blizzard 13.09. |
| Segen der Könige (Blessing of Kings) | Paladin | ohne Talent | Blizzard 13.09. |
| Mal der Wildnis (Mark of the Wild) | Druide | Verbessert ohne Talent | Blizzard 13.09. |
| Power Word: Fortitude | Priester | – | Community |
| Arcane Intellect | Magier | – | Community |
| Battle Shout | Krieger | raidweit | Community (zitiert Blizzard-Notizen) |
| Trueshot Aura | Jäger, Spez. Treffsicherheit | raidweit | Effekt: Blizzard 04.12.; Spezialisierung und Reichweite: Community |
| Leader of the Pack / Moonkin Aura | Druide Wilder Kampf / Gleichgewicht | raidweit, schließen sich aus | Community |
| Strength of Earth Totem, Grace of Air Totem | Schamane | raidweit | Community |
| Windfury Totem / Flametongue Totem | Schamane | raidweit, schließen sich aus | Community |
| Flüche entfernen (Remove Curse u. ä.) | Magier, Druide | Werkzeug | Community |
| Gifte entfernen (Cure Poison u. ä.) | Druide, Schamane, Paladin | Werkzeug | Community |
| Rebirth, Innervate | Druide | Werkzeug | Community |
| Soulstone, Ritual of Summoning | Hexenmeister | Werkzeug | Community |

- Deutsche Zaubernamen gibt es von Blizzard nur für die ersten drei; die übrigen stehen hier englisch wie in den
  Quellen. Vorschlag: Der Inhaber liest die deutschen Namen im Spiel ab, sie kommen dann in die Sprachdatei; bis dahin
  zeigt das Paket die englischen.
- Nicht geprüft werden Gruppen-Effekte (Auren, Mana Spring u. a.): Sie hängen an der Gruppeneinteilung, die der
  Kalender nicht kennt.

### E23 Wie gezählt wird

- **Empfehlung:**
  - Grundlage sind nur Zusagen „ja“ mit berechtigtem Charakter (E20); „vielleicht“ zählt nicht.
  - Klasse aus dem Charakter, Spezialisierung aus der Anmeldung. Fehlt die Spezialisierung, zählen nur Effekte ohne
    Spezialisierung; spezialisierte Effekte gelten dann als „unklar“.
  - Ein Charakter zählt für alle seine Effekte; das Forum kann nicht wissen, welchen Segen oder Totem jemand wirklich
    setzt. Die Anzeige sagt deshalb „möglich“, nicht „aktiv“.
  - Effekte, die sich ausschließen, erscheinen als ein Chip „A oder B“.

### E24 Darstellung

- **Empfehlung:**
  - Roster: Zeile „Raid-Buffs (nur Hinweis)“ mit einem Chip je Effekt: „abgedeckt durch N“, „fehlt“; Community-Einträge
    gestrichelt mit Hinweis auf die Quelle.
  - Teilnahme-Dialog: „Dein Charakter bringt …“ und „Im Raid fehlt noch …“ (ohne den eigenen Eintrag). Blockiert
    nichts.
  - Sichtbar für alle, die das Roster sehen.
- Alternative: nur im Roster, nicht im Dialog.

### E25 Werkzeuge

- **Empfehlung:** Werkzeuge (Flüche und Gifte entfernen, Rebirth, Soulstone …) als eigene Chip-Zeile unter den
  Buffs, gleiche Regeln.
- Alternative: nur Buffs, keine Werkzeuge.

## 4. E26 Verwaiste Einträge (Wahlpunkt)

- Heute bleiben Anmeldungen und Raidleiter zu gelöschten Termin-Daten in den Tabellen (kein Fremdschlüssel auf
  Kalender-Tabellen).
- **Empfehlung:** täglicher Cronjob, der Einträge löscht, deren Termin-Datum der Kalender nicht mehr liefert
  (`CalendarBridge::getEventDate()` gibt `null`), höchstens 100 je Lauf.
- Alternative: nicht in 0.2.0.

## 5. Umfang und Ablauf 0.2.0

- Vorlage: Feld „Mindeststufe“ (E19). Dialog: Charakter-Pflicht, Filter, Hinweis (E20). Endpunkt: Prüfung Stufe und
  Gilde (E20). Roster: Gruppe „nicht berechtigt“, Buff- und Werkzeug-Chips (E20–E25). Optional Cronjob (E26).
- Datenbank: Spalte `minLevel` in `wcf1_lootandorder_raid` per Update-Skript; keine Änderung an Kalender- oder
  Core-Dateien.
- Ablauf wie bisher: lokale Logik- und Browser-Tests gegen den Kalender-Ersatz, Testinstanz (Freigabe), Abnahme, PR,
  Release, Zielseite (Freigabe).
- Vor der Umsetzung mit eigener Freigabe: lesende Prüfung auf der Testinstanz zu E20 Punkt 5 (erledigt 2026-12-14).

## 6. Quellen

- Blizzard: Deep-Dive-Rückblick 13.09. (`worldofwarcraft.blizzard.com/en-us/news/24303313`, de-de gleiche ID);
  Klassen und Völker 22.09. (`.../en-us/news/24304075/`); Hotfixes 10.12. (`us.forums.blizzard.com/en/wow/p/31279005`)
  und Hotfix-Liste vom 11.12. (`us.forums.blizzard.com/en/wow/t/wow-forever-hotfixes-december-11-2026/2403040`, nur
  teilweise gelesen); Entwicklernotizen (`.../t/wow-forever-beta-development-notes-%E2%80%93-updated-november-2/2360696`)
  am 2026-12-14 HTTP 404.
- Community: rankedboost.com, conquestcapped.com, wowdee.com, wowforever.kickegg.net, timesaver.gg, instant-carry.com
  (Suchergebnisse 2026-12-14, nicht einzeln gelesen).
