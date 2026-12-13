# O6: Volk und Klasse aus der API als Vorschlag (Plan)

Stand: **2026-12-13, freigegeben** (Inhaber, wörtlich: „O6-Plan wie vorgeschlagen freigegeben“; A1–A4 wie in §4).
Umgesetzt als Roster 0.17.0, lokal getestet (2026-12-13, §6), auf der Testinstanz installiert (2026-12-13).
Anpassung A4 nach Entscheidung des Inhabers (2026-12-13): Roster 0.17.1, bei Völkern ohne Zuordnung kein Vorschlag (§6); auf der Testinstanz installiert und vom Inhaber abgenommen
(2026-12-13, ohne Test mit echtem Battle.net-Konto),
veröffentlicht (PR #33) und auf der Zielseite installiert (2026-12-13).

## 1. Entscheidung

Offener Punkt O6 (`docs/guild-plugins-open-items.md`): Das Avatar-Paket fragt Volk und Klasse von Hand ab. Mit einem
verknüpften Battle.net-Konto könnten beide aus der API kommen. Drei Quellen standen zur Wahl: Profilfeld, API, API als
Vorschlag.

**Entscheidung des Inhabers (2026-12-13, wörtlich):** „O6: Deine Empfehlung ist akzeptiert.“ Die Empfehlung lautete:
„API als Vorschlag“. Wer Battle.net verknüpft hat, bekommt Volk und Klasse seines Main-Charakters vorbelegt. Wer nicht
verknüpft ist, wählt weiter von Hand. Das Profilfeld bleibt die gespeicherte Quelle für den Avatar.

## 2. Befunde (geprüft im Repository und im Core 6.2.9)

1. **Avatar-Paket 1.1.0:**
   - Benutzeroptionen `lootAndOrderRace` mit den Werten `orc`, `skyborne`, `tauren`, `troll`, `undead`;
   - `lootAndOrderClass` mit den Werten `druid` … `warrior`;
   - erlaubte Kombinationen in `CharacterRules::RACE_CLASSES` (28);
   - beide Felder werden bei der Registrierung abgefragt (`askduringregistration` 1) und sind im Profil bearbeitbar;
   - der Avatar hängt nur von der Klasse ab.
2. **Roster:** speichert je Charakter `raceID` und `classID` der API (`wcf1_lootandorder_character`). Den Main-Charakter
   setzt der Benutzer selbst auf „Meine Charaktere“ (`character_to_user.isMain`, `CharacterStore`).
3. **Zuordnung API → Avatar-Werte:**
   - **Klassen:** 1 → `warrior`, 2 → `paladin`, 3 → `hunter`, 4 → `rogue`, 5 → `priest`, 7 → `shaman`, 8 → `mage`,
     9 → `warlock`, 11 → `druid`. IDs und Namen laut `wcf.lootandorder.class.*`.
   - **Völker:** 2 → `orc`, 5 → `undead`, 6 → `tauren`, 8 → `troll`, 96 („Himmelsgeborener der Windformer“, Horde)
     → `skyborne`.
   - **Keine Zuordnung** haben die Völker 1, 3, 4 und 7 (Mensch, Zwerg, Nachtelf, Gnom) sowie 95 („Himmelsgeborener des
     Hohen Ordens“, laut API Allianz; `docs/blizzard-api-forever.md`). Diese Lücke ist dort schon als offener Punkt
     vermerkt.
4. **Registrierung:**
   - `RegisterForm::readData()` belegt ohne POST nur Benutzername und E-Mail aus der Sitzung vor.
   - Die Optionswerte kommen aus dem `UserOptionHandler`: ohne Eingabe gilt der Vorgabewert, mit `setOptionValues()`
     lassen sie sich setzen.
   - Bei der Registrierung mit Battle.net liegen die Charaktere schon in der Sitzung. Daraus wählt die Vorbelegung des
     Benutzernamens (D5) den Gildencharakter der höchsten Stufe.
5. **Abhängigkeiten:** Roster und Avatar-Paket hängen bisher nicht voneinander ab. Die Bewerbungen brauchen das Roster.

## 3. Vorschlag

**Ort: Roster 0.17.0.** Das Avatar-Paket bleibt unverändert und eigenständig. Das Roster schlägt nur vor, wenn die beiden
Benutzeroptionen installiert sind; ohne Avatar-Paket bleibt alles wie heute. Begründung: Charaktere, Main-Charakter und
Battle.net liegen im Roster. Das Avatar-Paket bräuchte sonst Zugriff auf Roster-Tabellen.

**Welcher Charakter:**
- der Main-Charakter;
- ohne Main, also auch bei der Registrierung, der Gildencharakter der höchsten Stufe, wie bei der Vorbelegung des
  Benutzernamens (D5);
- ohne Gildencharakter kein Vorschlag.

**Wo:**
1. **Registrierung mit Battle.net:** Volk und Klasse sind vorbelegt, nur wenn die Felder noch leer sind. Die Person kann
   beides ändern.
2. **„Meine Charaktere“:** Hinweis mit Knopf, nur wenn das gespeicherte Profil vom Vorschlag abweicht. Beispiel:
   „Dein Main-Charakter ist Troll/Priester. Volk und Klasse im Profil übernehmen?“ Ein Klick speichert beide Felder.
   Danach folgt der Avatar der Klasse.
3. Profileditor und ACP-Formulare bleiben unverändert.

**Regeln:**
- Ist die Kombination nach `CharacterRules` nicht erlaubt, wird nur das Volk vorgeschlagen.
- Hat das Volk keine Zuordnung (z. B. 95), wird nur die Klasse vorgeschlagen.
- Nichts wird ohne Zutun der Person gespeichert.

## 4. Entscheidungen

| Nr. | Frage | Vorschlag |
|---|---|---|
| A1 | Ort der Umsetzung | Roster 0.17.0, Avatar-Paket unverändert |
| A2 | Charakter für den Vorschlag | Main-Charakter, sonst Gildencharakter höchster Stufe |
| A3 | Wo vorschlagen | Registrierung mit Battle.net (Vorbelegung) und „Meine Charaktere“ (Hinweis mit Knopf) |
| A4 | Völker ohne Avatar-Wert (1, 3, 4, 7, 95) | keine Zuordnung, dann nur Klasse vorschlagen |

## 5. Tests (geplant)

- **Logiktest:** Zuordnung aller IDs, nicht erlaubte Kombination, fehlendes Volk, Auswahl des Charakters.
- **Ende-zu-Ende lokal (Core 6.2.9, Blizzard-Antworten nachgestellt wie bei E7):**
  - Registrierung mit Battle.net mit und ohne Avatar-Paket;
  - Hinweis und Knopf auf „Meine Charaktere“, danach der Avatar;
  - kein Hinweis bei gleichen Werten.
- **Regression:** Avatar-Paket, Registrierung ohne Battle.net.
- **Danach:** Testinstanz nur mit Freigabe.

## 6. Umsetzung (Roster 0.17.0, 2026-12-13)

Umgesetzt wie in §3 und §4; Einzelheiten und Testergebnisse in `docs/roster-package.md` (Abschnitte
„Versionshinweise 0.17.0“ und „Tests 0.17.0“).

Präzisierungen bei der Umsetzung (innerhalb von A1–A4):

1. **Klasse ohne Zuordnung** (z. B. Todesritter): Es wird nur das Volk vorgeschlagen, sinngemäß zur Regel für Völker
   ohne Zuordnung (A4).
2. **Feld ohne Vorschlag auf „Meine Charaktere“:** Es behält seinen gespeicherten Wert. Wäre die Kombination damit nicht
   erlaubt, steht es nach der Übernahme auf „keine Angabe“. Der Hinweis nennt immer genau die Werte, die gespeichert
   werden.
3. **Registrierung:** Ein vorgeschlagener Wert, der mit einem schon belegten Feld nicht erlaubt wäre, entfällt. Beim
   ersten Aufruf sind beide Felder leer, deshalb tritt das dort praktisch nicht auf.

**Befund zu A4 („nur Klasse“), zur Entscheidung des Inhabers:**
- Das Avatar-Paket 1.1.0 blendet die Klasse im Formular aus, solange kein Volk gewählt ist, und setzt sie dabei auf
  „keine Angabe“ (`LootAndOrderClassOptionType`, Skript; Rückmeldung 2026-12-09 „Zuerst Volk auswählen, danach erscheint
  die Klasse“).
- Ein Vorschlag nur mit Klasse wirkt deshalb so:
  - **Registrierung:** Die Vorbelegung der Klasse bleibt unsichtbar und wird vom Skript verworfen.
  - **„Meine Charaktere“:** Die Klasse wird gespeichert, solange im Profil kein Volk steht. Speichert die Person
    später ihr Profil im Profileditor, setzt das Skript die Klasse wieder auf „keine Angabe“.
- Betroffen ist nur ein Main-Charakter eines Allianz-Volks (1, 3, 4, 7, 95). Gildencharaktere sind Horde, Völker
  2, 5, 6, 8, 96 mit Zuordnung.
- Umgesetzt war A4 in 0.17.0 wie freigegeben. Alternative: Bei Völkern ohne Zuordnung gar nichts vorschlagen.

**Entscheidung des Inhabers (2026-12-13, wörtlich):** „Bei Völkern ohne Zuordnung gar nichts vorschlagen“. Damit gilt
A4 ab Roster 0.17.1 so: Bei Völkern ohne Zuordnung (1, 3, 4, 7, 95) gibt es keinen Vorschlag. Eine Klasse ohne
Zuordnung führt weiterhin zum Vorschlag nur des Volks.
