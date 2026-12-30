# Roster-Paket „Loot & Order – Roster und Charaktere“

Drittes WoltLab-Paket neben Stil und Avatar-Paket. Phase 3 der Gilden-Plugins, freigegeben vom Projektverantwortlichen
am 2026-12-09 („Ja, Phase 3 ist freigegeben, so vorgehen“). Grundlagen: Bewertung und Entscheidungen in
`docs/guild-plugins-evaluation.md` (§2.6 Löschregeln, §6 Entscheidungen), API-Befunde in `docs/blizzard-api-forever.md`.
Quelle `packages/roster/`, Build `scripts/build-roster.sh`, Ausgabe `dist/roster/`.

Stand: **0.39.0 (Raid-Bereitschaft: Reiter „Raid“ und Block „Raid-Vorbereitung“) gebaut, lokal getestet und auf der Testinstanz abgenommen (2026-12-30, Abschnitt „Versionshinweise 0.39.0“), veröffentlicht am selben Tag (PR #112, Tag `roster-v0.39.0`) und auf der Zielseite installiert.** Davor: **0.38.0 (Ruf je Charakter auf der Armory-Seite) gebaut, lokal getestet und auf der Testinstanz abgenommen (2026-12-30, Abschnitt „Versionshinweise 0.38.0“), veröffentlicht am selben Tag (PR #110, Tag `roster-v0.38.0`) und auf der Zielseite installiert.** Davor: **0.37.2 (Zahl an den Zonen als Badge; enthält 0.37.0 und 0.37.1) gebaut, lokal getestet und auf der Testinstanz abgenommen (2026-12-30, Abschnitt „Versionshinweise 0.37.2“), veröffentlicht am selben Tag (PR #107, Tag `roster-v0.37.2`) und auf der Zielseite installiert.** Davor: **0.37.1 (verständliche Zahl an den Zonen, Klassensymbol vor Charakteren auf der Karte der Gefährten; enthält 0.37.0) gebaut, lokal getestet und auf der Testinstanz installiert (2026-12-30, Abschnitt „Versionshinweise 0.37.1“).** Davor: **0.37.0 (Karte der Gefährten, Karten in Beiträgen und Artikeln) gebaut, lokal getestet und auf der Testinstanz installiert (2026-12-30, Abschnitt „Versionshinweise 0.37.0“).** Davor: **0.36.0 (Karten im Quest-Tooltip) gebaut, lokal getestet und auf der Testinstanz abgenommen (2026-12-30, Abschnitt „Versionshinweise 0.36.0“), veröffentlicht am selben Tag (PR #105, Tag `roster-v0.36.0`) und auf der Zielseite installiert (Abschnitt „0.36.0 auf der Zielseite“).** Davor: **0.35.1 (Beginn und Abgabe der Quests werden selbsttätig geladen, ForeverDB hat Vorrang; enthält 0.35.0) gebaut und lokal getestet (2026-12-29, Abschnitt „Versionshinweise 0.35.1“), auf der Testinstanz abgenommen, veröffentlicht am selben Tag (PR #103, Release-Commit `bc59565`, Tag `roster-v0.35.1`) und auf der Zielseite installiert (Abschnitt „0.35.1 auf der Zielseite“).** Davor: **0.34.1 (Orte für die Quests der Quest-Gefährten) gebaut und lokal getestet (2026-12-29, Abschnitt „Versionshinweise 0.34.1“) und auf der Testinstanz installiert (Abschnitt „0.34.1 auf der Testinstanz“); abgenommen am 2026-12-29 („Abgenommen, PR öffnen und bei grüner CI mergen“), veröffentlicht am selben Tag (PR #101, Release-Commit `b65647e`, Tag `roster-v0.34.1`) und auf der Zielseite installiert (Abschnitt „0.34.1 auf der Zielseite“).** Davor: **0.34.0 (Beginn und Abgabe im Quest-Tooltip) gebaut und lokal getestet (2026-12-29, Abschnitt „Versionshinweise 0.34.0“) und auf der Testinstanz installiert (Abschnitt „0.34.0 auf der Testinstanz“); nicht abgenommen, nicht veröffentlicht.** Davor: **0.33.0 (Questlinks, nur WoW Forever) gebaut (2026-12-29, Abschnitt „Versionshinweise 0.33.0“), lokal getestet und auf der Testinstanz installiert (Abschnitt „0.33.0 auf der Testinstanz“); abgenommen am 2026-12-29 („Roster 0.33.0 ist abgenommen“), veröffentlicht am selben Tag (PR #99, Release-Commit `d25ce8f`, Tag `roster-v0.33.0`, Prüfsumme = getestetes Archiv) und auf der Zielseite installiert (Abschnitt „0.33.0 auf der Zielseite“).** Davor: **0.32.1 (Gegenstandslinks in Beiträgen) veröffentlicht (PR #97) und auf der Zielseite installiert (2026-12-29, Abschnitte „Versionshinweise 0.32.0“, „0.32.1“ und „0.32.1 auf der Zielseite“).** Davor: **0.31.1 (Textkorrektur) gebaut, lokal getestet, veröffentlicht (2026-12-28, PR #94, Release-Commit `5c98c3f`, Tag `roster-v0.31.1`, Prüfsumme = getestetes Archiv) und am selben Tag auf der Zielseite installiert (Abschnitt „0.31.1 auf der Zielseite“).** Davor: **0.31.0 (Suche im Auktionshaus, Preishinweis) gebaut, lokal getestet und auf der Testinstanz installiert (2026-12-28, Abschnitte „Versionshinweise 0.31.0“ und „0.31.0 auf der Testinstanz“) und abgenommen (2026-12-28, „Abgenommen, PR öffnen und bei grüner CI mergen“, PR #94).** Davor: **0.30.0 (Werkbank, Marktpreise, Spielstatus) gebaut, lokal getestet und mit Stil 1.1.9 auf der Testinstanz installiert (2026-12-28, Abschnitte „Versionshinweise 0.30.0“ und „0.30.0 und Stil 1.1.9 auf der Testinstanz“) und abgenommen (2026-12-28, „Abgenommen, PR öffnen und bei grüner CI mergen“), veröffentlicht am selben Tag (PR #92, Release-Commit `b69fca6`, Tag `roster-v0.30.0`, Prüfsumme = getestetes Archiv), am selben Tag auf der Zielseite installiert (Abschnitt „0.30.0 und Stil 1.1.9 auf der Zielseite“).** Davor: **0.29.2 (Stufe springt nicht mehr zurück, Datenstand bei Blizzard) gebaut, lokal getestet und auf der Testinstanz installiert (2026-12-28, Abschnitte „Versionshinweise 0.29.2“ und „0.29.2 auf der Testinstanz“) und abgenommen (2026-12-28), veröffentlicht am selben Tag (PR #89, Release-Commit `acfa11b`, Tag `roster-v0.29.2`, Prüfsumme = getestetes Archiv) und auf der Zielseite installiert (Abschnitt „0.29.2 auf der Zielseite“).** Davor: **0.29.1 (Gildenhalle im Aussehen der ersten Entwürfe) gebaut, lokal getestet auf der Testinstanz installiert und abgenommen (2026-12-28, „Abgenommen, PR öffnen und bei grüner CI mergen“; Abschnitte „Versionshinweise 0.29.1“ und „0.29.1 auf der Testinstanz“), veröffentlicht am selben Tag (PR #88, Release-Commit `5d89dd4`, Tag `roster-v0.29.1`, Prüfsumme = getestetes Archiv) und auf der Zielseite installiert (Abschnitt „0.29.1 auf der Zielseite“).** Davor: **0.29.0 (Gildenhalle mit Reitern, Überblick, Dungeon-Chronik, Ruhmeshalle) gebaut, lokal getestet und auf der Testinstanz installiert (2026-12-28, Abschnitte „Versionshinweise 0.29.0“ und „0.29.0 auf der Testinstanz“); nicht abgenommen, nicht veröffentlicht.** Davor: **0.28.1 („Mehr anzeigen“) gebaut, lokal getestet und auf der Testinstanz installiert und abgenommen (2026-12-28), veröffentlicht am selben Tag (PR #86, Release-Commit `e21fd66`, Tag `roster-v0.28.1`, Prüfsumme = getestetes Archiv) und auf der Zielseite installiert (Abschnitt „0.28.1 auf der Zielseite“).** Davor: **0.28.0 (Gildenhalle, Quest-Gefährten, Dungeon-Siege) gebaut und lokal getestet (2026-12-27, Abschnitt „Versionshinweise 0.28.0“) und auf der Testinstanz installiert (2026-12-28, Abschnitt „0.28.0 auf der Testinstanz“); nicht abgenommen, nicht veröffentlicht.** Davor: **0.27.2 (am PC alle drei Talentbäume offen) gebaut, lokal getestet, auf der Testinstanz installiert und abgenommen (2026-12-27), veröffentlicht am 2026-12-27 (PR #84, Release-Commit `b7aa509`, Tag `roster-v0.27.2`) und auf der Zielseite installiert (Abschnitt „0.27.2, Stil 1.1.8 und Raids 0.4.1 auf der Zielseite“).** Davor: **0.27.1 (Talentbäume mittig) gebaut, lokal getestet und auf der Testinstanz installiert (2026-12-27), nicht veröffentlicht.** Davor: **0.27.0 (Talentbaum in der Armory, Gildenfoto) gebaut, lokal getestet (2026-12-27, Abschnitt „Versionshinweise 0.27.0“)
und auf der Testinstanz installiert (Abschnitt „0.27.0 auf der Testinstanz“); nicht veröffentlicht.** Davor: **0.26.1 (Battle.net-Logo auf dem Knopf unter „Meine Charaktere“) gebaut und lokal getestet (2026-12-26).** Davor:
**0.26.0 (Code aufgeteilt, Verhalten unverändert) gebaut und lokal getestet (2026-12-26, Abschnitt „Versionshinweise
0.26.0“).** Davor: **0.25.0 (Berufs-Symbole, Höchststufe hervorgehoben) lokal getestet und auf der Testinstanz installiert (2026-12-26; Abschnitt
„Versionshinweise 0.25.0“), mit Etappe 8 abgenommen am 2026-12-26 („Ja“) und
veröffentlicht am selben Tag (PR #72, Release-Commit `5f78ead`, Tag `roster-v0.25.0`).** Davor: **0.24.0 (Etappe 8: Karten auf dem Handy, größere Namenslinks, Druck) lokal getestet und auf der Testinstanz installiert (2026-12-26;
Abschnitt „Versionshinweise 0.24.0“); nicht veröffentlicht.** Davor: **0.23.0 (Etappe 7: Export persönlicher Daten, Zusammenführen von Konten) gebaut und lokal getestet (2026-12-26; Abschnitte
„Versionshinweise 0.23.0“ und „Tests Etappe 7“) und auf der Testinstanz installiert (Abschnitt „Etappe 7 auf der
Testinstanz“); abgenommen am 2026-12-26 („Etappe 7 abgenommen, PR öffnen, mergen und auf Zielseite installieren“), veröffentlicht (PR #71,
Release-Commit `3ed1f61`, Tag `roster-v0.23.0`) und am selben Tag auf der Zielseite installiert (Abschnitt „Etappe 7 auf der Zielseite“).** Davor: **0.22.0 (Etappe 5: Kennwort vor dem Verknüpfen, Benachrichtigung, Rückfrage beim Trennen; ein fehlerhafter
Charakter hält die übrigen nicht mehr auf; Drosselung durch Blizzard wird beachtet; ein Abruf je Charakter; Bilder schon
beim Laden begrenzt) gebaut und lokal getestet (2026-12-26; Abschnitte „Versionshinweise 0.22.0“ und „Tests 0.22.0“)
und auf der Testinstanz installiert (Abschnitt „0.22.0 auf der Testinstanz“); abgenommen am 2026-12-26
(„Etappe 5 abgenommen, PR öffnen und bei grüner CI mergen“), veröffentlicht (PR #69, `releases/roster/0.22.0/`, Tag
`roster-v0.22.0`) und am selben Tag auf der Zielseite installiert (Abschnitt „0.22.0 auf der Zielseite“).**
Davor: **0.21.0 (Etappe 3: Unvollständige Antworten von Blizzard löschen nichts mehr, Anmeldung ohne Charakterliste,
Austritt nach sechs Stunden, saubere Deinstallation) gebaut und lokal getestet (2026-12-25; Abschnitte „Versionshinweise
0.21.0“ und „Tests 0.21.0“), auf der Testinstanz installiert (Abschnitt „0.21.0 auf der Testinstanz“), abgenommen am
2026-12-25, veröffentlicht (PR #67, `releases/roster/0.21.0/`, Tag `roster-v0.21.0`) und am selben Tag auf der Zielseite
installiert (Abschnitt „0.21.0 auf der Zielseite“).** Davor: **0.20.1 (Etappe 1: Token nicht mehr im Fehlerprotokoll, Text zur Deinstallation) gebaut und lokal getestet
(2026-12-25; Abschnitte „Versionshinweise 0.20.1“ und „Tests 0.20.1“) und auf der Testinstanz
installiert (Abschnitt „0.20.1 auf der Testinstanz“); abgenommen am 2026-12-25; veröffentlicht mit dem Merge
nach `main`; am selben Tag auf der Zielseite installiert (Abschnitt „0.20.1 auf der Zielseite“).** Davor: **0.20.0 (offizielle Symbole der Spezialisierungen überall, wo die Spezialisierung als Text steht; Wunsch des
Inhabers 2026-12-18) gebaut und lokal getestet (2026-12-18; Abschnitte „Versionshinweise 0.20.0“ und „Tests 0.20.0“)
und auf der Testinstanz installiert und lesend geprüft (2026-12-18; Abschnitt „0.20.0 auf der Testinstanz“); **vom
Inhaber abgenommen am 2026-12-18** („Abgenommen, PR öffnen, beobachten und mergen wenn grün“); Veröffentlichung von
`releases/roster/0.20.0/` und Tag `roster-v0.20.0` durch GitHub Actions nach dem Merge von PR #56 (Release-Commit
`6e459ba`, Prüfsumme = getestetes Archiv); auf der Zielseite installiert und lesend geprüft (2026-12-18; Abschnitt
„0.20.0 auf der Zielseite“).**
Davor: **0.19.0 („Rezepte von <Charakter>“ aus der Armory) veröffentlicht (PR #52, Tag `roster-v0.19.0`), auf
Testinstanz und Zielseite installiert und vom Inhaber abgenommen (2026-12-17; Abschnitte „0.19.0 auf der Testinstanz“
und „0.19.0 auf der Zielseite“).**
Davor: **0.18.0 (Rezept-Verzeichnis: Tooltip des hergestellten Gegenstands wie in der Armory, Symbolrahmen in der
Qualitätsfarbe; Spalte „Anzahl“ mit Sortierung bleibt, Entscheidung des Inhabers 2026-12-14) gebaut und lokal getestet
(2026-12-14; Abschnitte „Versionshinweise 0.18.0“ und „Tests 0.18.0“) und auf der Testinstanz installiert
(2026-12-14, Update von Paket 18 von 0.17.1; Abschnitt „0.18.0 auf der Testinstanz“).**
Davor: **0.17.1 (O6: bei Völkern ohne Zuordnung kein Vorschlag, Entscheidung des Inhabers) gebaut und lokal getestet
(2026-12-13; Abschnitte „Versionshinweise 0.17.1“ und „Tests 0.17.1“) und auf der Testinstanz installiert (2026-12-13,
Update von Paket 18 von 0.17.0; Abschnitt „0.17.1 auf der Testinstanz“), vom Inhaber abgenommen (2026-12-13, „Ich habe keine
weiteren Battle.net Accounts die ich dafür verwenden kann. Daher abgenommen.“; ohne Test mit echtem Battle.net-Konto,
geprüft sind die lokalen Tests und die Nachkontrolle auf der Testinstanz), veröffentlicht (PR #33,
`releases/roster/0.17.1/`, Tag `roster-v0.17.1`) und auf der Zielseite installiert (2026-12-13, Update von Paket 13 von
0.16.2; Abschnitt „0.17.1 auf der Zielseite“); enthält 0.17.0, das nicht einzeln veröffentlicht wird.**
Davor: **0.17.0 (Volk und Klasse aus der API als Vorschlag für das Avatar-Paket, O6; Plan
`docs/avatar-suggestion-plan.md`) gebaut und lokal getestet (2026-12-13; Abschnitte „Versionshinweise 0.17.0“ und
„Tests 0.17.0“) und auf der Testinstanz installiert (2026-12-13, Update von Paket 18; Abschnitt „0.17.0 auf der
Testinstanz“); nicht abgenommen.** Davor: **0.16.2 (Registrierungsseite mit Battle.net: „Dein Battle.net-Konto Name#1234 ist verbunden.“, Zahl der
Charaktere, kein Battle.net-Knopf unter dem Formular) gebaut und lokal getestet (2026-12-13; Abschnitte „Versionshinweise 0.16.2“ und
„Tests 0.16.2“) und auf der Testinstanz installiert (2026-12-13, Update von Paket 18; Abschnitt „0.16.2 auf der
Testinstanz“), vom Inhaber abgenommen (2026-12-13, „Abgenommen. PR öffnen, beobachten und mergen wenn grün“), veröffentlicht (PR #30,
`releases/roster/0.16.2/`, Tag `roster-v0.16.2`) und auf der Zielseite installiert (2026-12-13, Update von Paket 13 von
0.15.0, Option „Anmeldung mit Battle.net erlauben“ dort eingeschaltet; Abschnitt „0.16.2 auf der Zielseite“); enthält
0.16.0 und 0.16.1, die nicht einzeln veröffentlicht werden.** Davor: **0.16.1 (Redirect-URL der Anmeldung direkt bei der Option „Anmeldung mit Battle.net erlauben“) gebaut und
lokal getestet (2026-12-13; Abschnitte „Versionshinweise 0.16.1“ und „Tests 0.16.1“) und auf der Testinstanz installiert
(2026-12-13, Update von Paket 18; Abschnitt „0.16.1 auf der Testinstanz“).**
Davor: **0.16.0 (Registrierung und Anmeldung mit Battle.net, E7; Plan `docs/battlenet-login-plan.md`) gebaut und
lokal getestet (2026-12-13; Abschnitte „Versionshinweise 0.16.0“ und „Tests 0.16.0“) und auf der Testinstanz
installiert (2026-12-13, Update von Paket 18; Option aus; Abschnitt „0.16.0 auf der Testinstanz“); nicht abgenommen.** Davor: **0.15.0 (Gruppe für Gildenmitglieder) gebaut und lokal getestet (2026-12-13; Abschnitte
„Versionshinweise 0.15.0“ und „Tests 0.15.0“), auf der Testinstanz installiert (2026-12-13; Abschnitt „0.15.0 auf der
Testinstanz“) und veröffentlicht (PR #29, `releases/roster/0.15.0/`, Tag `roster-v0.15.0`); auf der Zielseite vom Inhaber selbst
installiert (Mitteilung 2026-12-13; Paketliste 0.15.0 und Option „Gruppe für Gildenmitglieder“ = „Gildenmitglied“ am
2026-12-13 lesend bestätigt, Abschnitt „0.16.2 auf der Zielseite“).** Davor: **0.14.0 (Spalte „Zuletzt online“ im Gilden-Roster mit eigenem Gruppenrecht) gebaut und lokal getestet
(2026-12-12; Abschnitte „Versionshinweise 0.14.0“ und „Tests 0.14.0“) und auf der Testinstanz installiert
(2026-12-12, Update von Paket 18; Abschnitt „0.14.0 auf der Testinstanz“), vom Inhaber abgenommen (2026-12-13,
„Ja abgenommen. PR öffnen, beobachten und mergen wenn grün“), veröffentlicht (PR #26, `releases/roster/0.14.0/`, Tag
`roster-v0.14.0`) und auf der Zielseite installiert (2026-12-13, Update von Paket 13 von 0.13.0; Abschnitt „0.14.0 auf
der Zielseite“).** Davor: **0.13.0 (acht Trophäen-Bedingungen für das Trophäensystem des Core, Reiter „Loot & Order“; Schutz bei der
Deinstallation) gebaut und lokal getestet (2026-12-12; Abschnitte „Versionshinweise 0.13.0“ und „Tests 0.13.0“) und auf
der Testinstanz installiert (2026-12-12, Update von Paket 18; Abschnitt „0.13.0 auf der Testinstanz“), vom Inhaber
abgenommen (2026-12-12, „Eigenes Paket und 128 px bestätigt, beide abgenommen, PR öffnen“), veröffentlicht (PR #23,
`releases/roster/0.13.0/`, Tag `roster-v0.13.0`) und auf der Zielseite installiert (2026-12-12, Update von Paket 13
von 0.12.0; Abschnitt „0.13.0 auf der Zielseite“). Die Trophäen selbst legt das neue Trophäen-Paket an (`docs/trophies-package.md`).**
Davor: **0.12.0 (Rang-Badges „GL“ und „Offi“ an den Charakternamen, Zuordnung je Rang im ACP) gebaut und lokal
getestet (2026-12-11; Abschnitte „Versionshinweise 0.12.0“ und „Tests 0.12.0“) und auf der Testinstanz installiert
(2026-12-11, Update von Paket 18; Abschnitt „0.12.0 auf der Testinstanz“), vom Inhaber abgenommen (2026-12-11,
„Beide Versionen sind abgenommen“ auf die Bitte um Abnahme von 0.11.2 und 0.12.0), veröffentlicht (PR #21,
`releases/roster/0.12.0/`, Tag `roster-v0.12.0`) und auf der Zielseite installiert (2026-12-11, Update von Paket 13
von 0.10.0; Abschnitt „0.12.0 auf der Zielseite“). Offiziersränge auf Testinstanz und Zielseite noch nicht gewählt.**
Davor: **0.11.2 („Bekannt bei“ mit höchstens drei Namen, der Rest hinter „und N weitere“) gebaut und lokal getestet
(2026-12-11; Abschnitte „Versionshinweise 0.11.2“ und „Tests 0.11.2“) und auf der Testinstanz installiert (2026-12-11,
Update von Paket 18; Abschnitt „0.11.2 auf der Testinstanz“), vom Inhaber abgenommen (2026-12-11, mit 0.12.0; 0.12.0
enthält 0.11.0–0.11.2).** Davor:
**0.11.1 („Bekannt bei“ auf den Rezepten nur mit dem Charakternamen) gebaut und lokal getestet (2026-12-11;
Abschnitte „Versionshinweise 0.11.1“ und „Tests 0.11.1“) und auf der Testinstanz installiert (2026-12-11, Update von
Paket 18; Abschnitt „0.11.1 auf der Testinstanz“), noch nicht abgenommen.** Davor: **0.11.0 (Seite
„Rezepte“ mit Suche nach Rezept und Gegenstand; Roster mit 25 Einträgen je Seite, Box „Aufstiege“ dort unter der
Liste) gebaut und lokal getestet (2026-12-11; Abschnitte „Versionshinweise 0.11.0“ und „Tests 0.11.0“) und auf der
Testinstanz installiert (2026-12-11, Update von Paket 18; Abschnitt „0.11.0 auf der Testinstanz“).** Davor:
**0.10.0 (Seite „Berufe“, Stufenbalken, Box „Aufstiege“) gebaut und lokal getestet (2026-12-11; Abschnitte
„Versionshinweise 0.10.0“ und „Tests 0.10.0“) und auf der Testinstanz installiert (2026-12-11, Update von Paket 18;
Abschnitt „0.10.0 auf der Testinstanz“), vom Inhaber abgenommen (2026-12-11: „Freigegeben“ auf die Bitte um Abnahme), veröffentlicht (PR #20,
`releases/roster/0.10.0/`, Tag `roster-v0.10.0`) und auf der Zielseite installiert (2026-12-11, Update von Paket 13;
Abschnitt „0.10.0 auf der Zielseite“; die Zielseite ist dabei im Wartungsmodus).** Davor: **0.9.0 (Spezialisierung und Rolle je Charakter, Symbole im Gilden-Roster und auf der Armory-Seite) gebaut und
lokal getestet (2026-12-11; Abschnitte „Versionshinweise 0.9.0“ und „Tests 0.9.0“) und auf der Testinstanz installiert
(2026-12-11, Update von Paket 18; Abschnitt „0.9.0 auf der Testinstanz“), vom Inhaber abgenommen (2026-12-11: „Roster 0.9.0 und Bewerbungen 0.2.3 abgenommen, PR vorbereiten“), veröffentlicht (PR #13, `releases/roster/0.9.0/`,
Tag `roster-v0.9.0`) und auf der Zielseite installiert (2026-12-11, Update von Paket 13; Abschnitt „0.9.0 auf der
Zielseite“; Klassen- und Volks-Symbole seit dem Gildenabgleich bei kurz abgeschaltetem Wartungsmodus um 13:10 UTC).**
Davor auf der Zielseite: 0.8.4 (PR #11, `releases/roster/0.8.4/`, Tag `roster-v0.8.4`; Update von Paket 13, Abschnitt „0.8.4 auf der
Zielseite“).
Der erste echte Gildenabgleich war erfolgreich, und der Gildenmeister wird richtig angezeigt (Abschnitt „0.1.1 auf der
Testinstanz“). Der Projektverantwortliche hatte sich mit 0.1.0 verknüpft: 6 Charaktere aus 1 Spielkonto übernommen
(Abschnitt „Auswertung der Verknüpfung“).

- 0.1.0: Battle.net-Verknüpfung und Seite „Meine Charaktere“.
- 0.1.1: Gildenabgleich, ACP-Übersicht und Korrektur der Gildenspalte (Rückmeldung des Projektverantwortlichen).
- 0.1.2: Slug-Prüfung der Kontoantwort in der ACP-Übersicht (nur Zahlen).
- 0.2.0: Seite „Gilden-Roster“ (Grid View) mit Gruppenrecht und Menüeintrag.
- 0.3.0: Main-Auswahl in „Meine Charaktere“.
- 0.4.0: Box „Main-Charakter“ in der Profil-Sidebar.
- 0.5.0: ACP-Zuordnung durch Offiziere (Rückfallweg ohne Battle.net-Verknüpfung).
- 0.6.0: 30-Tage-Aktualisierung der Charakterdaten (gestaffelte Profilabrufe, Löschung nach 30 Tagen).
- 0.6.1: Tests für den API-Client; zwei Korrekturen der Fehlerbehandlung, die der Test gefunden hat.
- 0.7.0: Rangnamen im ACP (die API liefert nur Rangnummern).
- 0.7.1: Rangnamen mit einem Eingabefeld je Rang statt Freitext.
- 0.7.2: Rangnummern wie im Spiel (ab 1) und immer 10 Felder für die Rangnamen.
- 0.8.0: Armory-Seite je Charakter; jeder angezeigte Charaktername verlinkt darauf.
- 0.8.1: Armory-Daten per Cronjob im Hintergrund; die Seite lädt ohne Wartezeit.
- 0.8.2: Korrektur: ACP-Übersicht HTTP 500 nach einem Profil-Lauf (Fehler seit 0.8.0); neue Build-Prüfung.
- 0.8.3: Armory-Darstellung in geteilte Bausteine ausgelagert (für die Armory der Bewerbung); Anzeige unverändert.
- 0.8.4: Klassen-Symbole (Blizzard-API) und Volks-Symbole (Blizzards Bildserver) lokal speichern und ausliefern.
- 0.9.0: Spezialisierung und Rolle je Charakter (nur gültige Kombinationen, nur der Besitzer); Rolle und Symbole von
  Klasse und Volk im Gilden-Roster und auf der Armory-Seite; Rollen-Symbole des Inhabers.
- 0.10.0: Seite „Berufe“ (Verzeichnis nach Beruf), Stufe mit Balken zur Höchststufe im Roster, Aufstiege mit Box
  auf Dashboard und Roster; deutsche Berufsnamen in der Armory.
- 0.11.0: Seite „Rezepte“: wer in der Gilde was herstellen kann, mit Suche nach Rezept oder Gegenstand, Symbolen und
  Reagenzien; deutsche Rezeptnamen werden im Hintergrund nachgeladen. Gilden-Roster mit 25 Einträgen je Seite, Box
  „Aufstiege“ dort unter der Liste statt in der Seitenleiste; Abstand über dem Filter.
- 0.11.1: „Bekannt bei“ auf der Seite „Rezepte“ zeigt nur noch die Charakternamen.
- 0.11.2: „Bekannt bei“ zeigt höchstens drei Namen; die übrigen klappt „und N weitere“ auf.
- 0.12.0: Badges „GL“ (Gildenleitung) und „Offi“ (Offizier) hinter den Charakternamen an sieben Stellen; welche Ränge
  sie bekommen, legt ein Administrator unter „Rangnamen“ im ACP fest.
- 0.13.0: Trophäen-Bedingungen (Reiter „Loot & Order“ im Trophäen-Formular des ACP).
- 0.14.0: Spalte „Zuletzt online“ im Gilden-Roster (Zeitpunkt aus dem Charakterprofil), nur mit eigenem Gruppenrecht.
- 0.15.0: Gruppe für Gildenmitglieder: Wer einen Gildencharakter zugeordnet hat, kommt automatisch in eine im ACP
  gewählte Gruppe, sonst wird er entfernt.
- 0.16.0: Registrierung und Anmeldung mit Battle.net (Knopf auf Anmelde- und Registrierungsseite, Konto ohne
  Passwort, Verknüpfung und Charaktere sofort), Schalter im ACP, Vorgabe aus.
- 0.16.1: Redirect-URL der Anmeldung steht direkt bei der Option „Anmeldung mit Battle.net erlauben“.
- 0.16.2: Registrierung mit Battle.net zeigt klar, dass das Konto verbunden ist und was noch fehlt.

Entscheidungen des Projektverantwortlichen vom 2026-12-09 zu den offenen Punkten:
- Gastzugriff: „Es ist richtig, dass jeder das Roster sehen kann“. Der Wert „ja“ für die Gruppe „Jeder“ auf der
  Testinstanz ist gewollt (Befund im Abschnitt „0.4.0 auf der Testinstanz“). Der Standard des Pakets bleibt
  unverändert (Gäste nein); die Freigabe erfolgt im ACP über das Gruppenrecht.
- Offiziersrechte: „Offiziere werden später im Zielsystem korrekt eingerichtet“. Auf der Testinstanz werden sie
  nicht vergeben.

## 0.27.0 auf der Testinstanz (2026-12-27)

Freigabe des Inhabers: „Ja“ auf die Frage nach Roster 0.27.0 und danach Stil 1.1.6. Prüflauf 52142947273 zu `4a116fd` grün, Prüfsummen gleich. Konto
`claude_test`, POST-Abstand 20 s. Core dort 6.2.10 (lokal getestet: 6.2.9). Zeiten in UTC.

| Zeit | Schritt | Ergebnis |
|---|---|---|
| 17:36 | vorher, nur lesend | Roster 0.26.1, Stil 1.1.5, Fehlerprotokoll leer |
| 17:36:38–17:39:30 | Roster 0.27.0 (Paket 18) | `step=success`, 0 Seitenfehler |
| 17:39:30–17:41:40 | Stil 1.1.6 (Paket 14) | `step=success`, 0 Seitenfehler |
| 17:42 | Nachkontrolle, nur lesend | 24 Seitenaufrufe (Administrator 1440 und 390 px, Gast 390 px): 200, keine Überbreite, keine defekten Bilder, keine Skriptfehler; Fehlerprotokoll leer |

Direkt danach zeigt die Armory wie vorgesehen die bisherigen Punkte (0 von 27 Bäumen geladen), das Gildenfoto fehlt noch.

**18:19 UTC, nur lesend:** Nach dem Lauf um 18:17:20 sind alle 27 Bäume geladen (366 Talente noch ohne Symbol), alle 7 Charaktere zeigen
ihre Bäume, das Gildenfoto zeigt 7 Figuren. 24 Seitenaufrufe ohne Befund, Fehlerprotokoll leer. Damit sind Cronjob und echte API belegt.

**Sichtung durch den Inhaber (iPhone, Safari):** Gildenfoto und Talente sind da; zwei Punkte: Der Talentbaum steht links statt mittig, und
der Armory-Seite fehlt das Pergament. Behoben in Roster 0.27.1 und Stil 1.1.7.

### 0.27.1 und Stil 1.1.7 auf der Testinstanz (2026-12-27)

Freigabe des Inhabers: „Ja“ (Roster 0.27.1, danach Stil 1.1.7, sobald der Prüflauf grün ist). Prüflauf 52152663233 zu `8d74869` grün,
Prüfsummen gleich. Konto `claude_test`, POST-Abstand 20 s, Zeiten in UTC.

| Zeit | Schritt | Ergebnis |
|---|---|---|
| 18:52:29–18:54:42 | Roster 0.27.0 → 0.27.1 (Paket 18) | `step=success`, 0 Seitenfehler |
| 18:54:42–18:56:52 | Stil 1.1.6 → 1.1.7 (Paket 14) | `step=success`, 0 Seitenfehler |
| 18:57 | Nachkontrolle, nur lesend | 33 Seitenaufrufe (Administrator 1440 und 390 px, Gast 360 px): 200, keine Überbreite, keine defekten Bilder, keine Skriptfehler; auf allen 7 Armory-Seiten 4 von 4 Flächen auf Pergament, Bäume mittig (0 px Versatz); Fehlerprotokoll leer |

Talentsymbole um 18:57: noch 331 offen, bei 2 von 7 Charakteren alle da. Zwischen den Läufen um 18:17 und 18:45 UTC lagen 28 statt 15 Minuten; die
14 Läufe dauern dort also länger als die gerechneten 3½ Stunden.

### 0.32.1 auf der Zielseite (2026-12-29)

Freigabe des Inhabers: „Abgenommen, PR öffnen und bei grüner CI mergen“, danach „Ja“ zur Installation. PR #97, Tag `roster-v0.32.1`, veröffentlichtes Archiv `c8ddcd4c…` gleich dem
auf der Testinstanz abgenommenen. Vorher keine eigene Sicherung angelegt; das Skript kann das nicht. Keine Option und keine Rechte geändert.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 05:30:48–05:33:20 | Roster 0.31.1 → 0.32.1 (Paket 13) | `step=success`, 0 Seitenfehler |
| danach | 24 Seitenaufrufe als Administrator und Gast, 1440 und 390 px | keine Skriptfehler, keine kaputten Bilder, kein seitliches Scrollen, Tooltips der Werkbank und Rezepte im Fenster |
| 05:56 | Verzeichnis vollständig (letzter Lauf 05:50) | 21 576 Gegenstände: 16 688 Forever, 4 884 Classic, 4 aus der Ausrüstung |
| 05:56 | Suche „kupferb“, Einfügen und Vorschau in Forum und Konversation, nichts abgesendet | 17 Treffer mit 17 Symbolen, Link und Tooltip in der Vorschau, keine Skriptfehler |

Fehlerprotokoll: nur der bekannte Eintrag vom 24.12. Nicht geprüft: ein Mitgliedskonto auf der Zielseite, Safari und Firefox.

### 0.34.0 auf der Testinstanz (2026-12-29)

Freigabe des Inhabers: „Ja“ auf die Frage nach der Installation nach grüner CI. CI zu `1f1e2b8` vollständig grün (damit alle 37 Gruppen mit dem endgültigen Archiv), Archiv `6228073c…` dort mit derselben
Prüfsumme gebaut.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 15:51:14–15:53:26 | Roster 0.33.0 → 0.34.0 (Paket 18) | `step=success`, 0 Seitenfehler |
| 15:54 | vier Guides als Gast, 1440 und 390 px | 31 von 31 Prüfungen; Orte wie in `docs/quest-places.md`, ohne neues Speichern der Artikel |
| danach | je 12 Seitenaufrufe als Administrator und Gast, 1440 und 390 px | keine Skriptfehler, keine kaputten Bilder, kein seitliches Scrollen, Fehlerprotokoll leer; Gäste erhalten in der Gildenhalle wie vorgesehen 403 |

### 0.33.0 auf der Zielseite (2026-12-29)

Freigabe des Inhabers: „Ja PR für 0.33.0 und bei grüner CI mergen. Danach auf der Zielseite installieren“. PR #99, CI zu `0ecb701` vollständig grün, veröffentlichtes Archiv `72b86c88…` gleich dem auf der
Testinstanz abgenommenen. Vorher keine eigene Sicherung angelegt; das Skript kann das nicht. Keine Option und keine Rechte geändert.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 13:06:21–13:08:53 | Roster 0.32.1 → 0.33.0 (Paket 13) | `step=success`, 0 Seitenfehler |
| 13:09 | 24 Seitenaufrufe als Administrator und Gast, 1440 und 390 px | keine Skriptfehler, keine kaputten Bilder, kein seitliches Scrollen; Gäste erhalten in der Gildenhalle wie vorgesehen 403. Artikel 6 (nur Testinstanz) erwartet 404 |
| 13:20 | erster Lauf des Cronjobs | Verzeichnis vollständig, 6.813 Quests. Der Hoster ruft die Cronjobs alle 10 Minuten auf, um 13:15 kam deshalb noch keiner |
| 13:23 | Knopf, Suche, Einfügen und Vorschau in Forum und Konversation, nichts abgesendet | Link und Tooltip mit Angaben in der Vorschau, keine Skriptfehler |
| 13:21 bis 13:30 | drei Guides gespeichert und geprüft | `docs/guide-quest-links.md` |

Fehlerprotokoll: nur der bekannte Eintrag vom 24.12. Nicht geprüft: ein Mitgliedskonto auf der Zielseite, gespeicherte Beiträge (Bearbeiten, Zitieren), Safari und Firefox.

### 0.33.0 auf der Testinstanz (2026-12-29)

Freigabe des Inhabers: „Installiere Roster 0.33.0 nach grünem Testlauf auf der Testinstanz“. Lokal 37 von 37 Gruppen grün, CI zu `4385e94` grün, Archiv `72b86c88…` dort mit derselben
Prüfsumme gebaut.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 11:08:05–11:10:40 | Roster 0.32.1 → 0.33.0 (Paket 18) | `step=success`, 0 Seitenfehler |
| 11:11 und 11:17 | je 24 Seitenaufrufe als Administrator und Gast, 1440 und 390 px, vor und nach dem ersten Lauf | keine Skriptfehler, keine kaputten Bilder, kein seitliches Scrollen, Fehlerprotokoll leer; Gäste erhalten in der Gildenhalle wie vorgesehen 403 |
| 11:15:12 | erster Lauf des Cronjobs | Verzeichnis vollständig, 6.813 Quests; Text und Belohnungen für 25 von 114 offenen, je Lauf bis zu 25 weitere |
| 11:16 | Knopf, Suche und Vorschau in Forum und Konversation, nichts abgesendet | `[quest=96265]…[/quest]` im Editor, Link und Tooltip in der Vorschau, Belohnungen gleichnamiger Quests nachgeladen, keine Skriptfehler |
| 11:17 | Quest-Gefährten | 23 von 23 Quests mit Tooltip |

Die Quests 96265 und 96266 haben Name, Gebiet und Belohnung gemeinsam; die Trefferliste unterscheidet sie nur an der Nummer. Nicht geprüft: gespeicherte Beiträge in Forum und
Konversation (Bearbeiten, Zitieren), Safari und Firefox.

### 0.32.1 auf der Testinstanz (2026-12-28)

Freigabe des Inhabers: „Ja“ (Korrektur bauen und nach grünem Testlauf installieren). CI zu `659fb50` vollständig grün (35 von 35), Archiv `c8ddcd4c…` mit derselben Prüfsumme.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 23:06:44–23:08:57 | Roster 0.32.0 → 0.32.1 (Paket 18) | `step=success`, 0 Seitenfehler |
| 23:09 | 24 Seitenaufrufe als Administrator und Gast, 1440 und 390 px | keine Skriptfehler, keine kaputten Bilder, kein seitliches Scrollen, Fehlerprotokoll leer |
| danach | Maus liegt schon auf dem Gegenstand, Skript verzögert | Tooltip erscheint in Forum und Konversation nach dem Laden |
| danach | Testthema und Test-Konversation | endgültig gelöscht |

### 0.32.0 auf der Testinstanz (2026-12-28)

Freigabe des Inhabers: „Installiere Roster 0.32.0 nach grünem Testlauf auf der Testinstanz“. CI zu `8aea510` vollständig grün (35 von 35), Archiv `9cf13639…`, in der CI mit
derselben Prüfsumme gebaut.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 21:29:43–21:32:14 | Roster 0.31.1 → 0.32.0 (Paket 18) | `step=success`, 0 Seitenfehler |
| 21:32–21:33 | 24 Seitenaufrufe als Administrator und Gast, 1440 und 390 px | keine Skriptfehler, keine kaputten Bilder, kein seitliches Scrollen, Tooltips der Werkbank und Rezepte im Fenster, Fehlerprotokoll leer |
| 21:34 | Knopf in Forum und Konversation, nichts abgesendet | Dialog öffnet, meldet den laufenden Aufbau des Verzeichnisses |
| 22:17 | Verzeichnis vollständig | 21 576 Gegenstände: 16 688 Forever, 4 884 Classic, 4 aus der Ausrüstung; Fehlerprotokoll leer |
| ab 22:17 | Suche „kupferb“, Einfügen und Vorschau in Forum und Konversation, nichts abgesendet | 17 Treffer mit 17 Symbolen, `[item=2840]Kupferbarren[/item]` im Editor, Link und Tooltip in der Vorschau, keine Skriptfehler |

**Befund, noch offen:** `itemTooltip.js` wird erst mit dem ersten Gegenstand der Seite geladen (dort gemessen rund 150 ms). Steht die Maus schon vorher auf dem Gegenstand, geht
`pointerover` verloren und der Tooltip erscheint erst beim nächsten Überfahren. Nachgestellt mit einer um 0,8 s verzögerten Auslieferung in Forum und Konversation; eine
Prüfung auf `:hover` am Ende von `setup()` behebt es, im Paket ab 0.32.1.

**Gespeicherte Beiträge** (Freigabe des Inhabers für ein Testthema und eine Konversation ohne weitere Teilnehmer, beides danach wieder zu löschen): Thema deaktiviert im Forum
Offiziersbesprechung, Konversation als Entwurf.

| Schritt | Forum | Konversation |
|---|---|---|
| Absenden | Links mit Symbol | Links mit Symbol |
| Bearbeiten | Kürzel im Editor, dritter Gegenstand über den Knopf, gespeichert | Antwort im Beitrag und Entwurf im Formular, dritter Gegenstand von Hand, gespeichert |
| Ganzen Beitrag zitieren und antworten | drei Links im Zitat, Tooltip | zwei Links im Zitat, Tooltip |

Der Editor zeigt nach dem Speichern `[item='2840']` mit Anführungszeichen (Schreibweise des Core, gleichwertig). Name und Schreibweise kommen immer aus dem Verzeichnis: Nr. 2851 als
„Kupferkette“ eingegeben, angezeigt als „Kupferner Kettengürtel“.

### 0.31.1 auf der Zielseite (2026-12-28)

Freigabe des Inhabers: „Ja“ auf „Soll ich Roster 0.31.1 auf der Zielseite lootandorder.de installieren?“. Installiert wurde das veröffentlichte Archiv `6bd512bc…` aus
`releases/roster/0.31.1/`. Die Testinstanz hatte zu diesem Zeitpunkt 0.31.0; der Unterschied ist ein Hinweistext.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 17:49:34–17:51:35 | Roster 0.30.0 → 0.31.1 (Paket 13) | `step=success`, 0 Seitenfehler |
| 17:52 | Nachkontrolle, nur lesend: 36 Seitenaufrufe (Administrator und Gast, 1440 und 390 px) | keine Überbreite, keine defekten Bilder, keine Skriptfehler, kein neuer Eintrag im Fehlerprotokoll; Gast: Werkbank mit allen Ansichten 403 |
| 18:00:01 | erster Abruf über den Cronjob | erfolgreich, 7.483 Gegenstände in den Rohdaten, 5.983 noch ohne Namen; 62 von 62 angezeigten Zeilen gleich den Rohdaten |

### 0.31.0 auf der Testinstanz (2026-12-28)

Freigabe des Inhabers: „Ja, installiere Roster 0.31.0 auf der Testinstanz“. CI zu `49e7226` vollständig grün, Archiv `f96b3ff4…`.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 17:05:39–17:07:40 | Roster 0.30.0 → 0.31.0 (Paket 18) | `step=success`, 0 Seitenfehler |
| 17:08 | Nachkontrolle, nur lesend: 36 Seitenaufrufe (Administrator und Gast, 1440 und 390 px) | keine Überbreite, keine defekten Bilder, keine Skriptfehler, Fehlerprotokoll leer; Gast: Werkbank mit allen Ansichten 403 |
| 17:15:39 | erster Abruf über den Cronjob | erfolgreich, 7.483 Gegenstände in den Rohdaten, 5.983 noch ohne Namen; 62 von 62 angezeigten Zeilen gleich den Rohdaten |
| 18:15:24 | fünfter Abruf | alle Namen geladen, 39 Treffer für „kupfer“; 89 von 89 angezeigten Zeilen passen zu den Rohdaten (ab einem Gold auf Silber gerundet) |
| 18:23:53–18:25:34 | Roster 0.31.0 → 0.31.1, veröffentlichtes Archiv `6bd512bc…` („Installiere Roster 0.31.1 auch auf der Testinstanz“) | `step=success`, 0 Seitenfehler; Nachkontrolle mit 36 Seitenaufrufen ohne Befund |

Bis zum ersten Abruf kennt die Suche nur die Gegenstände der Vorversion (hier 112), ohne darauf hinzuweisen; das dauert höchstens 15 Minuten, sofern die Cronjobs laufen.

### 0.30.0 und Stil 1.1.9 auf der Zielseite (2026-12-28)

Freigabe des Inhabers: „Ja“ auf „Soll ich Stil 1.1.9 und Roster 0.30.0 jetzt auf der Zielseite lootandorder.de installieren?“. Installiert wurden die veröffentlichten
Archive aus `releases/`. Konto `lao_bot`, `LO_POST_GAP_MS=20000`, Zeiten in UTC.

| Zeit | Schritt | Ergebnis |
|---|---|---|
| 15:52 | Ausgangsstand, nur lesend | Stil 1.1.8, Roster 0.29.2; im Fehlerprotokoll nur der Eintrag vom 2026-12-24 (`LOOTANDORDER_WINTER_ENABLE`) |
| 15:52:08–15:54:12 | Stil 1.1.8 → 1.1.9 (Paket 9) | `step=success`, 0 Seitenfehler |
| 15:54:49–15:57:33 | Roster 0.29.2 → 0.30.0 (Paket 13) | `step=success`, 0 Seitenfehler |
| 15:58 | vor dem ersten Abruf, nur lesend | Werkbank mit Hinweis „Noch keine Preise“, keine leeren Boxen |
| 16:00:01 | erster Lauf der neuen Cronjobs | beide „Erfolgreich“, 321.689 Angebote, Status „Verfügbar“ |
| 16:01 | Nachkontrolle, nur lesend: 28 Seitenaufrufe (Administrator und Gast, 1440 und 390 px) | keine Überbreite, keine defekten Bilder, keine Skriptfehler, kein neuer Eintrag im Fehlerprotokoll; Gast: Gildenhalle und Werkbank 403, Spielstatus ja, Marktpreise nein |
| 16:02 | Gegenprobe aus den Rohdaten (Datenstand 15:14:47) | fünf Warenpreise und die Materialkosten zweier Rezepte stimmen genau; 74 Rezepte unter „Lohnt sich“ |

Nicht geprüft: Anzeige mit einem reinen Mitgliedskonto auf der Zielseite, Safari und Firefox.

### 0.30.0 und Stil 1.1.9 auf der Testinstanz (2026-12-28)

Freigabe des Inhabers: „Ja“ auf „Soll ich Roster 0.30.0 und Stil 1.1.9 auf der Testinstanz woltlab.pf90.de installieren, sobald die CI grün ist?“. CI zu `34f8161`
vollständig grün (Run 52321329267), installiert wurden deren Archive (bytegleich mit den lokal getesteten). Konto `claude_test`, `LO_POST_GAP_MS=20000`, Zeiten in UTC.

| Zeit | Schritt | Ergebnis |
|---|---|---|
| 15:22:23–15:24:37 | Stil 1.1.8 → 1.1.9 (Paket 14) | `step=success`, 0 Seitenfehler |
| 15:25:01–15:27:52 | Roster 0.29.2 → 0.30.0 (Paket 18) | `step=success`, 0 Seitenfehler |
| 15:28 | vor dem ersten Abruf, nur lesend | Werkbank mit Hinweis „Noch keine Preise“, keine leeren Boxen |
| 15:30:13 | erster Lauf der neuen Cronjobs | beide „Erfolgreich“, 321.689 Angebote, Haus „Auktionshaus der Horde“, Status „Verfügbar“ |
| 15:31 | Nachkontrolle, nur lesend: 28 Seitenaufrufe (Administrator und Gast, 1440 und 390 px) | keine Überbreite, keine defekten Bilder, keine Skriptfehler, Fehlerprotokoll leer; Gast: Gildenhalle und Werkbank 403, Spielstatus ja, Marktpreise nein |
| 15:35 | Gegenprobe aus den Rohdaten mit demselben Datenstand (15:14:47) | gleiche Zahl der Angebote; sechs Warenpreise, eine Stückzahl und die Materialkosten zweier Rezepte stimmen genau |

74 Rezepte stehen unter „Lohnt sich“. Fehlende Symbole folgen in Läufen zu 25; um 15:31 fehlte in der Box noch das von „Seidenstoff“.

### 0.29.2 auf der Zielseite (2026-12-28)

Auftrag des Inhabers: „Installiere 0.29.2 auf lootandorder.de, sobald das Release durch ist“. Archiv aus `releases/roster/0.29.2/` (Release-Commit `acfa11b`),
SHA-256 `cad5cf3d…`. Konto `lao_bot`, `LO_POST_GAP_MS=20000`, Zeiten in UTC.

| Zeit | Schritt | Ergebnis |
|---|---|---|
| 13:13:32–13:15:39 | Roster 0.29.1 → 0.29.2 (Paket 13) | `step=success`, 0 Seitenfehler |
| 13:15–13:17 | Nachkontrolle, nur lesend | 14 Seitenaufrufe (Administrator, 1440 und 390 px) 200 ohne Überbreite, Gast: Roster und Startseite 200, Gildenhalle 403; Roster-Zeilen wie vor dem Update; Fehlerprotokoll nur der bekannte Eintrag vom 24.12. |
| 13:16 | „Datenstand bei Blizzard“ | ACP „unbekannt“, im Roster noch keine Angabe: wie erwartet vor dem ersten Abgleich mit 0.29.2 (letzter um 13:12:11) |

### 0.29.2 auf der Testinstanz (2026-12-28)

Auftrag des Inhabers: „Installiere 0.29.2 auf der Testinstanz, sobald die Tests grün sind“. CI zu `7d9b153` vollständig grün (Run 52298175854), Archiv der CI
identisch. Konto `claude_test`, `LO_POST_GAP_MS=20000`, Zeiten in UTC.

| Zeit | Schritt | Ergebnis |
|---|---|---|
| 13:05:22–13:07:35 | Roster 0.29.1 → 0.29.2 (Paket 18) | `step=success`, 0 Seitenfehler |
| 13:07–13:09 | Nachkontrolle, nur lesend | 14 Seitenaufrufe (Administrator, 1440 und 390 px) 200 ohne Überbreite, Gast: Roster und Startseite 200, Gildenhalle 403; Fehlerprotokoll leer; Roster-Zeilen wie vor dem Update |
| 13:07 | „Datenstand bei Blizzard“ | ACP „unbekannt“, im Roster noch keine Angabe: wie erwartet vor dem ersten Abgleich mit 0.29.2 (letzter um 12:34:11) |

**Abgenommen vom Inhaber am 2026-12-28:** „Abgenommen, PR öffnen und bei grüner CI mergen“.

### 0.29.1 auf der Zielseite (2026-12-28)

Freigabe des Inhabers: „Datenschutztext einfügen und Roster 0.29.1 auf lootandorder.de installieren“. Archiv byte-gleich mit `releases/roster/0.29.1/`
(Release-Commit `5d89dd4`), SHA-256 `7c8fc3f8…`. Konto `lao_bot`, `LO_POST_GAP_MS=20000`, Zeiten in UTC.

| Zeit | Schritt | Ergebnis |
|---|---|---|
| 12:02:12 | Datenschutzerklärung (Seite 51), Battle.net-Abschnitt, deutsch und englisch | gespeichert; als Gast je einmal sichtbar; übriger Text, 23 Links, 45 Überschriften und 19 andere Felder unverändert |
| 12:02:29–12:06:00 | Roster 0.28.1 → 0.29.1 (Paket 13) | `step=success`, 0 Seitenfehler |
| 12:07 | Nachkontrolle, nur lesend | alle Seiten 200 bei 1440 und 390 px, Gast 403 auf allen vier Reitern, keine Skriptfehler, keine Überbreite; Chronik 14 Endgegner; Rechte unverändert (7, 6, 5, 4 Ja; 1, 2, 3 Nein); Fehlerprotokoll nur der bekannte Eintrag vom 24.12. |
| 12:16 | erster Armory-Lauf nach dem Update | 3 von 8 Charakteren fällig und aktualisiert, die Ruhmeshalle zeigt ihre Werte; die übrigen 5 (Stand 11:50) waren noch nicht 45 Minuten alt |
| 12:47 | Kontrolle nach dem nächsten Lauf | alle acht Summen und sieben Bestwerte gleich denen der Testinstanz (15.454 Kreaturen, 1.395 Quests, 25 Dungeons, 276 Flugrouten, 105 Fische, 148 Getränke, 91 Heiltränke, 86 Tode), Fehlerprotokoll unverändert |

Eingefügt nach „Öffentlich nennen wir nur die Anzahl gemeinsamer Quests.“: der Vorschlag aus `docs/roster-0.29.0-plan.md` §6, wörtlich; englisch sinngemäß.

### 0.29.1 auf der Testinstanz (2026-12-28)

Freigabe des Inhabers: „Ja“ auf „Soll ich das so als Roster 0.29.1 bauen, lokal testen und danach auf der Testinstanz woltlab.pf90.de installieren?“.
Konto `claude_test`, `LO_POST_GAP_MS=20000`, Zeiten in UTC. Archiv der CI identisch (Run 52280158714).

| Zeit | Schritt | Ergebnis |
|---|---|---|
| 11:20:56–11:23:09 | Roster 0.29.0 → 0.29.1 (Paket 18) | `step=success`, 0 Seitenfehler |
| 11:24 | Nachkontrolle, nur lesend | alle Seiten 200 bei 1440 und 390 px, Gast 403 auf allen vier Reitern, keine Skriptfehler, keine Überbreite, alle Bilder geladen, Fehlerprotokoll leer |
| 11:24 | Inhalt | Chronik 14 Endgegner und 21 Siege, Ruhmeshalle gleiche acht Summen wie um 10:31 |

CI: Zwei Läufe scheiterten an der Doku (Prüfsumme von `docs/asset-manifest.md`, fehlende Versionshinweise). Danach startete GitHub keine Jobs mehr („recent
account payments have failed or your spending limit needs to be increased“); allein dieses Repository hatte im Dezember rund 2 035 Minuten verbraucht. Der Inhaber
stellte es am selben Tag vorübergehend öffentlich, der Neustart zu `7c31aa9` war vollständig grün (Run 52285643070).

### 0.29.0 auf der Testinstanz (2026-12-28)

Freigabe des Inhabers: „Ja“ auf die Frage „Soll ich Roster 0.29.0 auf der Testinstanz woltlab.pf90.de installieren, damit du es dort abnehmen kannst?“.
CI zu `84f06fa` grün (Run 52267897426), Archiv der CI identisch (SHA-256 `991c8c06…`). Konto `claude_test`, `LO_POST_GAP_MS=20000`, Zeiten in UTC.

| Zeit | Schritt | Ergebnis |
|---|---|---|
| 10:01:46–10:05:19 | Roster 0.28.1 → 0.29.0 (Paket 18) | `step=success`, 0 Seitenfehler |
| 10:05 | Nachkontrolle, nur lesend: 7 Seiten als Administrator (1440 und 390 px) und Gast (1440 px) | ohne Befund; alle vier Reiter als Gast 403, ohne Boxen auf Chronik und Ruhmeshalle; alte Adresse mit `onlyMine=1` führt zu den Quest-Gefährten; Fehlerprotokoll leer |
| 10:05 | Dungeon-Chronik mit echten Daten | 14 Endgegner, 21 Siege, Ukorz Sandskalp „bis 11. Dez.“, wie im Plan §3.1; alle 14 Namen richtig gebeugt |

Ruhmeshalle um 10:05 noch leer (Hinweis statt Werten): Die Statistik kommt erst mit dem nächsten Armory-Abruf je Charakter, und der braucht einen
Seitenaufruf und mindestens 45 Minuten alte Daten.

Nachkontrolle um 10:31, nur lesend: alle acht Summen und alle sieben Bestwerte gleich den Rohdaten im Plan §3.2 (15.454 Kreaturen, 1.395 Quests, 25 Dungeons,
276 Flugrouten, 105 Fische, 148 Getränke, 91 Heiltränke, 86 Tode), Gleichstand bei den Heiltränken mit beiden Namen, Tode ohne Namen, Zuwachs „+0 seit
28. Dezember“, Fehlerprotokoll leer. **Offen:** ein Zuwachs mit echten Daten (nach dem nächsten Login eines Charakters).

### 0.28.1 auf der Zielseite (2026-12-28)

Freigabe des Inhabers: „Ja“ auf die Frage „Soll ich auf lootandorder.de den Datenschutztext wie oben ergänzen, danach Roster 0.28.1 installieren und
das Recht für die Gruppen Gildenmitglied, Offizier und Moderatoren einschalten?“. Archiv aus `releases/roster/0.28.1/` (Release-Commit `e21fd66`), SHA-256
`f7ebf057…`. Konto `lao_bot`, `LO_POST_GAP_MS=20000`, Zeiten in UTC.

| Zeit | Schritt | Ergebnis |
|---|---|---|
| 08:11:06 | Datenschutzerklärung (Seite 51), Battle.net-Abschnitt, deutsch und englisch | gespeichert; als Gast je einmal sichtbar; übriger Text, 23 Links, 45 Überschriften und 19 andere Felder unverändert |
| 08:11:32–08:15:15 | Roster 0.27.2 → 0.28.1 (Paket 13) | `step=success`, 0 Seitenfehler |
| 08:16:07, 08:16:55, 08:17:43 | `canViewGuildHall` = Ja für Gildenmitglied (7), Offizier (6), Moderatoren (5) | nachgelesen, keine anderen Felder geändert |
| 08:18 | Nachkontrolle, nur lesend | Rechte: Administratoren (4) Ja, Gäste (2), Jeder (1), Registrierte Benutzer (3) Nein; 12 Seitenaufrufe (Administrator 1440 und 390 px, Gast 1440 px) ohne Befund; Gildenhalle als Gast 403; Fehlerprotokoll nur der bekannte Eintrag vom 24.12. |

Eingefügt vor „Charakterdaten, die wir 30 Tage lang …“: „Offene Quests und besiegte Dungeon-Endgegner Ihrer Charaktere zeigen wir nur Mitgliedern der Gilde.
Die Anzeige der Quests können Sie unter „Meine Charaktere“ abschalten. Öffentlich nennen wir nur die Anzahl gemeinsamer Quests.“ Englisch sinngemäß.

Erste Daten um 08:18: 28 offene Quests, 2 gemeinsam, 2 unter „Mitstreiter gesucht“, 1 Sieg; noch nicht alle Charaktere abgerufen, noch keine deutschen Titel.

Nachkontrolle um 10:20, nur lesend: 112 von 112 offenen Quests mit Angaben in der Forensprache, 10 gemeinsame Quests in 5 Gebieten, 11 unter „Mitstreiter
gesucht“, 18 Einträge in der Box „Dungeon-Siege“, „Mehr anzeigen“ und Einklappen bei 1440 und 390 px in Ordnung, Gildenhalle als Gast 403, Rechte
unverändert, Fehlerprotokoll nur der bekannte Eintrag vom 24.12. Hintergrundabrufe laufen nur bei Besuch der Seite (Core); ohne Besucher altern die Daten
über 45 Minuten hinaus, bis der nächste Aufruf sie anstößt.
Mit einem Konto aus „Gildenmitglied“ ist die Seite dort nicht aufgerufen worden.

### 0.28.1 auf der Testinstanz (2026-12-28)

Freigabe des Inhabers: „Ja“ auf die Frage „Soll ich das so als Roster 0.28.1 bauen, lokal testen und danach auf der Testinstanz woltlab.pf90.de
installieren?“. CI zu `a82e534` grün (Run 52216249954), Archiv der CI identisch. Konto `claude_test`, `LO_POST_GAP_MS=20000`, Zeiten in UTC.

| Zeit | Schritt | Ergebnis |
|---|---|---|
| 03:43:31–03:45:36 | Roster 0.28.0 → 0.28.1 (Paket 18) | `step=success`, 0 Seitenfehler |
| 03:46 | Nachkontrolle, nur lesend | 12 Seitenaufrufe (Administrator 1440 und 390 px, Gast 1440 px) ohne Befund, Rechte unverändert, Fehlerprotokoll leer |
| 03:46 | „Mehr anzeigen“ bei 1440 und 390 px | 5 von 18 Siegen sichtbar, aufgeklappt 18, wieder eingeklappt 5; bei den Quests kein Knopf (höchstens 5 Gebiete je Abschnitt) |

**Abgenommen vom Inhaber am 2026-12-28:** „Abgenommen, PR öffnen und bei grüner CI mergen“.

### 0.28.0 auf der Testinstanz (2026-12-28)

Freigabe des Inhabers: „Ja. Setze dort dann auch die erforderlichen Rechte für die richtigen Gruppen.“ CI zu `1982f4b` grün (Run 52179527507). Archiv
SHA-256 `89d454d7…`. Konto `claude_test`, `LO_POST_GAP_MS=20000`, Zeiten in UTC.

| Zeit | Schritt | Ergebnis |
|---|---|---|
| 02:06:48–02:10:32 | Roster 0.27.2 → 0.28.0 (Paket 18) | `step=success`, 0 Seitenfehler |
| 02:11:23, 02:12:11, 02:12:59 | `canViewGuildHall` = Ja für Gildenmitglied (8), Offizier (7), Moderatoren (5), wie im Plan E2 | nachgelesen, keine anderen Felder geändert |
| 02:13 | Rechte aller 7 Gruppen, nur lesend | Administratoren (4) seit der Installation Ja; Gäste (2), Jeder (1), Registrierte Benutzer (3) Nein |
| 02:13 | 12 Seitenaufrufe (Administrator 1440 und 390 px, Gast 1440 px) | ohne Befund; Gildenhalle als Gast 403; Box als Gast nur mit der Anzahl; Fehlerprotokoll leer |

Erste echte Daten um 02:13: 90 offene Quests, 2 davon gemeinsam (beide noch mit englischem Titel, 0 von 90 im Katalog), 10 Siege in der Box. Der
Armory-Abruf hatte noch nicht alle Charaktere erreicht. Mit einem Konto aus „Gildenmitglied“ ist die Seite dort nicht aufgerufen worden.

Nachkontrolle um 03:30, nur lesend: 10 gemeinsame Quests (3 davon Dungeon, wie aus den Rohdaten vom 2026-12-27 berechnet), 3 unter „Mitstreiter
gesucht“, 75 von 112 offenen Quests mit deutschen Angaben, Seiten und Fehlerprotokoll ohne Befund. Der Katalog füllt sich langsamer als mit
einem Lauf je 15 Minuten gerechnet: 3 Läufe in 78 Minuten.

### 0.27.2 auf der Testinstanz (2026-12-27)

Freigabe des Inhabers: „Ja, installiere Roster 0.27.2 auf der Testinstanz“. Prüflauf 52161482124 zu `b75486f` im dritten Versuch grün (erster
Versuch: HTTP 503 beim Laden der XSD-Dateien; zweiter: Fehler im Raid-Paket, behoben in Raids 0.4.1), Prüfsumme gleich. Zeiten in UTC.

| Zeit | Schritt | Ergebnis |
|---|---|---|
| 20:21:24–20:23:36 | Roster 0.27.1 → 0.27.2 (Paket 18) | `step=success`, 0 Seitenfehler |
| 20:24 | Nachkontrolle, nur lesend | 33 Seitenaufrufe (Administrator 1440 und 390 px, Gast 360 px): 200, ohne Befund. Alle 7 Charaktere: bei 1440 px drei offene Bäume in einer Zeile, bei 390 und 360 px genau die Bäume ohne Punkte eingeklappt; Fehlerprotokoll leer |

Talentsymbole um 20:24: auf allen 7 Charakterseiten vollständig; 120 Talente anderer Bäume noch ohne Symbol.

**Abgenommen vom Inhaber am 2026-12-27:** „Talentbäume auf dem Laptop/PC passen und sind abgenommen.“

## 0.27.2, Stil 1.1.8 und Raids 0.4.1 auf der Zielseite (2026-12-27)

Freigabe des Inhabers: „Ja, Satz ändern und danach alle drei Pakete installieren“. Konto `lao_bot`, `LO_POST_GAP_MS=20000`. Archive aus `releases/`
(Release-Commit `b7aa509`, `SHA256SUMS` geprüft, byte-gleich mit der Testinstanz). Core dort 6.2.10. Zeiten in UTC.

| Zeit | Schritt | Ergebnis |
|---|---|---|
| 20:53–20:54 | Ausgangslage und Probelauf ohne Speichern | Roster 0.26.1, Stil 1.1.5, Raids 0.4.0; Probe: nur der eine Satz ändert sich |
| 20:55:14 | Datenschutzerklärung (Seite 51), deutsch und englisch | gespeichert; als Gast je einmal sichtbar; übriger Text, 23 Links, 45 Überschriften und 19 andere Felder unverändert |
| 20:55 | 42 Seitenaufrufe vorher, nur lesend | ohne Befund (Armory noch ohne Pergament) |
| 20:56:23–20:59:15 | Roster 0.26.1 → 0.27.2 (Paket 13) | `step=success`, 0 Seitenfehler |
| 20:59:35–21:01:45 | Stil 1.1.5 → 1.1.8 (Paket 9) | `step=success`, 0 Seitenfehler |
| 21:02:05–21:04:16 | Raids 0.4.0 → 0.4.1 (Paket 17) | `step=success`, 0 Seitenfehler |
| 21:04 | Nachkontrolle, nur lesend | 42 Seitenaufrufe (Administrator 1440 und 390 px, Gast 360 px): 200, ohne Befund; 7 Armory-Seiten auf Pergament; Fehlerprotokoll nur mit dem bekannten Eintrag vom 24.12. |

- **Neuer Wortlaut:** „… (z. B. Name, Realm, Stufe, Klasse, Volk, Gildenrang, Ausrüstung, Talente, Berufe und das Bild der Figur) und zeigen sie auf
  unserer Website, zum Beispiel im Gilden-Roster und auf dem Gildenfoto, an.“ Englisch: „… equipment, talents, professions and the image of the
  character) and display it on our website, for example in the guild roster and in the guild photo.“ Vorheriger Inhalt gesichert (nur im
  Arbeitsverzeichnis) und als Version im Core. Rechtlich geprüft ist der Text nicht.
- **21:05:** Der erste Lauf hat 9 Bäume und 34 Symbole geladen, 9 von 27 Bäumen offen. Gildenfoto (0 Figuren) und Talentbäume (0 bei 7 Charakteren)
  fehlen noch; sie erscheinen nach dem nächsten Armory-Abruf der Charaktere.
- **22:12, Nachkontrolle, nur lesend:** Gildenfoto mit 7 Figuren auf Startseite und Roster, auch als Gast; bei allen 7 Charakteren drei
  Talentbäume. 42 Seitenaufrufe ohne Befund. Alle 27 Bäume geladen; 296 Talente noch ohne Symbol, davon sichtbar betroffen 4 von 7
  Charakteren (35 oder 52 Platzhalter). Der letzte Lauf hat 35 Symbole gespeichert, der Rest folgt in weiteren Läufen. Fehlerprotokoll: nur der
  bekannte Eintrag vom 24.12.

## Etappe 9 auf der Zielseite (2026-12-26)

Freigabe „Ja“ für Avatare 1.1.1, Trophäen 0.1.1, Winter 0.1.4, Roster 0.26.1 und Bewerbungen 0.7.1 in dieser Reihenfolge. Installiert wurden
die Dateien aus `releases/` (`SHA256SUMS` geprüft, byte-gleich mit den Paketen der Testinstanz). Zeiten in UTC.

| Zeit | Schritt | Ergebnis |
|---|---|---|
| 21:39 | Ausgangslage, nur lesend | Vorversionen, 31 Seitenaufrufe ohne Befund |
| 21:39:56–21:42:05 | Avatare 1.1.1 | `step=success` |
| 21:42:25–21:44:36 | Trophäen 0.1.1 | `step=success` |
| 21:44:56–21:47:07 | Winter 0.1.4 | `step=success` |
| 21:47:27–21:49:38 | Roster 0.26.1 | `step=success` |
| 21:49:59–21:52:10 | Bewerbungen 0.7.1 | `step=success` |
| ab 21:52 | Nachkontrolle, nur lesend | 31 Seitenaufrufe: 200, keine Überbreite, keine defekten Bilder, keine Skriptfehler, Zahl der Symbole und Avatare je Seite wie vorher; Logo auf beiden Knöpfen bei 390 und 1280 px; 20 Trophäen |

- Armory-Abruf um 21:52:41 mit dem neuen Code: 8 von 8 aktualisiert. Der Gildenabgleich lief zuletzt um 21:39:10, also vor dem Update; auf der
  Testinstanz lief er mit Roster 0.26.0 erfolgreich (20:27:03). 0.26.1 ändert nur die Vorlage des Knopfs.
- Fehlerprotokoll: nur der bekannte Eintrag vom 24.12. (`docs/winter-package.md`), kein neuer.
- Die Bewerbung leitet zu Battle.net weiter, Rücksprungadresse aus unverändertem Code. Die Anmeldung selbst wurde dort nicht ausgeführt.

## Etappe 9 auf der Testinstanz (2026-12-26)

Freigabe „Ja“ für Avatare 1.1.1, Trophäen 0.1.1, Winter 0.1.4, Roster 0.26.0 und Bewerbungen 0.7.0 in dieser Reihenfolge. Prüfsummen
gleich mit dem Prüflauf 51998408682. Zeiten in UTC.

| Zeit | Schritt | Ergebnis |
|---|---|---|
| 20:02–20:10 | Avatare, Trophäen, Winter | je `step=success`, keine Seitenfehler |
| 20:10–20:11:56 | Roster 0.26.0, erster Versuch | nach 90 % **HTTP 503**, abgebrochen; Bewerbungen nicht begonnen |
| 20:12–20:14 | nur lesend geprüft | Seiten 200, Fehlerprotokoll leer, Paketliste Roster 0.25.0 |
| 20:14:56–20:17:06 | Roster 0.26.0, zweiter Versuch | `step=success`, Paketliste 0.26.0 |
| 20:17:26–20:19:38 | Bewerbungen 0.7.0 | `step=success`, Paketliste 0.7.0 |
| 20:20 | Nachkontrolle, nur lesend | 31 Seitenaufrufe (Administrator 390 und 1440 px, Gast 360 px): 200, keine Überbreite, keine defekten Bilder, keine Skriptfehler; Fehlerprotokoll leer; Bewerbung leitet mit unveränderter Rücksprungadresse und `openid wow.profile` zu Battle.net weiter (Weiterleitung nicht aufgerufen) |

- **Roster 0.26.1 und Bewerbungen 0.7.1** (Battle.net-Logo; Freigabe „Ja und ja“, Installation bei grünem Prüflauf 52005701315, 23/23,
  Prüfsummen gleich): 20:57:57–21:00:09 und 21:00:29–21:02:41 UTC, je `step=success`, kein Abbruch. Danach nur lesend: Logo auf beiden
  Knöpfen bei 390 und 1280 px, 31 Seitenaufrufe ohne Befund, Fehlerprotokoll leer.
- **Inhaber:** Bewerbung mit Battle.net-Anmeldung im privaten Fenster, neue Verknüpfung unter „Meine Charaktere“ und Schnee-Knopf auf dem
  iPhone geprüft („Die Prüfungen zu 1, 2 und 3 sind alle erfolgreich“, 2026-12-26).
- **Zum Abbruch:** Bei 90 % sind alle Anweisungen des Pakets ausgeführt; offen waren Versionsnummer und Aufräumen. Lokal nachgestellt (503 an
  derselben Stelle): Das erneute Update führt zu 0.26.0, danach Bewerbungen zu 0.7.0, die Plugin-Tabellen bleiben gleich.
- Die Ursache des 503 ist ohne Serverprotokolle nicht feststellbar (wie am 2026-12-09, `docs/development-environment.md` 5c-31).
- Rest: ein unerledigter Eintrag in der Installations-Warteschlange des Core samt Archiv in `tmp/` (lokal beobachtet, ohne Folgen).

## 0.5.0 auf der Testinstanz (2026-12-09)

Update von 0.4.0 (Paket 18) als `claude_test`, POST-Abstand 20 s, 15:16–15:20 UTC: alle Schritte bis `step=success`,
keine Skriptfehler. CI-Build (Lauf 48334069774) gleich dem lokalen Build: 35 663 Byte, SHA-256 `91fde6fa…53cfde`.
Danach nur lesend geprüft. Es wurde **keine** Zuordnung angelegt, weil das Daten auf der Instanz des
Projektverantwortlichen ändern würde. Der einzige POST außerhalb der Anmeldung war die
Hintergrund-Warteschlange des Core (`background-queue-perform`), die das Core-Skript bei Seitenaufrufen selbst sendet.

| Prüfung | Ergebnis |
|---|---|
| ACP-Menü als `claude_test` | „Charaktere (Loot & Order)“ und „Charaktere zuordnen (Loot & Order)“ |
| Formular „Charaktere zuordnen“ | 200; 7 Charaktere zur Auswahl (8 Gildenmitglieder ohne den 1 Battle.net-Charakter), keine Offiziers-Zuordnung, Hinweis „keine Zuordnungen“ |
| Entfernen-Aktion per GET | 404 |
| neues Recht je Gruppe | Gruppe 4 (Administratoren) „ja“, Gruppen 1, 2, 3, 5, 6 „nein“ |
| Gilden-Roster und Profil-Box (Regression) | 8 Zeilen, 1 mit Spieler; Box „Main-Charakter“ weiterhin auf dessen Profil |
| Fehlerprotokoll | weiterhin 2 Einträge (die alten von 0.1.0) |

Für den Einsatz durch Offiziere muss der Projektverantwortliche deren Gruppe zwei Rechte geben: „Kann die
Administrationsoberfläche aufrufen“ und „Kann Charaktere Benutzern zuordnen“ (laut Entscheidung vom 2026-12-09 später
im Zielsystem).

## 0.6.0 auf der Testinstanz (2026-12-09)

Update von 0.5.0 (Paket 18) als `claude_test`, POST-Abstand 20 s, 15:31–15:34 UTC: alle Schritte bis `step=success`,
keine Skriptfehler. CI-Build (Lauf 48337122756) gleich dem lokalen Build: 39 384 Byte, SHA-256 `e3346c7d…d8e64fa`.
Danach nur lesend geprüft.

| Prüfung | Ergebnis |
|---|---|
| Cronjob-Liste | neuer Cronjob „Frischt Charakterdaten …“, Ausdruck `55 * * * *`, erster Termin 15:55 UTC |
| ACP-Übersicht direkt nach dem Update | „noch nie“; Offen: 0 Charaktere mit Daten älter als 7 Tage, davon 0 bald fällig |
| erster Lauf | 15:58:05 UTC, Ergebnis „erfolgreich“ (Zugangsdaten erkannt, nicht `notConfigured`), 0 abgefragt, 0 gelöscht; nächster Termin 16:55 UTC. Der Core startet fällige Cronjobs bei Seitenaufrufen; hier löste der lesende Prüfaufruf den Lauf aus |
| Gildenabgleich (Regression) | weiterhin erfolgreich, 8 Mitglieder |
| „Meine Charaktere“ | Beschreibung mit 30-Tage-Hinweis |
| Fehlerprotokoll | weiterhin 2 Einträge (die alten von 0.1.0) |

Erwartung: Die 5 verknüpften Charaktere des Projektverantwortlichen außerhalb der Gilde wurden zuletzt beim erneuten
Einlesen (2026-12-09 13:37 UTC) aktualisiert. Sie werden ab 2026-12-16 fällig, dann gibt es die ersten echten
Profilabrufe. Ob sie 200 liefern, zeigt die ACP-Übersicht („aktualisiert“ bzw. „nicht gefunden“). Bis dahin ist der
echte Abruf auf dieser Instanz nicht belegt.

## 0.6.1 auf der Testinstanz (2026-12-09)

Update von 0.6.0 (Paket 18) als `claude_test`, POST-Abstand 20 s, 16:50–16:52 UTC: alle Schritte bis `step=success`,
keine Skriptfehler. CI-Build (Lauf 48353807520) gleich dem lokalen Build: 39 508 Byte, SHA-256 `9d008b93…8b802785`.
Danach nur lesend geprüft.

| Prüfung | Ergebnis |
|---|---|
| Paketliste | Paket 18 in Version 0.6.1 |
| Gildenabgleich mit dem neuen Client | 16:52:42 UTC (27 s nach dem Update, ausgelöst durch Seitenaufrufe), „Abgleich erfolgreich“, 8 Mitglieder: echter Abruf bei Blizzard (Token und Roster) mit 0.6.1 belegt |
| Profilaktualisierung | letzter Lauf weiterhin 15:58:05 UTC (vor dem Update), nächster Termin 16:55 UTC; 0 fällig |
| „Meine Charaktere“ | Beschreibung mit 30-Tage-Hinweis (Regression) |
| Fehlerprotokoll | weiterhin 2 Einträge (die alten von 0.1.0) |

Die beiden Korrekturen greifen nur bei Fehlern (HTTP 5xx, unlesbarer Registry-Eintrag); auf der Testinstanz ist keiner
aufgetreten, sie sind nur lokal belegt.

## 0.20.0 auf der Zielseite (2026-12-18)

**Abgenommen** vom Inhaber am 2026-12-18 (Wortlaut unter „Stand“). Freigabe zur Installation (2026-12-18, wörtlich):
„Ja“ auf die Frage „Soll ich Roster 0.20.0 und danach Raids 0.2.1 auf der Zielseite installieren?“. Anmeldung
`lao_bot`, `LO_POST_GAP_MS=20000`. Ausgegeben wurden nur Versionen, Zählwerte und Texte der Seite, keine Zugangsdaten.

- **Vorab, nur lesend (08:36:31–08:36:40 UTC; nach der Anmeldung jede Anfrage außer GET/HEAD blockiert, 0
  abgefangen):** Paketliste: Stil 1.0.6 (Paket 9), Avatare 1.1.0 (10), Kalender 6.2.10 (11), Roster 0.19.0 (13),
  Bewerbungen 0.3.0 (14), Trophäen 0.1.0 (15), Raid-Anmeldung 0.2.0 (17).
- **Update 0.19.0 → 0.20.0 (08:36:47–08:38:59 UTC):**
  - veröffentlichtes Paket aus `releases/roster/0.20.0/` (`sha256sum -c` OK, SHA-256 `f6a153de…ca2e`, = lokal getestet
    und auf der Testinstanz installiert);
  - `step=success`, alle POST HTTP 200, Paketliste 0.20.0 (Paket 13), keine Seitenfehler.
- Danach Raids 0.2.1 (`docs/raids-package.md`, „0.2.1 auf der Zielseite“).
- **Erster Abruf der Symbole:** Laut Cronjob-Protokoll liefen die Cronjobs zuletzt um 06:22:07 UTC (Einträge bis
  2193). Der Gildenabgleich (zu Minute 11 jeder Stunde) war also seit 07:11 UTC überfällig. Er lief um 08:41:49 UTC
  zusammen mit den anderen fälligen Cronjobs, alle „Erfolgreich“ (Einträge 2208–2215, Gildenabgleich 2211).
  Angestoßen hat ihn der erste Seitenaufruf meiner Gast-Prüfung, obwohl dort jede Anfrage außer GET/HEAD gesperrt war.
  Grund: Der Core ruft fällige Cronjobs per GET auf `CronjobPerform` auf (`BootstrapFrontend.js` 6.2.9, Zeilen 80–87),
  wie bei jedem anderen Besucher. Auf der ersten Seite (Gilden-Roster, 1440 px) fehlte das Symbol deshalb noch, auf
  allen folgenden war es da.
- **Nachkontrolle als Gast, nur lesend (zwei Durchläufe ab 08:41:45 und 08:43:16 UTC; jede Anfrage außer GET/HEAD gesperrt, 1 bzw. 3 POST der
  Seite im Hintergrund abgefangen, daher je eine Meldung `net::ERR_FAILED` im Browser), 1440 px und iPhone 13, echte
  Daten, gleiche Charaktere und Werte wie auf der Testinstanz:**
  - Rollenspalte: Knochen Werner „Vergeltung“ mit `spec-184`; die übrigen 5 Charaktere ohne gewählte Spezialisierung.
  - Armory-Kopf: Knochen Werner mit Rollen-Symbol, `spec-184` und „Vergeltung“.
  - Talente: alle 11 Bäume der 6 Charaktere mit Symbol (Heilig `spec-594`, Vergeltung `spec-184`, Tierherrschaft
    `spec-50`, Arkan `spec-237`, Feuer `spec-8`, Frost `spec-6`, Disziplin `spec-613`, Heilig `spec-56`, Schattenmagie
    `spec-78`, Gleichgewicht `spec-574`, Wilder Kampf `spec-134`), jede Zeile auf Höhe ihres Werts.
  - Alle Symbole 56 × 56 px vom eigenen Host; keine fremden Hosts, keine Antwort ≥ 400, keine Überbreite; außer den
    Folgen der Sperre keine Skriptfehler. Horde-Stil per Bildschirmfoto geprüft (Roster-Zeile, Armory-Kopf).
  - Als `lao_bot` (nur GET/HEAD): Kalender und „Kommende Termine“ HTTP 200, 0 Termine; eine Raid-Aufstellung gibt es
    auf der Zielseite noch nicht, daher dort nicht geprüft.
- Keine Option geändert; Wartungsmodus nicht berührt.
- **Nicht geprüft:** „Meine Charaktere“, Raid-Aufstellung (keine Termine), englische Anzeige.

## 0.21.0 auf der Zielseite (2026-12-25)

Freigabe des Inhabers (2026-12-25, wörtlich): „Danach Roster 0.21.0 auf der Zielseite installieren, Etappe 4 freigegeben“.
Konto `lao_bot`, `LO_POST_GAP_MS=20000`. Archiv aus `releases/roster/0.21.0/`, `sha256sum -c` OK, SHA-256 `05e0cd4b…` = auf
der Testinstanz abgenommenes Archiv.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 21:22:18 | Vorher, nach der Anmeldung nur GET | Roster 0.20.1 (13), Core 6.2.10; „Link zu den Regeln“ ist eingetragen |
| 21:24:41–21:27:00 | Update Paket 13: 0.20.1 → 0.21.0 | `step=success`, alle POST 200, 0 Seitenfehler |
| 21:27:20 | Nachkontrolle, nach der Anmeldung nur GET | Startseite, Roster, Bewerbung, Artikel, Forum und Kalender 200; 0 Skript- und HTTP-Fehler; als Gast (iPhone 13) Bewerbungsseite ohne Überbreite |
| 21:28:22 | ACP-Übersicht | 14 Zeilen, keine ruhende Zuordnung, kein Knopf „Austritte bestätigen“; kein neuer Eintrag im Fehlerprotokoll |

- **Erster Gildenabgleich mit 0.21.0:** 22:24:10 UTC „Abgleich erfolgreich“, 7 Mitglieder, 14 Zeilen, Gildengruppe unverändert,
  keine ruhende Zuordnung; Charakter-, Armory-, Rezept- und Bewerbungs-Cronjob „Erfolgreich“; kein neuer Protokolleintrag.
- Vorher keine eigene Sicherung angelegt; das Skript kann das nicht. Keine Option geändert.
- **Nebenbefund (älter als 0.21.0):** Die Übersicht meldete „5 Armory-Einträge … älter als 30 Tage gelöscht“ (Testinstanz: 3).
  Ein erfolgloser Abruf wird mit `lastFetch` 0 gespeichert, und `CharacterArmory::deleteExpired()` hält das für veraltet
  (lokal nachgestellt: 1 von 1 gelöscht). Vorhandene Armory-Daten gehen dadurch nicht verloren, aber die Meldung stimmt
  nicht, und die Wartezeit von sechs Stunden nach „nicht gefunden“ entfällt. Der Lauf um 22:24:10 UTC
  passt dazu: 5 Charaktere „nicht gefunden“, 5 Einträge gelöscht. Nicht behoben; Vorschlag: mit Etappe 5.

## 0.20.1 auf der Zielseite (2026-12-25)

Freigabe des Inhabers (2026-12-25, wörtlich): „Etappe 3 freigegeben, Installation auf der Zielseite auch“. Konto
`lao_bot`, `LO_POST_GAP_MS=20000`. Archive aus `releases/`, `sha256sum -c` OK.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 19:59:53 | Paketliste und ACP, nach der Anmeldung nur GET | Roster 0.20.0 (13), Bewerbungen 0.3.0 (14), Trophäen 0.1.0 (15), Raids 0.2.1 (17), Winter 0.1.2 (18), Core 6.2.10; kein eigener Datenschutzhinweis im ACP; keine Bewerbung vorhanden |
| 20:00:24–20:02:35 | Update Paket 13: 0.20.0 → 0.20.1 | `step=success`, alle POST 200, 0 Seitenfehler |
| 20:02:55–20:05:07 | Update Paket 14: 0.3.0 → 0.3.1 | `step=success`, alle POST 200, 0 Seitenfehler |
| 20:05:20 | Nachkontrolle, nach der Anmeldung nur GET | beide neuen Versionen; Startseite, Roster, Bewerbung, Artikel, Forum und Kalender 200; neuer Text zur Deinstallation; Option „Link zu den Regeln“ vorhanden (leer); 0 Skript- und HTTP-Fehler |
| danach | Bewerbungsseite als Gast, iPhone 13 | neuer Datenschutzhinweis sichtbar, keine Überbreite, 0 Skriptfehler |

- Gilden-, Armory-, Rezept- und Bewerbungs-Cronjob liefen um 20:00:07 UTC „Erfolgreich“, also noch vor den Updates.
- Fehlerprotokoll im ACP: eine Datei vom 2026-12-24 mit einem Eintrag (`Undefined constant "LOOTANDORDER_WINTER_ENABLE"`,
  Winter-Paket), kein Eintrag zu Blizzard. Alte Einträge mit Token gibt es dort also nicht, zu löschen ist nichts.
- Link zu den Regeln (Forum 5 „Gildeninfo & Regeln“): seit 2026-12-25 eingetragen (nachgesehen 21:22 UTC).
- Wartungsmodus und Optionen nicht berührt. Vorher keine eigene Sicherung angelegt; das Skript kann das nicht.

## Etappe 7 auf der Zielseite (2026-12-26)

Freigabe des Inhabers (2026-12-26, wörtlich): „Etappe 7 abgenommen, PR öffnen, mergen und auf Zielseite installieren“, der Satz für die
Datenschutzerklärung mit „Zu 2: ja“. Konto `lao_bot`, `LO_POST_GAP_MS=20000`. Archive aus `releases/` (Release-Commit `3ed1f61`),
SHA-256 = abgenommene Archive.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 14:28:00–14:30:11 | Update Paket 13: Roster 0.22.0 → 0.23.0 | `step=success`, alle POST 200, 0 Seitenfehler |
| 14:30:31–14:32:41 | Update Paket 14: Bewerbungen 0.4.3 → 0.5.0 | wie oben |
| 14:33:01–14:35:12 | Update Paket 17: Raids 0.3.2 → 0.4.0 | wie oben |
| 14:35:47 | Nachkontrolle, nach der Anmeldung nur GET | 12 Seiten HTTP 200, 0 Skriptfehler, kein neuer Protokolleintrag; Export des eigenen Kontos `lao_bot` mit allen drei Bereichen |
| 14:37:28 | Datenschutzerklärung (Seite 51), Abschnitt „Raid-Anmeldungen“ nach dem Battle.net-Abschnitt | gespeichert; als Gast deutsch und englisch genau einmal sichtbar; übriger Text und alle anderen Felder unverändert |

Der Abschnitt spricht wie die ganze Seite mit „Sie“: „Ihre Zu- oder Absage“ statt „deine“. Englisch ergänzt: „We delete raid sign-ups
(character, role, specialization and attendance) 90 days after the raid. The event and your acceptance or refusal remain stored in
the calendar.“ Der vorherige Inhalt beider Sprachen ist gesichert (nur im Arbeitsverzeichnis) und als Version im Core erhalten.

## Etappe 7 auf der Testinstanz (2026-12-26)

Freigabe des Inhabers (2026-12-26): „Zu 3: ja“ auf die Frage, ob bei grüner CI Roster 0.23.0, Bewerbungen 0.5.0 und Raids 0.4.0
installiert, zwei Wegwerf-Konten angelegt und zur Prüfung am echten Kalender zusammengeführt werden sollen. Konto `claude_test`,
`LO_POST_GAP_MS=20000`. CI zu `8461ae1` grün (20 von 20), Archive der CI = lokale Archive.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 13:50:07–13:52:19 | Update Paket 18: Roster 0.22.0 → 0.23.0 | `step=success`, alle POST 200, 0 Seitenfehler |
| 13:52:39–13:54:51 | Update Paket 19: Bewerbungen 0.4.3 → 0.5.0 | wie oben |
| 13:55:11–13:57:22 | Update Paket 21: Raids 0.3.2 → 0.4.0 | wie oben |
| 13:57:49 | Export von `Raidtest_Mitglied` (Konto 11) | HTTP 200, alle drei Bereiche: keine Charaktere und Bewerbungen, 3 Raid-Anmeldungen (Termine 6, 7, 11), Raidleiter bei 6 und 7 |


**Kontentest am echten Kalender** (WoltLab Suite Calendar 6.2.10). Freigabe des Inhabers (2026-12-26, wörtlich): „Ja, Testtermin
anlegen und Kontentest durchführen“, einschließlich Löschen des Termins und des verbleibenden Kontos.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 14:04:09 | Termin 12 „Tiefengrabhügel“, Anmeldefrist zwei Stunden | angelegt |
| 14:04:53, 14:05:13 | Konten 57 `Etappe7_Alt` und 58 `Etappe7_Neu` | angelegt, nur Standardgruppen |
| 14:09 | Zusage „Ja“ als Konto 57 | wie vorgesehen abgelehnt: ohne Gildencharakter ab Stufe 60 nur „Nein“ (Raids 0.2.0) |
| 14:11:08 | „Nein“ mit Bemerkung als Konto 57, über den Teilnahme-Dialog | im Kalender eingetragen |
| 14:13:22 | Zusammenführen 57 → 58 im ACP | „erfolgreich ausgeführt“, 0 Skriptfehler |
| 14:13:54 | Nachkontrolle | Kalendereintrag mit Bemerkung bei Konto 58; Export 57: HTTP 404, Export 58: HTTP 200; Fehlerprotokoll leer |
| 14:15:11–14:15:54 | Termin 12 und Konto 58 gelöscht | Termin 404, Konto weg, Testtermin 11 unverändert, Fehlerprotokoll leer |

- **Belegt:** Der Kalender überträgt Zu- und Absagen beim Zusammenführen selbst.
- **Nicht geprüft:** welchen Eintrag der Kalender behält, wenn beide Konten zum selben Termin geantwortet haben (Raids behält den des
  Zielkontos); Raid-Anmeldungen mit Charakter am echten Kalender (die Testkonten haben keinen Gildencharakter, lokal geprüft).

## 0.22.0 auf der Zielseite (2026-12-26)

Freigabe des Inhabers (2026-12-26, wörtlich): „Ja, Roster 0.22.0 auf der Zielseite installieren, Etappe 6 freigegeben“. Konto
`lao_bot`, `LO_POST_GAP_MS=20000`. Archiv aus `releases/roster/0.22.0/`, SHA-256 `d6a48819…` = abgenommenes Archiv.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 11:06:16–11:09:15 | Update Paket 13: 0.21.0 → 0.22.0 | `step=success`, alle POST 200, 0 Seitenfehler |
| 11:09:50 | Nachkontrolle, nach der Anmeldung nur GET | „Verknüpfen“ führt zur Kennwortabfrage (302), 7 Charaktere, 0 Skriptfehler, kein neuer Protokolleintrag |

- **Erste Cronjobs mit 0.22.0** (11:54:27 UTC, lesend geprüft 12:01 UTC): Gildenabgleich, Charaktere, Armory, Rezepte und
  Bewerbungen „Erfolgreich“, 7 Mitglieder, „0 Armory-Einträge … gelöscht“ (letzter Lauf mit 0.21.0: 5), Armory 8 abgefragt und
  8 aktualisiert; kein neuer Protokolleintrag.

## 0.22.0 auf der Testinstanz (2026-12-26)

Freigabe des Inhabers (2026-12-26): „Ja, Etappe 5 mit beiden Korrekturen freigegeben“, einschließlich dieser Installation bei
grüner CI. Konto `claude_test`, `LO_POST_GAP_MS=20000`. CI zu Commit `7ba13ea`: lint, build und integration (16 von 16) grün,
Archiv der CI = lokales Archiv, SHA-256 `d6a48819…`.

| Zeit (UTC) | Aktion | Ergebnis |
|---|---|---|
| 10:08:27 | Vorher, nach der Anmeldung nur GET | Roster 0.21.0 (Paket 18); Armory „3 nicht gefunden“ und in derselben Stunde „3 Armory-Einträge … älter als 30 Tage gelöscht“ (Zusatz b) |
| 10:19:44–10:22:43 | Update Paket 18: 0.21.0 → 0.22.0 | `step=success`, alle POST 200, 0 Seitenfehler |
| 10:23:25 | „Mit Battle.net verknüpfen“ | HTTP 302 zur Kennwortabfrage; Benachrichtigung steht in den Einstellungen; Armory von 2 Charakteren ohne Hinweis, 0 Skriptfehler |
| 10:23:33, 10:30:43 | erste Cronjobs mit 0.22.0 | Gildenabgleich erfolgreich, 7 Mitglieder; Armory und Rezepte erfolgreich, nichts fällig; Fehlerprotokoll leer |
| 10:55:11 | erste Löschregel mit 0.22.0 | „0 Armory-Einträge … gelöscht“ (vorher bei jedem Lauf 3) |
| 11:00:35 | Armory-Lauf mit fälligen Charakteren | 6 abgefragt: 1 aktualisiert, 5 nicht gefunden. Das sind die 6 Charaktere außerhalb der Gilde, die der Inhaber beim Test neu verknüpft hat; 5 davon unter Stufe 10 (kein Profil bei Blizzard) |

Die Rückkehr von Blizzard mit echtem Konto ist durch diesen Test des Inhabers belegt.

## 0.21.0 auf der Testinstanz (2026-12-25)

Freigabe des Inhabers (2026-12-25): „Ja“ auf die Frage, ob Roster 0.21.0 auf der Testinstanz installiert werden soll. Konto
`claude_test`, `LO_POST_GAP_MS=20000`. Archiv byte-gleich mit dem CI-Build des Commits `3b27639` (Prüfsumme in den
Versionshinweisen).

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 20:57:24 | Vorher, nach der Anmeldung nur GET | Roster 0.20.1, 13 Charaktere, 7 Mitglieder in der Gildenliste |
| 20:57:45–21:00:15 | Update Paket 18: 0.20.1 → 0.21.0 | `step=success`, 7 POST, alle 200, 0 Seitenfehler |
| 21:00:34 | Nachkontrolle, nach der Anmeldung nur GET | alle Seiten 200, neuer Text im ACP, kein Knopf „Austritte bestätigen“, keine ruhende Zuordnung, 13 Zeilen, 0 Skript- und HTTP-Fehler; als Gast (iPhone 13) keine Überbreite, „Mit Battle.net anmelden“ leitet zu Battle.net |
| 21:21:13 | erster Gildenabgleich mit 0.21.0 | „Abgleich erfolgreich“, 7 Mitglieder, 13 Zeilen, Gildengruppe unverändert (hinzugefügt 0, entfernt 0); Armory- und Rezept-Cronjob „Erfolgreich“; kein neuer Eintrag im Fehlerprotokoll |

- **Abnahme durch den Inhaber (2026-12-25, wörtlich):** „Wenn Abgleich erfolgreich, Etappe 3 abgenommen, PR mergen“; die
  Bedingung ist mit dem Abgleich um 21:21:13 UTC erfüllt.
- **Nicht geprüft:** ein echter Austritt, eine echte unvollständige Antwort von Blizzard und eine echte Anmeldung mit
  Battle.net unter 0.21.0 (alles nur lokal mit Attrappen).

## 0.20.1 auf der Testinstanz (2026-12-25)

Freigabe des Inhabers (2026-12-25): „Zu 2: ja“ auf die Frage, ob Roster 0.20.1 und Bewerbungen 0.3.1 auf der Testinstanz
installiert werden dürfen. Konto `claude_test`, `LO_POST_GAP_MS=20000`. Beide Archive byte-gleich mit dem CI-Build des
Commits `acb6c1b` (Prüfsummen in den Versionshinweisen).

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 17:05 | Paketliste, nur lesend | Roster 0.20.0 (18), Bewerbungen 0.3.0 (19), Trophäen 0.1.0, Raids 0.2.1, Winter 0.1.2; **Core 6.2.10** (lokal getestet mit 6.2.9) |
| 17:05:38–17:07:48 | Update Paket 18: 0.20.0 → 0.20.1 | `step=success`, Paketliste 0.20.1, 0 Seitenfehler |
| 17:08–17:10:19 | Update Paket 19: 0.3.0 → 0.3.1 | `step=success`, Paketliste 0.3.1, 0 Seitenfehler |
| 17:10–17:13 | Nachkontrolle, nach der Anmeldung nur GET | Startseite, Gilden-Roster, Bewerbungsseite, Liste und Detailseite 200; 0 Skript- und HTTP-Fehler; neuer Text zur Deinstallation im ACP; Option „Link zu den Regeln“ vorhanden (leer); kein eigener Datenschutzhinweis im ACP, der Standardtext gilt |

- **A3 bestätigt:** Beim Öffnen der einzigen Bewerbung sank die Zahl offener Benachrichtigungen des Testkontos von 5 auf 3.
- **Fehlerprotokoll:** im ACP nur eine Datei, vom 2026-12-11; seit dem Update kein neuer Eintrag.
- **Abnahme durch den Inhaber (2026-12-25, wörtlich):** „Link funktioniert, Etappe 1 abgenommen, PR mergen, Etappe 2
  freigegeben“. Datenschutzhinweis per Bildschirmfoto bestätigt (iPhone, Bewerbungsseite vor der Anmeldung mit
  Battle.net; er steht also nicht erst im Formular), Link zu den Regeln am Häkchen vom Inhaber geprüft.
- **Nicht geprüft:** Statusseite (braucht eine echte Bewerbung); Lauf des Bewerbungs-Cronjobs mit 0.3.1 (letzter Lauf 17:05:32 UTC, vor dem Update); ein echter Fehler
  von Blizzard.

## 0.20.0 auf der Testinstanz (2026-12-18)

Freigabe des Inhabers (2026-12-18, wörtlich): „Ja“ auf die Frage „Soll ich Roster 0.20.0 und danach Raids 0.2.1 auf
der Testinstanz installieren?“.

- **Vorher, nur lesend:** Paketliste Roster 0.19.0 (Paket 18), Raids 0.2.0 (21), Bewerbungen 0.3.0 (19), Trophäen 0.1.0
  (20), Avatare 1.1.0 (13), Stil 1.0.6 (14), Kalender 6.2.10 (15).
- **Update 0.19.0 → 0.20.0 (07:00:34–07:02:45 UTC):**
  - lokal gebautes Archiv (182 037 Byte, SHA-256 `f6a153de…ca2e`), byte-gleich mit dem CI-Build des Commits `16549b8`
    (noch nicht über `releases/` veröffentlicht);
  - Testkonto `claude_test`, POST-Abstand 20 s; `step=success`, Paketliste 0.20.0 (Paket 18), keine Seitenfehler.
- **Erster Abruf der Symbole:** Der Gildenabgleich (Cronjob 29, sonst „20 * * * *“) lief laut Cronjob-Protokoll
  (Eintrag 4505, „Erfolgreich“) um 07:05:39 UTC zusammen mit den anderen fälligen Cronjobs (Einträge 4496–4509, alle
  „Erfolgreich“), ausgelöst durch den ersten Seitenaufruf der Nachkontrolle. Auf dieser ersten Seite (Gilden-Roster,
  Gast) fehlte das Symbol in der Rollenspalte noch, auf allen danach geladenen Seiten war es da. Von Hand ausgelöst habe
  ich den Abgleich nicht.
- **Nachkontrolle, nur lesend (07:05–07:09 UTC), echte Daten:**
  - Als Gast (Gäste haben auf der Testinstanz das Roster-Recht): Gilden-Roster und Armory aller 6 Charaktere der
    ersten Roster-Seite, je bei 1440 px und iPhone 13. Bilder vor dem Prüfen geladen (`loading="lazy"` aufgehoben).
  - Rollenspalte des Rosters: 1 Charakter mit gewählter Spezialisierung (Knochen Werner, „Vergeltung“) mit Symbol
    `spec-184`; die übrigen 5 haben keine gewählte Spezialisierung und zeigen weder Text noch Symbol.
  - Armory-Kopf: Knochen Werner mit Rollen-Symbol, `spec-184` und „Vergeltung“; die anderen ohne Spezialisierung im
    Kopf (wie vorher).
  - Talente-Block, jede Zeile mit Symbol, 11 Bäume:
    - Knochen Werner: Heilig `spec-594`, Vergeltung `spec-184`.
    - Paperla Papse: Tierherrschaft `spec-50`.
    - Winona Aufderlauer: Arkan `spec-237`, Feuer `spec-8`, Frost `spec-6`.
    - Maylady Happypunch: Disziplin `spec-613`, Heilig `spec-56`, Schattenmagie `spec-78`.
    - Tank Marie: Gleichgewicht `spec-574`.
    - Pang Xiongmao: Wilder Kampf `spec-134`.
  - Alle Symbole geladen in 56 × 56 px (Eigenmaße) vom eigenen Host; keine Anfrage an fremde Hosts, keine Antwort
    ≥ 400, keine Skriptfehler, keine Überbreite; in den Talenten steht jede Zeile auf Höhe ihres Werts (Abweichung der
    Oberkante < 1 px).
  - Darstellung im Horde-Stil per Bildschirmfoto geprüft (Roster-Zeile, Armory-Kopf, Talente-Block mit 3 Bäumen).
  - Mein Prüfskript hat nichts angeklickt und kein Formular abgeschickt. Beim ersten Durchlauf schickten die Seiten
    selbst 1–2 POST-Anfragen (URL nicht protokolliert). Ein späterer Aufruf von Roster und Armory schickte keine
    POST-Anfrage. Die Cronjobs stößt der Core nicht per POST an, sondern per GET auf den Controller `CronjobPerform`
    (`BootstrapFrontend.js` 6.2.9, Zeilen 80–87); das zeigte die Zielseite am selben Tag mit gesperrten
    Schreibanfragen (Abschnitt „0.20.0 auf der Zielseite“).
- **Nicht geprüft:** „Meine Charaktere“ (dafür bräuchte es ein Konto mit verknüpften Charakteren), Bewerbungen-Paket
  (installiert, aber keine offene Bewerbung angesehen), englische Anzeige.
- Danach Raids 0.2.1 installiert (`docs/raids-package.md`, „0.2.1 auf der Testinstanz“).

## 0.19.0 auf der Zielseite (2026-12-17)

**Abgenommen** vom Inhaber am 2026-12-17, wörtlich: „Abnahme erteilt, Roster 0.19.0 ist abgenommen“.

Freigabe des Inhabers (2026-12-17, wörtlich): „Auf der Zielseite installieren“. Anmeldung `lao_bot`,
`LO_POST_GAP_MS=20000`. Ausgegeben wurden nur Versionen, Zählwerte und Texte der Seite, keine Zugangsdaten.

- **Vorab, nur lesend (22:32:18–22:32:50 UTC; nach der Anmeldung jede Anfrage außer GET/HEAD blockiert):**
  - Paketliste: Stil 1.0.6 (Paket 9), Avatare 1.1.0 (Paket 10), Roster 0.18.0 (Paket 13), Bewerbungen 0.3.0 (Paket 14),
    Trophäen 0.1.0 (Paket 15), Raid-Anmeldung 0.2.0 (Paket 17).
  - Armory der 6 Charaktere der ersten Roster-Seite: Berufe ohne Verweise (Stand 0.18.0); Seite „Rezepte“ mit „Bekannt
    bei“ und „Anzahl“, 50 Zeilen.
  - Die Sperre hat 1 POST-Anfrage der Seite im Hintergrund abgefangen (eine Meldung `net::ERR_FAILED` im Browser,
    Folge der Sperre).
- **Update 0.18.0 → 0.19.0 (22:32:59–22:35:09 UTC):**
  - veröffentlichtes Paket aus `releases/roster/0.19.0/` (Prüfsumme OK, SHA-256 `d99db355…5012d`, = lokal getestet und
    auf der Testinstanz installiert);
  - `step=success`, alle POST HTTP 200, Paketliste 0.19.0 (Paket 13), keine Seitenfehler.
- **Nachkontrolle, nur lesend (22:35:11–22:36:04 UTC; nach der Anmeldung jede Anfrage außer GET/HEAD blockiert, 2 POST
  im Hintergrund abgefangen):**
  - Paketliste wie oben, Roster 0.19.0 (Paket 13).
  - Alle 6 Charaktere zeigen Verweise mit Anzahl und „Alle N Rezepte anzeigen“ (84, 23, 31, 131, 24, 21), Werte wie auf
    der Testinstanz; Angeln bei Maylady Happypunch ohne Rezept bleibt Text.
  - Knochen Werner: alle 5 Berufsverweise mit passender Zeilenzahl (Bergbau 9, Schmiedekunst 63 = 50 auf Seite 1 von 2,
    Kochkunst 7, Angeln 1, Erste Hilfe 4), Spalten Rezept/Gegenstand/Beruf; „Alle 84“: 50 Zeilen auf Seite 1, 50
    Tooltip-Schaltflächen, Tooltip beim Überfahren; Brotkrumen Loot & Order › Gilden-Roster › Knochen Werner.
  - Seite „Rezepte“ der Gilde unverändert; keine Überbreite (1440 px, iPhone 13); Horde-Stil per Bildschirmfoto geprüft.
- Keine Option geändert; Wartungsmodus nicht berührt.

## 0.19.0 auf der Testinstanz (2026-12-17)

Freigabe des Inhabers (2026-12-17, wörtlich): „Auf der Testinstanz installieren“.

- **Update 0.18.0 → 0.19.0 (22:03:18–22:05:32 UTC):**
  - veröffentlichtes Paket aus `releases/roster/0.19.0/` (Prüfsumme OK, SHA-256 `d99db355…5012d`, = lokal getestet);
  - Testkonto `claude_test`, POST-Abstand 20 s; `step=success`, alle POST HTTP 200, keine WAF-403, Paketliste 0.19.0
    (Paket 18), keine Seitenfehler.
- **Nachkontrolle, nur lesend (22:05:59–22:06:45 UTC; außer der Anmeldung keine POST-Anfrage), echte Daten:**
  - Alle 6 Charaktere der ersten Roster-Seite zeigen im Berufe-Block Verweise mit Anzahl und „Alle N Rezepte anzeigen“
    (84, 23, 31, 131, 24, 21). Ein Beruf ohne gezeigtes Rezept (Angeln bei Maylady Happypunch) bleibt Text; echte Daten
    haben auch je 1 Rezept unter Kürschnerei und Kräuterkunde.
  - Knochen Werner: jeder der 5 Berufsverweise führt auf „Rezepte von Knochen Werner“ mit genau so vielen Zeilen wie
    angegeben (Bergbau 9, Kochkunst 7, Angeln 1, Erste Hilfe 4; Schmiedekunst 63 = 50 auf Seite 1 von 2); Spalten
    Rezept/Gegenstand/Beruf; „Alle 84“: 50 Zeilen auf Seite 1, 50 Tooltip-Schaltflächen, Tooltip beim Überfahren;
    Brotkrumen Loot & Order (Test) › Gilden-Roster › Knochen Werner; Schnittstelle `core/grid-views/rows` mit
    `gridViewParameters[characterID]=1`: HTTP 200, 84 Zeilen auf 2 Seiten.
  - Seite „Rezepte“ der Gilde unverändert (Spalten mit „Bekannt bei“ und „Anzahl“, 50 Zeilen).
  - Gast: Armory und Rezeptseite beide HTTP 200 (Gäste haben auf der Testinstanz das Roster-Recht; gleiche Regel wie
    die Armory).
  - Keine Überbreite (1440 px und iPhone 13), keine Skriptfehler; Darstellung im Horde-Stil per Bildschirmfoto geprüft
    (Verweise in Gold, Anzahl gedämpft).
  - Die Seitennavigation der Tabelle ist im Core ein klebender Fuß (`div.gridView__footer`, `position: sticky`) und liegt
    beim Scrollen am unteren Fensterrand über den Zeilen, am Seitenende unter der Tabelle; auf der Seite „Rezepte“
    genauso, also keine Änderung durch 0.19.0.
  - Die Fußzeile der Testinstanz nennt „WoltLab Suite 6.2.10“ (Zielversion des Projekts: 6.2.9).
- Danach auf der Zielseite installiert und am 2026-12-17 vom Inhaber abgenommen (Abschnitt „0.19.0 auf der Zielseite“).

## 0.18.0 auf der Zielseite (2026-12-14)

Freigabe des Inhabers (2026-12-14, wörtlich): „passt nach erster Sichtprüfung. Auch auf der Zielseite installieren.“
Anmeldung `lao_bot`, `LO_POST_GAP_MS=20000`. Ausgegeben wurden nur Versionen, Zählwerte und Texte der Seite, keine
Zugangsdaten.

- **Vorab, nur lesend (15:29:46–15:29:58 UTC; nach der Anmeldung jede Anfrage außer GET/HEAD blockiert):**
  - Paketliste: Stil 1.0.2 (Paket 9), Avatare 1.1.0 (Paket 10), Roster 0.17.1 (Paket 13), Bewerbungen 0.3.0 (Paket 14),
    Trophäen 0.1.0 (Paket 15), Raid-Anmeldung 0.1.2 (Paket 17).
  - ACP „Rezepte im Hintergrund“: 193 von 193 Rezepten mit deutschem Namen, 0 Gegenstände ohne Symbol.
  - Seite „Rezepte“: HTTP 200, Spalten wie bisher, 50 Zeilen, keine Skriptfehler.
- **Update 0.17.1 → 0.18.0 (15:30:26–15:32:58 UTC, Anmeldung 28 s nach der Vorabprüfung):**
  - lokal gebautes Paket, SHA-256 `1afeaa86…faed02`, identisch mit dem lokal getesteten und auf der Testinstanz
    installierten Archiv. Ein Archiv unter `releases/roster/0.18.0/` gibt es noch nicht (kein PR); der Build ist
    reproduzierbar (zweimal byte-gleich), der CI-Build desselben Commits ist grün;
  - `step=success`, alle POST HTTP 200, Paketliste 0.18.0, keine Seitenfehler;
  - Abhängigkeiten unverändert (Core ≥ 6.2.9; Bewerbungen 0.3.0 brauchen Roster ≥ 0.16.0).
- **Nachkontrolle, nur lesend (Start 15:33:23 UTC, 32 s nach dem letzten POST der Installation; nach der Anmeldung jede
  Anfrage außer GET/HEAD blockiert, 0 POST):**
  - Paketliste wie oben, Roster 0.18.0 (Paket 13).
  - ACP „Rezepte im Hintergrund“: neue Beschreibung mit dem Tooltip-Schritt; offen 193 von 193 Rezepten mit deutschem
    Namen, 0 Gegenstände ohne Symbol, **177 ohne Tooltip** (Cronjob braucht 8 Läufe, etwa 2 Stunden).
  - Seite „Rezepte“: HTTP 200; Spalten Rezept, Gegenstand, Beruf, Bekannt bei, Anzahl; 50 Zeilen; noch 0 Schaltflächen
    (erwartet bis zum ersten Lauf); neue Beschreibung sichtbar; Regel `lootAndOrderRecipe__iconButton` im ausgelieferten
    `style-2.css`; keine Skriptfehler.
- **Noch offen:** Kontrolle mit geladenen Tooltips; Veröffentlichung über PR (`releases/roster/0.18.0/`, Tag
  `roster-v0.18.0`).
- Keine Option geändert; Wartungsmodus nicht berührt.

## 0.18.0 auf der Testinstanz (2026-12-14)

Freigabe des Inhabers (2026-12-14, wörtlich): „Ja, auf der Testinstanz installieren“.

- **Update 0.17.1 → 0.18.0 (14:59:32–15:02:06 UTC):**
  - lokal gebautes Paket, SHA-256 `1afeaa86…faed02` wie in „Versionshinweise 0.18.0“;
  - `step=success`, alle POST HTTP 200, keine WAF-403, Paketliste 0.18.0, keine Seitenfehler;
  - POST-Abstand 20 s.
- **Fehlbedienung bei der Nachkontrolle:** Der erste Aufruf des Prüfskripts (15:02:20 UTC) lief ohne die Zugangsdaten
  des Testkontos und schickte deshalb einen Anmeldeversuch als `TestAdmin` (Standard der lokalen Instanz) an die
  Testinstanz. Er schlug fehl und hat nichts geändert. Danach mit `claude_test` wiederholt.
- **Nachkontrolle, nur lesend (Start 15:02:27 UTC; außer der Anmeldung keine POST-Anfrage):**
  - Paketliste: Avatare 1.1.0, Stil 1.0.2, Roster 0.18.0, Bewerbungen 0.3.0, Trophäen 0.1.0, Raid-Anmeldung 0.1.2.
  - ACP „Rezepte im Hintergrund“: neue Beschreibung mit dem Tooltip-Schritt; letzter Lauf (vor dem Update) „0 Tooltips
    gespeichert“; offen: 193 von 193 Rezepten mit deutschem Namen, 0 Gegenstände ohne Symbol, **177 ohne Tooltip**.
    Bei 25 je Lauf alle 15 Minuten sind das 8 Läufe, also etwa 2 Stunden.
  - Seite „Rezepte“: HTTP 200; Spalten Rezept, Gegenstand, Beruf, Bekannt bei, Anzahl; 50 Zeilen; noch 0 Schaltflächen
    und 0 Qualitätsrahmen (erwartet, solange der Cronjob die Tooltips nicht geholt hat); neue Beschreibung sichtbar;
    die Regel `lootAndOrderRecipe__iconButton` steht im ausgelieferten `style-4.css`; keine Skriptfehler.
- **Noch offen:** Darstellung mit echten Tooltip-Daten im Horde-Stil, sobald der Cronjob die 177 Gegenstände geladen hat.

## 0.17.1 auf der Zielseite (2026-12-13)

Freigabe des Inhabers (2026-12-13): „Ja“ auf die Frage nach der Installation von Roster 0.17.1 auf der Zielseite mit
Vorabprüfung und Nachkontrolle nur lesend.

- **Vorab, nur lesend (20:14 UTC):**
  - Paketliste: Stil 1.0.2 (Paket 9), Avatare 1.1.0 (Paket 10), Roster 0.16.2 (Paket 13), Bewerbungen 0.3.0 (Paket 14),
    Trophäen 0.1.0 (Paket 15).
  - Keine POST-Anfragen außer der Anmeldung.
- **Update 0.16.2 → 0.17.1 (20:15:55–20:17:15 UTC):**
  - Paket aus `releases/roster/0.17.1/`, SHA-256 `3d891668…090fe8`, identisch mit dem lokal und auf der Testinstanz
    geprüften Build;
  - `step=success`, Paketliste 0.17.1, keine Seitenfehler;
  - POST-Abstand 20 s, Anmeldung über 25 s nach der Vorabprüfung.
- **Nachkontrolle, nur lesend (Start 20:17:48 UTC, über 30 s nach dem letzten POST der Installation):**
  - Paketliste wie oben, Roster 0.17.1.
  - Registrierung als Gast: HTTP 200; Volk und Klasse vorhanden, Volk „keine Angabe“; Battle.net-Knopf vorhanden; keine
    Skriptfehler.
  - „Meine Charaktere“ mit dem Konto für die Wartung: HTTP 200; keine Charaktere, deshalb kein Hinweis (erwartet); keine
    Skriptfehler.
  - Nach der Anmeldung keine weiteren POST-Anfragen.
- Keine Option geändert; Wartungsmodus nicht berührt.
- **Nicht geprüft:** Vorbelegung und Hinweis mit echtem Battle.net-Konto (wie auf der Testinstanz).

## 0.17.1 auf der Testinstanz (2026-12-13)

Freigabe des Inhabers (2026-12-13, wörtlich): „ja, auf der Testinstanz installieren“.

- **Update 0.17.0 → 0.17.1 (19:43:38–19:44:58 UTC):**
  - lokal gebautes Paket, SHA-256 `3d891668…090fe8` wie in „Versionshinweise 0.17.1“;
  - `step=success`, Paketliste 0.17.1, keine Seitenfehler;
  - POST-Abstand 20 s.
- **Nachkontrolle, nur lesend (Start 19:45:32 UTC, über 30 s nach dem letzten POST der Installation):**
  - Paketliste: Avatare 1.1.0, Stil 1.0.2, Roster 0.17.1, Bewerbungen 0.3.0, Trophäen 0.1.0.
  - Registrierung als Gast: HTTP 200; Volk und Klasse vorhanden, Volk „keine Angabe“; Battle.net-Knopf vorhanden; keine
    Skriptfehler.
  - „Meine Charaktere“ mit dem Testkonto: HTTP 200; keine Charaktere, deshalb kein Hinweis (erwartet); keine
    Skriptfehler.
  - Nach der Anmeldung keine weiteren POST-Anfragen.
- **Nicht geprüft:** Vorbelegung und Hinweis mit echtem Battle.net-Konto. Der Inhaber hat dafür kein weiteres Konto und
  hat 0.17.1 ohne diesen Test abgenommen (2026-12-13).

## 0.17.0 auf der Testinstanz (2026-12-13)

Freigabe des Inhabers (2026-12-13): „ja“ auf die Frage nach der Installation von Roster 0.17.0 auf der Testinstanz.

- **Vorab, nur lesend (19:29 UTC):**
  - Paketliste: Avatare 1.1.0 (Paket 13), Stil 1.0.2, Roster 0.16.2 (Paket 18), Bewerbungen 0.3.0, Trophäen 0.1.0.
- **Update 0.16.2 → 0.17.0 (19:30:28–19:31:48 UTC):**
  - lokal gebautes Paket, SHA-256 `6b40ce43…5909d` wie in „Versionshinweise 0.17.0“;
  - `step=success`, Paketliste 0.17.0, keine Seitenfehler;
  - POST-Abstand 20 s.
- **Nachkontrolle, nur lesend (19:32 UTC):**
  - Registrierung als Gast: HTTP 200; Felder Volk und Klasse vorhanden, Volk „keine Angabe“; Battle.net-Knopf
    vorhanden; keine Skriptfehler.
  - „Meine Charaktere“ mit dem Testkonto: HTTP 200, keine Skriptfehler. Das Konto hat keine Charaktere, deshalb kein
    Hinweis (erwartet).
  - Nach der Anmeldung keine weiteren POST-Anfragen.
  - Abweichung: Die Anmeldung der Nachkontrolle (ein POST) lag nur etwa 15 s nach dem letzten POST der Installation,
    nicht 20 s.
- **Nicht geprüft:** Vorbelegung bei einer echten Registrierung mit Battle.net und der Hinweis mit Knopf auf „Meine
  Charaktere“. Beides braucht ein Battle.net-Konto mit Charakteren in der Gilde; zum Test durch den Inhaber.

## 0.16.2 auf der Zielseite (2026-12-13)

Freigabe (2026-12-13, wörtlich): „Freigabe erteilt. Auf der Zielseite einspielen. Beachte die Abhängigkeiten. Roster
0.15.0 ist bereits installiert. Bitte nochmals vorab prüfen. Redirect URL ist bereits eingetragen. Option nach der
Installation einschalten. Entwerfe und ergänze einen sinnvollen passenden Satz für die Datenschutzerklärung.“ Archive aus
`releases/roster/0.16.2/` und `releases/applications/0.3.0/`, `sha256sum -c` OK, SHA-256 `0c8f58c4…` bzw. `d351bfdd…` =
lokal getestete, auf der Testinstanz installierte und abgenommene Archive. Abhängigkeiten laut `package.xml`: Roster
braucht Core ≥ 6.2.9; Bewerbungen 0.3.0 brauchen Roster ≥ 0.16.0, daher zuerst das Roster. Anmeldung `lao_bot`,
`LO_POST_GAP_MS=20000`. Ausgegeben wurden nur Zählwerte und Versionen, keine Namen und keine Zugangsdaten.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 18:21:22–18:21:56 | Vorabprüfung (Gast und ACP, nach der Anmeldung nur GET, jede andere Anfrage blockiert) | Startseite 200 ohne Wartungsseite; Core 6.2.9; Roster 0.15.0 (Paket 13), Bewerbungen 0.2.3 (Paket 14), Stil 1.0.2, Avatare 1.1.0, Trophäen 0.1.0; Option „Anmeldung mit Battle.net“ noch nicht vorhanden; Client-ID und Secret gesetzt; „Gruppe für Gildenmitglieder“ = „Gildenmitglied“; Registrierung offen, Freischaltung per E-Mail, Captcha an; 0 Skriptfehler, 0 HTTP 5xx |
| 18:25:48–18:27:47 | Update Paket 13: 0.15.0 → 0.16.2 (`install-package.cjs`) | alle POST 200, Fortschritt 0/5/89/95/100, `step=success`; Paketliste 0.16.2; 0 Seitenfehler |
| 18:28:06–18:30:05 | Update Paket 14: Bewerbungen 0.2.3 → 0.3.0 | alle POST 200, Fortschritt 0/7/87/93/100, `step=success`; Paketliste 0.3.0; 0 Seitenfehler |
| 18:30:25–18:30:55 | Option „Anmeldung mit Battle.net erlauben“ einschalten (`set-acp-option.cjs`) | vorher 0, nachher (neu geladen) 1; übrige 31 Felder der Seite unverändert (Vergleich über SHA-256) |
| 18:31:14–18:31:39 | Prüfung nur lesend | Anmelde- und Registrierungsseite als Gast: je 1 sichtbarer Knopf „Mit Battle.net anmelden“; die Aktion leitet mit HTTP 302 zu `oauth.battle.net/authorize`, Scope `openid wow.profile`, `redirect_uri` `https://lootandorder.de/loot-and-order-battle-net-auth/`, Client-ID und `state` gesetzt; Battle.net zeigt die Anmeldemaske ohne Fehlermeldung (dort nicht angemeldet); Optionsbeschreibung im ACP zeigt dieselbe URL; 0 Skriptfehler, 0 HTTP 5xx |
| 18:36:45–18:37:49 | Datenschutzerklärung ergänzt (Plan 4.5) | Probelauf ohne Speichern, dann gespeichert: „Die Änderungen wurden gespeichert.“ |
| danach | Datenschutzseite als Gast und im ACP (nur lesend) | 44 statt 43 Überschriften; „Registrierung und Anmeldung mit Battle.net“ genau einmal, zwischen „Registrierung mit GitHub“ und „Verarbeiten von Daten (Kunden- und Vertragsdaten)“; englische Fassung ebenfalls genau einmal an der entsprechenden Stelle; alle 23 Links öffnen weiter in einem neuen Fenster |

Die Redirect-URL ohne `index.php?` folgt aus den sprechenden URLs der Zielseite; der Inhaber hat sie nach eigener Angabe
im Blizzard-Entwicklerportal eingetragen. Dass Battle.net die Anmeldemaske ohne Fehlermeldung zeigt, spricht für eine
gültige Kombination aus Client-ID und Redirect-URL; belegt ist sie erst mit der ersten echten Anmeldung über die
Zielseite.

**Datenschutzerklärung:** Die Zielseite nutzt die Vorlage des Core unverändert (Inhalt Zeichen für Zeichen gleich der
lokalen Vorlage, mit den Platzhaltern „[Name und Anschrift der verantwortlichen Stelle]“ usw.); dem Inhaber gemeldet.
Der neue Abschnitt (Wortlaut im Plan 4.5) folgt dem Muster des Abschnitts „Registrierung mit GitHub“. Belege:
Datenfelder aus dem Code und der Feldprüfung (Plan 4.8), 30-Tage-Löschung (Versionsliste, 0.6.0), Anbieter aus der
Blizzard-Datenschutzerklärung „Europa, Naher Osten und Afrika, aktualisiert 11/14/2022“ (am 2026-12-13 gelesen:
Verantwortlicher Blizzard Entertainment Ireland Limited, für bestimmte Plattformdienste Blizzard Entertainment, Inc.).
Beim Speichern normalisiert der Editor des Core das Markup (Leerraum zwischen Tags, `&nbsp;`, gespeicherte
`target`-Attribute); der Text außerhalb des Abschnitts bleibt gleich (lokal vorher geprüft). Auf der Zielseite öffnen
externe Links weiter in einem neuen Fenster. Ursprünglicher Inhalt beider Sprachen gesichert (nur im Arbeitsverzeichnis,
nicht im Repository). Rechtlich geprüft ist der Text nicht.

Nicht geprüft: eine echte Registrierung oder Anmeldung mit Battle.net auf der Zielseite (durch den Inhaber); der Knopf
„Konto mit Battle.net anlegen“ (braucht eine angenommene Bewerbung).

## 0.16.2 auf der Testinstanz (2026-12-13)

Freigabe: „Ja“ (2026-12-13) auf die Frage, 0.16.2 als Update von 0.16.1 zu installieren (Optionen unverändert) und danach die ACP-Übersicht „Charaktere (Loot & Order)“ zu lesen. Archiv SHA-256 `0c8f58c4…` (169 097 Byte, = lokal getesteter Build), Konto `claude_test`,
`LO_POST_GAP_MS=20000`.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 17:35:25 | Startseite (GET) | HTTP 200 |
| 17:35:37–17:37:42 | Update Paket 18: 0.16.1 → 0.16.2 (`install-package.cjs`) | Fortschritt 0/5/89/95/100, `step=success`; Paketliste 0.16.2; 0 Seitenfehler |
| 17:38:24 | ACP-Übersicht, Abschnitt „Letzte Anmeldung mit Battle.net“ (nur lesen) | HTTP 200, keine Skriptfehler; Ausgabe mit Maske für BattleTag, lange Zahlen und E-Mail-Adressen: keine Treffer (der Bericht enthält wie vorgesehen keine Werte) |

Ergebnis der Prüfung der Feldnamen (Plan 4.8), aus den echten Anmeldungen des Inhabers mit 0.16.1:
`userinfo` = `battletag` (string), `id` (int), `sub` (string); `id_token` = `at_hash`, `aud`, `azp`, `battle_tag`,
`iss`, `jti`, `nonce`, `sub` (string), `exp`, `iat` (int); **Felder mit E-Mail-Bezug: keine**. Battle.net liefert also
keine E-Mail-Adresse (Plan Befund 7 bestätigt). Option „Anmeldung mit Battle.net“: erlaubt (vom Inhaber eingeschaltet).

Nicht geprüft: die Registrierungsseite mit BattleTag auf der Testinstanz (braucht eine echte Anmeldung mit einem dort
unbekannten Battle.net-Konto; durch den Inhaber).

## 0.16.1 auf der Testinstanz (2026-12-13)

Freigabe: „Ja“ (2026-12-13) auf die Frage, 0.16.1 als Update von 0.16.0 ohne Einschalten der Option zu installieren
und die Optionsseite lesend zu prüfen. Archiv SHA-256 `c55a6278…` (167 928 Byte, = lokal getesteter Build), Konto
`claude_test`, `LO_POST_GAP_MS=20000`.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 15:48:01 | Startseite (GET) | HTTP 200 |
| 15:48:12–15:50:16 | Update Paket 18: 0.16.0 → 0.16.1 (`install-package.cjs`) | Fortschritt 0/5/89/95/100, `step=success`; Paketliste 0.16.1; 0 Seitenfehler |
| 15:50:48–15:51:59 | Optionsseite (nur lesen) | Beschreibung der Option beginnt mit „Voraussetzung: … diese Redirect-URL eintragen: `https://woltlab.pf90.de/index.php?loot-and-order-battle-net-auth/` – sonst lehnt Battle.net die Anmeldung ab.“; Bildschirmfoto nur des Optionsblocks (ein Bild des ganzen Abschnitts mit Client-ID und Client-Secret wurde ungesehen gelöscht); keine Skriptfehler |
| 15:52:40 | Option und Anmeldeseite (nur lesen) | **Option steht auf „Ja“ (1)**, Knopf „Mit Battle.net anmelden“ für Gäste sichtbar (1) |

Befund: Um 15:34 stand die Option auf 0 (Abschnitt „0.16.0 auf der Testinstanz“). Ich habe sie nicht geändert: Die
Prüfskripte öffnen die Seite nur und senden nichts; das Update setzt keine Werte von bestehenden Optionen (lokal nach
dem Update 0.16.0 → 0.16.1 weiter 0; die Vorgabe ist ohnehin 0). Wer sie zwischen 15:34 und 15:52 eingeschaltet hat,
ist im ACP nicht protokolliert. Antwort des Inhabers (2026-12-13): „Ja selbst eingeschaltet und URL eingetragen“
(Redirect-URL der Anmeldung im Blizzard Developer Portal eingetragen, Option von ihm eingeschaltet).

## 0.16.0 auf der Testinstanz (2026-12-13)

Freigabe: „D8 bleibt ohne Filter. Installation auf der Testinstanz ist freigegeben.“ Archive = lokal getestete Builds: Roster SHA-256
`388d87a7…` (167 883 Byte), Bewerbungen `d351bfdd…` (47 279 Byte). Konto `claude_test`, `LO_POST_GAP_MS=20000`.
Ausgegeben wurden nur Zählwerte und Adressen, keine Namen, keine Client-ID.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 15:29:18 | Startseite (GET) | HTTP 200 |
| 15:29:30–15:31:35 | Update Paket 18: 0.15.0 → 0.16.0 (`install-package.cjs`) | alle POST 200, `step=success`; Paketliste 0.16.0; 0 Seitenfehler |
| 15:32:07–15:34:11 | Update Paket 19: Bewerbungen 0.2.3 → 0.3.0 | Fortschritt 7/87/93/100, `step=success`; Paketliste 0.3.0; 0 Seitenfehler |
| 15:34–15:35 | Prüfung nur lesend (GET; 14/14) | Anmelde- und Registrierungsseite als Gast HTTP 200, ohne Battle.net-Knopf und ohne Ersatzfeld (Option aus); `index.php?loot-and-order-battle-net-auth/` als Gast: 302 auf `oauth.battle.net/authorize` mit Scope `openid wow.profile`, `state` und `redirect_uri` `https://woltlab.pf90.de/index.php?loot-and-order-battle-net-auth/` (nicht gefolgt); ACP: Option vorhanden, Wert 0; Beschreibung der Client-ID nennt `…?loot-and-order-battle-net/` und `…?loot-and-order-battle-net-auth/` (= gesendete `redirect_uri`); ACP-Übersicht mit Abschnitt „Letzte Anmeldung mit Battle.net“ (noch keine Anmeldung); keine Skriptfehler |

Die Option „Anmeldung mit Battle.net erlauben“ ist **aus** (nicht freigegeben). Vor dem Einschalten muss der Inhaber
die Adresse `https://woltlab.pf90.de/index.php?loot-and-order-battle-net-auth/` im Blizzard Developer Portal als
Redirect-URL eintragen; sonst lehnt Battle.net die Anmeldung ab. Verknüpfung auf „Meine Charaktere“ und Bewerbungen
sind davon unberührt.

## 0.15.0 auf der Testinstanz (2026-12-13)

Freigabe: „Ja, auf der Testinstanz installieren und Option setzen“ (2026-12-13). Archiv SHA-256 `68ff141b…`
(156 891 Byte, = lokal getesteter Build), Konto `claude_test`, `LO_POST_GAP_MS=20000`. Ausgegeben wurden nur
Zählwerte, keine Namen.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 10:50:43 | Startseite (GET) | HTTP 200 |
| 10:50:53–10:52:52 | Update Paket 18: 0.14.0 → 0.15.0 (`install-package.cjs`) | alle POST 200, Fortschritt 0/5/89/95/100, `step=success`; Paketliste 0.15.0; 0 Seitenfehler |
| 10:53:06–10:53:33 | Option „Gruppe für Gildenmitglieder“ (`set-guild-member-group.cjs`) | angeboten nur „keine (aus)“ und „Gildenmitglied“; gespeichert Gruppe 8, nachgelesen; übrige 30 Felder der Seite unverändert |
| 10:53:58 | ACP-Übersicht vor dem Abgleich | Gruppe „Gildenmitglied“, Abgleich „noch nie“ (der Stundenlauf war seit dem Setzen nicht gelaufen) |
| 10:54:17 | „Gilde jetzt abgleichen“ (ein Roster-Abruf) | „Abgleich erfolgreich.“; Gruppe: „1 Mitglied (hinzugefügt 1, entfernt 0)“ |
| 10:54:20 | Gruppenliste | „Gildenmitglied“ 1 Mitglied; übrige Zahlen unverändert (Administratoren 2, Jeder 9, Moderatoren 2, Offizier 1, Registrierte 9) |
| 10:54–10:56 | Gegenprobe Trophäe „Unter dem Banner“ (Frontend als Gast, ACP-Benutzer nur GET) | 1 Inhaber; derselbe Benutzer ist Mitglied von „Gildenmitglied“ (Menge gleich, Entscheidung 3) |

Keine Skriptfehler auf den geprüften Seiten. Weitere Mitglieder kommen, sobald Benutzer Battle.net verknüpfen oder
Offiziere Charaktere zuordnen; der Stundenlauf gleicht danach ohnehin ab.

## 0.14.0 auf der Zielseite (2026-12-13)

Freigabe: „Ja auch auf der Zielseite installieren“ (2026-12-13), nach Abnahme, Merge von PR #26 (Merge-Commit
`7163905`) und Release (Lauf 49077587543, Commit `ccd454b`). Archiv aus `releases/roster/0.14.0/`, `sha256sum -c` OK,
SHA-256 `6b95ee4b…` = lokal getestetes, auf der Testinstanz installiertes und abgenommenes Archiv. Update auf
`https://lootandorder.de` mit `scripts/testenv/install-package.cjs`, Anmeldung `lao_bot`, `LO_POST_GAP_MS=20000`.
Ausgegeben wurden nur Zählwerte, keine Namen; im ACP wurde außer der Installation nichts gespeichert (auch kein
Gruppenrecht: „Zuletzt online“ sehen dort per Vorgabe nur Administratorgruppen).

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 06:50:28 | Startseite als Gast (GET) | HTTP 200, keine Wartungsseite |
| 06:50:32–06:53:06 | Update Paket 13: 0.13.0 → 0.14.0 | Installationsschritte je mit HTTP 200 und 20 s Abstand (Fortschritt 0/5/15/90/95/100), `step=success`; Paketliste 0.14.0; 0 Seitenfehler |
| 06:53 | Gast, nur GET | Gilden-Roster 200 mit 7 Zeilen, Spalten Name … Spieler, **keine** Spalte „Zuletzt online“, 0 Zeitangaben; „Himmelsgeborener“ vorhanden, „Windformer“ nirgends; kein waagerechter Überlauf (1440 px); 0 Skriptfehler |
| 06:53–07:08 | `lao_bot` (nach der Anmeldung nur GET, alle 5 Minuten) | Spalte „Zuletzt online“ vorhanden; gefüllt 06:53 6 von 7, 07:08 7 von 7 (rund 16 Minuten nach dem Update) |

Gruppenrechte danach vom Inhaber im ACP angepasst (Mitteilung 2026-12-13), lesend geprüft (ACP, nur GET):
„Zuletzt online“ sehen **Administratoren, Moderatoren und Offizier**; Jeder, Gäste und Registrierte Benutzer nicht.
Das Roster-Recht ist unverändert (alle außer Gäste). Gleicher Stand auf der Testinstanz (dort zusätzlich die Gruppe
„Testgruppe Raid (QS)“ mit Roster-Recht, ohne „Zuletzt online“).

## 0.14.0 auf der Testinstanz (2026-12-12)

Freigabe: „Ja, auf der Testinstanz installieren“ (2026-12-12). Update von Paket 18 (0.13.0 → 0.14.0)
21:29:44–21:32:16 UTC, Archiv SHA-256 `6b95ee4b…` (lokal getesteter Build mit Kürzung Volk 96), Konto `claude_test`,
`LO_POST_GAP_MS=20000`: alle POST 200, `step=success`, Paketliste 0.14.0, 0 Seitenfehler.

Danach nur lesend (GET, ein Login):

| Prüfung | Ergebnis |
|---|---|
| Gast (Gruppe „Jeder“ hat dort das Roster-Recht) | HTTP 200, Spalten Name … Spieler, **keine** Spalte „Zuletzt online“, kein Hinweis; Volk „Himmelsgeborener“, „Windformer“ nirgends im HTML |
| `claude_test` (Administratoren, Recht per Vorgabe) | HTTP 200, Spalte „Zuletzt online“ als letzte, Hinweis sichtbar, Volk „Himmelsgeborener“; kein waagerechter Überlauf bei 1440 px; keine Skriptfehler |
| Werte direkt nach dem Update | alle 7 Zellen leer: Die Spalte füllt erst der nächste Profilabruf (Armory-Hintergrundabruf für Stände älter als 45 Minuten) |
| Werte danach (Seite alle 5 Minuten als `claude_test` abgerufen, 21:32–22:23 UTC) | bis 21:43 alle leer; 21:48 5 von 7 gefüllt; 22:23 alle 7 („Gestern, 15:41“, „Dienstag, 00:20“, „Vor 2 Stunden“ ×2, „Dienstag, 01:31“, „Gestern, 23:15“, „Donnerstag, 18:52“), also spätestens 51 Minuten nach dem Update. Die Zeiten passen zu den Werten der API-Prüfung (`docs/blizzard-api-forever.md` §2a). Gestaffelt, weil der Hintergrundabruf nur Armory-Stände älter als 45 Minuten erneuert |
| Darstellung im Horde-Stil (Screenshot 1440 px) | Spalte rechtsbündig als letzte, Hinweis unter der Einleitung lesbar, „Himmelsgeborener“ einzeilig |
## 0.13.0 auf der Zielseite (2026-12-12)

Freigabe: „Pakete auf der Zielseite installieren“ (2026-12-12), nach Abnahme, Merge von PR #23 (Merge-Commit `0730290`)
und Release (Lauf 49022110480, Commit `3fbdf2f`). Archiv aus `releases/roster/0.13.0/`, `sha256sum -c` OK, SHA-256
`6f3aa692…` = lokal getestetes, auf der Testinstanz installiertes und abgenommenes Archiv. Update auf
`https://lootandorder.de` mit `scripts/testenv/install-package.cjs`, Anmeldung `lao_bot`, `LO_POST_GAP_MS=20000`;
direkt danach das Trophäen-Paket 0.1.0 (`docs/trophies-package.md`, „0.1.0 auf der Zielseite“). Ausgegeben wurden nur
Zählwerte, keine Namen; im ACP wurde außer den Installationen nichts gespeichert.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| vor 20:45:31 | Bestand: ACP-Paketliste (nur GET nach der Anmeldung), Startseite als Gast | Paket 13 Roster 0.12.0, Stil 1.0.2, Avatare 1.1.0, Bewerbungen 0.2.3, kein Trophäen-Paket; 0 POST; Startseite HTTP 200 ohne Wartungsseite (Wartungsmodus aus, wie seit 0.12.0) |
| 20:45:31–20:47:43 | Update Paket 13: 0.12.0 → 0.13.0 | Installationsschritte je mit HTTP 200 und 20 s Abstand (Fortschritt 0/5/89/95/100), `step=success`; Paketliste 0.13.0; 0 Seitenfehler |
| zwischen 20:51 und 20:58 | Gast, nur GET | Startseite 200; Gilden-Roster 200 mit 7 Zeilen, Berufe 200 mit 29 Zeilen (wie nach 0.12.0); Trophäenliste 200; „Meine Charaktere“ 403 (Anmeldung nötig, unverändert seit 0.3.0); 0 Skriptfehler, 0 POST |

Die neuen Bedingungen wirken auf der Zielseite: die ersten automatischen Vergaben stehen in `docs/trophies-package.md`.

## 0.13.0 auf der Testinstanz (2026-12-12)

Freigabe: „zu 2: ja“ (2026-12-12). Update von Paket 18 (0.12.0 → 0.13.0) 20:09:17–20:11:30 UTC, Archiv SHA-256
`6f3aa692…` (lokal getesteter Build), Konto `claude_test`, `LO_POST_GAP_MS=20000`: `step=success`, Paketliste 0.13.0,
0 Seitenfehler. Danach Trophäen-Paket 0.1.0 installiert; die ersten Vergaben über die neuen Bedingungen und der Abgleich
mit den Rosterdaten stehen in `docs/trophies-package.md`, „0.1.0 auf der Testinstanz“.

## 0.12.0 auf der Zielseite (2026-12-11)

Freigabe: „Ja PR öffnen, beobachten und mergen wenn grün. Danach auf derZielseite installieren“ (2026-12-11). PR #21
nach grüner CI (lint, build) gemergt (Merge-Commit `2faf24a`); der Release-Workflow (Lauf 48876554177) legte
`releases/roster/0.12.0/` und den Tag `roster-v0.12.0` an (Commit `6626a49`). Archiv daraus, `sha256sum -c` OK,
SHA-256 `1fd31e62…` = lokal getestetes, auf der Testinstanz installiertes und abgenommenes Archiv. Update auf
`https://lootandorder.de` mit `scripts/testenv/install-package.cjs`, Anmeldung `lao_bot`, `LO_POST_GAP_MS=20000`.
Enthält auf der Zielseite erstmals 0.11.0–0.11.2 (vorher 0.10.0). Ausgegeben wurden nur Zählwerte, keine Namen; im
ACP wurde nichts gespeichert.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 21:12:44–21:15:29 | Update Paket 13: 0.10.0 → 0.12.0 | Installationsschritte je mit HTTP 200 und 20 s Abstand, `step=success`; Paketliste 0.12.0; 0 Seitenfehler |
| 21:16:16–21:16:37 | Administrator, nur GET (15/15, 1440 px und iPhone 13, ACP) | Roster 7 Zeilen auf 1 Seite, „GL“ genau beim Gildenmeister (alle Mitglieder dieses Rangs), kein „Offi“, Badge neben dem Namen (höchstens 29 px); Box „Aufstiege“ unter der Liste, nicht in der Seitenleiste (Update-Skript der Box hat gegriffen), Tabelle ohne waagerechtes Scrollen; Dashboard: Box rechts; Berufe 29 Namen (5× GL), 10 px Abstand über dem Filter; Armory des Gildenmeisters mit „GL“ in der Überschrift; Profil-Seitenleiste ohne Abweichung; Rezepte HTTP 200 mit Hinweis statt Tabelle (noch keine Rezeptdaten, s. u.); ACP: 10 Auswahlfelder „Badge“ (Rang 1 GL, sonst keins), Box „Aufstiege“ zweimal in der Box-Liste, Abschnitt „Rezepte im Hintergrund“; keine Überbreite auf dem iPhone 13; 0 Skriptfehler, 0 HTTP-5xx; einziger POST nach der Anmeldung `background-queue-perform` (Core), im ACP-Teil 0 POST; fremder Host nur `newsfeed.woltlab.com` (ACP-Startseite, Core) |
| 21:16–21:18 | Gast, nur GET | Startseite, Roster und Rezepte HTTP 200 ohne Wartungsseite: **der Wartungsmodus ist aus** (s. u.) |

**Wartungsmodus:** Bei 0.10.0 (16:31 UTC) war er an, und der Inhaber hatte entschieden „Wartungsmodus bleibt an“. Jetzt
ist er aus. Wer ihn ausgeschaltet hat und wann, ist im Repository nicht festgehalten; in dieser Sitzung wurde keine
Option gespeichert, und die Paketinstallation des Core schaltet ihn nicht um (s. „0.10.0 auf der Zielseite“). Nicht
geändert, dem Inhaber gemeldet. Antwort des Inhabers (2026-12-12): „Das ausschalten auf der Zielseite war gewollt“.
Der Wartungsmodus bleibt also aus; Gäste sehen Roster, Berufe und Rezepte, und ihre Seitenaufrufe stoßen die Cronjobs
an (damit auch das Nachladen der Rezepte).

**Rezepte:** Die Rezeptzeilen entstehen beim nächsten Armory-Abruf im Hintergrund (Charaktere mit Daten älter als
45 Minuten, alle 15 Minuten), die deutschen Namen danach über den Rezept-Cronjob (25 je Lauf). Direkt nach dem Update
gab es deshalb noch keine Zeilen.

**Nachprüfung 2026-12-12** (nach „Rangnamen sind auf der Zielseite eingestellt“; nur lesend, keine Namen ausgegeben):
- ACP „Rangnamen“ (nur angesehen, 0 POST nach der Anmeldung): Rang 1 „Gildenmeister“ → Gildenleitung, Rang 2
  „Offizier“ → Offizier, alle übrigen → keins. Gespeichert vom Inhaber.
- Roster als Gast ohne JavaScript (0 POST): 7 Zeilen, nur die Ränge „Gildenmeister“ (1, mit „GL“) und „Mitglied“ (6,
  ohne Badge); jeder Rang mit einheitlichem Badge, gleich der ACP-Auswahl. „Offi“ erscheint noch nicht, weil derzeit
  kein Gildenmitglied den Rang 2 hat.
- Rezepte inzwischen mit Daten: Seite 1 mit 90 Namen in „Bekannt bei“ (20× „GL“); Berufe 29 Namen (5× „GL“).
- Der erste ACP-Anmeldeversuch um 07:40 UTC schlug fehl (Formular erneut angezeigt, ohne Meldung). Laut Inhaber ist das
  Konto unverändert; ein Diagnoseversuch um 07:46 UTC und die Prüfung danach meldeten sich normal an (HTTP 302). Die
  Ursache des einen Fehlschlags ist nicht belegt.

## 0.12.0 auf der Testinstanz (2026-12-11)

Freigabe: „Ja“ auf die Frage nach Installation und lesender Prüfung ohne Speichern von Badge-Einstellungen
(2026-12-11). Archiv `dist/` = CI-Lauf 48873139069 (Commit `da1a87f`), SHA-256 `1fd31e62…` (140 980 Byte, lokal
getesteter Build). Konto `claude_test`, `LO_POST_GAP_MS=20000`. Ausgegeben wurden nur Zählwerte und Farben, keine
Charakternamen; im ACP wurde nichts gespeichert.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 20:59:16–21:01:20 | `install-package.cjs` (Paket 18: 0.11.2 → 0.12.0) | Installationsschritte je mit HTTP 200 und 20 s Abstand, `step=success`; Paketliste 0.12.0; 0 Seitenfehler |
| ab 21:02 | Gast, nur GET (16/16, 1440 px und iPhone 13) | Roster 7 Zeilen: „GL“ genau beim Gildenmeister (alle Mitglieder dieses Rangs), kein „Offi“ (noch keine Zuordnung); Box „Aufstiege“ unter dem Roster und auf dem Dashboard mit „GL“ neben dem Namen (höchstens 29 px); Profil-Seitenleiste des verknüpften Spielers ohne Abweichung; Armory des Gildenmeisters mit „GL“ in der Überschrift, nicht im Seitentitel; Berufe 29 Namen (5× GL); Rezepte 4 Seiten, 335 Namen einschließlich der zugeklappten (84× GL), kein waagerechtes Scrollen; Kürzel, Tooltip, Langform verborgen; keine Überbreite auf dem iPhone 13; 0 Skriptfehler, 0 HTTP-5xx, keine fremden Hosts |
| ab 21:02 | Farben im Horde-Stil (im Browser gemessen) | GL Tinte auf Gold 8,80:1; `wcfContentDimmedLink` = `rgba(185, 178, 168, 1)` (Silber), für „Offi“ damit 8,49:1 auf dem Zellhintergrund `rgb(26, 23, 22)` (berechnet; ein „Offi“ gibt es dort noch nicht) |
| ab 21:05 | `claude_test`, ACP „Loot & Order“ → „Gilde“ (nur ansehen) | 10 Auswahlfelder „Badge“ mit „keins / Gildenleitung (GL) / Offizier (Offi)“, Werte Rang 1 GL, sonst keins (Vorgabe, kein `badge:`-Eintrag gespeichert); Rangnamen unverändert; keine Überbreite; 0 Skriptfehler, 0 HTTP-5xx; außer dem Anmelde-POST keine POST-Anfrage |

Als Gast schickte der Browser zweimal `POST /index.php?background-queue-perform/` (von der Profilseite und von
„Berufe“ aus; Hintergrund-Warteschlange des Core, s. „0.11.1 auf der Testinstanz“). Datenlage: Rang 2 („Offizier“)
hat auf der Testinstanz derzeit kein Mitglied; „Offi“ erscheint erst, wenn ein Charakter einen als Offizier gewählten
Rang hat (Auswahl durch den Inhaber im ACP).

## 0.11.2 auf der Testinstanz (2026-12-11)

Freigabe: „ja“ auf die Frage nach Installation und lesender Prüfung (2026-12-11). Archiv aus dem CI-Lauf 48863256904
(Commit `2e64d80`), SHA-256 `9db3a64d…` = lokal getesteter Build (138 572 Byte). Konto `claude_test`,
`LO_POST_GAP_MS=20000`. Ausgegeben wurden nur Zählwerte, keine Charakternamen.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 19:59–20:00:58 | `install-package.cjs` (Paket 18: 0.11.1 → 0.11.2) | Installationsschritte je mit HTTP 200 und 20 s Abstand, `step=success`; Paketliste 0.11.2; 0 Seitenfehler |
| ab 20:01 | Gast, nur GET: Rezepte, alle Seiten (1440 px, iPhone 13; 8/8) | „Deutsche Namen: 75 von 202 geladen“, 4 Seiten, 200 Zeilen; Rezepte mit 1/2/3/mehr als 3 Charakteren: 94/82/17/7 (höchstens 6). Bis 3 alle Namen ohne „weitere“; die 7 Zeilen mit mehr als 3: genau 3 Namen und „und N weitere“ mit N versteckten Namen; Aufklappen per Klick (ohne Anfrage); jeder Name ein Verweis auf die Armory, kein Benutzer, kein Kennzeichen; neue Seitenbeschreibung; kein waagerechtes Scrollen, keine Überbreite auf dem iPhone 13; 0 Skriptfehler, 0 HTTP-5xx, keine fremden Hosts |
| ab 20:02 | Gast und `claude_test` (Regression wie unter 0.11.0) | Roster ohne Seitenleiste, Box unter der Liste, Dashboard Box rechts, Abstand über dem Filter, ACP-Box-Liste mit beiden Boxen, Paketliste 0.11.2; 0 Skriptfehler, 0 HTTP-5xx |

Nach der Anmeldung schickte der Browser wieder ein `POST /index.php?background-queue-perform/` (diesmal von der Seite
„Berufe“ aus; Hintergrund-Warteschlange des Core, s. „0.11.1 auf der Testinstanz“); `newsfeed.woltlab.com` von der
ACP-Startseite (Core).

## 0.11.1 auf der Testinstanz (2026-12-11)

Freigabe: „ja“ auf die Frage nach Installation und lesender Prüfung (2026-12-11). Archiv aus dem CI-Lauf 48860089293
(Commit `e9c40cb`), SHA-256 `3f019143…` = lokal getesteter Build (138 152 Byte). Konto `claude_test`,
`LO_POST_GAP_MS=20000`. Ausgegeben wurden nur Zählwerte, keine Charakternamen.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 19:42–19:44:22 | `install-package.cjs` (Paket 18: 0.11.0 → 0.11.1) | Installationsschritte je mit HTTP 200 und 20 s Abstand, `step=success`; Paketliste 0.11.1; 0 Seitenfehler |
| ab 19:45 | Gast, nur GET: Rezepte, alle Seiten (1440 px, iPhone 13; 6/6) | „Deutsche Namen: 25 von 148 geladen“, 3 Seiten, 147 Zeilen, 197 Einträge „Bekannt bei“: jeder genau ein Verweis auf eine Armory-Seite, 0 Verweise auf Benutzer, 0 Kennzeichen, 0 Klammern; Tabelle auf keiner Seite mit waagerechtem Scrollen; keine Überbreite auf dem iPhone 13; 0 Skriptfehler, 0 HTTP-5xx, keine fremden Hosts |
| ab 19:46 | Gast und `claude_test` (Regression wie unter 0.11.0, zweimal ausgeführt) | Roster 7 Zeilen ohne Seitenleiste, Box „Aufstiege“ unter der Liste, Dashboard Box rechts, 10 px Abstand über dem Filter, ACP-Box-Liste mit beiden Boxen, Paketliste 0.11.1; 0 Skriptfehler, 0 HTTP-5xx |

Nach der Anmeldung schickte der Browser in je einem Lauf **ein bzw. zwei** `POST /index.php?background-queue-perform/`
(im zweiten Lauf protokolliert: von der Roster-Seite aus). Das ist das JavaScript des Core, das bei Seitenaufrufen
fällige Aufgaben der Hintergrund-Warteschlange anstößt (wie die Gast-POSTs unter 0.9.0 und 0.10.0); ich habe keine
Formulare abgeschickt. Ein weiterer Lauf hatte 0 POST. Die Anfrage an `newsfeed.woltlab.com` kommt wie unter 0.11.0
von der ACP-Startseite (Core).

## 0.11.0 auf der Testinstanz (2026-12-11)

Freigabe: „ja“ auf die Frage nach Installation und lesender Prüfung (2026-12-11). Archiv aus dem CI-Lauf 48855102011
(Commit `1894dce`), SHA-256 `895c4585…` = lokal getesteter Build (138 326 Byte). Konto `claude_test`,
`LO_POST_GAP_MS=20000`. Ausgegeben wurden nur Zählwerte, keine Charakternamen.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 19:17:22–19:19:22 | `install-package.cjs` (Paket 18: 0.10.0 → 0.11.0) | Installationsschritte je mit HTTP 200 und 20 s Abstand, `step=success`; Paketliste 0.11.0; 0 Seitenfehler |
| ab 19:20 | Gast und `claude_test`, nach der Anmeldung nur GET (1440 px und iPhone 13; 30/30 Prüfungen außer „fremde Hosts“, s. u.) | Roster 200, 7 Zeilen, 1 Seite (Pagination `count="1"`, unter 26 Einträgen kein Umblättern prüfbar); **keine rechte Seitenleiste**, Box „Aufstiege“ (1 Eintrag) in `.boxesContentBottom` unter der Tabelle; Tabelle bei 1440 px ohne waagerechtes Scrollen (1326 ≤ 1326 px), keine Überbreite auf dem iPhone 13. Dashboard: Box rechts, nicht unten. Mit aktivem Filter (per URL) 10 px Abstand zwischen Text und Filterleiste auf Roster und Berufe (Berufe 29 Zeilen). Rezepte 200 mit dem Hinweis „Noch keine Rezeptdaten …“, 0 Zeilen; ACP-Abschnitt „Rezepte im Hintergrund“: letzter Abruf „noch nie“, 0 von 0 Rezepten. ACP-Box-Liste mit beiden Boxen, Paketliste 0.11.0. **0 POST nach der Anmeldung**, 0 Skriptfehler, 0 HTTP-5xx |

Die einzige Anfrage an einen fremden Host (`newsfeed.woltlab.com`) kommt von der ACP-Startseite (`/acp/`), auf der die
Anmeldung landet: Newsfeed des Core, nicht das Paket. Die Seiten im Frontend riefen keine fremden Hosts auf.

Rezepte erscheinen erst nach dem nächsten Armory-Abruf (Cronjob des Rosters, läuft über die Hintergrund-Warteschlange des
Core bei Seitenaufrufen); die deutschen Namen danach mit bis zu 25 je Lauf alle 15 Minuten.

## 0.10.0 auf der Zielseite (2026-12-11)

Freigabe: „Ja“ auf die Frage, Roster 0.10.0 als Update auf der Zielseite zu installieren und nur lesend zu prüfen
(2026-12-11). Update auf `https://lootandorder.de` mit `scripts/testenv/install-package.cjs`, Anmeldung `lao_bot`,
`LO_POST_GAP_MS=20000`. Archiv aus `releases/roster/0.10.0/` (Release nach PR #20), SHA-256 `c19f7f27…` = auf der
Testinstanz installiertes und abgenommenes Archiv. Ausgegeben wurden nur Zählwerte, keine Charakternamen.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 16:28:38–16:31:32 | Update Paket 13: 0.9.0 → 0.10.0 | 8 POST (Anmeldung, Hochladen, 6 Installationsschritte) mit HTTP 200, `step=success`; Paketliste 0.10.0; 0 Seitenfehler |
| 16:31:40–16:31:48 | Gast, nur GET | alle Seiten HTTP 503 mit der Vorlage `offline`: **Die Zielseite ist wieder im Wartungsmodus** (s. u.) |
| 16:32:31–16:33:09 | Administrator, nur GET (1440 px und iPhone 13, ACP) | Erster Aufruf der Berufe: 200 mit dem Hinweis „Noch keine Berufsdaten …“. Während dieser Aufrufe lief der Armory-Cronjob über die Hintergrund-Warteschlange des Core (Zeitpunkt des letzten Abrufs 16:32:50); danach Berufe 30 Zeilen mit 30 Balken, nur deutsche Namen (11 Berufe), 14 Haupt- und 16 Nebenberufe, Fertigkeit absteigend, Filter Hauptberuf 14 Zeilen. Roster 8 Zeilen, 8 Stufenbalken mit Breite = Stufe ÷ 60. Box „Aufstiege“ auf Dashboard und Roster mit 1 echten Eintrag („Stufe 51 → 52“, 16:32:41, derselbe Aufstieg wie auf der Testinstanz), Klassensymbol geladen. Armory: 8 Seiten mit Berufen, 7 deutsch, 1 noch englisch. ACP: Option „Höchststufe“ 60 (Grenzen 1/255), Box in der Box-Liste. 0 Skript- und HTTP-Fehler, keine fremden Hosts, **0 POST nach der Anmeldung** im ACP |
| 16:48:50–16:49:30 | Administrator, nur GET (Nachprüfung) | alle 8 Armory-Seiten mit deutschen Berufsnamen; Berufe 34 Zeilen für alle 8 Charaktere |

**Wartungsmodus:** Laut `docs/guild-forum-structure.md` war er seit 13:36:58 UTC aus (Anordnung des Inhabers in einer
anderen Sitzung). Um 16:31 war er wieder an; wer ihn eingeschaltet hat, ist im Repository nicht festgehalten. Die
Paketinstallation des Core schaltet ihn nicht ein (`PackageInstallationDispatcher`, 6.2.9: `offline` wird nur bei der
Entwickler-Einrichtung gesetzt, und zwar auf 0). Nicht geändert. Gäste sehen Berufe, Roster und Box erst, wenn er
aus ist. Die Cronjobs liefen bei dieser Prüfung trotzdem, weil die Aufrufe eines angemeldeten Administrators die
Hintergrund-Warteschlange anstoßen.

**Entscheidung des Inhabers (2026-12-11):** „Wartungsmodus bleibt an“. Folge: Berufe und Aufstiege werden nur
aufgefrischt, wenn ein angemeldeter Administrator Seiten aufruft (Hintergrund-Warteschlange des Core). **Überholt:**
Bei 0.12.0 war der Wartungsmodus aus; laut Inhaber gewollt (2026-12-12, s. „0.12.0 auf der Zielseite“).

## 0.10.0 auf der Testinstanz (2026-12-11)

Freigabe: „Ja“ auf die Frage nach Installation und lesender Prüfung (2026-12-11). Archiv aus dem CI-Lauf 48808194627
(Commit `a04ca19`), SHA-256 `c19f7f27…` = lokal getesteter Build (125 863 Byte). Konto `claude_test`,
`LO_POST_GAP_MS=20000`. Ausgegeben wurden nur Zählwerte, keine Charakternamen.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 15:19:31–15:22:24 | `install-package.cjs` (Paket 18: 0.9.0 → 0.10.0) | 8 POST (Anmeldung, Hochladen, 6 Installationsschritte) mit HTTP 200, `step=success`; Paketliste 0.10.0; 0 Seitenfehler |
| 15:22:58–15:23:13 | Gast, nur GET (1440 px und iPhone 13) | Berufe 200, Spalten Beruf, Name, Fertigkeit, Art, Spieler; 21 Zeilen mit 21 Balken, nur deutsche Namen (10 Berufe), 10 Haupt- und 11 Nebenberufe, Fertigkeit absteigend; Filter Hauptberuf 10 Zeilen. Der Armory-Cronjob war nach dem Update schon gelaufen (nicht von mir ausgelöst). Roster 200, 7 Zeilen, 7 Stufenbalken, Breite je Zeile = Stufe ÷ 60 abgerundet; Menüpunkt „Berufe“ vorhanden. Box „Aufstiege“ auf Dashboard und Roster mit 1 echten Eintrag („Stufe 51 → 52“), Klassensymbol geladen. Armory: 7 Seiten mit Berufen, 5 deutsch, 2 noch englisch (Stand von vor dem Update). Keine Überbreite, 0 Skript- und HTTP-Fehler, keine fremden Hosts |
| 15:23:43–15:23:47 | `claude_test`, nach der Anmeldung nur GET | ACP-Option „Höchststufe“ (Kategorie `option/101/`) mit Wert 60, Grenzen 1/255; Box „Aufstiege“ in der Box-Liste des ACP; **0 POST nach der Anmeldung**. Bewerbungsliste 200 mit 0 Bewerbungen für dieses Konto, daher keine Bewerbungs-Armory prüfbar |
| 15:39:22–15:39:48 | Gast, nur GET (Nachprüfung nach dem nächsten Armory-Lauf) | alle 7 Armory-Seiten mit deutschen Berufsnamen, 0 englische; Berufe 29 Zeilen, 29 Balken; übrige Werte wie oben; 0 Fehler |

Die POST-Anfragen als Gast gehen an `BackgroundQueuePerform` (Core, wie unter 0.9.0 beschrieben).

**Auf der Testinstanz nicht prüfbar:** die Armory einer Bewerbung mit gespeichertem Stand (das Konto sieht keine
Bewerbung); eine Änderung der Höchststufe im ACP (wäre ein Schreibvorgang; lokal geprüft, 8/8).

**Abnahme:** am 2026-12-11 vom Inhaber („Freigegeben“ auf die Bitte, Seite „Berufe“, Stufenbalken und Box auf der
Testinstanz abzunehmen). Danach PR; Installation auf der Zielseite nur mit eigener Freigabe.

## 0.9.0 auf der Zielseite (2026-12-11)

Freigabe: „Roster 0.9.0 und Bewerbungen 0.2.3 auf der Zielseite installieren“ (2026-12-11). Update auf
`https://lootandorder.de` mit `scripts/testenv/install-package.cjs`, Anmeldung `lao_bot`, `LO_POST_GAP_MS=20000`.
Archiv aus `releases/roster/0.9.0/` (Release nach PR #13), SHA-256 gegen `SHA256SUMS` geprüft (`1b4d36fc…`, gleich dem
auf der Testinstanz installierten Archiv). Vorher (nur lesend, 11:44 UTC): Paket 13 Roster 0.8.4, Paket 14 Bewerbungen
0.2.2.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 11:44:46–11:47:18 | Update Paket 13: 0.8.4 → 0.9.0 | 8 POST (Anmeldung, Hochladen, 6 Installationsschritte; alle protokollierten Antworten HTTP 200); `step=success`; Paketliste danach 0.9.0; keine Seitenfehler |
| 11:47:42–11:49:54 | danach Bewerbungen 0.2.3 (`docs/applications-package.md` „0.2.3 auf der Zielseite“) | `step=success` |
| 11:50–11:53 | Gast, nur GET | Roster 503: Wartungsmodus wie zuvor, nicht ausgeschaltet |
| 11:50–11:53 | Administrator, nur GET (zwei Läufe) | Gilden-Roster 200 mit den Spalten Name, Stufe, Klasse, Volk, **Rolle**, Rang, Spieler; 8 Zeilen; **16 Platzhalter, 0 Klassen- und Volks-Symbole** (s. u.); Rollenspalte leer (noch keine Rolle gesetzt); alle 8 Armory-Seiten 200 mit 2 Platzhaltern im Kopf, 0 kaputte Bilder; Rollen-PNG `tank/healer/damage-32/64` je 200, Größen byte-gleich mit dem Paket; „Meine Charaktere“ von `lao_bot` 200 mit 0 Charakteren (keine Bearbeitungsseite prüfbar); 0 Skriptfehler, 0 HTTP-Fehler; einzige fremde Anfrage `newsfeed.woltlab.com` (ACP-Dashboard des Core) |

POST nach der Anmeldung: im ersten Lauf einer, `/background-queue-perform/` ohne Inhalt (Hintergrund-Warteschlange des
Core bei Seitenaufrufen, s. „0.9.0 auf der Testinstanz“), im zweiten Lauf keiner.

**Befund: Im Wartungsmodus laufen keine Cronjobs.** Laut ACP-Cronjob-Liste (11:53 UTC, nur lesen) liefen alle vier
Loot-&-Order-Cronjobs (Gildenabgleich, Charakterdaten, Armory, Bewerbungen) zuletzt um 09:36:05 UTC, also in der Minute,
in der der Wartungsmodus für die Gastprüfung kurz aus war (`docs/applications-package.md` „0.2.2 auf der Zielseite“).
Die nächsten Läufe (ab 09:45 UTC) sind seither überfällig. Ursache im Core 6.2.9: `lib/bootstrap/com.woltlab.wcf.php`
setzt `executeCronjobs` nur, wenn `!OFFLINE`; nur dann stößt das Frontend fällige Cronjobs an. Ein Cronjob auf dem Server,
der `CronjobPerformAction` aufruft, ist nicht zu erkennen (keine Läufe seit 09:36). Folge, solange der Wartungsmodus
an ist: kein Gildenabgleich, keine Auffrischung von Charakterdaten und Armory, keine Löschfristen der Bewerbungen und,
neu mit 0.9.0, kein Abruf der Klassen- und Volks-Symbole; daher die Platzhalter. Nicht geändert: Der Wartungsmodus
bleibt an, bis der Inhaber anders entscheidet.

### Gildenabgleich bei kurz abgeschaltetem Wartungsmodus (2026-12-11)

Freigabe: „Ja, kurz ausschalten für den Gildenabgleich, danach wieder einschalten“ (2026-12-11). Mit
`scripts/testenv/set-offline-mode.cjs`, Anmeldung `lao_bot`, `LO_POST_GAP_MS=20000`.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 13:09:55 | Wartungsmodus aus | neu geladen und nachgelesen: 0; Startseite als Gast 200 |
| 13:10:05 | überfällige Cronjobs, vom Core beim Gastaufruf angestoßen | laut ACP-Cronjob-Liste alle vier Loot-&-Order-Cronjobs um 13:10:05 gelaufen; Protokoll Gildenabgleich „Erfolgreich“ |
| 13:10:10 | Gast, nur GET: Gilden-Roster | 200; 15 Klassen- und Volks-Symbole, 1 Platzhalter (Volk 96, kein bekanntes Symbol) |
| 13:10:32 | Wartungsmodus wieder an | neu geladen und nachgelesen: 1; Startseite als Gast 503 |
| 13:11–13:13 | Administrator, nur GET (zwei Läufe) | Gast weiter 503; Roster 8 Zeilen, 15 Symbole (`class-2/3/5/8/11`, `race-5/6/8`) + 1 Platzhalter, 0 kaputte Bilder; alle 8 Armory-Seiten 200 mit Symbolen im Kopf (7× zwei Symbole, 1× Symbol + Platzhalter); 0 Skriptfehler, 0 HTTP-Fehler |

Der Wartungsmodus war 37 s aus (13:09:55–13:10:32). Gespeichert wurde nur die Option `offline`. Nebenbefund: Auf der
Zielseite ist inzwischen bei einem Charakter eine Rolle gesetzt (nicht von mir); Roster und Armory-Kopf zeigen dafür je
1 Rollen-Symbol. Damit ist die Anzeige der Rolle auf der Zielseite belegt. Im zweiten Administratorlauf gab es einen
POST `/background-queue-perform/` ohne Inhalt (Core, s. o.). Solange der Wartungsmodus an ist, laufen die Cronjobs
weiterhin nicht (Befund oben); die nächsten Läufe sind wieder überfällig.

**Wartungsmodus seit 2026-12-11, 13:36:58 UTC aus** (Auftrag des Inhabers; `docs/guild-forum-structure.md`, Abschnitt
„Wartungsmodus aus und Prüfung als Gast“). Laut ACP-Cronjob-Liste (13:40 UTC, nur lesen) liefen „Armory“ und
„Charakterdaten“ um 13:37:07 UTC; „Gildenabgleich“ und „Bewerbungen“ waren zu dem Zeitpunkt noch nicht wieder fällig
(nächste Läufe 14:11 bzw. 13:48 UTC). Ob sie zu diesen Zeiten laufen, ist nicht geprüft.

**Nicht geprüft auf der Zielseite:** Bearbeiten von Spezialisierung und Rolle selbst (`lao_bot` hat keine Charaktere).

## 0.9.0 auf der Testinstanz (2026-12-11)

Freigabe: „Ja, auf der Testinstanz installieren“ (2026-12-11). Archiv aus dem CI-Lauf 48771013278 (Commit `40dcab2`),
SHA-256 `1b4d36fc…` = lokal getesteter Build (117 082 Byte). Konto `claude_test`, `LO_POST_GAP_MS=20000`. Der erste
CI-Lauf für `82a9471` (48770655698) war rot: Die Prüfsumme von `docs/asset-manifest.md` in `SHA256SUMS` war nach dem
Nachtrag der Rollen-Symbole nicht erneuert; mit `40dcab2` korrigiert, Lauf grün.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 11:15:07–11:17:40 | `install-package.cjs` (Paket 18: 0.8.4 → 0.9.0) | 8 POST (Anmeldung, Hochladen, 6 Installationsschritte) mit HTTP 200, `step=success`; Paketliste 0.9.0; 0 Seitenfehler |
| 11:18:04–11:20:17 | danach Bewerbungen 0.2.3 (s. `docs/applications-package.md`) | `step=success` |
| 11:20:32 | Gildenabgleich (Cronjob, nicht von mir ausgelöst; ACP-Cronjob-Protokoll Eintrag 2656 „Erfolgreich“) | neues Symbol `class-5` mit Zeitstempel 11:20:32 gespeichert; die übrigen 7 Symbole stammen von 07:19:48 und wurden nicht neu geholt (fehlende oder veraltete Symbole werden ergänzt) |
| 11:21–11:24 | Gast, nur GET (Hauptprüfung 11:21:01–11:21:32, danach Nachprüfungen) | Gilden-Roster 200, Spalten Name, Stufe, Klasse, Volk, **Rolle**, Rang, Spieler; 8 Zeilen, 15 Klassen-/Volkssymbole geladen, 1 Platzhalter (Volk 96 „Himmelsgeborener der Windformer“, kein bekanntes Symbol, wie lokal), 0 kaputte Bilder; Rollenspalte leer, weil noch niemand eine Rolle eingetragen hat; Filter-URL `filters[role]=healer` 0 Zeilen, `=none` 8 Zeilen; alle 8 Armory-Seiten 200 mit Symbolen im Kopf (7× zwei Symbole, 1× Symbol + Platzhalter), beide Einträge mit `lootAndOrderGameIconText`; Rollen-PNGs `tank/healer/damage-32/64` je 200, Größen byte-gleich mit den Dateien im Paket (2 384–7 454 Byte); Bearbeitungsseite 403; iPhone 13: Seite ohne waagrechtes Scrollen, Tabelle scrollt in ihrem Container (Core); 0 Skriptfehler, außer Blizzard-Bilddiensten (nicht gezählt) 0 Anfragen an fremde Hosts |
| 11:21; 11:22–11:24 ACP-Cronjob-Protokoll | `claude_test`, nur GET | Roster 200; „Meine Charaktere“ 200 mit 0 Charakteren (Konto ohne Battle.net-Verknüpfung), daher keine eigene Bearbeitungsseite; fremder Charakter 404 (gewollt, wie lokal); **0 POST nach der Anmeldung** |

Die zwei POST-Anfragen als Gast gehen an `BackgroundQueuePerform` mit leerem Inhalt; sie kommen aus dem Core
(`BootstrapFrontend.setup({ backgroundQueue: … })` in `headIncludeJavaScript.tpl`), nicht aus den Paketen. Im ACP lädt
das Dashboard des Core `newsfeed.woltlab.com`.

**Auf der Testinstanz nicht prüfbar** ohne Schreibzugriff oder fremdes Konto: das Bearbeiten und Speichern von
Spezialisierung und Rolle und deren Anzeige im Roster und im Armory-Kopf. Dazu braucht es ein Konto mit verknüpften
Charakteren (z. B. das des Inhabers). Lokal ist das mit Tests belegt (Bearbeitung 27/27, Roster/Armory 30/30).

## 0.8.4 auf der Zielseite (2026-12-11)

Freigabe: „Roster 0.8.4 und Bewerbungen 0.2.2 auf der Zielseite installieren“ (2026-12-11). Update auf
`https://lootandorder.de` mit `scripts/testenv/install-package.cjs`, Anmeldung `lao_bot`, `LO_POST_GAP_MS=20000`.
Archiv aus `releases/roster/0.8.4/`, SHA-256 gegen `SHA256SUMS` geprüft (`612deb09…`). Vorher (nur lesend, 09:08 UTC):
Paket 13 Roster 0.8.2, Paket 14 Bewerbungen 0.1.2.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 09:09:00–09:11:11 | Update Paket 13: 0.8.2 → 0.8.4 (direkt, ohne 0.8.3) | 7 POST (Anmeldung, Hochladen, 5 Installationsschritte; alle protokollierten Antworten HTTP 200); `step=success`; Paketliste danach 0.8.4; keine Seitenfehler |
| 09:17 | Administrator, nur GET (die Zielseite ist im Wartungsmodus, Gäste bekommen HTTP 503 mit der Vorlage `offline`) | Gilden-Roster 200 mit 8 Armory-Verweisen; zwei Armory-Seiten 200: 19 Slots mit 18/18 Bildern bzw. 20 Slots mit 14/14 Bildern (20 Slots s. „0.8.3 auf der Testinstanz“); 0 Skriptfehler, 0 HTTP-5xx; einzige fremde Anfrage `newsfeed.woltlab.com` (ACP-Dashboard des Core) |
| 09:17 | ACP-Cronjobs (nur lesen) | 3 Roster-Cronjobs vorhanden (Armory alle 15 Minuten, Charakterdaten stündlich zur Minute 35, Gildenabgleich stündlich zur Minute 11) |
| 09:36 | Gast, nur GET, bei kurz abgeschaltetem Wartungsmodus (`docs/applications-package.md` „0.2.2 auf der Zielseite“) | Gilden-Roster 200 mit 8 Armory-Verweisen; zwei Armory-Seiten 200 mit 19 Slots und 18/18 Bildern bzw. 20 Slots und 14/14 Bildern; 0 Skriptfehler, 0 HTTP-5xx, 0 fremde Hosts |

Damit ist das direkte Update 0.8.2 → 0.8.4 belegt (im PR #11 noch als ungetestet genannt). Nicht geprüft: Klassen- und
Volks-Symbole (werden erst beim Aufruf des Bewerbungsformulars nach der Battle.net-Anmeldung geholt).

## 0.8.4 auf der Testinstanz (2026-12-11)

Freigabe: „Ja“ (2026-12-11) auf die Frage, Roster 0.8.4 und danach Bewerbungen 0.2.1 auf der Testinstanz zu
installieren. Archiv aus dem CI-Lauf 48731606409 (Commit `e886cc9`), SHA-256 `612deb09…` = lokaler Build. Konto
`claude_test`, `LO_POST_GAP_MS=20000`.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 07:04:44–07:06:59 | `install-package.cjs` (Paket 18: 0.8.3 → 0.8.4) | 7 POST (Anmeldung, Hochladen, 5 Installationsschritte) ohne Fehler, `step=success`, keine Seitenfehler |
| 07:10 | Gast, nur GET: alle 8 Namen im Gilden-Roster und der Name in der Box „Main-Charakter“ angeklickt (nach der Installation von Bewerbungen 0.2.1) | Ergebnis gleich wie unter 0.8.3: je 19 Slots (einmal 20, s. „0.8.3 auf der Testinstanz“), alle Bilder geladen, 3 Bereiche, Tooltip öffnet; 0 Skriptfehler, 0 HTTP-5xx, 0 fremde Hosts |
| 07:10 | Symbole `class-1`, `race-2` (GET) | 404 – erwartet: Die Symbole werden erst beim ersten Aufruf des Bewerbungsformulars mit einer Charakterauswahl über die API geholt |

## 0.8.3 auf der Testinstanz (2026-12-10)

Freigabe: „Ja“ (2026-12-10) auf die Frage, Roster 0.8.3 und danach Bewerbungen 0.2.0 auf der Testinstanz zu
installieren. Archiv aus dem CI-Lauf 48654044066 (Commit `0b1cfb1`), SHA-256 `a5be8873…` = lokaler Build.
Konto `claude_test`, `LO_POST_GAP_MS=20000`.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 21:48:43–21:50:57 | `install-package.cjs` (Paket 18: 0.8.2 → 0.8.3) | 7 POST (Anmeldung, Hochladen, 5 Installationsschritte) ohne Fehler, `step=success`, keine Seitenfehler |
| 21:51 | Gast, nur GET: alle 8 Namen im Gilden-Roster angeklickt, Name in der Box „Main-Charakter“ (Profil von Konto 1) angeklickt | jede Armory geöffnet: 19 Slots (einmal 20, s. u.), alle Bilder geladen (17/17 … 8/8), 3 Bereiche (Werte, Talente, Berufe), Tooltip-Dialog öffnet; 0 Skriptfehler, 0 HTTP-5xx, 0 Anfragen an fremde Hosts |
| 21:55 | dieselbe Prüfung nach der Installation von Bewerbungen 0.2.0 | Ergebnis gleich |

20 Slots bei einem Charakter: `ArmoryData::layout()` hängt Gegenstands-Slots, die nicht zu den 19 Standard-Slots
gehören, unten an (seit 0.8.0; `ArmoryData` in 0.8.3 unverändert, die alte Seite nutzte dieselbe Logik). Kein
Vorher-Abbild auf der Testinstanz; die Gleichheit vor/nach dem Update ist lokal belegt („Tests 0.8.3“).

## 0.8.2 auf der Testinstanz (2026-12-10)

Freigabe: „Ja, 0.8.2 auf der Testinstanz installieren“. Update von Paket 18 wie bei 0.8.1, bis 12:52:12 UTC, alle
Schritte HTTP 200 bis `step=success`, Paketliste danach 0.8.2, keine Seitenfehler. Archiv gleich dem CI-Build
(SHA-256 `e02dd370…4eba`, Lauf auf `22b8662`).

Danach geprüft (lesend; die Seitenaufrufe lösen wie bei jedem Besucher Cronjobs und gegebenenfalls Abrufe aus):
- **ACP-Übersicht HTTP 200**; Abschnitt „Aktualisierung der Charakterdaten“ mit der zuvor fehlerhaften Zeile
  („0 Armory-Einträge (Daten und Bilder) älter als 30 Tage gelöscht“). Keine neuen Einträge im Fehlerprotokoll (weiter
  nur die 2 von 0.8.1).
- Abschnitt „Armory im Hintergrund“ um 12:52 UTC: „noch nie“, 13 Charaktere offen (8 Gildenmitglieder mit dem Stand von
  11:57 UTC aus dem Test von 0.8.0, 5 weitere des verknüpften Kontos, die dort nicht aufgerufen wurden).
- **Erster Lauf des Armory-Cronjobs:** ausgelöst durch einen Aufruf der Startseite um 13:00:24 UTC; Cronjob-Protokoll
  „Erfolgreich“. Ergebnis: 10 abgefragt, 6 aktualisiert, 4 nicht gefunden oder mit anderer ID; danach 7 offen.
- Die 4 nicht gefundenen sind Charaktere des verknüpften Kontos außerhalb der Gilde mit Stufe 1, 3, 3 und 8. Ihre
  Armory-Seite zeigt „Für diesen Charakter liefert Blizzard derzeit kein Profil.“ Ein fünfter Charakter außerhalb der
  Gilde (Stufe 26) hat eine vollständige Armory. Warum Blizzard für die vier kein Profil liefert, ist **nicht belegt**
  (eine Stufengrenze wäre eine Vermutung). Der Cronjob versucht sie erst nach 6 Stunden erneut. Die Zahl „offen“
  zählt sie weiter mit, weil sie Wartezeiten nicht berücksichtigt.
- Alle 13 Armory-Seiten als `claude_test` HTTP 200; 9 mit Ausrüstung, 4 mit dem genannten Hinweis.
- **Zweiter Lauf** (Startseite aufgerufen um 13:15:37 UTC, Cronjob-Protokoll „Erfolgreich“): 3 abgefragt,
  3 aktualisiert, 0 nicht gefunden. Erneuert wurden die 3 Gildenmitglieder, die im ersten Lauf über der Obergrenze von
  10 lagen; die 4 nicht gefundenen wurden wegen der Wartezeit von 6 Stunden übersprungen. Danach 4 offen (genau diese).

## 0.8.1 auf der Testinstanz (2026-12-10)

Freigabe: „Ja, 0.8.1 auf der Testinstanz installieren“. Update von Paket 18 mit `scripts/testenv/install-package.cjs`,
Anmeldung `claude_test`, `LO_POST_GAP_MS=20000`: 12:37:52–12:39:51 UTC, alle Schritte HTTP 200 bis `step=success`,
Paketliste danach 0.8.1, keine Seitenfehler. Archiv gleich dem CI-Build (SHA-256 `b8086db1…5c7e`, Lauf auf `ff14bba`).

Danach nur lesend geprüft:
- Cronjob-Liste: neuer Cronjob 32, `*/15 * * * *`, Beschreibung „Frischt Armory-Daten älter als 45 Minuten im
  Hintergrund auf“. Im Cronjob-Protokoll um 12:45 UTC noch kein Lauf (der Core startet Cronjobs erst beim nächsten
  Seitenaufruf nach dem fälligen Zeitpunkt).
- Alle 8 Armory-Seiten HTTP 200 (1,3–1,6 s bis „networkidle“ über das Internet), alle Plätze mit Itemnamen, alle Bilder
  geladen, keine Hinweise; Tooltip und Dialog; bei 1440 und 390 px nichts außerhalb; Gast: Gildenmitglied 200,
  unbekannte ID 404; 0 fremde Hosts, keine Antwort ≥ 400, keine Konsolenfehler.
- **Fehler: ACP-Übersicht „Charaktere (Loot & Order)“ HTTP 500**, Fehlerprotokoll: `Undefined array key "expireDays"`
  (2 Einträge, beide von diesen Aufrufen). Ursache seit **0.8.0**: Die Zeile „Armory-Einträge … älter als
  {#$expireDays} Tage gelöscht“ wird nur gezeigt, wenn der Status des Profil-Cronjobs das Feld `armoryExpired` enthält,
  also nach dem ersten stündlichen Lauf unter 0.8.0. Der Aufruf übergab `expireDays` nicht. Lokal lief der
  Profil-Cronjob nie („noch nie“), deshalb fiel es in keinem Test auf; nach der Installation von 0.8.0 wurde die
  ACP-Übersicht auf der Testinstanz nicht aufgerufen. Nach 0.8.2 zeigt die Übersicht den letzten Profil-Lauf mit
  etwa 11:56 UTC, also kurz nach der Installation von 0.8.0 (11:56:56 UTC); seitdem dürfte die Seite den Fehler
  geliefert haben. Korrektur in 0.8.2.

### 0.36.0 auf der Zielseite (2026-12-30)

Freigabe des Inhabers: „Ja, auf lootandorder.de installieren und Karten hochladen“ nach dem Merge von PR #105. Veröffentlichtes Archiv `f5930f28…` gleich dem auf der Testinstanz abgenommenen. Vorher keine eigene Sicherung
angelegt; das Skript kann das nicht. Keine Option und keine Rechte geändert.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 09:48:51–09:51:10 | Roster 0.35.1 → 0.36.0 (Paket 13) | `step=success`, 0 Seitenfehler |
| 09:51:48–09:53:27 | Karten im ACP hochgeladen, fünf ZIP-Dateien (Server: 16 MB je Datei, 8 MB auf einmal) | 54 von 54 Karten, keine abgelehnt |
| danach | alle Quest-Tooltips der Gildenhalle und der Guides | 48 verschiedene Quests, alle mit Karte, 62 Ausschnitte, 83 Links; die 19 verwendeten Kartenbilder laden |
| danach | Gast | keine Karte, Bildadresse 403, Links vorhanden |
| danach | Gildenhalle und Schlafsack-Guide, 1440 und 390 px | keine Skriptfehler, kein seitliches Scrollen; Fehlerprotokoll ohne neuen Eintrag |

### 0.35.1 auf der Zielseite (2026-12-29)

Freigabe des Inhabers: „Ja“ zur Installation nach dem Merge von PR #103. Veröffentlichtes Archiv `e6d730cf…` gleich dem auf der Testinstanz abgenommenen. Vorher keine eigene Sicherung angelegt; das Skript
kann das nicht. Keine Option und keine Rechte geändert.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 20:46:39–20:49:10 | Roster 0.34.1 → 0.35.1 (Paket 13) | `step=success`, 0 Seitenfehler |
| 20:50 | vor dem ersten Abruf | Orte bei 47 von 137 Quests in Beiträgen und bei Charakteren (nur die Handliste) |
| bis 21:01 | erster Abruf bei ForeverDB.net durch den Cronjob | erfolgreich, Orte bei 137 von 137, im Verzeichnis 5 487 von 6 813 |
| 21:02 | alle Quest-Tooltips der Gildenhalle und der Guides | 48 verschiedene Quests, Inhalt und Herkunft gleich der Testinstanz: 47 nennen ForeverDB.net, 79976 „von Hand gepflegt“ |
| 21:02 | 24 Seitenaufrufe als Administrator und Gast, 1440 und 390 px | keine Skriptfehler, keine kaputten Bilder, kein seitliches Scrollen |

Fehlerprotokoll: nur der bekannte Eintrag vom 24.12. Nicht geprüft: die Orte im Spiel, ein Mitgliedskonto auf der Zielseite, Safari und Firefox.

### 0.34.1 auf der Zielseite (2026-12-29)

Freigabe des Inhabers: „Ja“ zur Installation nach dem Merge von PR #101. Veröffentlichtes Archiv `63e00646…` gleich dem auf der Testinstanz abgenommenen. Vorher keine eigene Sicherung angelegt; das Skript
kann das nicht. Keine Option und keine Rechte geändert.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 17:38:19–17:40:22 | Roster 0.33.0 → 0.34.1 (Paket 13) | `step=success`, 0 Seitenfehler |
| 17:41 | Quest-Gefährten | dieselben 23 Quests wie auf der Testinstanz, 23 von 23 mit den eingetragenen Orten |
| 17:41 | vier Guides als Gast, 1440 und 390 px | 31 von 31 Prüfungen |
| 17:41 | 24 Seitenaufrufe als Administrator und Gast, 1440 und 390 px | keine Skriptfehler, keine kaputten Bilder, kein seitliches Scrollen; Gäste in der Gildenhalle wie vorgesehen 403, Artikel 6 (nur Testinstanz) erwartet 404 |

Fehlerprotokoll: nur der bekannte Eintrag vom 24.12. Nicht geprüft: die Orte im Spiel, ein Mitgliedskonto auf der Zielseite, Safari und Firefox.

### 0.34.1 auf der Testinstanz (2026-12-29)

Freigabe des Inhabers: „Installiere Roster 0.34.1 nach grüner CI auf der Testinstanz“. CI zu `3b8bc4b` grün, Prüfsumme des Archivs in den CI-Protokollen gleich.

| Zeit (UTC) | Schritt | Ergebnis |
|---|---|---|
| 16:53:49–16:55:53 | Roster 0.34.0 → 0.34.1 (Paket 18) | `step=success`, 0 Seitenfehler |

Nachprüfung, nur lesend: Quest-Gefährten 23 von 23 Quests mit genau den eingetragenen Orten; Guides als Gast 31 von 31 Prüfungen; Dashboard, Gildenhalle, Quest-Gefährten, Werkbank, Artikel und Guide mit 1440
und 390 px ohne Skriptfehler, seitliches Scrollen oder fehlende Bilder (Gäste sehen die Gildenhalle wie vorgesehen nicht, HTTP 403); Fehlerprotokoll leer.

## Versionshinweise 0.39.0 (2026-12-30)

Auftrag des Inhabers: „Jetzt ist noch die Raid Bereitschaft offen.“ Plan `docs/raid-readiness-plan.md`, freigegeben mit allen Empfehlungen („Plan freigegeben mit deinen Empfehlungen, baue Roster 0.39.0“). Dies ist Etappe 1; Etappe 2 bringt die
Angaben in die Raid-Termine. Die Farben auf dem Pergament bringt Stil 1.1.12; ohne ihn gelten die Farben des Cores.

- **Neuer Reiter „Raid“ in der Gildenhalle** und eine Kachel im Überblick. „Einstimmung für Onyxias Hort“: je Charakter ab Stufe 55 Fortschritt über 15 Quests in vier Etappen und der nächste Schritt als Questlink. „Gemeinsam weiter“: Schritte, die
  mindestens zwei verschiedenen Spielern als Nächstes bevorstehen. Hat noch niemand Stufe 55, stehen dort die drei höchsten Charaktere.
- **Tafel „Ausrüstung“** auf dem Reiter, nur mit `user.lootandorder.canManageRaidRoster`: Verzauberungen (Brust, Beine, Hände, Füße, Handgelenke, Umhang, Waffe, mit Schild acht), leere Plätze, Haltbarkeit („Reparieren“ unter 50 % oder bei einem
  Teil mit 0), Feuerresistenz als Zahl, letzter Login; nach mehr als sieben Tagen „veraltet“. Es sind Hinweise, nichts wird gesperrt.
- **Block „Raid-Vorbereitung“ auf der Armory-Seite,** nur Gilde ab Stufe 55: Checkliste für Mitglieder mit `canViewGuildHall`, Ausrüstung nur für den Besitzer und die Raidleitung. Kopf, Schultern, Hals, Distanzwaffe (Krieger, Jäger, Schurke) und eine
  Waffe in der Schildhand erscheinen nur als „zusätzlich möglich“. Kein neues Recht. Bewerbungen zeigen den Block nicht.
- **Auswertung:** Ein späterer Schritt schließt die früheren ein; Scryer, Somnus und Chronalis gehen in beliebiger Reihenfolge. Eingestimmt ist auch, wer das Drachenfeueramulett trägt.
- **Schalter:** „Quests und Einstimmung in der Gildenhalle zeigen“ (bisher nur Quests). Ausschalten löscht den Fortschritt sofort und beendet den Abruf; Besitzer und Raidleitung sehen „keine Angabe“, alle anderen den Charakter hier nicht.
- **Abruf:** eine weitere Anfrage (`/quests/completed`) je Charakter der Gilde ab Stufe 55 nach einem neuen Login; nach der letzten Quest keine mehr. Gespeichert werden nur die 16 Nummern der Reihe. Haltbarkeit und Verzauberungen stehen in der schon
  abgerufenen Ausrüstung; bis zum nächsten Abruf der Armory steht dort „keine Angabe“.
- **Datenbank:** neue Tabelle `wcf1_lootandorder_character_attunement`, zwei Spalten in `…_character_activity`. Löschung nach 30 Tagen ohne Bestätigung und mit dem Charakter; im Datenexport enthalten.
- **Datenschutz:** Satz aus dem Plan am 2026-12-30 auf der Zielseite eingefügt, dazu die englische Fassung (siehe „Zielseite“).
- **Abweichungen vom Entwurf:** Die drei Schädel-Quests stehen einzeln da, weil es drei Quests mit eigenem Tooltip sind. Statt „Stand“ heißt die Spalte „Letzter Login“: Die Schnittstelle nennt den Login, nicht das Ausloggen. Bei „Reparieren“ steht
  das am stärksten beschädigte Teil dabei.
- **Geprüft (lokal, WoltLab 6.2.9):** Bau, PHPStan und Lint ohne Fehler. `raid-readiness` 56 Prüfungen (neu, Logik), `guild-hall` 134 (vorher 108; neu: Abruf erst ab Stufe 55, HTTP 500 und 404, Schalter, Export, ehemalige Mitglieder, Löschfrist, kein Abruf nach der
  letzten Quest), `raid-readiness-browser` 178 (neu: 390 bis 1920 px in beiden Stilen, Gast, Mitglied, Besitzer, Raidleitung, Leerzustand, Einklappen, Tastatur, axe, Texte mindestens 4,5 : 1 zum Pergament, Schalter), je 0 Fehler. Update
  0.38.0 → 0.39.0 im Installationsfenster: 396 Abrufe, 0 Fehler, Fehlerprotokoll leer. Alle 43 Prüfgruppen ohne Fehler;
  `raid-readiness-browser` fiel im Gesamtlauf zuerst durch, weil zwei parallele Aufrufe das CSS des Core-Stils gleichzeitig erzeugten (Core schreibt nicht atomar; 6 von 6 Durchgängen bei vier Aufrufen, 0 von 6 bei einem). Der Test ruft jeden Stil jetzt
  erst einmal einzeln auf, danach zweimal ohne Fehler. Das Paket ist unverändert.
- **Testinstanz** (Freigabe „Installiere beide nach grüner CI auf der Testinstanz“; CI-Lauf 52836319903 grün, Archive mit gleicher Prüfsumme), 2026-12-30: 21:10–21:12 UTC Stil 1.1.11 → 1.1.12, 21:12–21:15 UTC Roster 0.38.0 → 0.39.0, je
  `step=success`, Fehlerprotokoll leer. Danach nur lesend geprüft: Reiter, Überblick und eine Armory-Seite bei 390, 768, 1024, 1440 und 1920 px ohne seitliches Scrollen und Skriptfehler; Leerzustand mit den drei höchsten Charakteren, kein
  Block unter Stufe 55, Gäste erhalten HTTP 403. Die gefüllte Ansicht ist dort noch nicht zu sehen, weil niemand Stufe 55 hat. **Abgenommen** vom Inhaber am 2026-12-30.
- **Veröffentlicht** am 2026-12-30 (PR #112, Release-Commit `efcb14e`, Tag `roster-v0.39.0`, gleiche Prüfsumme).
- **Zielseite** (Freigabe „Ja“ auf die Frage nach Datenschutzsatz und Installation), 2026-12-30: 22:12 UTC Datenschutzsatz gespeichert, für Gäste in beiden Sprachen je einmal sichtbar, übriger Text und Links unverändert. 22:12–22:14 UTC Stil
  1.1.11 → 1.1.12, 22:15–22:17 UTC Roster 0.38.0 → 0.39.0, je `step=success`. Danach dieselbe Prüfung wie auf der Testinstanz ohne Fehler, auch hier nur der Leerzustand. Fehlerprotokoll: nur der bekannte Eintrag vom 2026-12-24
  (`LOOTANDORDER_WINTER_ENABLE`).
- **Nicht geprüft:** echte Einstimmungsdaten (der höchste Charakter der Gilde hat Stufe 53; alle Antworten dafür sind nachgebaut), Abruf durch das Paket bei Blizzard, Safari, Firefox. Offen, siehe Plan: ob „Blut und Donner“ (98325) Pflicht ist und ob
  Paladine, Schamanen und Druiden den Platz der Distanzwaffe immer als Relikt haben.

## Versionshinweise 0.38.0 (2026-12-30)

Auftrag des Inhabers: „Der Gilden Ruf macht je Charakter auf dessen Armory Seite Sinn.“ Plan `docs/roster-0.38.0-plan.md`, freigegeben mit allen Empfehlungen („Ja und ja“). Die Balkenfarben auf dem Pergament bringt Stil 1.1.11; ohne ihn
gelten die Farben des Cores.

- **Ruf auf der Armory-Seite,** ganz unten nach den Berufen: Name, Rufstufe, Balken und Punkte bis zur nächsten Stufe, in den Gruppen Horde, Steamwheedle-Kartell, Streitkräfte der Horde, Weitere Fraktionen und Verfeindet (alles unter
  Neutral). Vier Spalten, bis 1200 px zwei, bis 768 px eine; dort ist nur die erste Gruppe offen.
- **Sichtbar** nur mit dem Recht der Gildenhalle (`user.lootandorder.canViewGuildHall`) und nur bei Charakteren der Gilde. Alle anderen sehen die Seite wie bisher. Kein neues Recht. Bewerbungen zeigen keinen Ruf.
- **Schalter „Ruf auf der Armory-Seite zeigen“** je Charakter unter „Meine Charaktere“, Vorgabe an. Ausschalten löscht die Werte sofort und beendet den Abruf. Der Datenexport enthält Ruf und Schalter.
- **Abruf:** eine weitere Anfrage je Charakter der Gilde (`/reputations`) nach einem neuen Login, nach dem Update einmal ohne. Neutral mit 0 Punkten wird nicht gespeichert.
- **Datenbank:** neue Tabelle `wcf1_lootandorder_character_reputation`, zwei Spalten in `…_character_activity`, `hideReputation` in `…_character_to_user`. Löschung nach 30 Tagen ohne Bestätigung und mit dem Charakter.
- **Datenschutz:** Satz aus dem Plan am 2026-12-30 auf der Zielseite eingefügt, dazu die englische Fassung (siehe „Zielseite“).
- **Geprüft (lokal, WoltLab 6.2.9):** Bau, PHPStan und Lint ohne Fehler; `activity-data` 67. Auf einer Neuinstallation `reputation-browser` 199 Prüfungen (neu: 320 bis 1920 px in beiden Stilen, Gast, Mitglied ohne und mit Recht,
  Administrator, Einklappen, Tastatur, axe, alle acht Rufstufen, Schalter, Bewerbung; Balken mindestens 3 : 1 und Texte mindestens 4,5 : 1 zum Pergament) und `guild-hall` 108 (vorher 90; neu: Abruf nach dem Update, HTTP 500 und 404, Schalter,
  Export, ehemalige Mitglieder, Löschfrist), je 0 Fehler. Update 0.37.2 → 0.38.0 im Installationsfenster: 896 Abrufe, 0 Fehler, Fehlerprotokoll leer. Alle 42 Prüfgruppen
  lokal und in der CI (Lauf 52784830340) ohne Fehler.
- **Stand:** seit 2026-12-30 auf der Testinstanz (Freigabe „Installiere beide nach grüner CI auf der Testinstanz“; Archiv aus der CI, Prüfsumme gleich `4781f0d6…`), 16:17–16:20 UTC, `step=success`, danach Stil 1.1.11. Der Cronjob hatte den
  Ruf um 16:24 UTC für 7 von 7 Charakteren geholt; alle 64 angezeigten Werte gleich der API-Antwort vom selben Tag. 390, 768, 1024, 1440 und 1920 px ohne seitliches Scrollen und Skriptfehler, Gäste ohne Ruf, Fehlerprotokoll leer. Abgenommen am 2026-12-30 („Abgenommen, PR öffnen und bei grüner CI mergen“).
- **Veröffentlicht** am 2026-12-30 (PR #110, Release-Commit `42001c2`, Tag `roster-v0.38.0`, gleiche Prüfsumme).
- **Zielseite** (Freigabe „Ja, Satz einfügen und danach beide auf lootandorder.de installieren“), 2026-12-30: 16:52 UTC Satz zum Ruf in der Datenschutzerklärung, deutsch und englisch, übriger Text und 23 Verweise unverändert, als Gast in beiden
  Sprachen sichtbar. 16:53–16:55 UTC Stil 1.1.9 → 1.1.11, 16:55–16:58 UTC Roster 0.37.2 → 0.38.0, je `step=success`, 0 Seitenfehler. Beide Updates vorher lokal in dieser Reihenfolge ohne Fehler. Roster, Berufe, Rezepte, Werkbank, Gildenhalle
  und Startseite bei 390, 768, 1024, 1440 und 1920 px ohne seitliches Scrollen und Skriptfehler, Listen vollständig auf Pergament; Gäste ohne Ruf. Fehlerprotokoll: nur der bekannte Eintrag vom 2026-12-24 (`LOOTANDORDER_WINTER_ENABLE`).
  Ruf um 17:18 UTC bei 2 von 7 Charakteren geholt, um 17:48 UTC bei allen 7 (die übrigen waren erst 45 Minuten nach ihrem Abruf von 16:49 UTC fällig); alle 64 Werte gleich der API-Antwort vom selben Tag, Block bei allen fünf Breiten in Ordnung.
- **Nicht geprüft:** Schalter auf Test- und Zielseite (hätte dort Werte gelöscht), ein Mitgliedskonto auf beiden, Safari, Firefox. Ehrfürchtig, Feindselig und Unfreundlich nur mit nachgebauten Werten, in der Gilde kommen sie nicht vor.

## Versionshinweise 0.37.2 (2026-12-30)

Auftrag des Inhabers nach der Sichtung von 0.37.1: „Die Zahl auf den Buttons bitte noch als Badge darstellen, damit es sich besser auf dem Button absetzt und erkennbar ist. Das Badge muss sich farblich vom aktiven und nicht aktiven
Button abheben und erkennbar sein.“ Enthält 0.37.0 und 0.37.1, die nicht einzeln veröffentlicht werden. Keine neue Stil-Version nötig.

- **Badge an der Zone:** dunkel mit weißer Zahl wie die Nummern der Liste, auf dem ausgewählten roten Knopf golden mit dunkler Zahl wie die Abgabe auf der Karte.
- **Datenbank, Rechte, Einstellungen, Abrufe, Texte:** unverändert.
- **Geprüft (lokal, WoltLab 6.2.9):** `companion-map-browser` 263 Prüfungen, 0 Fehler, darunter je Breite und Stil der Kontrast des Badges zum Knopf (mindestens 3 : 1) und der Zahl darauf (mindestens 4,5 : 1). Update von 0.37.1 im
  Installationsfenster: 396 Abrufe, 0 Fehler. Alle Gruppen in der CI (Lauf 52749516677).
- **Stand:** seit 2026-12-30 auf der Testinstanz (Freigabe „Ja“; gleiche Prüfsumme `a38f034f…`), 12:56–12:59 UTC, `step=success`, 0 Seitenfehler. 23 von 23 Quests auf der Karte, 11 mit Zielort, Klassensymbol bei 38 von 38 Einträgen,
  Schlafsack-Guide mit 6 Karten, Gäste ohne Kartenbild; 1440 und 390 px ohne Skriptfehler und ohne seitliches Scrollen, Fehlerprotokoll leer. Abgenommen am 2026-12-30 („Abgenommen, PR öffnen und bei grüner CI mergen“).
- **Veröffentlicht** am 2026-12-30 (PR #107, Tag `roster-v0.37.2`, gleiche Prüfsumme).
- **Zielseite:** installiert am 2026-12-30 (Freigabe „Ja“), 0.36.0 → 0.37.2 in einem Schritt, 14:18–14:20 UTC, `step=success`, 0 Seitenfehler; dasselbe Update vorher lokal mit 477 Abrufen und 0 Fehlern. Artikel 5 „Guide: Gemütlicher Schlafsack“
  entsprach dem Stand `747db74`, ist auf den BBCode `karte` umgestellt und zurückgelesen, Bild von Station 3 (Medium 41) getauscht.
  Abruf der Orte um 14:30 UTC, danach 23 von 23 Quests auf der Karte, 11 mit Zielort, wie auf der Testinstanz. Guide mit Konto 6 Karten, Gäste ohne Kartenbild; 1440 und 390 px ohne Skriptfehler und ohne seitliches Scrollen.
  Fehlerprotokoll: nur der bekannte Eintrag vom 2026-12-24 (`LOOTANDORDER_WINTER_ENABLE`).

## Versionshinweise 0.37.1 (2026-12-30)

Auftrag des Inhabers nach der Sichtung von 0.37.0: „Zahl auf den Knopf soll nur gemeinsame quests zeigen. Und ein Hinweis dazu wie die Zahl zu verstehen ist. Zusatzlich sind bei den Quest Gefährten die eigentlichen Charakternamen
nicht gut zu erkennen […]. Ein Charakter sollte irgendwie sinnvoll gekennzeichnet sein, z.B. mit einem kleinen Symbol davor“. Enthält 0.37.0, das nicht einzeln veröffentlicht wird. Keine neue Stil-Version nötig.

- **Zahl an der Zone** zählt nur gemeinsame Quests (mindestens zwei Spieler); danach waren die Zonen schon vorher sortiert. Darunter steht ein Satz dazu. Zonen, in denen nur Mitstreiter gesucht werden, zeigen 0.
- **Charaktere** auf der Karte der Gefährten tragen wie in den Listen darunter das Klassensymbol. Ab dem siebten stehen sie hinter „Mehr“, statt nur gezählt zu werden.
- **Abruf der Orte:** Ändert ein Update die Auswertung der Dateien, ist der Abruf sofort fällig. In 0.37.0 fehlten die Zielorte danach bis zu 24 Stunden.
- **Datenbank, Rechte, Einstellungen, Abrufadressen:** unverändert.
- **Geprüft (lokal, WoltLab 6.2.9):** Bau, PHPStan und Lint ohne Fehler. Auf einer Neuinstallation: `companion-map-browser` 253, `quest-place-refresh` 76 und 32, `guild-hall` 90, `guild-hall-browser` 538, `quest-maps-browser` 1003,
  `quest-links-browser` 231, `roster-uninstall`, je 0 Fehler. Update von 0.37.0 im Installationsfenster: 354 Abrufe, 0 Fehler. Alle übrigen Gruppen in der CI (Lauf 52743904403).
- **Stand:** seit 2026-12-30 auf der Testinstanz (Freigabe „Ja“; gleiche Prüfsumme `5af5fea4…`), 12:17–12:20 UTC, `step=success`, 0 Seitenfehler. Zahl und Reihenfolge der Zonen passen zusammen, Klassensymbol bei 32 von 32 Einträgen, Guide
  und Gastansicht unverändert, 1440 und 390 px ohne Skriptfehler, Fehlerprotokoll leer. Abruf der Orte um 12:46 UTC, beim ersten Lauf der Cronjobs nach der Fälligkeit (sie hängen dort an Seitenaufrufen):
  danach 11 von 23 Quests des Reiters mit Zielort, 13 statt 11 Zonen, gleich dem lokalen Ergebnis mit denselben Dateien.

## Versionshinweise 0.37.0 (2026-12-30)

Auftrag des Inhabers: „Plan freigegeben mit deinen Empfehlungen, baue Roster 0.37.0“ (`docs/roster-0.37.0-plan.md`, dort auch die Abweichungen). Keine neue Stil-Version nötig.

- **Karte der Gefährten:** oben auf dem Reiter „Quest-Gefährten“ eine große Karte mit Auswahl der Zone; die Zone mit den meisten gemeinsamen Quests zuerst, ab der sechsten hinter „weitere Zonen“. Nummern führen zur Quest daneben,
  deren Name öffnet den gewohnten Tooltip. Ziel rot, Abgabe gelb mit „?“, Beginn nur, wenn beides unbekannt ist. „Nur meine Quests“ filtert mit. Die Listen darunter sind unverändert.
- **Zielorte** aus den Dateien von ForeverDB.net, die der tägliche Abruf schon lädt; nur auf dieser Karte, nicht im Tooltip (`docs/quest-places.md`). Es sind Standorte von Spielern, keine geprüften Fundorte.
  Nach dem Update liest der nächste Abruf die Dateien einmal neu ein, bis dahin fehlen die Ziele.
- **Karten in Beiträgen und Artikeln:** `[karte=1442,'40.6/52.4 Lager; 50.9/52.3 Einstieg Bergpfad']Inhalt[/karte]`: Kartennummer, dann Punkte mit Name, der erste ist der Hauptpunkt. Wer keine Karten sehen darf, sieht den Inhalt,
  ebenso bei falschen Angaben oder ohne hochgeladene Karte. Ohne Knopf im Editor; je Benutzergruppe über die erlaubten BBCodes sperrbar.
- **Schlafsack-Guide:** die sechs Stationen nutzen den BBCode, Gäste sehen weiter das gezeichnete Raster. Der abweichende Punkt von Method an Station 3 ist entfernt. Der Guide ist nicht Teil des Pakets und muss je Website geändert werden.
- **Recht und Einstellung** aus 0.36.0 gelten auch hier; nur ihre Beschreibung ist ergänzt. **Datenbank, Abrufadressen, Kartenbilder:** unverändert.
- **Geprüft (lokal, WoltLab 6.2.9):** Bau, PHPStan und Lint ohne Fehler; Anordnung der Karte 27 Prüfungen, dazu 12 000 zufällig belegte Karten ohne Überdeckung. Alle 26 Integrationsgruppen des Rosters auf einer Neuinstallation grün, darunter
  `companion-map-browser` 251 (neu: 390 bis 1920 px in beiden Stilen, Lage der Markierungen, Rechte, Tastatur, axe, Kontrast, Speichern im Editor), `quest-place-refresh` 75 und 32, `quest-maps-browser` 1003, `guild-hall-browser` 538,
  `quest-links-browser` 231, `log-secrets` 147, `roster-uninstall`. Update von 0.36.0 im Installationsfenster: 435 Abrufe, 0 Fehler. Schlafsack-Guide als Gast (7 Bilder) und Mitglied (6 Karten, 1 Bild) bei 1440 und 390 px.
  Mit den Dateien von ForeverDB vom 2026-12-29 kommen alle 23 Quests des Reiters auf eine Karte.
- **Nicht geprüft:** Orte im Spiel, Safari und Firefox.
- **Stand:** seit 2026-12-30 auf der Testinstanz (Freigabe „Ja“; CI-Lauf 52733742473, gleiche Prüfsumme `9023cfcb…`), 11:19–11:21 UTC, `step=success`, 0 Seitenfehler. Schlafsack-Guide (Artikel 6) entsprach vorher `747db74`; Inhalt ersetzt,
  Bild der Station 3 samt Alternativtext getauscht (Medium 43). Karte der Gefährten: 23 von 23 Quests des Reiters in 11 Zonen. Guide: Administrator 6 Karten, Gast 7 Bilder ohne Kartenbild, Gildenhalle für Gäste 403; 1440 und 390 px ohne
  Skriptfehler und ohne seitliches Scrollen, Fehlerprotokoll leer. Das Update löste den Abruf der Zielorte nicht aus, siehe 0.37.1.

## Versionshinweise 0.36.0 (2026-12-30)

Auftrag des Inhabers: „Plan freigegeben mit deinen Empfehlungen, baue Roster 0.36.0“ (`docs/quest-map-plan.md`). Keine neue Stil-Version nötig.

- **Karten im Quest-Tooltip:** je ein Ausschnitt für Beginn („!“) und Abgabe („?“) mit Markierung; liegen beide nah beieinander, ein gemeinsamer. Ein Klick darauf öffnet die
  ganze Karte, bei mehreren Zonen mit einem Reiter je Zone. Mit der Maus ist die Einblendung wie bisher nur Vorschau; Karten und Links bedient man im Dialog nach dem Klick auf die Quest.
- **Ohne festen Punkt** („läuft umher“, „an mehreren Stellen“) erscheint die ganze Zone ohne Markierung, im Dungeon keine Karte.
- **Koordinaten** sind jetzt Links zur Karte von ForeverDB.net mit Markierung, auch für Gäste.
- **Kartenbilder sind nicht im Paket.** Sie gehören Blizzard Entertainment und werden im ACP unter „Questkarten (Loot & Order)“ hochgeladen (ZIP oder einzelne Bilder, Dateiname beginnt mit der Kartennummer). Ohne Karten bleibt der
  Tooltip wie in 0.35.1. Der Urheber steht im Tooltip und auf jeder großen Karte.
- **Recht** „Kann Karten im Quest-Tooltip sehen“ (Vorgabe: angemeldete Benutzer ja, Gäste nein); es gilt auch für das Bild selbst. **Einstellung** „Karten im Quest-Tooltip zeigen“ (Vorgabe an) schaltet alles ab.
- **Datenbank:** eine neue Tabelle `wcf1_lootandorder_quest_map`; die Bilder liegen darin und verschwinden mit dem Paket. Keine neuen Abrufe bei Blizzard oder ForeverDB.
- **Geprüft (lokal, WoltLab 6.2.9):** Lint, PHPStan und Bau ohne Fehler; Anordnung der Karten 68, Liste 253 Prüfungen. Integrationsgruppen: `quest-map` 26 (Einlesen, Ablehnungsgründe, Rechte, Auslieferung), `quest-maps-browser` 1003
  (390 bis 1920 px in beiden Stilen, Lage jeder Markierung, Tastatur, axe, Kontrast), `quest-place-refresh` 69 und 26, `quest-links-browser` 231, `guild-hall` 90, `guild-hall-browser` 538, `item-links-browser` 101,
  `quest-link-refresh` 55, `log-secrets` 147, `roster-uninstall`. Update von 0.35.1 im Installationsfenster: 330 Abrufe, 0 Fehler.
- **Dabei gefunden und behoben:** Reiter der großen Karte am Laptop abgeschnitten, Links nur 17 px hoch, Bild um 0,7 % verzerrt, Maße eines Bilds erst nach dem Lesen geprüft, Bild für fremde Zwischenspeicher freigegeben.
- **Stand:** seit 2026-12-30 auf der Testinstanz („Ja, nach grüner CI auf der Testinstanz installieren und Karten hochladen“; CI-Lauf 52718342113, gleiche Prüfsumme `f5930f28…`). Der Server nimmt 16 MB je Datei, aber nur 8 MB auf einmal
  an, deshalb fünf ZIP-Dateien unter 2 MB; 54 von 54 Karten gespeichert. Alle 48 verschiedenen Quests in Gildenhalle und Guides haben eine Karte (62 Ausschnitte, 83 Links). Gäste: keine Karte, Bildadresse 403, Links vorhanden.
  1440 und 390 px ohne Skriptfehler und ohne seitliches Scrollen, Fehlerprotokoll leer. Abgenommen am 2026-12-30 („Abgenommen, PR öffnen und bei grüner CI mergen“) und seitdem auf der Zielseite (Abschnitt „0.36.0 auf der Zielseite“).

## Versionshinweise 0.35.1 (2026-12-29)

Auftrag des Inhabers: „Ist die Umsetzung mit ForeverDB an allen Stellen erfolgt, die Quests anzeigen und einbinden? Beim Schlafsack Guide wurde mir beim tooltip der quests die Quelle nicht angezeigt“, dann „Ja, baue
Roster 0.35.1 und installiere es auf der Testinstanz“. Enthält 0.35.0, das nicht einzeln veröffentlicht wird. Keine neue Stil-Version nötig.

- **Ursache:** In 0.35.0 überdeckte die Handliste bei 47 Quests die geladenen Orte, darunter alle 8 des Schlafsack-Guides und alle 23 der Quest-Gefährten.
- **Vorrang:** Geladene Orte gelten jetzt überall. Die Liste ergänzt nur noch Namen, „läuft umher“, Dungeons und vier begründete Fälle (`docs/quest-places.md`).
- **Herkunft** in jedem Tooltip mit Orten: ForeverDB.net mit Link, „… von Hand ergänzt“ oder „Ortsdaten von Hand gepflegt“ (nur noch 79976).
- **Fehler aus 0.35.0 behoben:** Aschenschwinge stand mit dem Wert von ForeverDB in der Liste, ohne dass der Tooltip von sechs Quests die Quelle nannte. Die Lizenz verlangt sie.
- **Datenbank, Rechte, Einstellungen, Abrufe:** gegenüber 0.35.0 unverändert.
- **Geprüft (lokal, WoltLab 6.2.9):** Lint, PHPStan und Bau ohne Fehler; Liste 251 Prüfungen. Integrationsgruppen mit dem endgültigen Archiv: `quest-place-refresh` 69 und 26 Prüfungen, `quest-links-browser` 231,
  `guild-hall` 90, `guild-hall-browser` 538, `item-links-browser` 101, `quest-link-refresh` 55, `log-secrets` 147, `roster-uninstall`. Update im Installationsfenster von 0.35.0: 234 Abrufe, von 0.34.1: 252, je 0 Fehler.
- **Stand:** seit 2026-12-29 auf der Testinstanz (nach grüner CI, Lauf 52603637529, gleiche Prüfsumme). Von 48 verschiedenen Quests in Gildenhalle und Guides nennen 47 ForeverDB.net, 79976 „von Hand gepflegt“; 47 mit Beginn
  und Abgabe, bei 97252 fehlt die Abgabe. Als Admin und Gast in 390 und 1440 px keine Skriptfehler, Fehlerprotokoll leer.
  Abgenommen am 2026-12-29 („Abgenommen, PR öffnen und bei grüner CI mergen“) und seitdem auf der Zielseite (Abschnitt „0.35.1 auf der Zielseite“).

## Versionshinweise 0.35.0 (2026-12-29)

Auftrag des Inhabers: „Manuelle Anlage macht keinen Sinn. Die Ortsangaben sollen automatisch geladen werden, sodass diese immer verfügbar sind“, dann „Ja, Roster 0.35.0 auf ForeverDB umstellen und lokal testen“.
Keine neue Stil-Version nötig.

- **Beginn und Abgabe** lädt die Website jetzt selbst, einmal am Tag für alle Quests aus Blizzards Verzeichnis. Quelle sind die frei lizenzierten Datendateien von ForeverDB.net; jeder Tooltip mit solchen Angaben nennt
  sie mit Link. Prüfungen, Verhalten bei Fehlern, Lizenz und Vergleich der Quellen: `docs/quest-places.md`.
- **Die 47 Quests von Hand** behalten Vorrang. Steht dieselbe Person dort auf derselben Karte, gelten deren deutscher Name und „läuft umher“ auch für geladene Quests. Berichtigt: Aschenschwinge 56,7 / 87,6.
- **Neue Anzeigen:** „startet die Quest“ bei Gegenständen, „auch: …“ bei weiteren Personen, „an mehreren Stellen“, „in mehreren Gebieten“, „Name nicht bekannt“ und „Stand Classic, für Forever nicht bestätigt“.
- **Einstellung** „Beginn und Abgabe der Quests laden“ (Vorgabe an). In der ACP-Übersicht stehen bekannte Orte, letzter Abruf, Datenstand und der Grund einer Pause.
- **Datenbank:** eine neue Spalte in `wcf1_lootandorder_quest_directory` (`places`). Rechte und Abrufe bei Blizzard unverändert.
- **Grenze:** Beides kennt ForeverDB bei 99 von 99 geprüften offenen Quests der Charaktere, aber nur bei 5 367 von 7 024 des ganzen Verzeichnisses. Personennamen bleiben meist englisch, weil Blizzard für Forever
  keine liefert.
- **Geprüft (lokal, WoltLab 6.2.9):** Lint, PHPStan und Bau ohne Fehler. Integrationsgruppen mit dem endgültigen Archiv: `quest-place-refresh` 67 und 26 Prüfungen, `quest-links-browser` 231, `guild-hall` 90,
  `guild-hall-browser` 538, `workbench-browser` 359, `item-links-browser` 101, `quest-link-refresh` 55, `api-client` 134, `log-secrets` 147, `roster-uninstall`. Update von 0.34.1 im Installationsfenster: 261 Abrufe,
  0 Fehler. Echter Lauf gegen ForeverDB mit 7 025 Quests: 2,1 s und 21 MB Speicher, 5 489 Quests mit mindestens einem Ort; der nächste Tageslauf ohne neue Daten 0,15 s.
- **Stand:** seit 2026-12-29 auf der Testinstanz (nach grüner CI, Lauf 52592248668, gleiche Prüfsumme). Erster Abruf erfolgreich: Orte bei 137 von 137 Quests in Beiträgen und bei Charakteren (mit 0.34.1: 47),
  5 487 von 6 813 des Verzeichnisses. Gildenhalle, Werkbank und Guides als Admin und Gast in 390 und 1440 px ohne Skriptfehler, Fehlerprotokoll leer. Abgenommen und
  veröffentlicht als Teil von 0.35.1.

## Versionshinweise 0.34.1 (2026-12-29)

Auftrag des Inhabers: „Ja, die 23 Quests der Quest-Gefährten ergänzen“. Enthält 0.34.0, das nicht einzeln veröffentlicht wird. Keine neue Stil-Version nötig.

- **Beginn und Abgabe** für die 23 Quests, die am 2026-12-29 auf der Testinstanz unter „Quest-Gefährten“ standen, alle mit beiden Angaben. Zusammen mit den Guides sind es 47 Quests. Quellen, Gegenproben und
  Abweichungen: `docs/quest-places.md`.
- **Abgabe im Dungeon** (5722, 3446, 3447): nur der Name des Dungeons, ohne „läuft umher“. Morin Cloudstalker und Gann Stonespire laufen umher und stehen deshalb ohne Koordinaten.
- **Grenze:** Die Orte liegen im Paket. Nimmt ein Mitglied eine Quest an, die nicht in der Liste steht, zeigt ihr Tooltip keinen Ort, bis eine neue Version sie ergänzt.
- **Datenbank, Rechte, Einstellungen, Abrufe bei Blizzard:** unverändert.
- **Geprüft (lokal, WoltLab 6.2.9):** `quest-places-test.php` 241 Prüfungen (vorher 121), Updates unter Last 0.33.0 → 0.34.1 (234 Abrufe) und 0.34.0 → 0.34.1 (246 Abrufe) ohne Fehler, PHPStan und Lint ohne Befund.
  Auf einer Neuinstallation 6 betroffene Integrationsgruppen grün (`quest-links-browser`, `guild-hall`, `guild-hall-browser`, `quest-link-refresh`, `item-links-browser`, `roster-uninstall`), `quest-links-local.cjs`
  jetzt 176 Prüfungen (vorher 174). Alle 37 Gruppen grün in der CI (Lauf 52563422401).
- **Nicht geprüft:** die Orte im Spiel, Safari und Firefox. Die Koordinaten zum Ritter der Trauer (99187) stehen nur in einer Quelle.
- Paket 398 214 Byte, SHA-256 `63e006464281e95c13038665f7616d009910b7ba8e594bc4319245091bea55e2`.

## Versionshinweise 0.34.0 (2026-12-29)

Auftrag des Inhabers: „Zuerst eine Abwandlung davon. Beginn und Abgabe mit Koordinaten, Zone und quest NPC im tooltip“. Die Karte ist zurückgestellt (`docs/quest-map-plan.md`). Keine neue Stil-Version nötig.

- **Quest-Tooltip:** unter dem Namen stehen jetzt „Beginn“ und „Abgabe“, je mit Person (oder Gegenstand in der Welt), Zone und Koordinaten. Rexxar steht ohne Punkt: „Desolace, läuft umher“. Trennen sich die
  Fraktionen, stehen beide Orte da.
- **Umfang:** 24 der 25 Quests aus den Guides, Quellen und Abweichungen in `docs/quest-places.md`. Bei „Blut und Donner“ (98325) steht nur die Abgabe, bei 97252 nichts: nicht belegt. Alle anderen Quests zeigen den
  Tooltip wie bisher.
- **Pflege:** Die Orte liegen im Paket. Ergänzungen und Korrekturen brauchen eine neue Version; ein Formular gehört zum zurückgestellten Plan. Gespeicherte Beiträge müssen nicht neu gespeichert werden.
- **Datenbank, Rechte, Einstellungen, Abrufe bei Blizzard:** unverändert.
- **Beim Test gefunden und behoben:** Ein Seitenaufruf während des Updates endete mit HTTP 500 (1 von 276): Die neue Vorlage traf auf die alte Klasse `Quest`. Die Vorlage prüft jetzt mit `method_exists`.
  Gezielt mit eingesetzter alter Klasse nachgestellt (HTTP 200, Tooltip ohne Orte); drei weitere Updates 0.33.0 → 0.34.0 mit 777 Abrufen ohne Fehler.
- **Geprüft (lokal, WoltLab 6.2.9):** alle 37 Integrationsgruppen grün auf einer Neuinstallation, mit dem Archiv vor der letzten Änderung (nur die Zeile mit `method_exists`). Mit dem endgültigen Archiv:
  Updates, `quest-links-local.cjs` und die drei Guides mit Quests. Neu: `quest-places-test.php` 121 Prüfungen (jede in den Guides verlinkte Quest, Abgabe einer Quest = Beginn der nächsten),
  `quest-links-local.cjs` jetzt 174 (vorher 127; beide Stile, 390 bis 1920 px, axe, Kontrast). PHPStan und Lint ohne Befund.
- **Nicht geprüft:** die Orte im Spiel, Safari und Firefox.
- Paket 396 740 Byte, SHA-256 `6228073cdb5051461ef28245fa6ee3d4a576f2f24df5677132df550d1681cc31`.

## Versionshinweise 0.33.0 (2026-12-29)

Auftrag des Inhabers: „Plan freigegeben mit deinen Empfehlungen, baue Roster 0.33.0“, mit der Vorgabe, dass es „ausschließlich wow Forever quests sind und sein dürfen“. Entscheidungen,
Befunde und Abweichungen: `docs/roster-0.33.0-plan.md`, API: `docs/blizzard-api-forever.md` §15. Keine neue Stil-Version nötig.

- **Quests in Beiträgen:** Name mit Schriftrolle, dazu ein Tooltip mit Gebiet und Art, Auszug des Textes, Belohnungen und Bedingungen. Mit der Maus als Einblendung, beim Tippen, Klicken
  und mit der Tastatur als Dialog.
- **Knopf „Quest einfügen“** in jedem Editor des Core, auch im ACP: Suche nach Namensteil oder Nummer, höchstens 20 Treffer. Er setzt `[quest=870]Die vergessenen Teiche[/quest]`.
  Gleichnamige Quests unterscheidet die Liste an Gebiet, Belohnung und Nummer.
- **Nur WoW Forever:** Der Namespace steht fest im Code, unabhängig von der Einstellung im ACP, und jede Antwort wird auf ihre Herkunft geprüft. Unbekannte Nummern bleiben einfacher Text.
- **Verzeichnis:** 6.813 Quests, wöchentlich aufgefrischt. Text und Belohnungen lädt das Roster nur für Quests in Beiträgen und offene der Charaktere.
- **Quest-Gefährten:** derselbe Tooltip in der Gildenhalle.
- **ACP:** Abschnitt „Quests in Beiträgen“ in der Übersicht. Einfügen je Benutzergruppe über die erlaubten BBCodes sperrbar. Keine neuen Einstellungen.
- **Datenbank:** neue Tabelle `wcf1_lootandorder_quest_directory`. Keine personenbezogenen Daten.
- **Behoben:** Während der Deinstallation konnte ein Seitenaufruf mit HTTP 500 enden (O17). Gedämpfte Zeilen der Tooltips hatten im Core-Stil nur einen Kontrast von 4,44.
- **Geprüft (lokal, WoltLab 6.2.9):** alle 37 Integrationsgruppen grün auf einer Neuinstallation mit genau diesem Archiv, PHPStan und Lint ohne Befund. Neu: `quest-link-refresh-test.php` 55
  Prüfungen, `quest-links-local.cjs` 127 (beide Stile, 390, 768, 1024, 1440 und 1920 px, Maus, Tippen, Tastatur, axe, Kontrast, Vorschau, Kommentar absenden und bearbeiten, gleichnamige
  Quests, Rechte, falsche Eingaben, eingeschleustes HTML, Quest-Gefährten). `uninstall-local.sh` prüft auch Quests und stellt O17 nach.
- **Echte Daten:** 7.024 Quests und 1.161 Einzelantworten gegen unabhängig geladene Rohdaten verglichen, 0 Abweichungen.
- **Update 0.32.1 → 0.33.0** (444 Abrufe währenddessen): keine Fehlerseite, Gegenstände bleiben erhalten.
- **Nicht geprüft:** Forum und Konversationen (lokal nicht installiert), Safari und Firefox.
- Paket 394 121 Byte, SHA-256 `72b86c88548e192f4bd4a3a2c812337b232fd1b35716076645ccc976578f6972`.

## Versionshinweise 0.32.1 (2026-12-28)

Auftrag des Inhabers: „Ja“ auf die Frage nach der Korrektur und der Installation auf der Testinstanz nach grünem Testlauf.

- **Behoben:** Der Tooltip des ersten Gegenstands einer Seite blieb aus, wenn die Maus schon darauf lag, während sein Skript noch lud (Testinstanz: rund 150 ms). `itemTooltip.js` prüft
  das jetzt nach dem Laden. Sonst unverändert gegenüber 0.32.0.
- **Geprüft (lokal):** `item-links-local.cjs` jetzt 101 Prüfungen; die neue Prüfung schlägt mit dem Skript aus 0.32.0 fehl und besteht mit dem neuen. Alle 35 Integrationsgruppen grün
  auf einer Neuinstallation mit genau diesem Archiv, Lint ohne Befund. Update 0.32.0 → 0.32.1 und 0.31.1 → 0.32.1 (1 324 Abrufe): keine Fehlerseite.
- Paket 379 473 Byte, SHA-256 `c8ddcd4cac40392fbb2f5b961c2b90653f5c3c56d49967530e79fcbecee5eb7e`.

## Versionshinweise 0.32.0 (2026-12-28)

Auftrag des Inhabers: „Plan freigegeben mit deinen Empfehlungen, baue Roster 0.32.0“. Entscheidungen, Befunde und Abweichungen: `docs/roster-0.32.0-plan.md`, API:
`docs/blizzard-api-forever.md` §14. Keine neue Stil-Version nötig.

- **Gegenstände in Beiträgen:** Name mit Symbol und Qualitätsfarbe, dazu der Tooltip mit den Werten aus WoW Forever. Mit der Maus als Einblendung, beim Tippen, Klicken und mit der
  Tastatur als Dialog. Fehlen die Werte, steht dort „Die Werte in WoW Forever sind noch nicht bekannt.“
- **Knopf „Gegenstand einfügen“** in jedem Editor des Core, auch im ACP: Suche nach Namensteil oder Nummer, höchstens 20 Treffer, Forever vor Classic. Er setzt `[item=2840]Kupferbarren[/item]`.
- **Verzeichnis:** 21.572 Gegenstände (16.688 aus Forever, 4.884 aus Classic), wöchentlich aufgefrischt, dazu Stücke und Werte aus der Armory der Gilde ohne Träger.
  Nach der Installation nach zwei bis drei Läufen des neuen Cronjobs vollständig.
- **Tooltip der Werkbank und der Rezepte** nutzt dasselbe Skript, jetzt als Datei `js/lootandorder/itemTooltip.js` statt im Seitenquelltext. Die Einblendung bleibt nun immer ganz im Fenster.
- **ACP:** Abschnitt „Gegenstände in Beiträgen“ in der Übersicht. Einfügen je Benutzergruppe über die erlaubten BBCodes sperrbar. Keine neuen Einstellungen.
- **Datenbank:** neue Tabelle `wcf1_lootandorder_item`. Keine personenbezogenen Daten.
- **Farbanteile der Namen** (Spielfarbe in der Schriftfarbe): schlecht 25, ungewöhnlich 30, selten 45, episch 45, legendär 30, Artefakt 20, Erbstück 30 %. Kleinster gemessener Kontrast im
  Beitrag 4,61 (Stil „Loot & Order“) und 5,65 (Core-Stil).
- **Geprüft (lokal, WoltLab 6.2.9):** alle 35 Integrationsgruppen grün auf einer Neuinstallation mit genau diesem Archiv, PHPStan und Lint ohne Befund. Neu: `item-refresh-test.php` 46
  Prüfungen, `item-links-local.cjs` 99 (beide Stile, 390, 768, 1024, 1440 und 1920 px, Tastatur, axe, Kontrast, Vorschau, Kommentar absenden und bearbeiten, Rechte, falsche
  Eingaben, eingeschleustes HTML) und `uninstall-local.sh`.
- **Echte Daten** auf der lokalen Instanz (28.12.): Verzeichnis nach 38 Abrufen in drei Läufen. 69 Gegenstände aus echter Ausrüstung in einem Artikel: 46 mit Werten aus Forever, 22 aus der
  Armory, einer ohne Werte. Werte aus Forever gegen die Rohdaten der getragenen Stücke: 45 von 45 gleich.
- **Update 0.31.0 → 0.31.1 → 0.32.0** (808 Abrufe während der beiden Updates): keine Fehlerseite.
- **Beim Testen gefunden und behoben:** Während der Deinstallation antwortete kurz jede Seite mit 500, weil der Core Tabelle, Vorlagen und Klassen vor den Einbindungen löscht
  (`ItemUninstallGuard`; er leert die Caches nach zwei Sekunden ein zweites Mal, weil ein gleichzeitiger Aufruf den alten Stand zurückschreiben kann, in der CI einmal vorgekommen). In der Vorschau lag die Einblendung hinter dem Dialog. Bei wenig Platz ragte sie oben aus dem Fenster.
- **Nicht geprüft:** Forum und Konversationen (lokal nicht installiert), Safari und Firefox.
- Paket 379 306 Byte, SHA-256 `9cf136398117bb56edb3d1764b9f09a35222d63590da6ecfb3991a565be6cdd8`.

## Versionshinweise 0.31.1 (2026-12-28)

- Textkorrektur im Hinweis während des ersten Ladens: „Für 5.983 angebotene Gegenstände fehlt noch der Name“ statt „fehlen“. Gefunden bei der Nachkontrolle auf der
  Testinstanz. Sonst unverändert gegenüber 0.31.0.
- **Geprüft (lokal):** Lint, Update 0.30.0 → 0.31.1 (170 Abrufe, keine Fehlerseite), `workbench-local.cjs` 359 Prüfungen.
- Paket 359 541 Byte, SHA-256 `6bd512bc4852624c443c565058643a465f479a693d8d8117784115b05f5ee713`.

## Versionshinweise 0.31.0 (2026-12-28)

Auftrag des Inhabers: „Lassen sich auf der Werkbank einzelne Items suchen? […] Zudem ist ein Hinweis zu den auf der Werkbank angezeigten Preisen hilfreich.“
Umfang, Befunde und Abweichungen vom Entwurf: `docs/roster-0.31.0-plan.md`. Braucht wie 0.30.0 Stil 1.1.9, keine neue Stil-Version.

- **Suchfeld** oben auf der Werkbank, in jeder Ansicht. Es durchsucht alles, was gerade im Auktionshaus steht, auch was niemand in der Gilde herstellen kann.
- **Ansicht „Auktionshaus“:** günstigstes Angebot je Stück, angebotene Stücke, wer in der Gilde den Gegenstand herstellen kann und für wie viele Rezepte er Material
  ist. „ab“ steht bei Gegenständen, die es nur als Variante mit zusätzlichen Merkmalen gibt; gibt es beides, folgen die Varianten in einer zweiten Zeile.
- **Preishinweis** in allen Ansichten über der Liste statt klein darunter: Haus, Stand, Preisregel; „So sind die Preise zu lesen“ klappt die Einzelheiten auf.
- **Material** jetzt in der Farbe der Qualität wie die Rezepte.
- **Abruf:** Der vorhandene Cronjob speichert alle angebotenen Gegenstände und holt ihre Namen. Nach dem Update sind alle Namen nach fünf Läufen da (gut eine Stunde), die
  Symbole nach rund drei Tagen (25 je Lauf, Material und häufige Waren zuerst). Namen, die Blizzard für Forever nicht nennt, kommen aus WoW Classic.
- **ACP:** Die Übersicht zeigt die Zahl der angebotenen Gegenstände und derer mit Namen. Keine neuen Einstellungen, keine neuen Rechte.
- **Datenbank:** fünf neue Spalten in `wcf1_lootandorder_market_item` (lokal 7.472 Zeilen, 1,5 MB), Symbole je rund 2,3 KB. Keine personenbezogenen Daten.
- **Geprüft (lokal, WoltLab 6.2.9):** alle 32 Integrationsgruppen grün auf einer Neuinstallation mit genau diesem Archiv, PHPStan und Lint ohne Befund.
  `market-refresh-test.php` 68 Prüfungen (vorher 46), `workbench-local.cjs` 358 (vorher 246; Suche, Sonderzeichen, Rechte auch über die Schnittstelle, 390, 768, 1024,
  1440 und 1920 px, beide Stile, axe, Kontrast im Stil „Loot & Order“).
- **Echter Abruf** auf der lokalen Instanz (28.12., Datenstand 16:14:51 UTC): fünf Läufe mit 3,1 bis 7,7 Sekunden und höchstens 12,4 MB zusätzlichem Speicher, danach 7.202 von 7.472
  Gegenständen mit Namen. Gegen die Rohdaten: 0 Abweichungen bei Preis und Stücken (7.472), 0 bei Name und Qualität (7.191 verglichen). Liste mit Suche: 13 bis 17 ms.
- **Update 0.30.0 → 0.31.0** (162 Abrufe währenddessen) und **Deinstallation mit Daten** (292): keine Fehlerseite, keine Tabellen, Optionen, Cronjobs, Boxen, Seiten
  oder Texte übrig. Bewerbungen, Raids, Trophäen und Winter setzen das Roster voraus und müssen vorher entfernt werden.
- **Beim Testen gefunden und behoben:** Fand die Suche eine Ware der Box nicht, löschte sie deren Namen; ab 769 px stand die Liste ohne Filterknopf neben statt unter dem
  Hinweis; im Core-Stil zerfielen Namen auf dem Handy in Silben.
- **Nicht geprüft:** Safari und Firefox.
- Paket 359 543 Byte, SHA-256 `f96b3ff4125184f7e55746bc0cebfe14d5dcffa2466d5bd943427eb6dca9efbf`.

## Versionshinweise 0.30.0 (2026-12-28)

Auftrag des Inhabers: „Plan freigegeben mit deinen Empfehlungen, Auktionshaus 114 stimmt“. Plan, Befunde und Abweichungen: `docs/roster-0.30.0-plan.md`,
API: `docs/blizzard-api-forever.md` §13. **Gehört zusammen mit Stil 1.1.9** (Pergamentzeilen, Farben); ohne ihn sieht die Werkbank aus wie das
Rezept-Verzeichnis.

- **Werkbank**, fünfter Reiter der Gildenhalle: je Rezept der Gilde Materialkosten, günstigstes Angebot, Differenz, angebotene Stücke und wer es herstellen
  kann. Ansichten „Lohnt sich“ (Angebot über dem Material, ab 10 angebotenen Stücken), „Alle Rezepte“ und „Material“, dazu Suche, Beruf und Sortierung.
- **Preisregel:** günstigstes Angebot; Material mit den günstigsten Stücken in der benötigten Menge. Ohne Gebühren. Reicht das Angebot nicht, steht ein Strich.
- **Überblick:** Kachel „Werkbank“ mit den drei größten Differenzen. **Rezepte:** Verweis zur Werkbank für Mitglieder.
- **Box „Marktpreise“** auf dem Dashboard: fünf Waren, im ACP wählbar (bis zu 10). **Box „Spielstatus“**: Status des Regelwerks „Normal“, nach einer Stunde
  ohne neue Antwort „unbekannt“.
- **Rechte:** Werkbank, Kachel und Marktpreise mit dem vorhandenen Recht `canViewGuildHall`, Spielstatus für alle. Gruppenrechte sind nicht anzupassen.
- **Abruf:** zwei neue Cronjobs alle 15 Minuten. Preise werden nur übertragen, wenn Blizzard neue hat; ersetzt wird erst, wenn beide Listen vollständig gelesen
  sind. Ab drei Stunden Alter weisen Werkbank und Box darauf hin. Kein Preisverlauf. Nach 30 Tagen ohne neuen Stand werden die Preise gelöscht.
- **ACP:** Einstellungen unter „Spielstatus und Auktionshaus“ (Regelwerk 2, Auktionshaus 114, Waren, Namespace), Stand der Abrufe unter „Charaktere“.
- **Datenbank:** zwei neue Tabellen für Preise und Ergebnisse je Rezept. Keine neuen personenbezogenen Daten.
- **Boxen:** Spielstatus und Marktpreise erscheinen auf dem Dashboard vor „Quest-Gefährten“; beim Update einmalig einsortiert, danach frei verschiebbar.
- **Geprüft (lokal, WoltLab 6.2.9):** alle 32 Integrationsgruppen grün auf einer Neuinstallation mit genau diesem Archiv, PHPStan und Lint ohne Befund. Neu:
  `market-prices-test.php` 31 Prüfungen, `market-refresh-test.php` 46, `workbench-local.cjs` 246 (Gast, Benutzer, Mitglied, Administrator, auch über die
  Schnittstelle zum Nachladen; 390, 768, 1024, 1440 px; beide Stile; axe; Kontrast im Stil „Loot & Order“); `guild-hall-local.cjs` 538. 1920 px angesehen.
- **Echter Abruf** auf der lokalen Instanz (28.12., 14:22 UTC): 307.490 Angebote, 4,3 Sekunden, Speicherspitze +2,8 MB, zweiter Lauf unverändert (304). 191 Rezepte
  gegen eine getrennte Berechnung aus den Rohdaten: 0 Abweichungen.
- **Update 0.29.2 → 0.30.0** (380 Abrufe währenddessen) und **Deinstallation mit Daten** (272): keine Fehlerseite, keine Tabellen, Optionen, Cronjobs, Boxen,
  Seiten oder Texte übrig.
- **Beim Testen gefunden und behoben:** Der zweite Lauf ohne neue Preise setzte die Zahl der gelesenen Angebote im ACP auf 0; der Stand in der Kachel lag im
  Core-Stil bei 4,44 : 1; der im Plan zugesagte Verweis auf der Seite „Rezepte“ fehlte.
- **Nicht geprüft:** Spielstatus bei einer Wartung, Safari und Firefox. Echte Symbole: siehe „0.30.0 und Stil 1.1.9 auf der Testinstanz“.
- Paket 352 610 Byte, SHA-256 `21d02f4fb5cc440b79621e6e7fbb20f8809e5fce52b5be56f7f92c80f907e6db`.

## Versionshinweise 0.29.2 (2026-12-28)

Anlass: Frage des Inhabers, warum ein im Spiel geänderter Rang am nächsten Tag noch nicht im Roster steht. Beide Korrekturen freigegeben mit „Ja, setze
beides als neue Roster-Version um“. Befund: `docs/blizzard-api-forever.md` §12.

- **Behoben: Die Stufe sprang zurück.** Der stündliche Gildenabgleich überschrieb eine neuere Stufe aus dem Charakterprofil mit der älteren aus der
  Gildenliste, bis der nächste Armory-Abruf sie wieder richtigstellte. Ab jetzt hebt der Abgleich die Stufe nur noch an. Rang, Name, Klasse
  und Volk übernimmt er wie bisher.
- **Folgefehler behoben:** Unter „Aufstiege“ konnte ein Eintrag bei der alten Stufe beginnen („25 → 27“ nach „25 → 26“). Vorhandene Einträge bleiben und
  entfallen nach 30 Tagen.
- **Neu: „Datenstand bei Blizzard“** im Gilden-Roster neben „Letzter Gildenabgleich“ und im ACP unter „Charaktere (Loot & Order)“, dort mit
  Erklärung. Quelle ist der Header `Last-Modified` der Gildenliste. Fehlt er oder ist er unlesbar, entfällt die Angabe (im ACP „unbekannt“). Nach dem Update
  erscheint sie mit dem ersten erfolgreichen Abgleich.
- **Unverändert:** Ein neuer Rang erscheint erst, wenn Blizzard die Gildenliste erneuert hat, plus höchstens etwa eine Stunde bis zum nächsten Abgleich.
  Keine zusätzliche Anfrage, keine Änderung an Datenbank, Rechten oder Stil.
- **Geprüft (lokal):** alle 30 Integrationsgruppen grün, PHPStan und Lint ohne Befund. Neu bzw. erweitert: `character-store-test.php` 119 Prüfungen
  (Gegenprobe mit dem alten SQL: 3 schlagen fehl), `api-client-test.php` 134, `game-icons-test.php` 69. Update 0.29.1 → 0.29.2 mit dem veröffentlichten Archiv
  `step=success`; Roster und ACP mit altem und neuem Status geprüft, 390 und 768 px ohne Überbreite, keine Seitenfehler. Neuinstallation und
  Deinstallation nicht eigens geprüft (keine Änderung an Installationsschritten oder Datenbank).
- Paket 333 640 Byte, SHA-256 `cad5cf3df857798e11b789ef7b94d2b43684ca0de1495ee1409d60e904dc4b6a`.

## Versionshinweise 0.29.1 (2026-12-28)

Anlass: Frage des Inhabers „Im ursprünglichen Artefakt mit den Ideen sehen die dungeon Chronik und die Ruhmeshalle aber etwas anders aus. Woher kommt der
Unterschied?“. Ursache: Der Plan 0.29.0 zeichnete beide Seiten neu, ohne darauf hinzuweisen, und die roten Zahlen in der Zierschrift aus den Planbildern
fehlten beim Bau (`docs/roster-0.29.0-plan.md` §10). Freigabe: „Ja“ auf „Soll ich das so als Roster 0.29.1 bauen, lokal testen und danach auf der
Testinstanz woltlab.pf90.de installieren?“.

- **Ruhmeshalle:** eine Karte je Wert mit Trophäenbild, großer roter Zahl in der Schrift der Überschriften und Zuwachs, darunter der beste Charakter im
  Monat und insgesamt. Tode weiterhin nur als Summe. Die getrennten Blöcke „Gemeinsam geschafft“ und „Bestwerte“ entfallen.
- **Dungeon-Chronik:** Banner mit dem neuesten Erstsieg, darunter Karten nach Monat mit Dungeon, Endgegner, Siegen, Tag und Charakteren. Die Anzahl der
  Endgegner und Siege steht unter der Überschrift.
- **Überblick:** Zahlen rot in derselben Schrift.
- **Bilder:** acht verkleinerte Trophäenbilder (144 px, WebP, zusammen rund 82 kB), Zuordnung in `docs/asset-manifest.md`.
- Daten, Rechte, Abrufe und Datenbank unverändert. **Kein neuer Stil nötig:** Das Pergament kommt über die vorhandenen Regeln der Armory-Tafeln.
- **Geprüft (lokal):** `guild-hall-local.cjs` 530 Prüfungen (390, 768, 1024, 1440 px; beide Stile; axe; Kontrast; Schrift, Bilder, Spalten), alle
  30 Integrationsgruppen grün, PHPStan und Lint ohne Befund.
- **Neuinstallation (1120 Abrufe), Updates von 0.29.0 (218, dazu 109-mal die für Gäste gesperrte Roster-Seite mit 403), 0.28.1 (578) und 0.27.2 (672)
  sowie Deinstallation (372 und 368):** keine Fehlerseite, keine Reste, eigene Anordnung der Boxen bleibt erhalten.
- Paket 332 473 Byte, SHA-256 `7c8fc3f884035ce5f1d7d86fbbd126190feeee30ed765f70314429fe64727c70`.

## Versionshinweise 0.29.0 (2026-12-28)

Auftrag des Inhabers: „Plan freigegeben mit deinen Empfehlungen, baue Roster 0.29.0“. Plan, Befunde und Abweichungen: `docs/roster-0.29.0-plan.md`.

- **Gildenhalle mit vier Reitern**, jeder mit eigener Adresse: Überblick (bisherige Adresse), Quest-Gefährten (bisheriger Inhalt), Dungeon-Chronik,
  Ruhmeshalle. Im Menü bleibt ein Eintrag. Es gilt das vorhandene Recht `canViewGuildHall`, Gruppenrechte sind nicht anzupassen. Die alte
  Adresse mit `onlyMine=1` leitet auf „Quest-Gefährten“ weiter.
- **Überblick:** eine Kachel je Thema, mit Hinweis statt leerer Kachel.
- **Dungeon-Chronik:** Tag des ersten Siegs je Endgegner, nach Monat, mit Charakteren und Anzahl der Siege. Ist der erste Tag nicht belegt,
  steht „bis“ davor. Gezählt werden Charaktere, die heute in der Gilde sind.
- **Ruhmeshalle:** acht Summen der Gilde mit Zuwachs im Monat, dazu die besten Einzelwerte im Monat und insgesamt. Tode nur als Summe, nie mit
  Namen. Der vorige Monat ist über einen Knopf erreichbar.
- **Schalter je Charakter** unter „Meine Charaktere“ → Bearbeiten: „In den Bestwerten der Ruhmeshalle nennen“, Vorgabe an. Ausgeschaltet zählt der
  Charakter nur in den Summen. Wechselt er den Benutzer, gilt wieder die Vorgabe.
- **Daten:** acht Werte je Charakter aus derselben Antwort wie die Dungeon-Siege, kein zusätzlicher laufender Abruf; nach dem Update einmalig einer
  je Charakter. Monatszuwachs gibt es erst ab dem zweiten Stand; bis zum ersten vollen Monat steht „seit <Tag>“. Ein Abend über Mitternacht am
  Monatsende zählt in den neuen Monat.
- **Löschung:** mit dem Charakter, nach 30 Tagen ohne Bestätigung durch Blizzard, Monatswerte nach Ablauf des Folgemonats. **Datenexport:** Werte,
  Monatswerte und Schalter.
- **Boxen:** „Quest-Gefährten“ übernimmt einmalig die Boxen der Gildenhalle, auch eigene Anordnungen; Chronik und Ruhmeshalle nutzen die volle Breite.
- **Kein neuer Stil nötig:** getestet mit Stil 1.1.8 und im Core-Stil.
- **Geprüft (lokal):** `dungeon-chronicle-test.php` 12, `hall-of-fame-test.php` 17, `activity-data-test.php` 54, `guild-hall-test.php` 90,
  `guild-hall-local.cjs` 457 Prüfungen (Gast, Benutzer, Mitglied, Administrator; 390, 768, 1024, 1440 px; beide Stile; axe; Kontrast).
  PHPStan und Lint ohne Befund. Alle 30 Integrationsgruppen grün mit dem Paket unten.
- **Neuinstallation, Update 0.28.1 → 0.29.0 und 0.27.2 → 0.29.0 sowie Deinstallation** mit Seitenaufrufen währenddessen laufen durch. Update von
  0.28.1: 0 Fehlerseiten bei 530 Abrufen. Neuinstallation (1 von 1076) und Update von 0.27.2 (1 von 702): je 1 Fehlerseite, die bekannte
  Einschränkung aus 0.28.0 (`MenuItem.class.php:103` im Core); `tests/install-window.sh` meldet deshalb dort „FAILED“. Eine eigene Anordnung der Boxen wird
  übernommen und von einem späteren Update nicht überschrieben. Die Deinstallation hinterlässt keine Tabellen, Seiten, Boxen, Rechte oder Texte.
- **Beim Testen gefunden und behoben:** Summen standen untereinander (der Core setzt `dl` ohne `plain` auf `display: block`); bei Gleichstand brach die
  Zahl auf dem Handy um.
- Paket 249 643 Byte, SHA-256 `991c8c06ff45730a436514259590a20f7a4d74efbae23c2ea383af85e2ab7610`.
- **Offen:** Datenschutztext (Vorschlag im Plan §6) vor der Installation auf der Zielseite; ob Raidbosse erscheinen.

## Versionshinweise 0.28.1 (2026-12-28)

Anlass: Frage des Inhabers „Wie viele gemeinsame quests und Dungeon Siege werden maximal angezeigt? Macht eine maximale Anzahl Sinn und dann ein
Button "mehr anzeigen"?“, Vorschlag freigegeben mit „Ja“. In 0.28.0 waren die Quests unbegrenzt und die Siege fest auf 10 begrenzt, ältere nirgends zu sehen.

- **Box „Dungeon-Siege“:** 5 Siege sichtbar, „Mehr anzeigen (n weitere)“ klappt bis zu 25 auf.
- **Gildenhalle:** je Abschnitt 5 Gebiete, der Rest hinter „Mehr anzeigen (n weitere Gebiete)“. Je Quest 6 Charaktere, danach „und n weitere“.
- **Neue Reihenfolge**, damit nichts Wichtiges verdeckt ist: zuerst Gebiete mit eigenen Charakteren, dann nach Anzahl der Quests, dann nach
  Namen; „Ohne Gebiet“ jeweils zuletzt. Eigene Charaktere stehen je Quest vorn.
- Der Knopf klappt ohne Neuladen auf und zu, erscheint nur bei verdeckten Einträgen und geht mit der Tastatur: Der Fokus springt zum ersten neuen
  Eintrag, beim Einklappen bleibt der Knopf an seiner Stelle. Alle Einträge stehen schon in der Seite; es gibt keine weiteren Abfragen.
- **Dashboard-Box „Quest-Gefährten“** unverändert (3 Gebiete und der Weg zur Gildenhalle). Keine Änderung an Daten, Rechten, Abrufen oder am Stil.
- **Geprüft (lokal):** `quest-companions-test.php` 16, `guild-hall-local.cjs` 207 Prüfungen (neu: 12 Gebiete, 8 Charaktere an einer Quest, 33 Siege;
  390, 768, 1440 px, beide Stile, Tastatur, axe). PHPStan und Lint ohne Befund,
  alle 30 Integrationsgruppen grün. Neuinstallation, Update 0.28.0 → 0.28.1 und 0.27.2 → 0.28.1 sowie Deinstallation laufen durch; bei der
  Neuinstallation 1 Fehlerseite (1 von 1366), die bekannte Einschränkung aus 0.28.0.
- Paket 236 002 Byte, SHA-256 `f7ebf057c6c884cfc31259dcbbddca93faffc348f56e068d5b6b9825e86d5dd3`.

## Versionshinweise 0.28.0 (2026-12-27)

Auftrag des Inhabers: „Plan freigegeben mit deinen Empfehlungen, baue Roster 0.28.0“. Plan und Befunde: `docs/roster-0.28.0-plan.md`.

- **Gildenhalle** (neue Seite unter „Mitglieder“, vor „Gilden-Roster“): „Gemeinsam in den Dungeon“, „Gemeinsame Quests“ nach Gebiet und
  „Mitstreiter gesucht“ (Dungeon-Quests, die nur ein Mitglied offen hat). Filter „Nur mit meinen Charakteren“ für Mitglieder mit
  verknüpftem Charakter. Gezählt wird, wer in der Gilde ist und in den letzten 14 Tagen gespielt hat; Charaktere desselben Benutzerkontos
  zählen als ein Spieler. Bei nicht verknüpften Charakteren ist das nicht erkennbar.
- **Neues Gruppenrecht** `user.lootandorder.canViewGuildHall`, Vorgabe nur Administratoren. **Nach der Installation im ACP für die
  Gildengruppen einschalten**, sonst sehen Mitglieder die Seite nicht.
- **Box „Quest-Gefährten“** auf dem Dashboard, über „Statistiken“: bis zu drei Gebiete und der Weg zur Gildenhalle. Ohne das Recht
  nur die Anzahl gemeinsamer Quests, ohne Namen, Titel und Gebiete, auch nicht im HTML. Ohne gemeinsame Quests keine Box.
- **Box „Dungeon-Siege“** in der Gildenhalle: die letzten zehn Siege mit Tag. Dazu die vorhandene Box „Aufstiege“.
- **Dungeon-Siege werden ab jetzt gespeichert:** ein Eintrag je gestiegener Anzahl. Beim ersten Abruf entsteht je Endgegner ein Eintrag
  mit dem Stand von Blizzard; frühere Einzelsiege sind nicht rekonstruierbar.
- **Schalter je Charakter** unter „Meine Charaktere“ → Bearbeiten: „Offene Quests in der Gildenhalle zeigen“, Vorgabe an. Er blendet nur
  die Quests aus, nicht die Dungeon-Siege. Wechselt der Charakter den Benutzer, gilt wieder die Vorgabe.
- **Abruf:** mit der Armory, nur nach einem neuen Login; höchstens 2 Anfragen mehr je Charakter. Ein Fehler hält die Armory nicht auf.
  Titel, Gebiet und Typ lädt ein eigener Cronjob (alle 15 Minuten, 25 Quests). Bis dahin steht der englische Titel da, unter „Ohne Gebiet“.
- **ACP** „Charaktere“: Abschnitt „Quests im Hintergrund“. **Datenexport** des Kontos: offene Quests, Siege und der Schalter.
- **Löschung:** mit dem Charakter und nach 30 Tagen ohne Bestätigung durch Blizzard.
- **Kein neuer Stil nötig:** getestet mit Stil 1.1.8 und im Core-Stil.
- **Geprüft (lokal):** `activity-data-test.php` 42, `quest-companions-test.php` 13, `guild-hall-test.php` 60, `guild-hall-local.cjs` 137
  Prüfungen (Gast, Benutzer, Mitglied, Administrator; 390, 768, 1024, 1440 px; beide Stile; Tastatur; axe; kleinster gemessener Kontrast auf
  dem Pergament 5,56 : 1), PHPStan und Lint ohne Befund, dazu die übrigen Integrationsgruppen (`docs/ci.md`).
- **Beim Testen gefunden und behoben:** Die Gildenhalle antwortete mit HTTP 500 (den Modifier `default` gibt es in Templates nicht). Bei
  einer Neuinstallation antwortete die Startseite 15-mal mit HTTP 500, weil die neue Box die Region vor der Option abfragte.
- **Neuinstallation, Update 0.27.2 → 0.28.0 und Deinstallation** mit Seitenaufrufen währenddessen: Alle drei laufen durch, Plätze von Menüpunkt
  und Boxen stimmen, die Deinstallation hinterlässt keine Tabellen, Seiten, Boxen, Rechte oder Texte. **Bekannte Einschränkung:**
  `tests/install-window.sh` meldet je Installation 1 Fehlerseite (1 von 1462 und 1 von 672 Abrufen). Sie entsteht im Core
  (`MenuItem::getURL()` ohne Seite, während Menü- und Seiten-Cache neu entstehen) und kommt bei 0.27.2 ebenso vor (je Lauf 1). Danach tritt sie nicht mehr auf.
- Paket 234 482 Byte, SHA-256 `89d454d7322f44ff81cb324482fbff96db90070271ead7a53948d238b137d8b5`.
- **Offen:** Datenschutztext (Vorschlag im Plan §7) vor dem Einschalten des Rechts auf der Zielseite; ob ein weiterer Sieg den Zeitpunkt
  überschreibt; ob Raidbosse erscheinen.

## Versionshinweise 0.27.2 (2026-12-27)

Anlass: Sichtung von 0.27.1 durch den Inhaber. Bestätigt: „das Armory ist so besser“, Antippen öffnet die Beschreibung, die Punkte von einem Charakter stimmen
mit dem Spiel überein. Wunsch: am Laptop und PC alle drei Bäume offen nebeneinander, nur mobil ein Baum ohne Punkte eingeklappt.

- **Ab 1025 px** stehen alle drei Bäume offen in einer Zeile, der mit den meisten Punkten vorn. **Bis 1024 px** (mobile Ansicht des Core mit
  Menüsymbol, also auch Tablets) bleibt ein Baum ohne Punkte eingeklappt und lässt sich öffnen.
- Umsetzung nur mit Vorlage und CSS, ohne Skript: kein Umspringen beim Laden. Abstand der Bäume 24 bis 80 px je nach Breite.
- Keine Änderung an Daten oder Abrufen. Stil 1.1.8 bleibt.
- **Geprüft (lokal, Chromium):** Update 0.27.0 → 0.27.2 und 0.27.1 → 0.27.2; `talent-photo-local.cjs` 133 Prüfungen (neu: 1025 px, eine Zeile, mobil auf-
  und zuklappen), `talent-tree-refresh-test.php` 54, `media-local.cjs` 40, `cards-local.cjs` 44: 0 Fehler.
- Paket 218 641 Byte, SHA-256 `fd5fbf25984576d0ba42eeb944d1b9e96ff48e708a4fa53216327d6dfc5a4796`.

## Versionshinweise 0.27.1 (2026-12-27)

Anlass: Sichtung von 0.27.0 auf der Testinstanz. Nur `style/lootAndOrderArmory.scss`; keine Änderung an Daten, Vorlagen oder Abrufen.

- **Talentbäume mittig**, samt Überschrift, auf dem Telefon untereinander, am PC nebeneinander; gilt in jedem Stil.
- **Berufe** über die ganze Breite und mehrspaltig, wenn die Talentbäume darüber stehen (vorher blieb am PC die rechte Hälfte leer).
- **Werte:** Spaltenabstand 24 statt 40 px, damit „Schaden pro Sekunde (Waffenhand)“ mit dem Rahmen aus Stil 1.1.7 einzeilig bleibt.
- Das Pergament kommt aus **Stil 1.1.7** (`docs/release-notes.md`).
- **Geprüft (lokal, Chromium):** Update 0.27.0 → 0.27.1, `talent-photo-local.cjs` 110 Prüfungen, 0 Fehler (neu: Mitte der Bäume, Pergament, axe über die
  ganze Armory, auch in der Bewerbung). Im hellen Core-Stil prüft axe weiter nur die Talente: Die Datenlisten daneben sind Core-Bausteine,
  deren gedämpfte Schrift dort 4,44 : 1 hat.
- Paket 218 066 Byte, SHA-256 `e15a6e2a5827a9dc799ebf213bcd321bd2f3df749847b54cba0d798cfbdb3ca6`.

## Versionshinweise 0.27.0 (2026-12-27)

Auftrag des Inhabers: „Mit Talentbaum und Gildenfoto anfangen, Plan dafür erstellen“, danach „Plan freigegeben mit deinen Empfehlungen.“
Plan, Entscheidungen E1–E5 und Abweichungen: `docs/roster-0.27.0-plan.md`. Befunde zur API: `docs/blizzard-api-forever.md` §10.

- **Talentbaum in der Armory**, auch bei Bewerbungen: Der Bereich „Talente“ zeigt je Baum alle Talente mit Symbol, Rang (`3/5`) und den
  Verbindungen. Mit der Maus erscheinen Beschreibung, nächster Rang und Voraussetzung als Tooltip, beim Tippen und mit der Tastatur als
  Dialog. Der Baum mit den meisten Punkten steht vorn, Bäume ohne Punkte sind eingeklappt.
- **Rückfall:** Fehlt der Baum noch, passt er nicht zu den Punkten oder stammt der Armory-Stand von vor 0.27.0, stehen dort wie bisher nur die Punkte.
- **Box „Gildenfoto“** unter dem Inhalt von Dashboard und Gilden-Roster: höchstens 15 Figuren, zuerst Mains, dann nach Rang und Stufe,
  ab 9 in zwei Reihen. Darunter die Namen mit Verweis auf die Armory und „und N weitere“. Unter zwei Figuren erscheint sie nicht.
  Die Horde-Kulisse mit Rahmen kommt aus **Stil 1.1.6**, sonst ist der Hintergrund schlicht.
- **Recht** für beides: `user.lootandorder.canViewRoster` wie bisher, kein neues.
- **Neuer Cronjob** alle 15 Minuten: höchstens 9 Talentbäume und die Symbole von 2 Bäumen je Lauf, Klassen der Gilde zuerst. Nach der
  Installation füllt er sich in 14 Läufen (rund 3½ Stunden). Danach erneuert er alles nach 29 Tagen. Stand in der ACP-Übersicht.
- **Datenbank:** neue Tabelle `wcf1_lootandorder_talent_tree` (Spieldaten); `wcf1_lootandorder_armory_image` mit `width` und `height`.
  Figuren von vor 0.27.0 haben keine Maße; der nächste Armory-Abruf lädt sie neu, bis dahin fehlen sie auf dem Foto.
- **Je Charakter kein zusätzlicher Abruf.** Der Export persönlicher Daten enthält die Ränge, weil er den Armory-Stand vollständig ausgibt.
- **Datenschutzerklärung der Zielseite** am 2026-12-27 als Gast gelesen, Abschnitt „Registrierung und Anmeldung mit Battle.net“: „öffentliche
  Spieldaten (z. B. Name, Realm, Stufe, Klasse, Volk, Gildenrang, Ausrüstung und Berufe)“. Die Aufzählung ist offen („z. B.“), nennt Talente und
  Figurbild aber nicht. Vor der Installation dort ergänzt (Abschnitt „0.27.2, Stil 1.1.8 und Raids 0.4.1 auf der Zielseite“).
- **Offen:** Darstellung bei
  Charakteren mit zwei Talentgruppen ungeprüft (keiner der 7 hat eine zweite).
- Paket 217 936 Byte, SHA-256 `075e1dc5ec63a63e1835da0a760f19e39ea642533bf7e47b276a4abb9701d8b0`.

### Tests 0.27.0 (lokal, 2026-12-27)

| Prüfung | Ergebnis |
|---|---|
| Build mit PHPStan, XSD, Sprachschlüsseln und SCSS | 0 Fehler |
| `talent-tree-data-test` (echte Antworten von 6 Bäumen) | 86 Prüfungen, 0 Fehler; einmalig alle 27 Bäume: 467 Talente, 72 Voraussetzungen (74 abzüglich der 2 Gegenrichtungen) |
| `guild-photo-layout-test` (Maße der 7 echten Figuren) | 263, 0 Fehler |
| `talent-tree-refresh` (Datenbank, API als Attrappe) | 54, 0 Fehler: Reihenfolge, Fehler, Drosselung, Sprachwechsel, Erneuerung, Rückfall |
| `guild-photo` (Datenbank) | 19, 0 Fehler: 0, 1, 2, 5, 6 und 42 Mitglieder, ohne Recht, Bilder ohne Maße |
| `talent-photo` (Browser, 390, 768, 1024 und 1440 px, Stil „Loot & Order“ und Core-Stil, axe) | 83, 0 Fehler, dreimal hintereinander |
| Übrige 25 Gruppen der Integrationssuite | alle grün |
| Update 0.26.1 → 0.27.0 mit Daten, Seitenabrufe währenddessen | 420 Abrufe, 0 Fehler; alter Armory-Stand zeigt weiter die Punkte |
| Deinstallation und Neuinstallation, Seitenabrufe währenddessen | 336 und 874 Abrufe, 0 Fehler; danach keine Tabelle, Box, Cronjob oder Sprachvariable übrig |

- **Gefunden und behoben:** gedämpfte Schrift im Core-Stil nur 4,44 : 1; Unterschrift verdeckte auf dem Telefon die Füße; Figuren nutzten nur
  die halbe Höhe; hintere Reihe schien zu schweben; Verbindungslinien 2 px neben der Mitte.
- **Einmal rot, dann geklärt:** `talent-photo` schlug im ersten Gesamtlauf bei „Core 768 px“ an. Der Core schreibt die CSS-Datei eines Stils beim ersten
  Aufruf nicht in einem Schritt; gleichzeitige Aufrufe bekamen in 2 von 4 Durchgängen eine leere oder keine Datei, danach in 0 von 4.
  Der Test ruft jeden Stil jetzt zuerst einmal allein auf.
- **Nicht geprüft:** echte API und echter Cronjob in der Instanz, Safari, Talentzahlen gegen das Spiel (vorgesehen auf der Testinstanz).

## Versionshinweise 0.26.1 (2026-12-26)

Wunsch des Inhabers bei der Prüfung von Etappe 9: „Bei der Verknüpfung mit Battle.net unter Meine Charaktere sollte auch das Battle.net
Logo auf dem Button sein.“

- „Mit Battle.net verknüpfen“ und „Charaktere neu einlesen“ (derselbe Knopf nach der Verknüpfung) zeigen links das Symbol `battle-net`
  des Core (Font Awesome), wie der Knopf „Mit Battle.net anmelden“. Kein neues Bild im Paket.
- Paket 203 106 Byte, SHA-256 `e171a21cb5d8b009b51a146c6ae1735e37be9485e4ee2fa2977cd3ef9f8896f0`.
- Tests: `battlenet-link-local.cjs` 15 (vorher 12): Symbol gezeichnet, vor dem Text, mittig und im Knopf, auch bei 320 px. Gegenprobe mit
  0.26.0: 3 Fehler.

## Versionshinweise 0.26.0 (2026-12-26)

Etappe 9 (`docs/guild-plugins-open-items.md` O10), Befund K8. **Keine sichtbare Änderung**, keine neue Tabelle, Spalte oder Option.

- Große Klassen geteilt; die Methoden sind wortgleich verschoben, nur Namen wurden angepasst:

| Vorher | Zeilen vorher → nachher | Herausgelöst |
|---|---|---|
| `CharacterStore` | 1037 → 702 | `CharacterLevelUps` (Aufstiege), `OfficerAssignment` (Zuordnung durch Offiziere), `CharacterSelection` (Main und Rolle) |
| `CharacterArmory` | 861 → 541 | `ArmoryImages` (gespeicherte Bilder und Symbole) |
| `BlizzardApiClient` | 771 → 604 | `ApiThrottle` (Drosselung), `ImageDownload` (Bilder laden und prüfen) |

- Das Speichern des letzten Ergebnisses stand fünfmal gleich im Code und liegt jetzt in `TStoredStatus` (`ArmoryRefresh`,
  `GuildMemberGroupSync`, `GuildRosterSync`, `ProfileRefresh`, `RecipeRefresh`).
- **Reihenfolge der Updates:** zuerst Roster, dann Bewerbungen. Bewerbungen 0.6.0 laufen auch mit Roster 0.26.0:
  `CharacterArmory` behält dafür fünf Weiterleitungen (`@deprecated`).
  Geprüft mit dem veröffentlichten Paket 0.6.0 und dessen Tests (65 und 41 Prüfungen, 0 Fehler).
- Ältere Abschnitte dieser Datei nennen die alten Klassennamen.
- Typangaben nach PHPStan ergänzt (`docs/ci.md` „Statische Analyse“).
- Paket 203 099 Byte, SHA-256 `1a5fc7ac8131c417a7e8cdb39edf9f9d3e2e60757c08b01af85865b2975ecf7d`.
- Tests: dieselben wie bei 0.25.0, in den Tests nur Klassennamen angepasst; alle 23 Gruppen grün.

## Versionshinweise 0.25.0 (2026-12-26)

Wunsch des Inhabers beim Ansehen von Etappe 8 (2026-12-26): Symbole der Berufe und „ein leichtes Highlight eines Max Level chars“.

- **Berufs-Symbole:** `/data/wow/media/profession/{id}` liefert für alle 12 Berufe ein Symbol (`docs/blizzard-api-forever.md`
  Abschnitt 9). Gezeigt vor dem Namen im Berufe- und im Rezept-Verzeichnis und auf der Charakterseite. Der Gildenabgleich holt sie wie
  die Symbole der Klassen (Schlüssel `prof-<ID>`), einmalig 12 API- und 12 Bildabrufe, danach erst wieder kurz vor Ablauf der 30 Tage.
  Bis zum ersten Abgleich nach dem Update steht ein Platzhalter; ausgeliefert werden die Bilder vom eigenen Server.
- **Höchststufe:** Ab der Stufe aus der ACP-Option „Höchststufe“ (Vorgabe 60) steht die Zahl fett in der Verweisfarbe, im Gilden-Roster
  auch der Balken. Bisher war dort nur der rote Balken voll. Ebenso auf der Charakterseite, in „Meine Charaktere“ und im Kasten
  „Main-Charakter“. Volle Fertigkeit bei Berufen wird nicht hervorgehoben.
- Keine neuen personenbezogenen Daten, keine neue Tabelle oder Spalte.
- Paket 200 690 Byte, SHA-256 `ccf3e5628f821823aa738d91e3bca9c596c2af3ad16ed27f8fce24b5578be354`.
- Tests: `game-data-test.php` (201), `game-icons-test.php` (Fälle 17 und 18), `tests/style/cards-local.cjs` (44).
- **Testinstanz:** Freigabe „Ja“ am 2026-12-26 (Installation bei grünem Prüflauf; Lauf 51990262696 mit 22/22, Prüfsumme gleich).
  Installiert 18:43:45–18:45:57 UTC, `step=success`, keine Seitenfehler. Nachkontrolle nur lesend ab 18:46:12 UTC: sechs Ansichten
  bei 390 und 1440 px mit HTTP 200, keine Überbreite, keine Skriptfehler, Ausnahmeprotokoll leer. Berufs-Symbole nach dem ersten
  Abgleich vorhanden (Berufe 29, erste Rezeptseite 50, Charakterseite 5; 0 Platzhalter, 0 defekte Bilder). Die Hervorhebung ist dort
  nicht zu sehen, weil kein Charakter Stufe 60 hat (höchste: 53); geprüft ist sie nur lokal.

## Versionshinweise 0.24.0 (2026-12-26)

Etappe 8 (`docs/guild-plugins-open-items.md` O10), Entwurf der Karten vom Inhaber freigegeben am 2026-12-26 („Ja“).

- **Karten auf dem Handy (S1):** Gilden-Roster, Berufe, Rezepte und „Rezepte von <Charakter>“ kennzeichnen ihre Spalten für die
  Kartenansicht des Stils ab 1.1.0 (`TLootAndOrderCardColumns`, `LootAndOrderCardColumnRenderer`). Ohne diesen Stil ändert sich nichts.
  Auf der Rezeptkarte entfällt „Anzahl“; danach sortieren geht weiter.
- **Namen unter „Bekannt bei“ (K26):** 24 statt 19 px hoch, auch am PC.
- **Druck der Charakterseite:** Gegenstandsnamen werden ausgeschrieben statt gekürzt, dafür ist die Figur auf Papier schmaler (130 px).
- Paket 199 362 Byte, SHA-256 `df71e948c2426d4e92cf7f059c1cc30b3211cfb3b715aab470fec81aafdab5f4`.
- Tests und Testinstanz: `docs/release-notes.md` „1.1.0“.

## Versionshinweise 0.23.0 (2026-12-26)

Etappe 7 (`docs/guild-plugins-open-items.md` O10), freigegeben am 2026-12-26.

- **Export persönlicher Daten (Q1).** Der Export des Core (ACP → Benutzer → Benutzer bearbeiten) enthält unter
  `de.pf90.lootandorder.roster` das verknüpfte Battle.net-Konto und alle zugeordneten Charaktere mit Zuordnung, Berufen, Rezepten,
  Aufstiegen und Armory. Nicht enthalten: Bilder, wer einen Charakter zugeordnet hat, interne Zähler.
- **Konten zusammenführen (Q1).** Bisher löschte der Core mit dem alten Konto auch dessen Zuordnungen. Jetzt gehen sie vorher auf
  das Zielkonto über. Regeln:
  - Ein Konto hat höchstens ein Battle.net-Konto: Es bleibt das des Zielkontos, sonst das zuletzt aktualisierte.
  - Main bleibt der des Zielkontos, sonst der zuletzt zugeordnete.
  - Gildencharaktere eines wegfallenden Battle.net-Kontos gelten danach als durch den zusammenführenden Administrator zugeordnet;
    sonst würde sie das nächste Verknüpfen entfernen.
  - Die Gildengruppe wird danach abgeglichen.
  - Schlägt etwas fehl, bricht das Zusammenführen ab, bevor der Core ein Konto löscht; es lässt sich wiederholen.
- **Grenzen:** Charaktere eines wegfallenden Battle.net-Kontos **außerhalb** der Gilde bleiben nur bis zum nächsten Verknüpfen.
- Paket 198 316 Byte, SHA-256 `04e71d83d96b88d82d45187e96870299e6451a6c3348a12b95d6b7d1885706e7`.

## Tests Etappe 7 (lokal, 2026-12-26)

Roster 0.23.0, Bewerbungen 0.5.0 und Raids 0.4.0, als Update von 0.22.0, 0.4.3 und 0.3.2 installiert (`step=success`, 0 Seitenfehler).

| Prüfung | Ergebnis |
|---|---|
| `tests/privacy/privacy-local.cjs`: Export und Zusammenführen über die echten ACP-Seiten, zweimal nacheinander, davor ein absichtlicher Fehler | 31/31, sechsmal hintereinander |
| `tests/privacy/merge-store-test.php`: zwei alte Konten auf einmal, Konflikte bei Battle.net-Konto, Main und Raid-Anmeldung, erneutes Verknüpfen | 12/12 |
| `tests/raids/cleanup-local.php`: Raid-Ende 10 Minuten vor und nach der 90-Tage-Grenze | 12/12 |
| `tests/raids/leadership-local.cjs`: Hinweis statt Roster nach 90 Tagen, keine neuen Einträge, axe-core | 47/47 |
| Gegenprobe mit fünf eingebauten Fehlern (Nachweis nicht umgewandelt, falsche Reihenfolge, Frist 80 Tage, Name des Bewerbers gesetzt, fremde Bewerbungen im Export) | alle fünf erkannt |
| Alle 20 Gruppen von `scripts/ci/integration-test.sh` | 20 von 20 grün |

Echter Kalender: Abschnitt „Etappe 7 auf der Testinstanz“.

## Versionshinweise 0.22.0 (2026-12-26)

Etappe 5 der Prüfung vom 2026-12-25 (Befunde R3, K6, R6, K1, K2, K3, K7 und zwei Korrekturen). Freigabe des Inhabers
(2026-12-26): „Ja, Etappe 5 mit beiden Korrekturen freigegeben“, einschließlich der Installation auf der Testinstanz bei
grüner CI. Neue Spalten: `character.profileFailures`, `character_armory.failures`, `recipe.failures`.

- **Kennwort vor dem Verknüpfen (R3, F5):** „Mit Battle.net verknüpfen“ fragt zuerst nach dem Kennwort des Forums. Genutzt
  wird die Abfrage des Core (`TReauthenticationCheck`), wie bei der Verwaltung des zweiten Faktors. Wie dort gilt sie danach
  in derselben Sitzung weiter (Core: 2 Stunden, höchstens 12 Stunden nach der Eingabe). Konten ohne Kennwort (`authData`)
  überspringt der Core. Geprüft wird vor der Weiterleitung und noch einmal vor dem Speichern, falls bei Blizzard ein
  anderes Konto gewählt wurde. „Charaktere neu einlesen“ mit demselben Konto fragt nicht.
- **Benachrichtigung (F5):** Nach jeder neuen Verknüpfung „Ein Battle.net-Konto wurde mit deinem Benutzerkonto verknüpft …“
  (Ereignis `linked`, eigene Kategorie in den Einstellungen). Ab Werk eingeschaltet, **ohne E-Mail**: WoltLab rät von
  E-Mails als Vorgabe ab ([Dokumentation](https://docs.woltlab.com/6.2/package/pip/user-notification-event/), „Avoid using this
  option“), und das XML-Schema des Core kennt das Feld nicht. Mitglieder können die E-Mail selbst einschalten.
- **Rückfrage beim Trennen (K6):** „Verknüpfung aufheben“ zeigt vorher, was dabei gelöscht wird.
- **Fehlerhafte Charaktere halten die übrigen nicht mehr auf (R6):** Armory-, Profil- und Rezeptabruf nehmen den am
  längsten nicht versuchten Eintrag zuerst. Bis 0.21.0 endete der Lauf beim ersten Fehler, und derselbe Eintrag stand beim
  nächsten Mal wieder vorn. Jetzt verdoppelt sich die Wartezeit je Fehlschlag (`RefreshBackoff`): Armory 10 Minuten bis
  3 Stunden, Profile 30 Minuten bis 1 Tag, Rezepte 10 Minuten bis 1 Tag. Nach 3 Fehlern in einem Lauf (vermutlich ein
  Ausfall bei Blizzard) endet er.
- **Drosselung (K2):** Antwortet Blizzard mit 429 (oder 503 mit `Retry-After`), geht bis zum genannten Zeitpunkt keine
  Anfrage mehr hinaus, auch nicht in anderen Aufrufen und Cronjobs (Registry `throttledUntil`). Ohne lesbare Angabe 60
  Sekunden, höchstens 1 Tag. Der Lauf endet und zählt nicht als Fehlversuch. Laut
  [Blizzard](https://community.developer.battle.net/documentation/guides/getting-started) (abgerufen 2026-12-26) gelten
  36.000 Anfragen je Stunde und 100 je Sekunde; einen Kopf `Retry-After` erwähnt die Seite nicht. Ausgenommen sind die
  Kontoabfrage bei der Anmeldung (`/userinfo`) und Fehler des Bildservers.
- **Ein Abruf je Charakter (K1):** Rufen mehrere Besucher dieselbe Armory auf, holt nur einer die Daten (`GET_LOCK` der
  Datenbank, ohne Warten). Die übrigen sehen den bisherigen Stand oder „wird gerade geladen“.
- **Bilder beim Laden begrenzt (K3):** Abbruch bei mehr als 4 MB schon beim Empfang, höchstens 8 Millionen Pixel (geprüft
  vor dem Entpacken), keine Weiterleitungen.
- **PKCE (K7): nicht eingebaut, weil Blizzard es nicht ausweist.** Der Core könnte es (`usePkce()`). Blizzards
  [OpenID-Konfiguration](https://oauth.battle.net/.well-known/openid-configuration) nennt kein
  `code_challenge_methods_supported`; laut [RFC 8414 §2](https://www.rfc-editor.org/rfc/rfc8414.txt) heißt das: „If omitted,
  the authorization server does not support PKCE.“ Auch
  [Blizzards Anleitung](https://community.developer.battle.net/documentation/guides/using-oauth/authorization-code-flow) nennt
  die Parameter nicht (alles abgerufen 2026-12-26). Schutz bleiben `state` und das Client-Secret auf dem Server.
- **Zusatz a:** Unter der Armory stand „etwa stündlich aufgefrischt“, was bei Bewerbungen nicht stimmt; jetzt „regelmäßig“.
- **Zusatz b:** Nie erfolgreich geladene Armory-Einträge gelten nicht mehr als „älter als 30 Tage“. Bisher löschte und
  meldete sie jeder Lauf und verlor dabei ihre Wartezeit.

**Bekannte Grenze:** Das Bewerbungspaket (unverändert) verbucht einen Abruf während der Drosselung als Fehler mit seiner
eigenen Wartezeit. Eine Anfrage an Blizzard geht dabei nicht hinaus.

## Tests 0.22.0 (lokal, 2026-12-26)

Lokale Instanz (Core 6.2.9), Update 0.21.0 → 0.22.0 ohne Seitenfehler. Es ging keine Anfrage an Blizzards Schnittstellen;
beim ersten Lauf des Browsertests lud der Testbrowser einmal Blizzards Anmeldeseite (Client-ID `dummy`), seitdem erreicht er
nur noch `localhost`.

| Prüfung | Ergebnis |
|---|---|
| `battlenet-link` (neu): Datenbanktest und Browser | 15 und 12, alle grün: falsches Kennwort bleibt gesperrt, richtiges leitet zu Blizzard weiter, Konto mit `authData` ohne Abfrage, Benachrichtigung, Rückfrage mit Abbrechen und Bestätigen |
| `armory-lock` (neu): zehn gleichzeitige PHP-Prozesse | 6, alle grün: 1 Profilabruf, 9 Aufrufe „wird gerade geladen“; ohne die Sperre 10 Abrufe |
| `api-client` | 126 (vorher 94): Drosselung auch in der nächsten PHP-Anfrage; Bild mit 40 MB von einem lokalen Server: mit `Content-Length` 0 Bytes geladen, ohne höchstens 6 MB |
| `armory-refresh` | 62 (vorher 46): ein Charakter mit dauerhaftem Fehler wird in 8 Stunden 6-mal statt 32-mal versucht, die übrigen bleiben frisch |
| `character-store`, `recipe-refresh`, `refresh-backoff-test.php` | 113 (vorher 108), 96 (vorher 83), 11 (neu, im Build) |
| Gegenproben: 15 einzeln eingebaute Fehler | alle machen den zugehörigen Test rot |
| Alle 16 Datenbank- und Browsertests (`scripts/ci/integration-test.sh`) | grün, 16 von 16 |

Zwei ältere Prüfungen erwarteten den Abbruch beim ersten Fehler und sind an die neue Regel angepasst.

**Nicht geprüft:** eine echte Drosselung durch Blizzard (nur nachgestellt).

## Versionshinweise 0.21.0 (2026-12-25)

Etappe 3 „Datenverlust verhindern“ (Befunde R2 Teil 2, R4, R5, R7 und K4 der Prüfung vom 2026-12-25), Freigabe des
Inhabers vom selben Tag: „Etappe 3 freigegeben, Installation auf der Zielseite auch“. Austrittsregel: Entscheidung F3.

- **Leere oder unvollständige Kontoantwort löscht nichts mehr (R5).** Bei HTTP 404, leerer Liste oder nicht lesbaren
  Einträgen bleiben alle bisherigen Zuordnungen. „Meine Charaktere“ zeigt dann einen Hinweis mit der Zahl. Entfernen geht
  mit „Verknüpfung aufheben“. Nur eine vollständig gelesene Liste entfernt Charaktere, die nicht mehr im Konto sind.
  Verknüpft jemand ein **anderes** Battle.net-Konto als bisher, enden die Nachweise des alten Kontos wie zuvor.
- **Anmeldung ohne Charakterliste (R4).** Scheitert nur `/profile/user/wow`, läuft die Anmeldung weiter; der Fehler steht
  im Fehlerprotokoll, die Liste wird bei der nächsten Anmeldung gelesen. Bei der Registrierung steht dann „Blizzard hat
  deine World-of-Warcraft-Charaktere gerade nicht geliefert“. Die Verknüpfung auf „Meine Charaktere“ meldet den Fehler
  weiterhin, weil es ohne Liste nichts zu übernehmen gibt.
- **Austritt aus der Gilde (R7, F3).** Ein Charakter verliert den Rang erst, wenn er in zwei Abgleichen mit mindestens sechs
  Stunden Abstand fehlt und dazwischen nicht vorkam. Fehlt mehr als die Hälfte der Gilde, wird niemand entfernt; der Status
  lautet dann „In der Antwort von Blizzard fehlt mehr als die Hälfte der Gilde …“.
  - **Abweichung vom Plan:** Der Plan wollte den Abstand über `lastRosterSeen` messen. Das reicht nicht: Nach einer Pause von
    mehr als sechs Stunden (die Cronjobs laufen nur mit Besuchern) hätten wieder zwei fehlerhafte Abrufe kurz nacheinander
    genügt. Deshalb gibt es die neue Spalte `rosterMissingSince` (Zeitpunkt des ersten Fehlens).
  - **Ergänzung:** Knopf „Austritte bestätigen“ in der ACP-Übersicht. Er erscheint nur, wenn mehr als die Hälfte seit
    mindestens sechs Stunden fehlt. Ohne ihn bliebe ein echter Massenaustritt für immer blockiert.
  - **Ergänzung:** Stellt ein Administrator eine andere Gilde ein, verlieren die Mitglieder der alten den Rang sofort; die
    Halbregel hätte den Wechsel sonst verhindert. Erkannt wird das ab dem ersten Abgleich mit 0.21.0.
- **Zuordnungen durch Offiziere ruhen (R7)**, statt beim Austritt gelöscht zu werden: ohne Wirkung auf „Meine Charaktere“,
  Main, Armory und Raid-Berechtigung, im ACP mit „ruht“ gekennzeichnet. Kehrt der Charakter zurück, gilt sie wieder (mit
  Main, Rolle und Spezialisierung). Sonst endet sie 30 Tage nach dem letzten Abgleich mit dem Charakter, und der Datensatz
  wird gelöscht. Die 30 Tage sind eine Festlegung der Umsetzung, passend zur 30-Tage-Regel des Pakets.
- **Doppelte Verknüpfung (K4).** Beim Nachstellen zeigte sich mehr als im Bericht: Von zwei gleichzeitigen Versuchen scheiterte
  der zweite nicht, sondern übernahm still die Charaktere, während das Konto beim ersten blieb. Jetzt gelingt einer, der andere
  bekommt „Dieses Battle.net-Konto ist bereits mit einem anderen Benutzerkonto verknüpft.“
- **Deinstallation (R2 Teil 2):** leert `authData` der über Battle.net angemeldeten Konten. „Kennwort vergessen“ schickt danach
  eine E-Mail statt auf eine Seite zu leiten, die es nicht mehr gibt. Eine Neuinstallation stellt die Anmeldung für diese
  Konten nicht wieder her. Text der Option angepasst.
- **Datenbank:** neue Spalte `rosterMissingSince` in `wcf1_lootandorder_character`. Keine neuen Rechte, Optionen oder Cronjobs.
  Update über `fromversion="0.*"`.
- **Folge im Alltag:** Austritte werden frühestens nach sechs Stunden sichtbar statt nach etwa zwei; so lange bleiben auch die
  Gruppe für Gildenmitglieder und die Raid-Berechtigung bestehen.
- Paket (lokaler Build, zweimal byte-gleich) 187 485 Byte, SHA-256
  `05e0cd4b2d085763d8cfa976a3a24b2c9652598c69537bda8bcbd3a53c8315db` (= lokal installiert und getestet).

## Tests 0.21.0 (lokal, 2026-12-25)

Lokale Instanz (Core 6.2.9), Update 0.20.1 → 0.21.0, Deinstallation von Roster und den vier abhängigen Paketen, danach
Neuinstallation: jeweils ohne Seitenfehler.

| Prüfung | Ergebnis |
|---|---|
| `tests/roster/incomplete-responses-test.php` (neu, zuerst geschrieben) | mit 0.20.1: 25 von 45 rot (Zuordnungen 3 → 0, Gilde 8 → 1, zweite Verknüpfung übernimmt 2 Charaktere); mit 0.21.0: **52/52** (7 Prüfungen kamen während der Umsetzung dazu) |
| Gegenproben: 12 einzeln eingebaute Fehler | alle 12 machen den neuen Test rot |
| Alle 13 Datenbank- und Browsertests (`scripts/ci/integration-test.sh`) | grün; `character-store` 108 (zwei mehr, neue Austrittsregel), `log-secrets` 147 (prüft jetzt auch den Eintrag, den die Anmeldung selbst schreibt) |
| „Kennwort vergessen“ im Browser, Konto mit `authData`, nach der Deinstallation | 0.20.1: Weiterleitung auf HTTP 404; 0.21.0: E-Mail „Kennwort vergessen“ an die Adresse des Kontos |
| ACP-Übersicht und „Charaktere zuordnen“, 1440 px und iPhone 13 | Hinweis mit und ohne Knopf, „ruht“ ohne Verweis auf die Armory, keine Überbreite, 0 Skriptfehler; Bestätigung ohne erreichbare API: „nichts geändert“ |
| Meldungen in Deutsch und Englisch, je 7 Fälle (Einzahl, Mehrzahl, 0) | Text geprüft |

**Nicht geprüft:** echte unvollständige Antworten von Blizzard (nur nachgestellt); „Austritte bestätigen“ mit echter Antwort im
Browser (die Regel dahinter prüft der Datenbanktest).

## Versionshinweise 0.20.1 (2026-12-25)

Etappe 1 nach der Prüfung vom 2026-12-25 (Befunde R1 und R2), Freigabe des Inhabers vom selben Tag: „Zu 1: ja,
freigegeben“. Übrige Etappen und Entscheidungen: `docs/guild-plugins-open-items.md` O10.

- **Zugangstoken nicht mehr im Fehlerprotokoll (R1).** Der Core schreibt bei einem Fehler die Aufrufkette mit allen
  Argumenten ins Protokoll und schwärzt nur Parameter mit dem Attribut `#[\SensitiveParameter]` oder mit den Namen
  `password`, `passphrase` und `secret` (`core.functions.php`, `sanitizeStacktrace()`). Das Attribut steht jetzt an allen
  Parametern mit Token (`BlizzardApiClient`, `TBattleNetOauth`, beide Battle.net-Aktionen, `BattleNetLogin`,
  `LoginResponseReport`).
- **Abgeschnittene Antworten (beim Schreiben des Tests gefunden):** Bei ungültigem JSON nimmt `JSON::decode()` des Core
  die ersten 250 Zeichen der Antwort in die Meldung auf, bei der Token-Anfrage also das Token. `BlizzardApiClient` und
  `TBattleNetOauth` melden den Fehler jetzt ohne die Exception des Core als Vorgänger.
- **Text der Option „Anmeldung mit Battle.net erlauben“ berichtigt (R2, Teil 1).** Er versprach, Konten ohne Kennwort
  könnten sich nach einer Deinstallation über „Kennwort vergessen“ helfen. Tatsächlich leitet der Core Konten mit
  gespeicherter Battle.net-Anmeldung auf eine Seite des Pakets um, die es dann nicht mehr gibt (404). Der Text nennt
  jetzt den Weg über den Administrator. Die technische Lösung folgt in Etappe 3.
- Keine Änderung an Datenbank, Rechten und Cronjobs. Update über `fromversion="0.*"`.
- **Nach dem Update auf der Zielseite:** vorhandene Fehlerprotokolle auf Einträge mit Token prüfen und löschen. Das
  Update ändert alte Protokolle nicht.
- Paket (lokaler Build, zweimal byte-gleich) 182 430 Byte, SHA-256
  `38d6705d8351da38c8d463735076653e12e441e2c8479f5809dc8c4b4f3838dc` (= lokal installiert und getestet).

## Tests 0.20.1 (lokal, 2026-12-25)

Lokale Instanz (Core 6.2.9). Update 0.20.0 → 0.20.1 (Archiv aus `releases/`, Prüfsumme OK), Deinstallation von
Roster und den vier abhängigen Paketen, Neuinstallation: jeweils ohne Seitenfehler; nach der Deinstallation keine Tabellen und Optionen
der Pakete mehr.

| Prüfung | Ergebnis |
|---|---|
| Build | alle Logiktests grün; neu `tests/sensitive-parameters-test.php` 15/15 (jeder Parameter mit Token oder Geheimnis trägt das Attribut; läuft auch im Build der Bewerbungen, 10/10) |
| `tests/roster/log-secrets-test.php` (neu, Protokollfunktion des Core, 503, Zeitüberschreitung, kaputtes und abgeschnittenes JSON) | **147/147**; Gegenprobe mit den veröffentlichten Versionen 0.20.0 und 0.3.0: 15 Fehlschläge |
| `api-client-test`, `character-store-test`, `guild-member-group-test`, `armory-refresh-test`, `game-icons-test`, `recipe-refresh-test` | 94/94 und 5/5, 107/107, 38/38, 46/46, 54/54, 83/83 |
| Raid-Paket 0.2.1 mit Roster 0.20.1 (`tests/raids/e2e-local.cjs`) | alle Prüfungen grün |
| Deinstallation mit einem Konto, das nur Battle.net als Anmeldung hat | „Kennwort vergessen“ führt auf 404; nach dem Trennen unter „Drittanbieter“ im ACP legt „Kennwort vergessen“ den Schlüssel an und meldet den Versand (lokal ohne Mailserver, Zustellung nicht geprüft) |

Nicht geprüft: echter Fehler von Blizzard. Beim Absenden der ersten Testbewerbungen gingen
zwei Abrufe mit erfundenem Token an Blizzard (Antwort 401) und ein Browseraufruf
mit der Client-ID „dummy“ an die Anmeldeseite (401); danach war der Zugang der lokalen Instanz gesperrt.
Weiter im Protokoll: die Adresse der Anfrage, die der Core immer schreibt. Beim Statuslink der Bewerbungen enthält sie
den Schlüssel; das behebt Etappe 4 (A1).

## Versionshinweise 0.20.0 (2026-12-18)

Wunsch des Inhabers (2026-12-18): Ob sich über die angebundene WoW-API Symbole der Spezialisierungen abrufen lassen,
statt der bisherigen eigenen Symbole. Nach der Prüfung (alle 27 Spezialisierungen liefern ein Symbol, s.
`docs/blizzard-api-forever.md` Abschnitt 8) beauftragt: „Ja einbauen, überall dort wo die Spezialisierung heute schon als
Text steht.“

Klarstellung vorab: Die eigenen Symbole des Inhabers sind die **Rollen-Symbole** (Tank/Heiler/Schaden). Für Rollen hat
die API weder Symbole noch ein Feld `role` (Abschnitte 6 und 7 dort). Sie bleiben deshalb unverändert. Das Symbol der
Spezialisierung kommt **dazu**, zwischen Rollen-Symbol und Namen.

- **Abruf und Speicherung** wie bei den Klassen-Symbolen (seit 0.8.4):
  - `BlizzardApiClient::getPlayableSpecializationMedia()` → `/data/wow/media/playable-specialization/{id}`
    (statischer Namespace, gleichzeitig, 404 = null);
  - `CharacterArmory::storeGameIcons()` hat den neuen optionalen letzten Parameter `$specializationIDs`. Er steht
    hinten, damit der Aufruf des Bewerbungspakets unverändert gilt. Gespeichert wird lokal unter dem Bildschlüssel
    `spec-<id>`, ohne Charakterbezug, also öffentlich wie Klassen-Symbole. Nur bekannte Spezialisierungen
    (`GameData::isSpecialization()`) werden abgefragt. Neu geladen wird nach derselben Frist wie bei den
    Klassen-Symbolen;
  - Der **Gildenabgleich** (stündlicher Cronjob, `GuildRosterSync`) holt fehlende oder veraltete Symbole aller 27
    Spezialisierungen, nicht nur der Klassen in der Gilde. „Meine Charaktere“ und das Raid-Paket zeigen auch Charaktere
    außerhalb der Gilde. Sind alle aktuell, gibt es keine Anfrage. Erster Lauf: 27 API-Abrufe und 25 Bilder. In WoW
    Forever teilen sich Waffen/Meucheln und Heilig (Paladin/Priester) je eine Datei; jede Adresse wird nur einmal
    geladen. Ein Fehler wird wie bisher protokolliert und ändert den Status des Abgleichs nicht. Scheitert der
    Abruf der Spezialisierungen, speichert dieser Lauf auch fällige Klassen- und Volks-Symbole nicht (die Ausnahme kommt
    vor dem Herunterladen). Der nächste stündliche Lauf versucht es erneut.
  - Ausgeliefert wie alle Armory-Bilder über `LootAndOrderArmoryImageAction` vom eigenen Server (eine Woche Cache);
    der Browser fragt Blizzard nicht an.
- **Anzeige** (20 px, Schmuck mit `alt=""` und dem Namen als `title`, weil der Name daneben steht):
  - Armory-Kopf, „Meine Charaktere“ und Spalte „Rolle“ im Gilden-Roster: über `__lootAndOrderRoleText` mit dem neuen
    optionalen Parameter `specializationIconUrl` (ohne ihn wie bisher). Ohne gespeichertes Symbol erscheint kein
    Platzhalter, weil das Rollen-Symbol schon davor steht;
  - **Talente-Block der Armory** (`__lootAndOrderArmoryPanels`, auch im Bewerbungspaket): Symbol vor jedem Baum mit
    bekannter ID, sonst der gestrichelte Platzhalter der Klassen-Symbole. Die Daten kommen aus `talentTrees` von
    `ArmoryView::variables()`. Die Liste hat die Klasse `lootAndOrderArmory__talents` mit `clear: both`. Ohne diese
    Regel stand der zweite Baum neben dem ersten, weil der Begriff mit Symbol höher ist als der Wert (Core:
    `dl.dataList` mit `dt` `float: left; clear: right`). Beim Testen gefunden, s. „Tests 0.20.0“;
  - Raid-Aufstellung: im Raid-Paket 0.2.1 (`docs/raids-package.md`).
  - **Nicht** in Auswahllisten (Bearbeiten-Seite des Charakters, Raid-Anmeldung): Ein natives `<option>` kann kein Bild
    enthalten.
- Code: `GameData::allSpecializationIDs()`, `GameData::isSpecialization()`; `ArmoryView::specializationIconUrl()`
  liest die Zeitpunkte aller 27 Symbole einmal je Anfrage; `Character::getSpecializationIconUrl()`;
  `CharacterArmory::isValidImageKey()` und `gameIconKeys()` kennen `spec-<id>`.
- Neue Fixture `tests/fixtures/blizzard-forever/playable-specialization-media.json`: echte Antworten aller 27 Abrufe
  vom 2026-12-18, ohne `_links`. `game-data-test.php` prüft sie gegen den Index (Build).
- Keine Änderung an Datenbank, Optionen, Rechten, Phrasen, Menü und Cronjobs.
- Update von 0.19.0 über `fromversion="0.*"`.
- Paket (lokaler Build, zweimal byte-gleich) 182 037 Byte, SHA-256
  `f6a153de0dcdd4b06f1f22a79c2dfa31bc85c596fdd98fc72a64791f8bf7ca2e` (= lokal installiert und getestet).

## Tests 0.20.0 (lokal, 2026-12-18)

Frische lokale Instanz (Core 6.2.9 nach `docs/development-environment.md` §3). Roster 0.19.0 aus `releases/`
(Prüfsumme OK) installiert, dann Update auf 0.20.0: `step=success`, 0 Seitenfehler. Zum Schluss beide Pakete
deinstalliert und den Update-Weg mit dem finalen Archiv wiederholt; die Zahlen unten stammen aus diesem letzten
Durchlauf. Raid-Paket 0.2.0 → 0.2.1 dazu mit dem Kalender-Ersatz (`docs/raids-package.md`).

| Prüfung | Ergebnis |
|---|---|
| Build | alle Roster-Logiktests grün; `game-data-test` **186/186** (vorher 153, 33 neu: alle IDs, Prüfung, Fixture mit je einem Symbol auf dem Bildserver, 25 Dateien und die 2 geteilten); XSD 6.2.9; SCSS-Testkompilat mit den Core-Mixins; Phrasenprüfung |
| `game-icons-test` | **54/54** (vorher 25; Attrappe mit den echten Antworten aus der Fixture): Schlüssel `spec-<id>`; Abruf nur bekannter IDs, Doppelte und 62 verworfen; 3 Abrufe, 2 Downloads (geteilte Datei einmal); zweiter Aufruf ohne Anfrage; Aufruf wie im Bewerbungspaket fragt keine Spezialisierung an; Ablauf lädt neu; Adressen über `ArmoryView` und `Character` (keine bei fremder oder fehlender Spezialisierung); Templates Rolle/Spezialisierung (Reihenfolge Rollen-Symbol → Symbol → Name, ohne Adresse kein Symbol) und Talente (1 Symbol, 2 Platzhalter); Gildenabgleich: 27 Abrufe, 25 + 5 + 3 Downloads, 27 Symbole gespeichert, zweiter Lauf ohne Medienabruf; HTTP 500 bei den Spezialisierungen ändert den Status nicht |
| Gegenprobe `game-icons-test` | absichtlich eingebaute Fehler in der installierten Kopie: ohne Prüfung bekannter IDs 2 Fehlschläge, Gildenabgleich ohne Spezialisierungen 3 Fehlschläge; danach wiederhergestellt, 54/54 |
| **Echter Abruf** über den Code des installierten Pakets (`CharacterArmory::storeGameIcons()` mit allen 27 IDs; App-Token per curl über den Netzwerk-Proxy geholt und nur in den statischen Cache der Klasse gelegt, nicht in die Registry) | **27/27** gespeichert in 1,9 s, alle `image/jpeg`, 56 × 56, 1 915–3 124 Byte, ohne Charakterbezug |
| `armory-refresh-test`, `recipe-refresh-test`, `character-store-test`, `api-client-test`, `guild-member-group-test` | 46/46, 83/83, 106/106 (107 ohne gesetzte API-Optionen: eine Prüfung läuft nur dann), 94/94, 38/38 |
| Oberfläche (neues `scripts/testenv/check-specialization-icons.cjs`, Playwright, 1440 px und iPhone 13; Testdaten `seed-character-recipes.php`, mit TestAdmin verknüpft: m01 Vergeltung, m03 Disziplin, m07 Wilder Kampf) | **34/34** im Core-Stil und **34/34** im Loot-&-Order-Stil 1.0.6 (aus `releases/`): „Meine Charaktere“ 3 Symbole, Gilden-Roster 2 (m07 nicht in der Gilde), Armory-Kopf je Charakter, Talente mit Symbol je Baum und Begriff/Wert auf einer Zeile; alle Symbole vom eigenen Server geladen (56 × 56, angezeigt 20 px), `alt` leer, nach dem Rollen-Symbol; keine Skriptfehler, keine fehlgeschlagenen Anfragen, keine fremden Hosts, keine Überbreite. Bildschirmfotos angesehen |

Beim Testen gefunden und behoben:
- **Talente-Block:** Im ersten Entwurf stand das Symbol mit Name in einer `inline-flex`-Hülle. Der Begriff wurde
  dadurch 27,3 px hoch, der Wert nur 22,2 px. Der zweite Baum rutschte neben den ersten, und der Doppelpunkt aus
  `dt::after` stand abgesetzt. Jetzt steht das Symbol direkt im `dt`, dazu `clear: both`: Begriff und Wert je 22 px auf
  einer Zeile (gemessen). Die Oberflächenprüfung kontrolliert das jetzt.
- **Testdaten:** `tests/raids/seed-local.php` und `seed-character-recipes.php` nutzen dieselben Blizzard-IDs (900001
  usw.). Der Raid-Seed übernahm den Paladin m01 als „Krieger“, und 6 Raid-Prüfungen schlugen fehl. Nach dem Entfernen
  der Roster-Testcharaktere lief alles grün. Kein Fehler im Paket; beim nächsten Test die Seeds nicht mischen.
- **Eigener Testfehler:** Vorrang von `&&` vor `||` in einer neuen Prüfung von `game-data-test`; korrigiert.

Nicht geprüft: Testinstanz und Zielseite (dort holt der erste stündliche Gildenabgleich nach dem Update die Symbole;
solange fehlen sie ohne Platzhalter bzw. mit Platzhalter im Talente-Block); englische Darstellung (keine neuen
Phrasen); Bewerbungspaket nur über das Rendern des geteilten Templates (`armory-refresh-test`), nicht installiert;
eine frische Neuinstallation von 0.20.0 ohne Vorversion (nur der Update-Weg).

## Versionshinweise 0.19.0 (2026-12-17)

Wunsch des Inhabers (2026-12-17, mit Bildschirmfoto des Berufe-Blocks einer Armory): Von der Armory eines Charakters
aus sollen sich seine Berufe bzw. Rezepte aufrufen lassen, „ähnlich der vorhandenen Rezepte seite, diese soll die Basis
sein, nur hart gefiltert auf den jeweiligen Charakter“. Nach der Machbarkeitsprüfung freigegeben mit „Version 0.19.0
umsetzen“.

- **Neue Seite „Rezepte von <Charakter>“** (`LootAndOrderCharacterRecipeListPage`, Kennung
  `de.pf90.lootandorder.roster.CharacterRecipeList`, z. B. `index.php?loot-and-order-character-recipe-list/12-name/`):
  - dieselbe Tabelle wie „Rezepte“ (`LootAndOrderRecipeGridView`): Rezept, Gegenstand mit Symbol, Menge, Reagenzien und
    Tooltip, Beruf; Suche und Filter „Beruf“ (Auswahl nur mit den Berufen dieses Charakters); 50 Zeilen je Seite;
  - ohne die Spalten „Bekannt bei“ und „Anzahl“, die bei einem einzelnen Charakter nichts aussagen;
  - **fest auf den Charakter beschränkt**: Die Charakter-ID ist kein Filter der Oberfläche, sondern ein Parameter der
    Grid View. Sie geht über `getParameters()` an die Schnittstellen, mit denen der Core die Zeilen beim Blättern,
    Sortieren und Filtern nachlädt (`core/grid-views/rows`, `…/row`, `GridViewFilterAction`); diese erzeugen die Grid
    View laut Quelltext von 6.2.9 mit `new $gridView(...$gridViewParameters)`. Entfernt man den Filter „Beruf“, bleibt
    es beim Charakter.
  - Auswahl wie „Rezepte“: Rezepte mit Reagenzien und noch nicht abgerufene, ohne Berufszauber wie „Angeln“ selbst
    (herstellbare Rezepte unter Angeln, z. B. „Fischglas“, stehen in der Liste).
  - Kopf „Rezepte von <Name>“ mit Verweis „Zurück zur Armory“; Brotkrumen Gilden-Roster › Armory des Charakters.
- **Verweise in der Armory** (Berufe-Block, `__lootAndOrderArmoryPanels`): Jeder Beruf mit mindestens einem gezeigten
  Rezept ist ein Verweis mit der Anzahl („Schmiedekunst 63 Rezepte“) auf die neue Seite mit vorgewähltem Beruf
  (`filters[professionID]`, abwählbar); darunter „Alle N Rezepte anzeigen“. Berufe ohne gezeigtes Rezept bleiben Text.
  Die Adressen baut `LootAndOrderCharacterPage`; das Bewerbungspaket, das das Template ebenfalls nutzt, übergibt sie
  nicht und zeigt den Block unverändert (die Build-Prüfung verbietet `$character` in den geteilten Templates).
- **Sichtbarkeit wie die Armory** (`CharacterArmory::canViewCurrentUser()`), nicht wie „Rezepte“: Gildenmitglieder mit
  Roster-Recht, der verknüpfte Benutzer auch ohne Roster-Recht und außerhalb der Gilde, Gruppen mit „alle Charaktere
  sehen“. Fehler wie in der Armory: unbekannter Charakter oder andere Region 404, Gildenmitglied ohne Recht 403,
  fremder Charakter außerhalb der Gilde 404. Dieselbe Prüfung steht in `isAccessible()` der Grid View, weil die
  Schnittstellen des Core die Charakter-ID aus der Anfrage übernehmen.
- **Charaktere außerhalb der Gilde**: Ihre Rezepte stehen in der Liste (`CharacterRecipeList` ohne Gildenbezug). Rezepte,
  die *nur* solche Charaktere kennen, lädt der Hintergrundabruf aber weiterhin nicht nach
  (`RecipeRefresh::knownByGuildCondition()`, unverändert); sie erscheinen mit englischem Namen als „Noch nicht geladen“.
  Eine Erweiterung des Abrufs würde zusätzliche API-Abrufe kosten und ist nicht Teil dieser Version.
- Code: neue Liste `CharacterRecipeList` (mit `countByProfession()` für die Verweise); `LootAndOrderRecipeGridView` mit
  optionalem Konstruktorparameter `characterID` (ohne ihn unverändert); Tooltip-Skript der Rezepttabelle als eigenes
  Template `__lootAndOrderRecipeTooltipScript` (Inhalt unverändert, genutzt von beiden Seiten; seit 0.32.0 `js/lootandorder/itemTooltip.js`); Symbolzeiten über
  `Recipe::loadIconTimes()` (vorher in `GuildRecipeList`); `Character` implementiert `ITitledLinkObject` statt
  `ILinkableObject` (gleiche Methoden, nötig für die Brotkrume).
- Neue Phrasen (de/en): `wcf.lootandorder.characterRecipes.title`, `.armory`, `.description`, `.noData`,
  `wcf.lootandorder.armory.professionRecipes`, `wcf.lootandorder.armory.allRecipes`.
- Keine Änderung an Datenbank, Optionen, Rechten, Menü und Cronjobs; keine zusätzlichen Abrufe bei Blizzard (die Zahlen
  kommen aus `wcf1_lootandorder_character_recipe`, die der Armory-Abruf schon füllt).
- Update von 0.18.0 über `fromversion="0.*"`.
- Paket (lokaler Build, zweimal byte-gleich) 180 222 Byte, SHA-256
  `d99db355f27bac27ff0f38e4b14c842f2bbaee1bb4c012396586187b5da5012d` (= lokal installiert und getestet).

## Tests 0.19.0 (lokal, 2026-12-17)

Frische lokale Instanz (Core 6.2.9 nach `docs/development-environment.md` §3). Roster 0.18.0 aus `releases/`
(Prüfsumme OK) installiert, dann Update auf 0.19.0: `step=success`. API-Zugangsdaten nur als Attrappe; keine Anfrage an
Blizzard. Testdaten für die Oberfläche mit dem neuen `scripts/testenv/seed-character-recipes.php` (m01 Rang 3, m03 Rang 5,
m07 ohne Gildenrang; Armory und alle 196 Gildenrezepte aus den Fixtures, 9 Läufe).

| Prüfung | Ergebnis |
|---|---|
| Build | alle Roster-Logiktests grün (unverändert); XSD 6.2.9; SCSS-Testkompilat mit den Core-Mixins; Phrasenprüfung (408 je Sprache); Prüfung „kein `$character` in den geteilten Armory-Templates“ hat den ersten Entwurf abgelehnt, danach grün |
| `recipe-refresh-test` | **83/83** (vorher 66, 17 neu): m01 84 von 87 Rezepten, ohne 4344 „Angeln“ und ohne 7425 eines anderen Charakters; je Beruf 129: 4, 164: 63, 185: 7, 186: 9, 356: 1; m03 119 von 121; m07 außerhalb der Gilde 24 von 25 inkl. 7425 (pending); Grid View ohne Charakter unverändert (keine Parameter, beide Gildenspalten, 191 Zeilen); mit Charakter als Zeichenkette über benannte Argumente wie im Core: Parameter `characterID`, ohne Gildenspalten, 84 Zeilen, Filter Bergbau 9; Beruf eines anderen Charakters (197) keine Auswahl, Filter verworfen; unbekannter Charakter und m07 (für die Sitzung des Tests) nicht zugänglich. Erwartete Zahlen unabhängig per Python aus den Fixtures |
| `armory-refresh-test` | **46/46** (1 neu): `__lootAndOrderArmoryPanels` wie im Bewerbungspaket gerendert: 5 Berufe, keine Verweise |
| `game-icons-test`, `character-store-test`, `guild-member-group-test`, `api-client-test` | 25/25, 106/106, 38/38, 5/5 + 94/94 |
| Oberfläche (neues `scripts/testenv/check-character-recipes.cjs`, Playwright, 1440 px und iPhone 13) | **31/31**: Armory m01 mit 5 Verweisen „Bergbau 9 Rezepte“, „Schmiedekunst 63 Rezepte“, „Kochkunst 7 Rezepte“, „Angeln 1 Rezept“, „Erste Hilfe 4 Rezepte“ und „Alle 84 Rezepte anzeigen“; Klick auf Bergbau: „Rezepte von M01 Surname“, 9 Zeilen inkl. „Gold verhütten“, Spalten Rezept/Gegenstand/Beruf, Brotkrumen Gilden-Roster › M01 Surname, Verweis zurück; alle Rezepte: Seite 1 mit 50, Seite 2 nach Nachladen durch den Core mit 34 Zeilen; Schnittstelle `core/grid-views/rows` mit Charakter 84 Zeilen auf 2 Seiten, sortiert Seite 2 weiter 84, „Kojotensteak“ (nur m03) 0 Treffer, im Gildenverzeichnis 1, Filter Bergbau 9; Tooltip beim Überfahren; m07 außerhalb der Gilde (Administrator) 24 Zeilen mit „Noch nicht geladen“; unbekannter Charakter 404; Gast: Rezeptseite wie Armory (403), m07 404, Schnittstelle mit m07 403; keine Überbreite; keine Skriptfehler |

Beim Testen gefunden und behoben:
- **Beschreibungstext** behauptete zuerst „Berufe ohne herstellbare Rezepte wie Angeln erscheinen hier nicht“. Die
  Fixtures zeigen unter Angeln das herstellbare „Fischglas“ (52639, 2 Reagenzien); der Text nennt jetzt nur den
  Berufszauber „Angeln“ selbst.
- **Testskript:** `sortField` und `sortOrder` sind Pflichtfelder von `GetRowsParameters` (Antwort 400 ohne sie); der
  erwartete Titel lautet „M01 Surname“ (`Character::getTitle()` mit Nachname).

Nicht geprüft: englische Darstellung (nur Build-Prüfung der Phrasen); Darstellung im Horde-Stil (lokal ohne
Stil-Paket); Bewerbungspaket nur über das Rendern des geteilten Templates, nicht installiert; Zugriff des verknüpften
Benutzers ohne Roster-Recht nur über die unveränderte Logik `CharacterArmory::canView()`, nicht in der Oberfläche;
Testinstanz und Zielseite mit echten Daten.

## Versionshinweise 0.18.0 (2026-12-14)

Wunsch des Inhabers (2026-12-14, mit zwei Bildschirmfotos der Seite „Rezepte“ auf dem iPhone): Beim Rezept- bzw.
Gegenstandssymbol fehle „ein Tooltip, der das Item öffnet oder anzeigt mit all seinen Informationen, wie auch beim
Armory“. Die zugleich vorgeschlagene Entfernung der Spalte „Anzahl“ hat der Inhaber nach der Machbarkeitsprüfung
verworfen, wörtlich: „Ich möchte die Sortierung behalten, daher auch das Feld Anzahl behalten. Der Symbolrahmen soll
auch die seltenheitsfarbe bekommen“.

Grundlage ist eine Live-Prüfung vom 2026-12-14 (1 Token, 6 API-Abrufe, `docs/blizzard-api-forever.md` §5):
`/data/wow/item/{id}` liefert für hergestellte Gegenstände 200, nicht wie bisher dokumentiert 404. `preview_item` hat
denselben Aufbau wie ein Item der Ausrüstung; `ArmoryData::tooltip()` liest es unverändert.

- **Tooltip am Symbol:**
  - Das Symbol jedes Rezepts mit hergestelltem Gegenstand ist eine Schaltfläche, sobald der Tooltip geladen ist.
  - Inhalt und Aussehen wie in der Armory, gleiche Vorlage `__lootAndOrderArmoryTooltip`: Qualität, Bindung, Platz und
    Art, Waffenschaden, Tempo und DPS, Rüstung, Werte, Benutzen-Effekte, Haltbarkeit, Stufe, Verkaufspreis.
  - Maus: der Tooltip erscheint neben dem Symbol. Tippen, Klicken und Tastatur (Enter): Dialog mit dem Gegenstandsnamen
    als Titel.
  - Das Skript hört auf Ereignisse am Dokument, weil der Core die Zeilen beim Sortieren, Filtern und Blättern nachlädt.
  - Zugänglicher Name der Schaltfläche: „Details zu „Name“ anzeigen“ (neue Phrase `wcf.lootandorder.recipe.showItem`).
  - Verzauberungen ohne Gegenstand bleiben ohne Tooltip; ihre Beschreibung steht weiter in der Zeile.
- **Symbolrahmen in der Qualitätsfarbe** des Gegenstands, gleiche Farben und Klassen wie in der Armory
  (`lootAndOrderArmory__icon--uncommon` usw.). Ohne geladenen Tooltip bleibt der bisherige Rahmen.
- **Hintergrundabruf** (`RecipeRefresh`, Cronjob alle 15 Minuten), neuer dritter Schritt nach Namen und Symbolen,
  sofern das Zeitbudget reicht:
  - höchstens 25 Gegenstände je Lauf (`TOOLTIP_BATCH_SIZE`) über `BlizzardApiClient::getItems()`, gleichzeitig, in der
    Forensprache;
  - fällig: Gegenstand ohne Tooltip oder mit einem älter als 30 Tage (`TOOLTIP_MAX_AGE`), nur bei Rezepten mit Namen in
    der Forensprache;
  - je Gegenstand höchstens ein Versuch pro Tag (`ICON_RETRY`, wie die Symbole), auch bei 404;
  - ein neuer Abruf des Rezepts (z. B. nach einem Wechsel der Forensprache) verwirft den Tooltip, er wird neu geholt;
  - ein Fehler der API beim Tooltip ändert Namen und Symbole nicht (Meldung im Status).
  - Kosten: ein Abruf je hergestelltem Gegenstand; beim heutigen Bestand (bis zu 200 Rezepte) einmalig etwa 150–200
    Abrufe, also etwa 2 Stunden bis alles geladen ist, danach nur neu gelernte Rezepte und alle 30 Tage eine Erneuerung.
- **Datenbank** `wcf1_lootandorder_recipe`: neue Spalten `craftedItemTooltip` (TEXT, JSON aus
  `ArmoryData::tooltip()`), `lastItemFetch`, `lastItemAttempt`. Anlage über das bestehende Datenbank-Skript, das auch
  beim Update läuft.
- **ACP** (Charaktere → „Rezepte im Hintergrund“): Beschreibung um den Tooltip-Schritt ergänzt, im letzten Lauf die
  Zahl der gespeicherten Tooltips, unter „Offen“ die Gegenstände ohne Tooltip. Ältere Statuseinträge ohne Zahl zeigen 0.
- **Beschreibung der Seite** ergänzt: „Das Symbol zeigt die Werte des Gegenstands wie in der Armory (Maus darüber oder
  antippen).“ (englisch entsprechend).
- Spalte „Anzahl“ und ihre Sortierung unverändert.
- Update von 0.17.1 über `fromversion="0.*"`.
- Paket (lokaler Build, zweimal byte-gleich) 177 215 Byte, SHA-256
  `1afeaa860376c77c7eb4c2c6b884e54eecae2ffeccae9bdaab29cb75c0faed02` (= lokal installiert und getestet).

## Tests 0.18.0 (lokal, 2026-12-14)

Frische lokale Instanz (Core 6.2.9 nach `docs/development-environment.md` §3). Roster 0.17.1 aus `releases/`
(Prüfsumme OK) installiert, dann Update auf 0.18.0: `step=success`, die drei Spalten sind angelegt. Nach der
CSS-Korrektur (siehe unten) Version in `wcf1_package` auf 0.17.1 zurückgesetzt und den endgültigen Build erneut als
Update eingespielt (`step=success`). API-Zugangsdaten nur als Attrappe; keine Anfrage an Blizzard.

| Prüfung | Ergebnis |
|---|---|
| Build | alle Roster-Logiktests grün; `recipe-data-test` **48/48** (neu 13 Prüfungen von `RecipeData::parseItem()` gegen die echten Antworten `item-2679/2849/3577.json`: Waffe, Benutzen-Effekt, Handwerkswaren, 404, falsche ID, ohne `preview_item`); SCSS-Testkompilat mit den Core-Mixins; Phrasenprüfung |
| `recipe-refresh-test` | **66/66** (vorher 49): Tooltips im ersten Lauf mit der Forensprache, alle 171 Gegenstände, Bronzene Axt und Wolfsfleisch richtig gespeichert, kein Abruf wenn nichts fällig, kein Abruf bei API-Fehler der Rezepte und bei erschöpftem Zeitbudget, Neuabruf nach Sprachwechsel, Fälligkeit nach 30 Tagen, 404 mit Wartezeit, HTTP 503 ändert die Namen nicht, Daten für die Vorlage (Goldbarren, `uncommon`, eigenes Symbol) |
| `armory-refresh-test`, `game-icons-test` | 45/45, 25/25 |
| Oberfläche (Playwright, 1440 px und iPhone 13) | **23/23**, Daten aus den Fixtures (196 Rezepte; Gegenstände ohne eigene Fixture mit erzeugtem Tooltip und erzeugter Qualität): Spalte „Anzahl“ vorhanden und absteigend sortierbar; Seite 1 mit 38 Schaltflächen und 12 Verzauberungen ohne Gegenstand; jede Schaltfläche mit Qualitätsklasse, Rahmen „selten“ `rgb(30, 255, 0)`; Hover zeigt den Tooltip, Verlassen blendet ihn aus; Klick und Enter öffnen den Dialog; nach dem Sortieren (Nachladen per AJAX) funktionieren Hover und Klick; Bronzene Axt mit allen Zeilen (Selten, Bindung, Einhändig/Axt, 20 - 38 Schaden, Tempo 2,50, DPS, +3 Stärke, Haltbarkeit, Stufe 18); iPhone: Antippen öffnet den Dialog, kein Hover-Tooltip; keine Überbreite, keine Skriptfehler |
| ACP-Übersicht | HTTP 200, neue Texte und Zähler („0 Tooltips gespeichert“, „0 ohne Tooltip“), keine Skriptfehler |

Beim Testen gefunden und behoben:
- **Symbol in der Schaltfläche zusammengedrückt.** `lootAndOrderArmory__icon` setzt kein `display` und bekommt seine
  Größe nur als Flex-Element. In der neuen Schaltfläche war es ein Inline-Element; der Rahmen war nur ein senkrechter
  Strich. Die Schaltfläche ist jetzt `display: flex`.
- **Testskript:** Der erste Hover schlug fehl, weil Playwright das Symbol dabei erst ins Bild scrollt und das
  Scroll-Ereignis den Tooltip absichtlich schließt (gleiches Verhalten wie in der Armory). Das Skript scrollt jetzt vor
  dem Hover.
- **Testerwartungen:** Die Zahl fälliger Tooltips nach 30 Tagen war zuerst falsch erwartet (169/171). Richtig sind
  168/170, weil Rezept 1847 im Test auf „nicht gefunden“ steht und wie bei den Symbolen nur Rezepte mit Status `ok`
  zählen.

Nicht geprüft: englische Darstellung (nur Build-Prüfung der Phrasen); Darstellung im Horde-Stil (lokal ohne
Stil-Paket; die Klassen und Farben sind die der Armory); Testinstanz und echte Blizzard-Daten im Cronjob.

## Versionshinweise 0.17.1 (2026-12-13)

Entscheidung des Inhabers zum Befund „nur Klasse“ (Plan §6), 2026-12-13, wörtlich: „Bei Völkern ohne Zuordnung gar
nichts vorschlagen“.

- `AvatarSuggestion::fromIDs()`: Hat das Volk keine Zuordnung (1, 3, 4, 7, 95 und unbekannte IDs), gibt es keinen
  Vorschlag, weder bei der Registrierung noch auf „Meine Charaktere“.
  - Bisher wurde dann nur die Klasse vorgeschlagen. Das Avatar-Paket blendet die Klasse aber aus, solange kein Volk
    gewählt ist, und verwirft sie dabei.
  - Unverändert: Bei einer Klasse ohne Zuordnung und bei einer nicht erlaubten Kombination wird nur das Volk
    vorgeschlagen.
- Logiktest um die Regel „nie nur die Klasse“ ergänzt (132 Kombinationen).
- Keine Datenbankänderung, keine neuen Phrasen. Update von 0.17.0 über `fromversion="0.*"`.
- Paket (lokaler Build) 173 642 Byte, SHA-256 `3d891668ed8b582b829145a44807e797d60faffb6bcd266ec4763ee7f9090fe8`.

## Tests 0.17.1 (lokal, 2026-12-13)

| Prüfung | Ergebnis |
|---|---|
| Build | alle Roster-Logiktests grün; `avatar-suggestion` **408/408** (vorher 275; Volk 95 und Mensch-Paladin jetzt ohne Vorschlag, neu „nie nur die Klasse“) |
| Update 0.17.0 → 0.17.1 (lokal) | `step=success`, keine Seitenfehler |
| Ende-zu-Ende mit Avatar-Paket 1.1.0 (1440 px und iPhone 13) | **28/28**, wie „Tests 0.17.0“ Teil B; Main-Charakter mit Volk 95 (Krieger): kein Hinweis, auch bei leerem Profil |

Teil A (ohne Avatar-Paket) nicht wiederholt: Die Änderung betrifft nur die Zuordnung, die ohne Avatar-Paket nicht
aufgerufen wird.

## Versionshinweise 0.17.0 (2026-12-13)

Offener Punkt O6, Plan `docs/avatar-suggestion-plan.md`, vom Inhaber freigegeben (2026-12-13, „O6-Plan wie
vorgeschlagen freigegeben“; A1–A4). Das Avatar-Paket bleibt unverändert (A1); ohne dessen Benutzeroptionen
`lootAndOrderRace` und `lootAndOrderClass` ändert sich nichts.

- **Logik** `wcf\system\lootandorder\AvatarSuggestion` (ohne Core prüfbar):
  - **Zuordnung:**
    - Klassen-ID → Wert: 1 `warrior`, 2 `paladin`, 3 `hunter`, 4 `rogue`, 5 `priest`, 7 `shaman`, 8 `mage`,
      9 `warlock`, 11 `druid`.
    - Volks-ID → Wert: 2 `orc`, 5 `undead`, 6 `tauren`, 8 `troll`, 96 `skyborne`.
    - Ohne Zuordnung (A4): Völker 1, 3, 4, 7, 95. Dann wird nur die Klasse vorgeschlagen; ohne Zuordnung der Klasse nur
      das Volk.
  - **Nicht erlaubte Kombination** (`CharacterRules::isAllowed()` des Avatar-Pakets, wenn installiert): nur das Volk.
  - **Charakter (A2):** der Main-Charakter, sonst der Gildencharakter der höchsten Stufe (bei gleicher Stufe der
    alphabetisch erste Name, wie beim Benutzernamen D5), sonst kein Vorschlag.
- **Registrierung mit Battle.net (A3):** Der Registrierungs-Listener hört zusätzlich auf `readData`.
  - Beim ersten Aufruf (ohne POST) belegt er Volk und Klasse mit dem Gildencharakter der höchsten Stufe aus der Sitzung
    vor, nur leere Felder; die Person kann beides ändern.
  - Der Hinweis oben ergänzt dann „Volk und Klasse weiter unten sind mit deinem Gildencharakter der höchsten Stufe
    vorbelegt; du kannst sie ändern.“
  - Normale Registrierung unverändert.
- **„Meine Charaktere“ (A3):** Hinweis mit Knopf, nur wenn das gespeicherte Profil vom Vorschlag abweicht, z. B.
  „Vorschlag aus deinem Main-Charakter <Name>: Volk „Troll“, Klasse „Priester“. Im Profil übernehmen? Der
  Standard-Avatar richtet sich nach der Klasse.“
  - Der Hinweis nennt genau die Werte, die gespeichert würden. Ein Feld ohne Vorschlag behält seinen Wert, außer die
    Kombination wäre dann nicht erlaubt; dann steht es auf „keine Angabe“.
  - Der Knopf ruft die neue Aktion `LootAndOrderAvatarSuggestionAction` auf: nur POST mit Sicherheitstoken. Sie
    berechnet den Vorschlag selbst neu (keine Werte aus der Anfrage) und speichert beide Felder über `UserAction`
    (`update`, `options`).
  - Keine Anzeige, wenn eine der Optionen im ACP deaktiviert oder für den Benutzer selbst nicht bearbeitbar ist.
- Profileditor und ACP-Formulare unverändert. Nichts wird ohne Zutun der Person gespeichert.
- Neue Phrasen `wcf.lootandorder.avatarSuggestion`, `.button`, `.saved` (de/en); Hinweis der Registrierung erweitert.
- **Build:**
  - Logiktest `tests/roster/avatar-suggestion-test.php`.
  - Die Phrasenprüfung nimmt `wcf.global.noDeclaration` (Core) und den Präfix `wcf.user.option` (Auswahlwerte des
    Avatar-Pakets) aus.
- Keine Datenbankänderung. Update von 0.16.2 über `fromversion="0.*"`; `eventListener.xml` bekommt `readData` (lokal
  nach dem Update geprüft).
- Paket (lokaler Build) 173 578 Byte, SHA-256 `6b40ce439c58493527806dd4df3ca7dfdd08e50b2d4bc4caf19e06605645909d`.

## Tests 0.17.0 (lokal, 2026-12-13)

Update 0.16.2 → 0.17.0 über das ACP der lokalen Instanz: `step=success`, keine Seitenfehler. Danach Avatar-Paket 1.1.0
lokal installiert (`step=success`). Blizzard-Antworten nachgestellt wie in „Tests 0.16.0“ (Testkonten, Testcharaktere
M01–M08 und X02–X06).

| Prüfung | Ergebnis |
|---|---|
| Build | alle Roster-Logiktests grün; neu `avatar-suggestion` **275/275**: alle Zuordnungen gegen die Sprachvariablen und `userOption.xml`; alle 45 Kombinationen aus 5 Völkern und 9 Klassen gegen `CharacterRules` (28 erlaubt); Charakterwahl; Zielwerte immer erlaubt; Vorbelegung überschreibt nie belegte Felder |
| Teil A, ohne Avatar-Paket (1440 px) | **11/11**: Registrierung mit Battle.net wie in 0.16.2 (keine Felder, kein neuer Satz, Benutzername vorbelegt, Konto mit 6 Charakteren angelegt); „Meine Charaktere“ ohne Hinweis; Aktion mit Token leitet nur zurück |
| Teil B, mit Avatar-Paket (1440 px und iPhone 13) | **27/27** (zwei Erwartungen im Testskript korrigiert: Der Name im Hinweis ist der Charaktertitel mit Nachnamen wie auf den anderen Seiten) |
| Registrierung mit Battle.net | Volk `undead` („Untote“) und Klasse `paladin` vorbelegt (M01), Klasse sichtbar; Satz im Hinweis; geänderte Klasse (Priester) wird gespeichert |
| Registrierung ohne Battle.net | beide Felder „keine Angabe“, Klasse ausgeblendet |
| „Meine Charaktere“ | ohne Main: Gildencharakter höchster Stufe M05 (Troll/Priester); Klick speichert, Erfolgsmeldung, Hinweis weg, Avatar `priest.png`; Main M07: Tauren/Druide; Tauren-Magier (nicht erlaubt): nur Volk, Klasse „keine Angabe“; Volk 95 mit Krieger: nur Klasse, Volk bleibt |
| Schutz | POST ohne Token 400, GET 404, nichts gespeichert; Option deaktiviert oder nur für Administratoren bearbeitbar: kein Hinweis |
| Darstellung | Bildschirmfotos 1440 px und iPhone 13 geprüft, keine Überbreite; keine Skriptfehler, kein HTTP 5xx |

Nicht geprüft: englische Darstellung (nur Build-Prüfung der Phrasen); Profileditor des Avatar-Pakets (Code
unverändert); Testinstanz.

Befund bei der Vorbereitung (nur lokale Instanz, behoben): Beim Zurücksetzen der lokalen Datenschutzseite am
2026-12-13 enthielt der eingespielte Teil-Dump `DROP TABLE wcf1_page_content` und nur die Zeilen von Seite 51. Die
übrigen Seiteninhalte fehlten lokal (Startseite 404, Anmeldung und Registrierung 500 „Missing 'url' attribute“). Sie
sind aus der lokalen Sicherung vom 2026-12-13 17:28 UTC wiederhergestellt (117 Zeilen wie dort; die vom Update neu
angelegten Roster- und Bewerbungsseiten blieben). Die Zielseite war nicht betroffen: Dort wurde nur über das ACP
gearbeitet.

## Versionshinweise 0.16.2 (2026-12-13)

Rückmeldung des Inhabers nach dem ersten echten Test auf der Testinstanz (2026-12-13): „Die Punkte 1 und 3 habe ich erfolgreich getestet. Wobei Punkt 3 etwas unschön gelöst ist. Man meldet sich mit Battle.net an und autorisiert die Gilden Homepage entsprechen. Allerdings ist im Registrierungsdialog danach nicht eindeutig, dass die Verknüpfung mit Battle.net aktiv ist, da auch ein Benutzername gewählt werden muss. Ergänzende Info. Der Battle.net Account den ich verwendet habe ist nur zum testen, hat keine Spiele, demzufolge auch kein wow und keine Charaktere.“

Befund (0.16.1): Der Hinweis oben auf der Registrierungsseite begann mit „Du erstellst ein Benutzerkonto über
Battle.net“ und versprach „Deine Charaktere werden … verknüpft“, auch wenn keine gefunden wurden. Unter dem Formular
stand weiter der Knopf „Mit Battle.net anmelden“ (Core zeigt die Drittanbieter-Knöpfe auch im Drittanbieter-Modus);
das las sich, als wäre Battle.net noch nicht verbunden. Ohne Charaktere ist der Benutzername leer (D5), ohne
Erklärung.

- **Hinweis neu** (`wcf.user.3rdparty.lootAndOrderBattleNet.register`, de/en): fett „Dein Battle.net-Konto
  Name#1234 ist verbunden.“ (ohne BattleTag: „Dein Battle.net-Konto ist verbunden.“), dann was fehlt (Benutzername für das Forum, E-Mail-Adresse) und dass kein Kennwort nötig ist. Danach je
  nach Konto „N World-of-Warcraft-Charaktere gefunden; sie werden nach der Registrierung … verknüpft“ (mit Satz zum
  vorbelegten Benutzernamen, wenn einer vorgeschlagen ist) oder „In diesem Battle.net-Konto wurden keine
  World-of-Warcraft-Charaktere gefunden. Du kannst sie später unter „Meine Charaktere“ verknüpfen.“ Zuletzt, warum die
  E-Mail-Adresse abgefragt wird. Die Werte setzt der Registrierungs-Listener am Ereignis `assignVariables`
  (`lootAndOrderBattleNetRegister`: BattleTag, Zahl der Charaktere, Benutzername vorgeschlagen ja/nein).
- **BattleTag in der Anzeige** (Entscheidung des Inhabers 2026-12-13: „Das BattleTag anzuzeigen ist der deutlichste und eindeutigste Weg. Bitte umsetzen.“): Die Anmeldeaktion liest
  `battletag` aus `/oauth/userinfo` und legt sie im Sitzungsobjekt `__oauthUser` ab (`BattleNetLogin::displayBattleTag()`:
  nur Text, getrimmt, höchstens 64 Zeichen, ohne Steuer- und Formatzeichen, sonst leer). Sie steht **nur** im Hinweis
  der Registrierungsseite für die Person selbst, wird vom Template escapt und **nicht gespeichert**: nicht im
  Benutzerkonto, nicht in der Roster-Tabelle, nicht in der Registry. Die Sitzung des Core hält sie, bis die
  Registrierung abgeschlossen ist (der Core verwirft dann die Sitzungsdaten) oder die Sitzung abläuft. Der Benutzername
  bleibt davon unberührt (D5: kein Vorschlag aus der BattleTag).
- **Kein Battle.net-Knopf während einer Registrierung über einen Drittanbieter:** Der Einbau-Baustein zeigt nichts,
  wenn `$isExternalAuthentication` gesetzt ist. Ist er der einzige Knopf, entfällt auch der Trenner „oder“ (Core
  `{hascontent}`). Normale Registrierung und Anmeldeseite unverändert.
- Keine Datenbankänderung. Update von 0.16.1 über `fromversion="0.*"`.
- Paket (lokaler Build) 169 097 Byte, SHA-256 `0c8f58c4cca92e0eb8adc74a895a0563d322fa9a3b101cf96d726ad3b5fcfd11`.

## Tests 0.16.2 (lokal, 2026-12-13)

Update 0.16.1 → 0.16.2 über das ACP der lokalen Instanz: `step=success`, keine Seitenfehler. Ende-zu-Ende wie in
„Tests 0.16.0“ (nachgestellte Blizzard-Antworten), um die neuen Fälle erweitert:

| Prüfung | Ergebnis |
|---|---|
| Build | Logiktest `battlenet-login` **56/56** (neu 7 für `displayBattleTag`: Wert, Trimmen, Umlaut, fehlend/kein Text, leer, mehr als 64 Zeichen, Steuer- und Formatzeichen, Markup bleibt Text) |
| Ende-zu-Ende (1440 px und iPhone 13) | **87/87** (vorher 73; neu 14) |
| Registrierung mit 6 Charakteren | Hinweis: „Dein Battle.net-Konto Harness#4242 ist verbunden.“ (Testwert), Benutzername und E-Mail-Adresse fehlen, „6 World-of-Warcraft-Charaktere gefunden“, Benutzername vorbelegt; kein Battle.net-Knopf, kein leerer Trenner |
| Registrierung ohne World of Warcraft und ohne BattleTag (Kontoprofil 404) | Hinweis „Dein Battle.net-Konto ist verbunden.“ ohne Namen und „keine World-of-Warcraft-Charaktere gefunden“, kein Satz zum Vorschlag; Benutzername leer; kein Battle.net-Knopf; Konto angelegt mit `authData`, Roster-Verknüpfung mit 0 Charakteren; spätere Anmeldung mit Battle.net funktioniert |
| BattleTag mit HTML (`<img src=x onerror=…>#7`) | als Text angezeigt, kein `img`-Element, kein Skript ausgeführt |
| BattleTag nicht gespeichert | Testwert in keiner Tabelle außer der Sitzungstabelle des Core (`wcf1_user_session`: 1 Zeile einer nicht abgeschlossenen Registrierung als Gegenprobe) |
| Normale Registrierung | Battle.net-Knopf weiter vorhanden |
| Darstellung | Bildschirmfotos 1440 px (mit BattleTag und Charakteren, ohne Charaktere) und iPhone 13 geprüft, keine Überbreite; keine Skriptfehler auf allen geprüften Seiten |

Nicht geprüft: englische Darstellung (nur Build-Prüfung der Phrasen); Testinstanz.

## Versionshinweise 0.16.1 (2026-12-13)

Rückmeldung des Inhabers (2026-12-13): „Wird die erforderliche Redirect URL auch im Adminbereich bei der Option angezeigt und dargestellt? Das ist wichtig und notwendig.“

- Befund in 0.16.0: Die Redirect-URL der Anmeldung stand nur in der Beschreibung von „Client-ID“; bei der Option
  „Anmeldung mit Battle.net erlauben“ stand nur der Verweis „steht bei Client-ID“.
- Die Beschreibung der Option beginnt jetzt mit **„Voraussetzung:“** und der Adresse
  (`{link controller='LootAndOrderBattleNetAuth' forceFrontend=true}{/link}`, als `<kbd>` wie bei „Client-ID“) und
  dem Hinweis, dass Battle.net die Anmeldung sonst ablehnt (de, en). Der Verweis auf „Client-ID“ entfällt; dort stehen
  weiter beide Adressen des Rosters.
- Nur Sprachvariablen geändert (2 Phrasen). Update von 0.16.0 über `fromversion="0.*"`.
- Paket (lokaler Build) 167 928 Byte, SHA-256 `c55a6278ae4e953a40f157c735c3c153f06b57ebdf6703e920038caff1a6bafa`.

## Tests 0.16.1 (lokal, 2026-12-13)

| Prüfung | Ergebnis |
|---|---|
| Build (`scripts/build-roster.sh`) | XSD, PHP-Syntax, alle Logiktests grün, Phrasen vollständig |
| Update 0.16.0 → 0.16.1 über das ACP (lokale Instanz) | `step=success`, keine Seitenfehler |
| ACP, Optionen → Loot & Order → Blizzard-API (Bildschirmfoto 1440 px, vorher und nachher) | vorher: kein `<kbd>` in der Beschreibung der Option; nachher: „Voraussetzung: … diese Redirect-URL eintragen: `http://localhost/index.php?loot-and-order-battle-net-auth/` – sonst lehnt Battle.net die Anmeldung ab.“ direkt unter Ja/Nein; dieselbe Adresse wie bei „Client-ID“ und wie die `redirect_uri`, die die Aktion sendet (auf der Testinstanz für 0.16.0 geprüft); keine Skriptfehler |

Nicht geprüft: englische Darstellung im ACP (nur Build-Prüfung der Phrasen).

## Versionshinweise 0.16.0 (2026-12-13)

E7 aus `docs/application-concept.md`, Plan `docs/battlenet-login-plan.md` (D1–D7 entschieden am 2026-12-12, D8 am
2026-12-13 wie vorgeschlagen ohne Filter; Abgleich mit 0.13.0–0.15.0 in Abschnitt 11). Auftrag des Inhabers (2026-12-13): „Ja, Roster
und Bewerbungen umsetzen.“

- **Option „Anmeldung mit Battle.net erlauben“** (`lootandorder_battlenet_login`, Optionen → Loot & Order → API,
  Vorgabe **aus**). Der Knopf erscheint nur, wenn die Option an ist und Client-ID und Client-Secret eingetragen sind.
- **Knopf „Mit Battle.net anmelden“** über den Template-Listener `thirdPartySsoButtons` / `3rdpartyButtons` des Core:
  auf Anmeldeseite, Registrierungsseite und überall, wo der Core seine Drittanbieter-Knöpfe zeigt. Der Baustein
  `__lootAndOrderBattleNetLoginButton` lässt sich auf weiteren Seiten einbinden (D1, Ergänzung „Einbau-Baustein“);
  mit `lootAndOrderBattleNetListItem=true` als `<li>` für die Liste des Core, sonst als einzelner Knopf. Er zeigt nichts
  für angemeldete Benutzer und bei ausgeschalteter Option. Farbe: neutrales Dunkelgrau wie der GitHub-Knopf des Core
  (der Core färbt nur seine eigenen Anbieter, der Knopf war sonst weiße Schrift auf hellem Grund). Blizzards
  Gestaltungsvorgaben sind nicht geprüft (Plan Abschnitt 8).
- **Neue Aktion `LootAndOrderBattleNetAuth`** (eigene Weiterleitungs-URL, Core-Basis `AbstractOauth2AuthAction`, Scope
  `openid wow.profile`, `state` der Basisklasse). Ablauf nach der Rückkehr von Battle.net (`BattleNetLogin::resolve()`):
  1. Ein Benutzer mit `authData` `lootAndOrderBattleNet:<region>:<Konto-ID>` (Modell A) wird angemeldet, auch bei
     ausgeschalteter Option (sonst wären Konten ohne Kennwort ausgesperrt).
  2. Option aus → Meldung „derzeit ausgeschaltet“.
  3. Ein Benutzer, dessen Roster-Verknüpfung diese Konto-ID hat (Modell B, D3), wird angemeldet, **außer** mit Zugang
     zur Administrationsoberfläche oder aktivem zweiten Faktor (Meldung, Anmeldung mit Kennwort nötig).
  4. Sonst Registrierung (D2, D4).
  Bei der Anmeldung werden Verknüpfung und Charaktere aufgefrischt (nur wenn die Verknüpfung zu diesem Benutzer gehört),
  danach Gildenabgleich und Gruppe für Gildenmitglieder wie beim Verknüpfen (Abschnitt 11, A2). Danach leitet die
  Aktion wie der Core zu `LoginRedirect::getUrl()` und löst das Core-Ereignis `UserLoggedIn` aus. Angemeldete Benutzer
  landen auf „Meine Charaktere“.
- **Registrierung** über das Formular des Core (Drittanbieter-Modus): ohne Kennwortfeld, ohne Captcha, E-Mail-Feld leer
  (Battle.net liefert keine Adresse, Plan Befund 6), daher bleibt die E-Mail-Bestätigung des Core aktiv. Vorschlag
  für den Benutzernamen (D5): Gildencharakter mit der höchsten Stufe (bei Gleichstand alphabetisch), nur wenn der Name
  nach `UserRegistrationUtil::isValidUsername()` gültig und frei ist, sonst leer; änderbar. Listener auf
  `registerVia3rdParty` prüft Option, Sitzung und Doppelbelegung erneut, setzt `authData`; Listener auf `saved`
  verknüpft das Konto mit Charakteren (wie „Meine Charaktere“) und ruft Gildenabgleich und Gruppenabgleich. Der Core
  speichert das Kennwort solcher Konten als ungültigen Hash (`Invalid:`), eine Anmeldung mit Kennwort ist damit nicht
  möglich.
- **Ein Battle.net-Konto je Forenkonto:** Die Verknüpfung auf „Meine Charaktere“ lehnt ein Battle.net-Konto jetzt auch
  ab, wenn es als Anmeldung (`authData`) zu einem anderen Benutzer gehört (neue Meldung `connect.error.inuse`).
  „Verknüpfung aufheben“ auf „Meine Charaktere“ löst nur die Charaktere, die Anmeldung bleibt (Hinweis auf der Seite).
- **Trennen** in der Kontoverwaltung des Core (Abschnitt „Drittanbieter“): Kontrollkästchen „Anmeldung
  mit Battle.net trennen“, danach „Kennwort vergessen“. „Kennwort vergessen“ des Core leitet Konten mit dieser Anmeldung
  zur Aktion weiter (Core-Verhalten für alle Drittanbieter).
- **Skriptfehler des Core abgefangen:** `register.tpl` des Core 6.2.9 startet die Kennwort-Skripte
  (`Registration.setup()`, `PasswordStrength`) auch im Drittanbieter-Modus, in dem das Kennwortfeld fehlt; das ergab
  zwei Skriptfehler je Aufruf (auch beim Core-Anbieter GitHub; im `6.2`-Zweig von WoltLab/WCF unverändert, gelesen
  2026-12-13). Template-Listener `register`/`generalFields` mit `__lootAndOrderBattleNetRegisterPasswordStub` legt nur
  bei einer Registrierung mit Battle.net ein Ersatzfeld mit der erwarteten ID an: ohne Namen, unsichtbar, in einem
  deaktivierten `fieldset`, daher wird nichts davon gesendet. Andere Anbieter und die normale Registrierung bleiben
  unverändert.
- **Prüfung der Feldnamen (Plan 4.8):** Jede Rückkehr zur Anmeldeaktion speichert in der Registry
  `loginResponseShape` nur Feldnamen und Typen von `userinfo` und des `id_token`-Inhalts sowie die Namen von Feldern,
  die nach E-Mail aussehen; **keine Werte**. Die Signatur des `id_token` wird nicht geprüft, weil nichts daraus
  verwendet wird. Anzeige in der ACP-Übersicht „Charaktere (Loot & Order)“, Abschnitt „Letzte Anmeldung mit
  Battle.net“.
- **Interner Umbau:** Die gemeinsamen OAuth-Teile von Verknüpfung und Anmeldung liegen im Trait `TBattleNetOauth`;
  Verhalten der Verknüpfung sonst unverändert. Der Benutzername der Verknüpfungs-Sitzung ist fest „Battle.net“
  (vorher die BattleTag, die nirgends verwendet wurde).
- **Sprache:** 25 neue Phrasen (de, en), eine geändert (Beschreibung der Client-ID nennt beide Weiterleitungs-URLs).
  Keine Datenbankänderung. Update von 0.15.0 über `fromversion="0.*"`; die Option ist danach aus, es ändert sich also
  nichts, bis ein Administrator sie einschaltet.
- **Einrichtung durch den Inhaber:** im Blizzard Developer Portal die zusätzliche Weiterleitungs-URL
  `…/index.php?loot-and-order-battle-net-auth/` (genaue Adresse in der Beschreibung der Client-ID im ACP) eintragen,
  dann die Option einschalten. Mit dem Bewerbungs-Paket sind es danach drei URLs (Verknüpfung, Bewerbung, Anmeldung).
- **Achtung Deinstallation:** Konten aus der Battle.net-Registrierung haben kein Kennwort. Nach einer Deinstallation
  des Rosters brauchen sie „Kennwort vergessen“ (steht in der Beschreibung der Option; Plan Abschnitt 11, A5).
- Paket (lokaler Build) 167 883 Byte, SHA-256 `388d87a770e4deef0cffc1dfd1f51b72f99ea622f434d79efc239e1c91c72388`
  (reproduzierbar, nach den Tests erneut gebaut).

## Tests 0.16.0 (lokal, 2026-12-13)

Lokale Instanz (Core 6.2.9, `/var/www/wsc`): Roster 0.15.0 aus `releases/roster/0.15.0/` (`sha256sum -c` OK), Update
auf 0.16.0 über das ACP, Bewerbungen 0.2.3 → 0.3.0; jeweils `step=success`, keine Seitenfehler. Danach wurde nur noch
`lootAndOrderCharacter.scss` (Knopffarbe) geändert; die Datei wurde in die Instanz kopiert und die Stile neu
erzeugt, die Ende-zu-Ende-Prüfung lief danach vollständig erneut. Für das Ersatzfeld (Skriptfehler des Core) wurde der
endgültige Build erneut als Update von 0.15.0 eingespielt (Version in `wcf1_package` dafür zurückgesetzt;
`step=success`, keine Seitenfehler) und die Ende-zu-Ende-Prüfung ein drittes Mal vollständig ausgeführt. Blizzard ist lokal nicht erreichbar und ich habe kein
Battle.net-Konto: Ein Prüfskript (nur lokal, nicht im Repository) führte die echten Aktionen in der Browsersitzung aus
und ersetzte nur den HTTP-Client durch einen Guzzle-`MockHandler` (Token, `userinfo` mit `id_token`, Kontoprofil mit
Charakteren aus den Fixtures). Lokale Testbenutzer: ein verknüpfter Benutzer, ein verknüpfter Benutzer mit zweitem
Faktor, ein Benutzer ohne Verknüpfung, eine angenommene Bewerbung. Nach den Tests Datenbank, Optionen und Stile der
Instanz zurückgesetzt, Prüfskript entfernt.

| Prüfung | Ergebnis |
|---|---|
| Build (`scripts/build-roster.sh`) | XSD, PHP-Syntax, alle Logiktests grün; neu `battlenet-login-test` **49/49**: `authData`-Format und Erkennung, Reihenfolge der Regeln (Modell A vor Schalter, Schalter vor Modell B, Ausschluss Administrator und zweiter Faktor), Auffrischen nur bei eigener Verknüpfung, Doppelbelegung, Namensvorschlag (höchste Stufe, Gleichstand alphabetisch, nur Gildencharaktere, kein Ersatzname bei ungültigem Namen), `id_token`-Dekodierung, Feldnamen-Bericht ohne Werte (E-Mail-Felder auch als `e_mail`) |
| Ende-zu-Ende (Playwright, 1440 px und iPhone 13) | **73/73**: Knöpfe auf Anmelde- und Registrierungsseite; Baustein mit und ohne `<li>`; Weiterleitung zu `oauth.battle.net/authorize` mit Scope `openid wow.profile` und `redirect_uri` der neuen Aktion; Registrierung: Name vorgeschlagen, E-Mail leer, kein sichtbares Kennwortfeld, Ersatzfeld unsichtbar, deaktiviert und ohne Namen, im gesendeten Formular kein Feld davon, `authData` gesetzt, Kennwort `Invalid:`, Freischaltung ausstehend, Verknüpfung und 6 Charaktere angelegt, Konto erfüllt schon vor der Freischaltung die Regel der Gruppe für Gildenmitglieder (1 Gildencharakter; D8 wie Vorschlag); Registry mit Feldnamen, keiner der Testwerte; Anmeldung Modell A mit Auffrischen; Hinweis auf „Meine Charaktere“; „Kennwort vergessen“ leitet zur Aktion; Anmeldung Modell B; Ausschluss Administrator und zweiter Faktor; Verknüpfung lehnt fremde `authData` und fremde Roster-Verknüpfung ab, eigene geht weiter; angemeldet → „Meine Charaktere“; „Verknüpfung aufheben“ lässt `authData`, keine erneute Verknüpfung; Trennen in der Kontoverwaltung; Option aus: kein Knopf, kein leerer Trenner, keine Registrierung, kein Modell B, Modell A weiter möglich, Baustein leer; Übernahme einer Bewerbung über Battle.net (Bewerbungen 0.3.0); normale Anmeldung und Registrierung unverändert; keine Überbreite; kein HTTP 5xx |
| Skriptfehler | **0** auf allen geprüften Seiten, auch auf der Registrierung mit Battle.net. Vor dem Ersatzfeld: 4 (2 je Aufruf, `Cannot read properties of null`); Gegenprobe mit dem Core-Anbieter GitHub ergab dieselben Fehler → Ursache `register.tpl` des Core 6.2.9. Normale Registrierung ohne Ersatzfeld (ein Kennwortfeld wie bisher); Darstellung der Registrierung mit Battle.net unverändert (Bildschirmfoto 1440 px) |
| ACP-Übersicht | Abschnitt „Letzte Anmeldung mit Battle.net“: Option, Zeit, E-Mail-Felder, Form von `userinfo` und `id_token`; keine Testwerte sichtbar; keine Skriptfehler |
| Kontrast des Knopfs | weiß auf `rgb(68, 68, 68)` bei 1440 px und iPhone 13 (vorher weiß auf hellem Grund) |
| Regression (leere Roster-Tabellen, danach Sicherung wieder eingespielt) | `character-store-test` 106/106, `guild-member-group-test` 38/38, `api-client-test` 94/94 und 5/5, `armory-refresh-test` 45/45, `recipe-refresh-test` 49/49 |

Befund aus dem Core, nicht geändert: Im Drittanbieter-Modus zeigt `register.tpl` die Drittanbieter-Knöpfe weiterhin an
(auch bei GitHub). Nicht geprüft: echte Anmeldung bei Blizzard (Testinstanz mit Freigabe, echte Anmeldung nur durch den
Inhaber; Plan Abschnitt 7), Feldnamen der echten Antwort (Plan 4.8), Testinstanz und Zielseite.

## Versionshinweise 0.15.0 (2026-12-13)

Entscheidungen des Inhabers (2026-12-13) zu `docs/guild-member-group.md`: „Zu 1: Gruppe soll Gildenmitglied heißen /
Zu 2: Weg C soll implementiert werden / Zu 3: ja, dann ist es identisch zu heute“. Plan: `docs/roster-0.15.0-plan.md`.

- **Option „Gruppe für Gildenmitglieder“** (`lootandorder_guild_member_group`, Optionen → Loot & Order → Gilde, Vorgabe
  „keine (aus)“). Eigener Optionstyp (`LootAndOrderGuildMemberGroupOptionType`, Einfachauswahl; der Core-Typ
  `userGroup` ist eine Mehrfachauswahl). Angeboten werden nur Gruppen vom Typ „Sonstige“, die keine
  Administratorgruppe sind, **keinen eigenen Wert für ein Gruppenrecht `admin.*` oder `mod.*`** gewähren (alles außer
  leer, `0` und `-1` „Nie“; Vorgabe aus O2) und die der Bearbeiter verwalten darf. Eine andere Gruppe wird beim
  Speichern abgelehnt (`wcf.acp.option.error.lootAndOrderGroupNotEligible`). Wird eine gespeicherte Gruppe gelöscht
  oder bekommt sie solche Rechte, steht sie als „(nicht wählbar)“ mit Grund in der Liste, und der Abgleich ruht.
- **Abgleich `GuildMemberGroupSync`:** Mitglied ist, wer mindestens einen Charakter mit Gildenrang zugeordnet hat,
  per Battle.net oder per Offizier: dieselbe Menge wie die Trophäen-Bedingung „Gildencharaktere ≥ 1“ (Trophäe „Unter
  dem Banner“, Entscheidung 3). Fehlende Benutzer kommen über `UserAction::addToGroups` (ohne Standardgruppen, ohne
  Löschen anderer Gruppen) in die Gruppe, nicht mehr berechtigte werden über `UserAction::removeFromGroups` entfernt.
  Der Core setzt danach den Gruppen-Cache zurück und aktualisiert Rang und Online-Markierung.
- **Die Gruppe gehört dem Paket:** Auch von Hand hinzugefügte Benutzer werden entfernt, wenn sie die Regel nicht
  erfüllen. Beim Wechsel auf eine andere Gruppe behält die bisherige ihre Mitglieder. Gebannte und nicht
  freigeschaltete Benutzer werden wie bei der Trophäe nicht ausgenommen.
- **Auslöser:** stündlicher Gilden-Cronjob (immer, auch wenn der Roster-Abruf scheitert oder abgeschaltet ist),
  „Gilde jetzt abgleichen“, Battle.net verknüpfen (nach dem Gildenabgleich, auch wenn dieser scheitert) und trennen,
  „Charakter zuordnen“ und „Zuordnung entfernen“ im ACP, Profil-Cronjob, wenn er Charaktere nach 30 Tagen gelöscht hat.
  Ein Fehler im Abgleich landet im Fehlerprotokoll und bricht die auslösende Aktion nicht ab.
- **Status** in der ACP-Übersicht „Charaktere (Loot & Order)“, Abschnitt Gildenabgleich: Gruppe, Zeit, Mitglieder,
  hinzugefügt, entfernt (Registry `guildMemberGroup`, keine Benutzerdaten).
- **Sprache:** 16 neue Phrasen (de, en). Keine Datenbankänderung, kein neues Gruppenrecht. Update von 0.14.0 über
  `fromversion="0.*"`; die Option ist nach dem Update „keine (aus)“, es ändert sich also nichts, bis ein
  Administrator eine Gruppe wählt.
- Paket (lokaler Build) 156 891 Byte, SHA-256 `68ff141b6410a514d3cfd8d23d6e560b14899f8ae30e91d3c2512f99a53ad7dd`
  (= lokal installiert und getestet).

## Tests 0.15.0 (lokal, 2026-12-13)

Frisch aufgebaute lokale Instanz (Core 6.2.9, `setup-native.sh`, `install-wsc.cjs`, `first-time-setup.cjs`), Roster
0.14.0 aus `releases/roster/0.14.0/` (`sha256sum -c` OK) installiert, danach Update auf 0.15.0 über das ACP:
`step=success`, keine Seitenfehler; nach dem letzten Update alle 70 Dateien unter `lib/`, `acp/` und die ACP-Templates byte-gleich mit dem endgültigen Paket. Für Textkorrekturen wurde der Build
zweimal erneut als Update von 0.14.0 eingespielt (Version in `wcf1_package` dafür zurückgesetzt); die gewählte Gruppe
blieb dabei erhalten. Gruppe „Gildenmitglied“ mit `scripts/testenv/create-guild-member-group.cjs` als Kopie von
„Registrierte Benutzer“ angelegt; Testdaten mit `scripts/testenv/seed-guild-member.php` (Roster-Fixture, 8
Gildencharaktere, Benutzer `TestMember`).

| Prüfung | Ergebnis |
|---|---|
| Build (`scripts/build-roster.sh`) | XSD, PHP-Syntax, alle Logiktests grün; neue Prüfung: Ergebnis- und Grund-Konstanten des Abgleichs und des Optionstyps haben je eine Phrase in de und en |
| `guild-member-group-test` (Transaktion zurückgerollt, Registry wiederhergestellt) | 38/38: Eignung (geeignet; `-1` bei `mod.*` geeignet; `mod.general.canUseModeration`, `admin.general.canUseAcp` nicht; Jeder, Gäste, Registrierte nach Typ nicht; Administratorgruppe nicht); aus / fehlend / ungeeignet ändert nichts; Menge = Trophäen-Bedingung; Battle.net-Mitglied hinzugefügt, von Hand eingetragener Benutzer entfernt; zweiter Lauf ohne Änderung; Offiziers-Zuordnung zählt, Entfernen entzieht; Rangverlust erst nach zwei fehlenden Abrufen; Rückkehr ins Roster; Trennen entzieht; andere und Standardgruppen bleiben; Gruppe nachträglich mit ACP-Recht → Abgleich ruht |
| Option im ACP (`scripts/testenv/set-guild-member-group.cjs`) | angeboten nur „keine (aus)“ und „Gildenmitglied“ (nicht Moderatoren, Administratoren, Spezialgruppen); gespeichert `26`, übrige 27 Felder der Seite unverändert |
| Ende-zu-Ende im ACP (14/14) | manipulierte Auswahl „Moderatoren“ abgelehnt, Wert unverändert; Offizier ordnet `TestMember` einen Charakter zu → sofort in der Gruppe (Gruppen 1, 3, 26), Übersicht „1 Mitglied (hinzugefügt 1, entfernt 0)“; Zuordnung entfernt → sofort entfernt (Gruppen 1, 3), Übersicht „0 Mitglieder (hinzugefügt 0, entfernt 1)“; Gruppe nachträglich mit Moderationsrecht → „Gildenmitglied (nicht wählbar)“ mit Grund; keine Skriptfehler |
| Gilden-Cronjob (über PHP ausgeführt, API lokal nicht eingerichtet) | Roster `notConfigured`, Gruppenabgleich trotzdem: von Hand eingetragener Administrator entfernt (`removed 1`), seine übrigen Gruppen unverändert |
| Regression | `character-store-test` 107/107 (vor dem Einspielen der Testdaten; danach bricht seine Vorbedingung wie vorgesehen ab), `game-icons-test` 25/25, `api-client-test` 94/94 |

Nicht geprüft: Battle.net verknüpfen und trennen über die echte OAuth-Anmeldung (lokal nicht möglich; beide Wege
rufen nach der Änderung `GuildMemberGroupSync::runSafely()`, die Logik ist im Integrationstest mit
`linkBattleNetAccount`/`unlinkBattleNetAccount` geprüft); „Gilde jetzt abgleichen“ mit echtem API-Abruf; Testinstanz und
Zielseite (noch nicht installiert).

## Versionshinweise 0.14.0 (2026-12-12)

Frage des Inhabers (2026-12-12): Online-Indikator im Roster, „ob ein Spieler bzw. Charakter gerade online ist und
spielt oder alternativ die Anzeige, wann der Charakter das letzte Mal online war“. Ergebnis der Prüfung
(`docs/blizzard-api-forever.md` §2a): ein Online-Status ist über die Blizzard-API nicht verfügbar, „zuletzt online“
über `last_login_timestamp` des Profils schon. Entscheidung: „Ja, umsetzen mit eigener Gruppenberechtigung“.

- **Spalte „Zuletzt online“** im Gilden-Roster (letzte Spalte, sortierbar, Darstellung des Core
  `TimeColumnRenderer`: relativ wie „Vor 1 Stunde“, „Gestern, 23:15“, sonst Wochentag oder Datum; leer, solange kein
  Profil gelesen wurde). Unter der Einleitung ein Satz zur Bedeutung und Verzögerung, nur für Benutzer mit dem Recht.
- **Gruppenrecht** `user.lootandorder.canViewLastLogin` („Kann „Zuletzt online“ im Gilden-Roster sehen“, Kategorie
  Loot & Order): Vorgabe **nur Administratorgruppen** (`admindefaultvalue`), Gäste, Benutzer und Moderatoren nein. Die
  Angabe zeigt, wann jemand spielt; andere Gruppen schaltet ein Administrator im ACP frei. Ohne das Roster-Recht keine
  Seite und damit keine Spalte.
- **Ohne Recht gibt es die Spalte nicht** (nicht nur verborgen): Der Core sortiert auch nach verborgenen Spalten
  (`AbstractGridView::getSortableColumns()`), die Reihenfolge würde den Wert verraten. Eine Sortierung nach
  `lastLogin` über die Adresse oder die Schnittstelle `core/grid-views/rows` wird ohne Recht verworfen (6.2.9 ohne
  Debug-Modus: Standardsortierung; im Debug-Modus antwortet der Core mit einem Fehler, wie bei jedem unbekannten Feld).
- **Datenquelle:** `last_login_timestamp` (Millisekunden) aus `/profile/wow/character/{slug}`, in Sekunden in der neuen
  Spalte `lastLogin` (INT(10), NULL) von `wcf1_lootandorder_character`. Übernommen bei jedem erfolgreichen
  Profilabruf mit derselben Blizzard-ID (`ProfileRefresh::applyProfile()`, also Armory-Hintergrundabruf alle
  15 Minuten für Stände älter als 45 Minuten, Rückfallabruf der Armory-Seite und 30-Tage-Aktualisierung). Kein
  zusätzlicher Abruf bei Blizzard: Das Profil wurde schon geladen, der Wert bisher verworfen. Verzögerung damit bis
  etwa eine Stunde (bei mehr als 40 Charakteren länger, ArmoryRefresh::BATCH_SIZE).
- **Schreibregeln:** Roster und Kontoübersicht haben das Feld nicht und überschreiben den Wert nie
  (`COALESCE(VALUES(lastLogin), lastLogin)`, der Gildenabgleich schreibt die Spalte nicht). Ungültige Werte (keine
  ganze Zahl, < 1 s, > 2147483647 s) ergeben NULL (`CharacterData::lastLoginFromProfile()`).
- **Datenschutz:** Der Wert liegt in der Charaktertabelle und fällt mit dem Charakter unter die bestehende
  30-Tage-Regel (Löschung ohne Aktualisierung). Er erscheint nur in der Roster-Spalte, nicht in der Armory, nicht in
  `wcf1_lootandorder_character_armory`.
- **Sprache:** 4 neue Phrasen (de, en): Recht mit Beschreibung, Spaltentitel, Hinweis.
- **Volk 96 kürzer** (Wunsch des Inhabers 2026-12-12, „damit mehr Platz in der Tabelle entsteht“): „Himmelsgeborener
  der Windformer“ → „Himmelsgeborener“, englisch „Windshaper Skyborne“ → „Skyborne“ (`wcf.lootandorder.race.96`). Gilt
  überall, wo der Volksname steht (Roster mit Filter, Armory, „Meine Charaktere“). Volk 95 („Himmelsgeborener des
  Hohen Ordens“) bleibt: es ist das Allianz-Gegenstück (`docs/blizzard-api-forever.md`) und kommt in der Horde-Gilde
  nicht vor; an verknüpften Allianz-Charakteren bleiben beide unterscheidbar.
- **Datenbank-Update:** neue Spalte über das bestehende Installationsskript (`DatabaseTableChangeProcessor`);
  Update von 0.13.0 über `fromversion="0.*"`.
- **Bedeutung:** laut Blizzard-Forum ist der Wert der Zeitpunkt des Ausloggens; deshalb heißt die Spalte „Zuletzt
  online“ und nicht „Letzter Login“. Nach dem Release im Spiel geprüft (2026-12-14, `docs/blizzard-api-forever.md`
  §2a): Der Wert entsteht am Ende der Sitzung (Testsitzung 10:38–10:44 UTC, Wert 10:46:00 UTC), nicht beim Einloggen.
  Der Hinweistext („in der Regel beim Ausloggen“) stimmt damit.
- Paket (lokaler Build) 151 878 Byte, SHA-256 `6b95ee4bb15cec0013eb347b5559b924744e0072d72615c56a80ee921bef25be`
  (= lokal installiert und getestet; der erste Build ohne die Kürzung, 151 891 Byte, wurde ebenso getestet).

## Tests 0.14.0 (lokal, 2026-12-12)

Frisch aufgebaute lokale Instanz (Core 6.2.9, `scripts/testenv/setup-native.sh`, `install-wsc.cjs`,
`first-time-setup.cjs`), Roster 0.13.0 aus `releases/roster/0.13.0/` installiert, danach Update auf 0.14.0 über das
ACP: `step=success`, keine Skriptfehler. Geänderte Dateien und Template nach dem Update byte-gleich mit dem Paket.
Für den Ende-zu-Ende-Lauf echte API-Abrufe über den Proxy der Arbeitsumgebung (Option `proxy_server_http` lokal
gesetzt; Zugangsdaten injiziert der Proxy, in den Optionen stehen nur Platzhalter). Testbenutzer: `TestAdmin`
(Administratoren) und `TestMember` (Benutzer, nur Roster-Recht).

| Prüfung | Ergebnis |
|---|---|
| Datenbank nach dem Update | Spalte `lastLogin int(10) NULL DEFAULT NULL`; Recht `canViewLastLogin` je Gruppe: Jeder 0, Gäste 0, Benutzer 0, Administratoren 1, Moderatoren 0 |
| `character-data-test` (Build, 46/46, vorher 33) | Millisekunden → Sekunden, Abschneiden, fehlend, Zeichenkette, Gleitkommazahl, 0, negativ, < 1 s, Grenzen INT(10); Roster ohne `lastLogin`; Profil-Fixtures (ohne Feld) ergeben `null` |
| `character-store-test` (Transaktion zurückgerollt) | 107/107 ohne, 106/106 mit Platzhalter-Zugangsdaten (vorher 100/99). Neu: NULL vor einem Profil; gespeichert; Quelle ohne Wert und NULL behalten ihn; neuerer Wert ersetzt; 30-Tage-Lauf übernimmt den Wert nur bei gleicher ID (m2 ja, m6 ID-Konflikt nein, m5 404 nein) |
| `armory-refresh-test` | 45/45 (vorher 44): Armory-Abruf speichert den Wert für m01, nicht für m03 (ohne Feld) und m99 (nicht gefunden) |
| Ende-zu-Ende mit der echten API | Gildenabgleich 7 Mitglieder, Armory-Abruf 7/7; alle 7 `lastLogin` gleich den Werten der direkten Abfrage aus §2a |
| Oberfläche (`scripts/testenv/check-roster-last-login.cjs`, 26/26) | **mit Recht:** Spalte als letzte, 7/7 Zeilen mit Zeit („Vor 1 Stunde“, „Gestern, 23:15“, „Dienstag, 00:20“ …), Hinweis sichtbar, Schnittstelle sortiert absteigend/aufsteigend richtig, Klick auf den Kopf sortiert. **Ohne Recht:** keine Spalte, keine Zeit, kein Hinweis, `lastLogin` nirgends im HTML; Sortierung nach `lastLogin` über Adresse und Schnittstelle: HTTP 200, keine Zeiten, Standardreihenfolge. Beide: kein waagerechter Überlauf auf 1440 und 390 px, keine Skriptfehler |
| Recht für „Benutzer“ freigeschaltet (Gruppen-Cache neu) | `TestMember` sieht Spalte, Zeiten und Hinweis (alle 13 Prüfungen „mit Recht“ grün); danach zurückgesetzt, wieder 26/26 |
| ACP Gruppe bearbeiten | Recht mit deutscher Bezeichnung und Beschreibung in der Kategorie Loot & Order |
| Kürzung Volk 96 (Build mit Kürzung erneut als Update von 0.13.0 eingespielt, Version in `wcf1_package` dafür zurückgesetzt) | `step=success`; Sprachvariable de „Himmelsgeborener“, en „Skyborne“; Roster-Spalte Volk und Filterauswahl zeigen „Himmelsgeborener“, „Windformer“ nirgends mehr im HTML; `check-roster-last-login` erneut 26/26 |
| Regression: `game-icons-test` 25/25, `recipe-refresh-test` 49/49, `api-client-test` 94/94, übrige Build-Tests | grün |

Nicht geprüft: Testinstanz und Zielseite (noch nicht installiert; später nachgeholt, Abschnitte oben); Bedeutung von
`last_login_timestamp` während einer laufenden Sitzung (am 2026-12-14 nachgeholt: Sitzungsende, s. Versionshinweise);
Darstellung im Horde-Stil (lokal nur Core-Stil; auf der Testinstanz nachgeholt).

## Versionshinweise 0.13.0 (2026-12-12)

Entscheidung des Inhabers zu den Trophäen-Vorschlägen (2026-12-12): „zu 1: alle / zu 2: ja / … / zu 4: ja, Regel gilt
fürs Entziehen“. Plan: `docs/roster-0.13.0-plan.md`. Die Trophäen selbst legt das neue Trophäen-Paket an
(`docs/trophies-package.md`); Roster liefert die Bedingungen.

- **Acht Trophäen-Bedingungen** (Objekttypen `de.pf90.lootandorder.roster.trophy.*` der Definition
  `com.woltlab.wcf.condition.trophy`), im Trophäen-Formular des ACP als eigener Reiter „Loot & Order“
  (`conditiongroup` `lootAndOrder`): Battle.net-Konto verknüpft; Mindestanzahl Gildencharaktere; Stufe (Mindeststufe
  oder Höchststufe laut Option `lootandorder_max_level`, Mindestanzahl solcher Charaktere, Mindestanzahl verschiedener
  Klassen); Aufstieg in den letzten 1–30 Tagen; Rollen (jede gewählte bei mindestens einem Gildencharakter) und Klasse
  des Hauptcharakters; Beruf (beliebiger Hauptberuf oder ein bestimmter der 12 Berufe) mit Mindestfertigkeit; Rezepte
  (Mindestanzahl herstellbarer Rezepte, Rezept, das sonst kein Gildencharakter kennt); Gildenrang mit Abzeichen GL oder
  Offi laut Option „Rangnamen“.
- **Gemeinsame Regel:** Es zählen nur zugeordnete Charaktere mit Gildenrang (beim letzten Roster-Abruf in der Gilde).
  Ausnahme: „Battle.net-Konto verknüpft“ fragt nur die Verknüpfung ab.
- **Technik:** Jede Bedingung liefert Unterabfragen `user_table.userID IN (SELECT …)` aus `TrophyConditionSql` (ohne
  Core-Abhängigkeit, im Build getestet). Unterabfragen statt Joins, weil der Core beim Entziehen nur die festen Joins
  der Benutzerliste übernimmt und die Bedingungen negiert (`TrophyConditionHandler::getRevocableUserTrophyIDs()`,
  6.2.9). Eine Bedingung ohne verwertbare Angaben trifft niemanden (`1 = 0`), nie alle. Gemeinsame Grundklasse
  `AbstractLootAndOrderTrophyCondition` (Felder, Formular-HTML, Prüfung, Fehlermeldungen); die Bedingungen erfüllen
  auch `IUserCondition` (Prüfung eines einzelnen Benutzers).
- **Schutz bei der Deinstallation** (`TrophyUninstallGuard`, im Bootstrap registriert): Mit dem Paket löscht der Core
  dessen Bedingungen per Fremdschlüssel. Eine automatische Trophäe ohne Bedingungen bekäme jeder Benutzer (lokal
  nachgewiesen). Beim Ereignis `PackageUninstallationStarted` (vor dem ersten Schritt der Deinstallation) stellt
  Roster deshalb jede automatische Trophäe mit einer Roster-Bedingung auf manuelle Vergabe um; Trophäen und Inhaber
  bleiben.
- **Sprache:** 27 neue Phrasen `wcf.lootandorder.trophyCondition.*` (de, en) und die Reiter-Überschrift
  `wcf.user.condition.conditionGroup.lootAndOrder` („Loot & Order“).
- **Build:** Logiktest `tests/roster/trophy-condition-test.php` (176/176: Form jeder Abfrage, Platzhalter = Parameter,
  nur Tabellen des Pakets, Gildenregel, Grenzen, Rollenfilter, Einzigartigkeit, Rang-Abzeichen); die Sprachprüfung
  kennt die Fehlerarten aus `fail(…)`, prüft genau 8 Bedingungstypen mit Grundklasse und die Reiter-Überschrift. Die
  Suche nach Sprachvariablen in PHP übersieht jetzt `wcf.` mitten in einem Bezeichner (vorher wurde
  `com.woltlab.wcf.condition.trophy` als Phrase `wcf.condition.trophy` gezählt); Zahl der gefundenen Phrasen
  unverändert 346.
- Kein Datenbank-Update; Update von 0.12.0 über die bestehende Anweisung `fromversion="0.*"`.
- Paket (lokaler Build) 150 548 Byte, SHA-256 `6f3aa692735f04aca8b223bb198b92a7bbd9cb26ac12b39ca7b8aab172993cfd`.

## Tests 0.13.0 (lokal, 2026-12-12)

Lokale Instanz 6.2.9, Update 0.12.0 (`releases/roster/0.12.0/`) → 0.13.0 über das ACP `step=success`; danach
Trophäen-Paket 0.1.0. Die Bedingungen wurden zusammen mit dem Trophäen-Paket geprüft (Einzelheiten in
`docs/trophies-package.md`, „Tests 0.1.0“).

| Prüfung | Ergebnis |
|---|---|
| Objekttypen nach dem Update | 8 Typen der Definition `com.woltlab.wcf.condition.trophy`, je `conditiongroup` `lootAndOrder` |
| `trophy-condition-test` (Build, 176/176) | grün |
| `tests/trophies/install-check.php` (513/513) | jede Bedingung über die echte Klasse gespeichert/gelesen/geprüft; Vergabe und Entzug gegen MariaDB mit Testdaten für alle acht Bedingungen (Gildenregel, Höchststufe aus der Option, Klassenanzahl, Aufstieg, Rollen, Hauptcharakter, Hauptberuf und bestimmter Beruf, nicht herstellbare Rezepte, einzigartiges Rezept, GL und Offi mit `badge:1=officer`) |
| ACP-Formular (`check-trophies.cjs`, 34/34) | Reiter, Felder, Übersetzungen, drei Fehlermeldungen, Bearbeiten und erneutes Speichern ohne Änderung |
| Deinstallation (mit Trophäen-Paket) | Schutz greift: 34 Trophäen auf manuell, keine automatische ohne Bedingungen, keine Vergabe; ohne Schutz (erster Lauf) alle 34 an den einzigen Benutzer |
| Regression: `character-store-test` 100/100, `game-icons-test` 25/25, `api-client-test` 94/94 | grün. `armory-refresh-test` und `recipe-refresh-test` brauchen API-Optionen mit Region eu, die die lokale Instanz nach dem Neuaufbau nicht hat: nicht gelaufen (keine Änderung an Armory oder Rezepten in 0.13.0) |

## Versionshinweise 0.12.0 (2026-12-11)

Wunsch des Inhabers (2026-12-11): Badges für Gildenleitung und Offiziere an den Charakteren, „um so die wichtigsten
Ränge und Charaktere durchgängig sauber anzuzeigen“, mit Abkürzungen, damit sie kurz bleiben. Vorschläge als Artefakt
(drei Varianten, Abkürzungen, Stellen); Entscheidung: „Variante A, GL und Offi, alle sieben Stellen“.

- **Aussehen (Variante A):** „GL“ golden gefüllt (Tinte #1e0e0a auf Gold #e9a52b, 8,80:1), „Offi“ mit Silberrand
  (Rand und Schrift in `wcfContentDimmedLink`, im Horde-Stil das Silber #b9b2a8: 9,17:1 auf dem Seitenhintergrund,
  8,49:1 auf Containern, 7,53:1 in der Seitenleiste). Über die Stilvariable statt fest #b9b2a8, damit das Badge auch in
  anderen Stilen lesbar bleibt (Core 6.2.9 hell #34495e auf Weiß 9,29:1, dunkel 4,88:1; fest Silber auf Weiß wären
  etwa 2:1). Core-Badge (`.badge`) mit eigenen Farben, kein eigenes Layout.
- **Inhalt:** sichtbar das Kürzel, als Tooltip (`title`) der volle Begriff, für Screenreader zusätzlich „(Gildenleitung)“
  bzw. „(Offizier)“ als visuell verborgener Text (der Core hat dafür keine Klasse, deshalb eigene Regel mit
  `clip-path`). Kürzel und Begriffe sind Sprachvariablen (`wcf.lootandorder.rankBadge.leadership[.title]`,
  `wcf.lootandorder.rankBadge.officer[.title]`) und damit im ACP unter „Sprachen“ änderbar.
- **Zuordnung im ACP:** Die Option „Rangnamen“ hat je Rang zusätzlich eine Auswahl „Badge“ (keins, Gildenleitung (GL),
  Offizier (Offi)). Vorgabe: Rang 1 im Spiel (API 0) Gildenleitung, alle anderen keins. Gespeichert wird im selben
  Optionswert als Zeile `badge:Nummer=leadership|officer|none`, nur wo die Auswahl von der Vorgabe abweicht; ohne
  solche Zeilen verhält sich alles wie bisher plus „GL“ am Gildenmeister. Bestehende Werte bleiben gültig, ein
  Datenbank-Update ist nicht nötig. Die Offiziersränge müssen auf der Testinstanz und der Zielseite einmal gewählt
  werden (der Spielrang allein sagt nicht, wer Offizier ist).
- **Stellen (alle sieben aus dem Vorschlag):** Gilden-Roster (Spalte Name), Seite „Berufe“ (Charakter), Seite
  „Rezepte“ („Bekannt bei“, auch in „und N weitere“), Box „Aufstiege“ (Dashboard und unter dem Roster), Armory-Kopf
  (Überschrift; nicht im Seitentitel des Browsers), „Meine Charaktere“ (vor dem Main-Kennzeichen), Profil-Seitenleiste
  „Main-Charakter“. Ohne Gildenrang (nicht in der Gilde) nie ein Badge.
- **Technik:** `GuildRankNames` (`parseBadges()`, `badgeFor()`, `getBadge()`; `parse()` überspringt Badge-Zeilen, ohne
  sie als ungültig zu zählen), `Character::getRankBadge()`/`getRankBadgeHtml()`; `GuildProfessionList` und
  `GuildRecipeList` lesen dafür zusätzlich `guildRank`. Box „Aufstiege“: Name und Badge in einem gemeinsamen Element
  (`lootAndOrderLevelUps__name`), sonst würde das Badge in der Flex-Spalte auf volle Breite gezogen.
- **Build:** Die Sprachprüfung in `scripts/build-roster.sh` leitet die zusammengesetzten Schlüssel der Badges aus den
  Konstanten in `GuildRankNames` ab (sonst hätte sie nur das Präfix gesehen und den Build abgebrochen).
- Paket (lokaler Build) 140 980 Byte, SHA-256 `1fd31e627b2392185ac7ce456a3e894fccf69b85a4b58bb0ed76f9d19e1266f5`
  (= lokal installiert und getestet).

## Tests 0.12.0 (lokal, 2026-12-11)

Update 0.11.2 → 0.12.0 auf der lokalen Instanz `step=success` (für jeden Zwischenbuild Version in `wcf1_package` auf
0.11.2 zurückgesetzt und neu eingespielt). Testdaten: Ränge 0 (M01), 1 (M03, M05) und 3 (übrige), Berufe für drei und
Aufstiege für alle acht erfundenen Charaktere, Fixture-Rezepte von M01/M03/M07 und die Rezepte von M01 für fünf weitere;
`badge:1=officer` über das ACP-Formular gespeichert. Danach Sicherung zurückgespielt (Zeilen je Tabelle gleich) und die
Auswahl im ACP wieder auf „keins“ gestellt (Optionswert wieder ohne `badge:`-Zeile).

| Prüfung | Ergebnis |
|---|---|
| `guild-rank-names-test` (Build, 51/51, vorher 33) | Badge-Zeilen: Lesen, Vorgabe, Abweichungen, ungültige Werte, doppelte Nummern, Grenze 99, Rundlauf Formular → Option → Lesen; Badge-Zeilen nicht als ungültige Rangnamen gezählt. Gegenprobe: mit vertauschtem Vergleich in `fromFormInput()` 5 Fehler, ohne Überspringen in `parse()` 2 Fehler |
| ACP-Formular (Playwright) | 10 Auswahlfelder „Badge“ mit „keins / Gildenleitung (GL) / Offizier (Offi)“, Vorgabe Rang 1 = GL; Rang 2 auf „Offizier“ gespeichert: Erfolgsmeldung, Wert `…\nbadge:1=officer`, Namen unverändert; zurück auf „keins“: Zeile wieder entfernt; keine Überbreite |
| Badges an allen sieben Stellen (Playwright, 27/27) | Roster 8 Namen (1 GL, 2 Offi), Box unter dem Roster und in der Dashboard-Seitenleiste je 8 (1/2), Berufe 3 (1/1), Rezepte 3254 Namen auf allen Seiten einschließlich der zugeklappten (0 falsch), Armory M01 „GL“, M03 „Offi“, M02 keins, Seitentitel ohne Kürzel, „Meine Charaktere“ Offi vor „Main“, Profil-Seitenleiste „Offi“; Kürzel, Tooltip und Screenreader-Text; Langform visuell verborgen; Badges höchstens 33 px breit und auf Höhe des Namens; kein waagerechter Überlauf auf dem iPhone 13 (Roster, Rezepte, Berufe, Armory, Meine Charaktere); keine Skriptfehler |
| Kontrast (berechnet aus den Farben im Browser, Core-Stil lokal) | GL 8,80:1, Offi 9,29:1 (Horde-Werte s. Versionshinweise, aus `src/style/variables.base.xml` berechnet; der Horde-Stil ist lokal nicht installiert) |
| Regression „Bekannt bei“ (6/6) | Prüfung aus 0.11.1 an 0.12.0 angepasst: genau ein Verweis je Name, außer dem Rang-Badge kein Kennzeichen, kein Benutzer, kein „Main“; Einträge von M03 mit „Offi“ |
| Regression „weitere“ (13/13), Kosmetik 0.11.0 (16/16), Rezepte (29/29) | grün; Zeilen mit mehr als drei Namen 104 px gegenüber 91 px wie unter 0.11.2 |
| `recipe-refresh-test` 49/49 (neu: „Bekannt bei“ liefert den Gildenrang), `armory-refresh-test` 44/44, `game-icons-test` 25/25, Build-Tests | grün |

Beim Testen gefunden und behoben:
- Im ersten Build stand das Badge in der Box „Aufstiege“ als eigene Zeile über die volle Breite (173 px, Flex-Spalte).
  Korrigiert mit einem gemeinsamen Element für Name und Badge. Die Breitenprüfung kam danach dazu; Gegenprobe mit der
  alten Vorlage: 2 Fehler (173 px, 3 Badges nicht neben dem Namen), mit der Korrektur 0.
- Die erste Farbwahl für „Offi“ (`wcfContentDimmedText`, im Horde-Stil #a39b90) wich von Variante A (Silber) ab; ersetzt
  durch `wcfContentDimmedLink` (s. o.).
- Prüfannahmen, keine Fehler des Pakets: Lokal haben Gäste das Recht „Roster sehen“ nicht (403), die Gastprüfung entfiel
  deshalb (die Ausgabe der Badges hängt nicht vom Besucher ab). Die Zeilenhöhenprüfung aus 0.11.2 vergleicht mit der
  höchsten Zeile mit höchstens drei Namen und hängt davon ab, wie viele deutsche Texte geladen sind (1 Lauf: 64 px,
  alle geladen: 91 px); mit allen Texten wie unter 0.11.2 grün. `ui-cosmetic` braucht die Zahl der Charaktere als
  Argument.

## Versionshinweise 0.11.2 (2026-12-11)

Frage des Inhabers nach 0.11.1 auf der Testinstanz (2026-12-11, mit Screenshot): „Wie wird damit umgegangen, wenn eine
Vielzahl an Charaktere ein Rezept beherrschen? Werden alle angezeigt, sprengt das die Anzeige. Ich würde nur maximal 3
Charaktere anzeigen und danach darunter ein "mehr" Button oder Link zeigen, der eine Liste öffnet mit den restlichen
Charakteren.“ Bis 0.11.1 standen alle Charaktere untereinander (keine Obergrenze).

- **„Bekannt bei“** zeigt höchstens drei Namen (`LootAndOrderRecipeGridView::KNOWN_BY_VISIBLE`, Reihenfolge wie bisher
  alphabetisch); bei mehr Charakteren steht darunter „und N weitere“, das die übrigen Namen darunter aufklappt (HTML
  `<details>`, ohne JavaScript; funktioniert deshalb auch, wenn der Core die Zeilen beim Sortieren, Filtern oder Blättern
  nachlädt). Alle Namen verweisen weiter auf die Armory. Die Spalte „Anzahl“ nennt wie bisher die Gesamtzahl.
- **Beschreibung der Seite:** Der Satz „Ein Spieler steht nur bei Charakteren, die …“ war seit 0.11.1 falsch (keine
  Spieler mehr in der Liste) und ist ersetzt durch „Bei vielen Charakteren stehen die ersten drei; „weitere“ zeigt den
  Rest.“ (englisch entsprechend).
- **Sprachen:** neu `wcf.lootandorder.recipe.knownBy.more` („und {#$count} weitere“ / „and {#$count} more“).
- Paket (lokaler Build) 138 572 Byte, SHA-256 `9db3a64dad26b2e5d6e22b13219e4afcc8a9e8cf98c39d5d8d804e522aec473c`
  (= lokal installiert und getestet).

## Tests 0.11.2 (lokal, 2026-12-11)

Update 0.11.1 → 0.11.2 auf der lokalen Instanz `step=success` (nach der Korrektur der Beschreibung Version in
`wcf1_package` auf 0.11.1 zurückgesetzt und der endgültige Build erneut eingespielt). Testdaten: Fixture-Rezepte von
M01/M03/M07, dazu die Rezepte von M01 vorübergehend für 5 weitere erfundene Charaktere (Rezepte mit 1/2/6/7 Charakteren:
100/10/61/26); danach Sicherung zurückgespielt (Zeilen je Tabelle gleich).

| Prüfung | Ergebnis |
|---|---|
| Oberfläche „weitere“ (Playwright, 13/13, 1440 px und iPhone 13) | 192 Zeilen, 84 mit mehr als 3 Charakteren (höchstens 7): genau 3 Namen und „und N weitere“ mit N = Anzahl − 3 versteckten Namen; bis 3 Charaktere alle Namen ohne „weitere“; Zeilenhöhe begrenzt (104 px gegenüber 91 px); zugeklappt unsichtbar, nach Klick sichtbar, versteckte Namen verweisen auf die Armory; nach Sortieren über die Kopfzeile (Nachladen per AJAX) weiter vorhanden und aufklappbar; kein waagerechtes Scrollen; keine Überbreite auf dem iPhone 13; keine Skriptfehler |
| Oberfläche „Bekannt bei“ aus 0.11.1 (6/6, Prüfung auf Namenseinträge ohne den Aufklapp-Eintrag angepasst) | 647 Namenseinträge (alle, auch zugeklappte), je genau ein Verweis auf die Armory, kein Benutzer, kein Kennzeichen; Einträge von M03 nur mit dem Charakternamen |
| Oberfläche Rezepte (29/29), `recipe-refresh-test` 48/48, `armory-refresh-test` 44/44, `game-icons-test` 25/25, Build-Tests | grün |

Beim Testen gefunden: die veraltete Beschreibung der Seite (s. o.); das Prüfskript aus 0.11.1 zählte den Eintrag mit
`<details>` als einen Namen mit mehreren Verweisen (84 Abweichungen = genau die Zeilen mit mehr als 3 Charakteren) und
wurde angepasst.

## Versionshinweise 0.11.1 (2026-12-11)

Rückmeldung des Inhabers nach der Installation von 0.11.0 auf der Testinstanz (2026-12-11, mit Screenshot): In der
Spalte „Bekannt bei“ standen Charakter, Benutzer und das Main-Kennzeichen hintereinander; „Die Anordnung passt hier
leider nicht und lässt es äußerst unruhig wirken. Die reine Anzeige des Charakter Namen ist ausreichend.“

- **„Bekannt bei“** zeigt je Charakter nur noch den Namen mit Verweis auf seine Armory-Seite, ohne Spieler und ohne
  Main-Kennzeichen (`LootAndOrderRecipeGridView`). Wer welchen Charakter spielt, steht weiter im Gilden-Roster und auf
  der Seite „Berufe“.
- `GuildRecipeList` liest dafür keine Besitzer mehr (kein Join auf `wcf1_lootandorder_character_to_user` und
  `wcf1_user`, kein Vorladen der Benutzerprofile); `Recipe::getKnownBy()` liefert eine Liste von `Character`.
- Sonst unverändert; das Update-Skript der Box läuft bei 0.11.0 → 0.11.1 mit und ändert wegen der Markierung nichts.
- Paket (lokaler Build) 138 152 Byte, SHA-256 `3f0191434d98df30f56d793986dc2e47ed2ae476bbf14ebed837079c0c80e057`
  (= lokal installiert und getestet).

## Tests 0.11.1 (lokal, 2026-12-11)

Update 0.11.0 → 0.11.1 auf der lokalen Instanz `step=success`; Daten mit Attrappe eingespielt, danach Sicherung
zurückgespielt (Zeilen je Tabelle gleich).

| Prüfung | Ergebnis |
|---|---|
| Oberfläche „Bekannt bei“ (Playwright, 6/6, 1440 px, alle 197 Namen geladen, Seiten 1–4) | 227 Einträge, davon 119 von M03 (mit einem Benutzer als Main verknüpft): Text nur „M03 Surname“; jeder Eintrag genau ein Verweis auf die Armory, kein Kennzeichen, kein Benutzername, keine Klammern; Tabelle ohne waagerechtes Scrollen (1318 ≤ 1318 px); keine Skriptfehler |
| Oberfläche Rezepte (bestehendes Skript, 29/29) | unverändert grün, darunter „Bekannt bei: Verweis auf die Armory“ |
| `recipe-refresh-test.php`, `armory-refresh-test.php` | 48/48 (Prüfung „1846 bekannt bei m01“ auf die neue Liste angepasst), 44/44 |
| Build-Tests | grün |

## Versionshinweise 0.11.0 (2026-12-11)

Plan `docs/roster-0.11.0-plan.md` (B2 Rezeptsuche), freigegeben am 2026-12-11 („Ja“ auf die Frage nach R4 = ja und den
Vorschlägen R1, R2, R3 und R5); R4 hatte der Inhaber vorher entschieden: „Ich möchte die Symbole der Gegenstände haben.“
Nur das Roster-Paket ändert sich.

- **Seite „Rezepte“** (`LootAndOrderRecipeListPage`, Grid View `LootAndOrderRecipeGridView`) unter „Mitglieder“: je
  Rezept, das ein Gildenmitglied kennt, eine Zeile mit Rezept, Gegenstand (Symbol, Menge ab 2, darunter die
  Reagenzien), Beruf, „Bekannt bei“ (Charaktere mit Verweis auf die Armory, Spieler mit Main-Kennzeichen) und Anzahl.
  Suche über Rezept- **und** Gegenstandsnamen („Goldbarren“ findet „Gold verhütten“), Filter Beruf; sortierbar nach
  Rezept (Vorgabe), Beruf (alphabetisch nach dem angezeigten Namen) und Anzahl. Im Kopf „Deutsche Namen: X von Y
  geladen“; ohne Daten ein Hinweis. Recht `user.lootandorder.canViewRoster` wie Roster und Berufe (Prüfung in
  `isAccessible()`). Verweis von der Seite „Berufe“.
- **Welche Rezepte:** solche mit Reagenzien (192 von 197 Rezepten der Fixtures). Die 5 übrigen sind die Berufszauber
  selbst (2 × Angeln, 2 × Bergbau, Entzaubern) und erscheinen nicht. Der Plan sah zunächst „nur mit hergestelltem
  Gegenstand“ vor; das hätte 21 Verzauberungen versteckt, die Reagenzien, aber keinen Gegenstand haben. Sie zeigen
  jetzt die Beschreibung des Rezepts und einen leeren Symbolrahmen. Noch nicht abgerufene Rezepte erscheinen mit dem
  englischen Namen und „Noch nicht geladen“.
- **Erfassen** (neue Tabelle `wcf1_lootandorder_character_recipe`): Der Armory-Abruf des Rosters ersetzt nach den
  Berufszeilen auch die Rezeptzeilen des Charakters in einer Transaktion (`CharacterArmory::storeRecipes()`, aus
  `ArmoryData::knownRecipes()`); 404 bei den Berufen = keine Rezepte, ein Fehler der API lässt die alten Zeilen. Neue
  Rezepte kommen mit `status = pending` und dem englischen Namen in den Katalog (neue Tabelle
  `wcf1_lootandorder_recipe`, Spieldaten ohne Personenbezug). Löschung der Rezeptzeilen nach 30 Tagen ohne Abruf
  (`deleteExpired()`) und mit dem Charakter; der Katalog bleibt. Die Armory der Bewerbungen schreibt nicht hinein.
  **Abweichung vom Plan:** Die Rezept-IDs stehen nicht in `ArmoryData::professions()`, sondern kommen aus der eigenen
  Methode `knownRecipes()`; der gespeicherte Armory-Stand bleibt dadurch unverändert (die Anzeige braucht sie nicht).
- **Nachladen** (neuer Cronjob `LootAndOrderRecipeRefreshCronjob` alle 15 Minuten, Klasse `RecipeRefresh`): je Lauf
  bis zu 25 Rezepte gleichzeitig über `/data/wow/recipe/{id}` in der Forensprache (`BlizzardApiClient::getRecipes()`):
  Name, Beschreibung, Gegenstand, Menge, Reagenzien (`RecipeData::parse()`). Fällig: `pending`, Name in anderer
  Sprache, oder `notFound` nach 7 Tagen. Ein Fehler der API beendet den Lauf ohne Änderung. Danach bis zu 25 Symbole
  hergestellter Gegenstände (fehlend oder älter als 29 Tage) über `CharacterArmory::storeItemIcons()`, gleicher
  Speicher wie die Armory-Symbole; je Gegenstand höchstens ein Versuch pro Tag (Spalte `lastIconAttempt`), damit ein
  Gegenstand ohne Symbol bei Blizzard nicht jeden Lauf erneut abgefragt wird. Ein Fehler bei den Symbolen lässt die
  Namen stehen. Nur Rezepte, die ein Gildenmitglied der eingestellten Region kennt. Beim Seitenaufruf keine Abrufe.
- **Abrufe bei Blizzard (berechnet, Fixtures):** einmalig je bekanntem Rezept einer (bei den 7 Mitgliedern laut Plan
  etwa 202, bei 25 je Lauf rund 2 Stunden), dazu je Gegenstand ein Medienabruf und ein Bild (Fixtures: 171 Gegenstände);
  danach nur neu gelernte Rezepte und Symbole alle 29 Tage.
- **ACP** (Übersicht der Charaktere): Abschnitt „Rezepte im Hintergrund“ mit letztem Lauf (Ergebnis, abgefragt,
  gespeichert, nicht gefunden, Symbole) und Stand (Namen geladen, offen, Gegenstände ohne aktuelles Symbol).
- **Befund aus den echten Antworten:** Rezept 55455 nennt „Große Astralessenz“ mit Menge 0. Die Bedeutung ist nicht
  dokumentiert; der Eintrag bleibt wie geliefert und steht ohne Menge in der Liste.
- **Darstellung:** Die Zellen der Grid View brechen im Core nicht um (`white-space: nowrap`, `max-width: 400px`);
  Gegenstand/Beschreibung/Reagenzien und „Bekannt bei“ dürfen umbrechen. Auf schmalen Bildschirmen scrollt die
  Tabelle waagerecht in ihrem Rahmen (Verhalten des Core, `.gridView__tableContainer { overflow: auto }`), die Seite
  selbst hat keine Überbreite.
- **Build:** neuer Logiktest `recipe-data-test.php` (35 Prüfungen gegen 197 echte Antworten); `cronjob.xml`,
  `page.xml`, `menuItem.xml` gegen die XSD des Core.
- **Sprachen:** Seite, Spalten, ACP-Abschnitt, Cronjob; die Beschreibung des Rechts nennt die Seite „Rezepte“.
- **Fixtures:** `recipes-de.json` (197 Antworten `/data/wow/recipe/{id}`, de_DE, 2026-12-11) und
  `media-item-3577.json`; Spieldaten ohne Personenbezug (`tests/fixtures/blizzard-forever/README.md`).
- **Schönheitskorrekturen** (Wunsch des Inhabers 2026-12-11, nach Screenshots der Zielseite mit 0.10.0, vor der
  Installation auf der Testinstanz; noch in 0.11.0, weil diese Version nirgends installiert war):
  - **Abstand über dem Filter:** Auf „Berufe“ stand der Filter-Knopf (aktiver Filter) direkt unter dem Text, weil
    `.gridView__filterBar` im Core nur einen Abstand nach unten hat. Text und Verweis über einer Grid View haben jetzt
    10 px Abstand nach unten (`.lootAndOrderRoster__hint`, `.lootAndOrderRoster__link`); gilt auch für Roster und
    Rezepte.
  - **Gilden-Roster ohne Seitenleiste:** Die Box „Aufstiege“ in der rechten Seitenleiste verschmälerte die Tabelle so,
    dass sie waagerecht scrollte. Regel ab jetzt: **Boxen für das Gilden-Roster stehen unter der Mitgliederliste**
    (Position `contentBottom`); der Build bricht ab, wenn eine Box des Pakets dem Roster mit einer anderen Position
    zugeordnet ist. Umsetzung: zweite Systembox `de.pf90.lootandorder.roster.LevelUpsRoster` mit demselben Controller
    (contentBottom, nur Roster; dort als Raster mit mindestens 220 px je Eintrag); die erste Box bleibt in der rechten
    Seitenleiste, Vorgabe nur noch Dashboard. Weil der Core bei einem Update Position und Sichtbarkeit vorhandener
    Systemboxen nicht ändert (`BoxPackageInstallationPlugin::import()` verwirft `position`, `visibleEverywhere`,
    `visibilityExceptions`, 6.2.9), nimmt das einmalige Skript
    `acp/update_de.pf90.lootandorder.roster_levelUpBox.php` (PIP `script` nach `box`) die erste Box vom Roster:
    Zuordnung entfernen bei „nur ausgewählte Seiten“, Ausnahme eintragen bei „überall“. Danach steht die Markierung
    `levelUpBoxMoved` in der Registry; spätere Updates ändern dann nichts mehr, auch nicht an einer Zuordnung, die ein
    Administrator wieder einrichtet. Andere Seiten, die ein Administrator der Box zugeordnet hat, bleiben.
  - **Seitenweise Anzeige im Roster:** höchstens 25 Einträge je Seite (bisher 50), ab dem 26. blättert die
    Pagination des Core um.
- **Build:** zusätzlich: jede Datei einer `script`-Anweisung liegt im Paket.
- Keine neuen Bilder; die Lizenz bleibt.
- Paket (lokaler Build) 138 326 Byte, SHA-256 `895c458591d799a42458cc638ddc6b23c1c38ac252b2e27ba44f36ed95d9fed4`
  (= zuletzt lokal installiert und getestet).

## Tests 0.11.0 (lokal, 2026-12-11)

Lokale Instanz mit Core 6.2.9, Roster 0.10.0 und Bewerbungen 0.2.3; erfundene Charaktere (M01–M08), Platzhalter als
API-Zugangsdaten (keine echten; Abrufe nur mit Attrappe). Update 0.10.0 → 0.11.0 `step=success` (beide Tabellen,
Cronjob alle 15 Minuten). Nach der CSS-Korrektur unten und der Ergänzung der Rechtebeschreibung wurde die
Versionsnummer in `wcf1_package` auf 0.10.0 zurückgesetzt und der endgültige Build erneut als Update eingespielt
(`step=success`); danach alle 59 Dateien und 18 Templates byte-gleich mit dem Paket, UI-Prüfung (29/29) und
`recipe-refresh-test` (48/48) darauf wiederholt.

| Prüfung | Ergebnis |
|---|---|
| `recipe-data-test.php` (Build) | 35/35: `knownRecipes()` m01 87, m03 121, m07 25, zusammen genau die 197 Fixture-Rezepte; alle 197 auswertbar, 192 mit Reagenzien, 171 mit Gegenstand, 21 Verzauberungen ohne Gegenstand (alle mit Beschreibung), nicht herstellbar genau 1570, 2036, 4344, 4346, 7316; 427 Reagenzien; 1846 vollständig; Menge 0/1/2/3 = 5/183/7/2; Reagenz mit Menge 0 bleibt; Fraktionsvarianten als Rückfall; Fehlerfälle und Längen |
| `armory-data-test.php`, übrige Build-Tests | 64/64 und unverändert grün |
| `recipe-refresh-test.php` (neu, Guzzle-Handler mit den 197 Antworten, Transaktion zurückgerollt) | 48/48: Katalog nach dem Erfassen 197 Einträge `pending` mit englischem Namen; Kandidaten genau die 196 Rezepte der Gildenmitglieder (nicht 7425 des Charakters ohne Gildenrang), Obergrenze 25; Lauf 1: 25 Abrufe in der Forensprache, Symbole der dabei gefundenen Gegenstände; alle Namen in 8 Läufen; danach 171 Symbole, 191 herstellbar, 20 Verzauberungen; nichts fällig = kein Abruf; Liste 191 Zeilen ohne Berufszauber, 1846 „bekannt bei“ m01, Symbol vom eigenen Server; Suche „Goldbarren“ findet 1846; API-Fehler bricht ohne Änderung ab; 404 → `notFound`, nach 7 Tagen erneut; Symbol älter als 29 Tage erneuert; andere Sprache erneut geladen; Gegenstand ohne Symbol höchstens einmal je Tag; Fehler bei Symbolen lässt Namen; Zeitbudget; Löschregel, Fremdschlüssel, leere Antwort |
| `armory-refresh-test.php` (erweitert) | 44/44: zusätzlich Rezeptzeilen nach Lauf 1 (87/121/25, m99 keine), 197 Katalogeinträge `pending`; erneuter Abruf ersetzt; API-Fehler lässt alte Zeilen; Berufe 404 leert, Katalog bleibt; `deleteExpired` löscht nur ältere |
| Mutationsprüfung (9 gültige Änderungen am installierten Code) | 9/9 erkannt: ohne Gildenfilter, ohne Wartezeit der Symbole, ohne Sprachwechsel, ohne Wartezeit `notFound`, ohne Zeitbudget, ohne 30-Tage-Löschung, ohne Löschen vor dem Einfügen, alles herstellbar. Zwei erste Versuche waren ungültig (Text kam zweimal vor bzw. ergab ungültiges SQL) und wurden mit eindeutiger bzw. gültiger Änderung wiederholt |
| `character-store-test.php`, `game-icons-test.php`, `api-client-test.php` | 99/99 (mit leeren Charaktertabellen; vorher gesichert, danach eingespielt, Zeilen je Tabelle gleich); 25/25; 94/94 und 5/5 |
| Oberfläche (Playwright, 29/29, 1440 px und iPhone 13; Daten mit Attrappe eingespielt, danach Sicherung zurückgespielt) | nach 1 Lauf „Deutsche Namen: 25 von 197 geladen“ und „Noch nicht geladen“, Suche funktioniert; nach allen Läufen 197 von 197, 192 Zeilen auf 4 Seiten, „Angeln“ nicht gelistet; „Goldbarren“ → 1 Zeile „Gold verhütten“, „1 × Golderz“, Bergbau, Anzahl 1, Symbol vom eigenen Server geladen, Verweis auf die Armory; Verzauberung mit Beschreibung (nicht abgeschnitten) und leerem Rahmen; 55455 ohne „0 ×“; Menge 2 angezeigt; Filter Bergbau 9 Zeilen; Sortierung nach Anzahl und Beruf; Menüpunkt, Verweis von „Berufe“, ACP-Abschnitt; Gast wie Roster (lokal 403); keine Überbreite; keine kaputten Bilder, keine Skriptfehler |

Beim Testen gefunden und behoben:
- Die Beschreibung der Verzauberungen war mitten im Wort abgeschnitten (Core-Zellen ohne Umbruch). Jetzt darf der
  Inhalt der Zelle umbrechen; die UI-Prüfung vergleicht Breite und Inhalt der Zelle.
- Im UI-Skript selbst: Seite 5 gibt es nicht, der Core zeigt dann die letzte Seite (zählte doppelt); der
  MySQL-Client lieferte Umlaute ohne UTF-8. Beides im Skript korrigiert.

Schönheitskorrekturen (Build `895c45…`, wieder als Update 0.10.0 → 0.11.0 eingespielt, `step=success`):

| Prüfung | Ergebnis |
|---|---|
| Update-Skript, Zustand wie nach 0.10.0 (Box auf Dashboard und Roster, „nur ausgewählte Seiten“) | danach Box 1 nur Dashboard (sidebarRight), Box 2 nur Roster (contentBottom), Markierung `1` |
| Update-Skript, Box 1 „überall“ ohne Ausnahmen | Ausnahme für das Roster eingetragen (`visible = 0`), Markierung `1` |
| Update-Skript mit Markierung, Box 1 vom Administrator wieder dem Roster zugeordnet; zweites Update ohne Änderung | Zuordnung bleibt bzw. nichts geändert |
| Build-Prüfungen, Gegenprobe | Box 2 auf `sidebarRight` gesetzt → Abbruch „Roster-Box nicht unter der Liste“; Skriptdatei entfernt → Abbruch |
| Oberfläche (Playwright, 18/18, 1440 px; 30 erfundene Mitglieder, Berufe, Rezepte und 12 Aufstiege eingespielt, danach Sicherung zurückgespielt, Zeilen je Tabelle gleich) | Berufe, Rezepte und Roster mit aktivem Filter: 10 px zwischen Text bzw. Verweis und Filterleiste; Roster ohne rechte Seitenleiste, Box „Aufstiege“ in `.boxesContentBottom` unter der Tabelle, Tabelle ohne waagerechtes Scrollen (1318 ≤ 1318 px); Dashboard: Box weiter rechts, nicht unten; Roster Seite 1 25 Zeilen, Pagination 2 Seiten, Seite 2 5 Zeilen, alle 30 Namen genau einmal; keine Skriptfehler |
| Gegenprobe Scrollen | gleiche Daten mit Rolle, Spezialisierung, Spieler und langem Nachnamen, Box 1 wieder rechts auf dem Roster: Tabelle 1092 px in 978 px (scrollt); ohne Seitenleiste 1318 ≤ 1318 px |
| Regression | `recipe-refresh-test` 48/48, `armory-refresh-test` 44/44, `game-icons-test` 25/25, UI Rezepte 29/29, Build-Tests grün |

Die Pagination des Core klebt beim Scrollen am unteren Fensterrand (`.gridView__footer { position: sticky }`); in
einem Bildschirmfoto der ganzen Seite steht sie deshalb mitten in der Tabelle. Das ist Verhalten des Core.

**Nicht geprüft:** echte Abrufe bei Blizzard (lokal Platzhalter, Antworten aus den Fixtures); Neuinstallation ohne
Vorversion (nur Update; das Skript setzt dann nur die Markierung, weil Box 1 dem Roster nicht zugeordnet ist);
Safari auf einem echten iPhone; Laufzeit mit der echten Datenmenge der Zielseite.

## Versionshinweise 0.10.0 (2026-12-11)

Plan `docs/roster-0.10.0-plan.md`, freigegeben am 2026-12-11 („Ja, Plan freigegeben, Roster 0.10.0 umsetzen“);
Entscheidungen zu O4 in `docs/guild-plugins-open-items.md` („Entscheidungen alle wie vorgeschlagen“). Nur das
Roster-Paket ändert sich; das Bewerbungspaket bekommt die deutschen Berufsnamen über `ArmoryView` mit.

- **Seite „Berufe“** (`LootAndOrderProfessionListPage`, Grid View `LootAndOrderProfessionGridView`) unter
  „Mitglieder“: je Gildenmitglied und Beruf eine Zeile mit Beruf, Name (Verweis auf die Armory), Fertigkeit
  (`192 / 225` mit Balken, sortierbar, Vorgabe absteigend), Art (Haupt- oder Nebenberuf) und Spieler (mit
  Main-Kennzeichen). Filter: Beruf (nur vorhandene Berufe), Name, Art. Recht `user.lootandorder.canViewRoster` wie das
  Roster (Prüfung in `isAccessible()`); Gäste nur, wenn das Recht für sie freigegeben ist. Im Kopf der Zeitpunkt des
  letzten Armory-Abrufs; ohne Daten ein Hinweis statt einer leeren Tabelle.
- **Berufszeilen** (neue Tabelle `wcf1_lootandorder_character_profession`): Der Armory-Abruf des Rosters
  (`CharacterArmory::refresh()`) ersetzt nach dem Speichern der Armory die Zeilen des Charakters in einer Transaktion.
  Antwort 404 bei den Berufen gilt als „keine Berufe“ (Zeilen weg); ein Fehler der API lässt die alten Zeilen stehen.
  Berufe ohne ID werden nicht gespeichert. Die Armory der Bewerbungen schreibt nicht in diese Tabelle. Löschung nach
  30 Tagen ohne neuen Abruf mit `CharacterArmory::deleteExpired()` (wie Armory und Bilder; die ACP-Meldung „… Armory-Einträge
  (Daten, Bilder und Berufe) … gelöscht“ zählt die Berufszeilen mit), mit dem Charakter per Fremdschlüssel.
- **Armory-Daten:** `ArmoryData::professions()` übernimmt `profession.id`. `ArmoryData::VERSION` bleibt 1, weil auch
  `ApplicationArmory::read()` sie prüft. Ältere Stände ohne ID bleiben gültig: Die Armory zeigt bis zum nächsten Abruf
  (Cronjob alle 15 Minuten, Stände älter als 45 Minuten) den englischen Namen aus der API, danach den deutschen; das
  Verzeichnis füllt sich mit denselben Abrufen.
- **Deutsche Berufsnamen:** 12 Sprachvariablen `wcf.lootandorder.profession.<id>` (de/en) aus zwei einmaligen
  statischen Abrufen (`profession-index-de.json`, `profession-index-en.json`, 2026-12-11). Die ID 2933 („Test
  Profession [DNT]“, ohne deutschen Namen) fehlt bewusst; unbekannte IDs zeigen den Namen aus der API. Zur Laufzeit
  keine zusätzlichen Abrufe.
- **Stufe zur Höchststufe:** Die Roster-Spalte „Stufe“ zeigt die Zahl und darunter einen Balken (`aria-hidden`),
  Stufe ÷ Höchststufe, abgerundet, höchstens 100 %. Neue ACP-Option `lootandorder_max_level` (Kategorie Gilde,
  Vorgabe 60, Grenzen 1–255). Sortierung und Filter der Spalte bleiben.
- **Aufstiege** (neue Tabelle `wcf1_lootandorder_character_level_up`): Beide Schreibwege der Stufe
  (`CharacterStore::applyGuildRoster()` stündlich und `upsertCharacters()` bei Armory-Abruf, 7-Tage-Auffrischung und
  Battle.net-Verknüpfung) lesen vorher die gespeicherten Stufen und schreiben für bekannte Charaktere mit
  `0 < alt < neu` einen Eintrag. Neue Charaktere und sinkende Stufen ergeben keinen; ein Sprung über mehrere Stufen
  ergibt einen. Eindeutiger Schlüssel (Charakter, neue Stufe) mit `INSERT IGNORE`: dieselbe Stufe wird nicht doppelt
  erfasst, auch nicht, wenn eine Quelle kurz einen älteren Stand liefert. Im Gildenabgleich steht das in dessen
  Transaktion; `upsertCharacters()` hat wie bisher keine eigene. Löschung nach 30 Tagen im stündlichen Profil-Lauf
  (`ProfileRefresh`), mit dem Charakter per Fremdschlüssel. Kein Verlauf vor dem Update.
- **Box „Aufstiege“** (`box.xml`, `objectType.xml`, `LootAndOrderLevelUpBoxController`): die letzten 10 Aufstiege der
  Gildenmitglieder aus 30 Tagen, neueste zuerst, je Eintrag Klassensymbol, Name, „Stufe 49 → 50“ und Zeit. Per
  Vorgabe rechte Seitenleiste auf Dashboard und Gilden-Roster; über die Box-Verwaltung des Core anderen Seiten
  zuordenbar. Die Anzahl steht in `box.xml` und ist im ACP nicht einstellbar (das ginge nur mit
  `AbstractDatabaseObjectListBoxController`). Ohne Recht oder ohne Einträge erscheint die Box nicht.
- **Build:** prüft die Berufsnamen beider Sprachen gegen die Fixtures und `GameData::PROFESSIONS`
  (`game-data-test.php` 153 Prüfungen), validiert `objectType.xml` und `box.xml` gegen die XSD des Core (SHA-256
  geprüft) und prüft Box-Controller, Object Type, Sichtbarkeitsseiten und Templates.
- **Sprachen:** Option, 12 Berufe, Texte der Seite und der Box; die Beschreibung des Rechts nennt die Seite „Berufe“
  und die Box.
- Keine neuen Bilder; die Lizenz bleibt.
- Paket (lokaler Build) 125 863 Byte, SHA-256 `c19f7f2713fed9e9412faba397ec415d7b69d36762fed50637e554f9df5b4914`
  (= zuletzt lokal installiert und getestet).

## Tests 0.10.0 (lokal, 2026-12-11)

Lokale Instanz mit Core 6.2.9, Roster 0.9.0 und Bewerbungen 0.2.3; erfundene Charaktere (M01–M08). Update 0.9.0 →
0.10.0 `step=success` (beide Tabellen, Box mit Sichtbarkeit Dashboard und Roster, `additionalData` mit `limit` 10,
Option 60). Nach den Korrekturen unten wurde lokal die Versionsnummer in `wcf1_package` auf 0.9.0 zurückgesetzt und
der endgültige Build erneut als Update eingespielt (`step=success`); danach alle 52 Dateien und 16 Templates
byte-gleich mit dem Paket. Die lokalen API-Optionen waren leer; für `armory-refresh-test` wurden Platzhalter
eingetragen (keine echten Zugangsdaten; Cron-Läufe danach enden lokal mit HTTP 401, Daten bleiben).

| Prüfung | Ergebnis |
|---|---|
| Einheitstests (Build) | `game-data-test` 153/153 (12 Berufe gegen beide Fixtures, ohne 2933); `armory-data-test` 64/64 (IDs 186, 164, 185, 356, 129 für m01; ohne ID `null`); übrige Build-Tests unverändert grün |
| `character-store-test.php` (Transaktion zurückgerollt) | 99/99 mit Platzhalter-Zugangsdaten (100/100 vorher ohne; die Prüfung „notConfigured“ läuft nur ohne Zugangsdaten). Neu: `detectLevelUps` ohne Datenbank; erster Abgleich ohne Einträge; +2 Stufen im Gildenabgleich = 1 Eintrag (alte/neue Stufe, Zeit); gleiche Stufe erneut kein Eintrag; niedrigere Stufe gespeichert, kein Eintrag; Profil-Abruf (`upsertCharacters`) erfasst m2; nach dem 30-Tage-Lauf Eintrag älter als 30 Tage gelöscht, neuerer bleibt. Lief mit leeren Charaktertabellen (vorher gesichert, danach eingespielt, Zeilen je Tabelle vorher und nachher gleich) |
| `armory-refresh-test.php` (Guzzle-Handler mit Fixtures, Transaktion zurückgerollt) | 38/38. Neu: nach Lauf 1 Berufszeilen von m01, m03 (je 5) und m07 (2) genau wie in den Fixtures, m99 (nicht gefunden) keine; erneuter Abruf ersetzt (neue Zeit, keine Doppel); API-Fehler lässt alte Zeilen; Berufe 404 leert, danach wieder da; `deleteExpired` löscht nur ältere |
| Mutationsprüfung | Berufe 4/4 erkannt (kein Speichern, kein Löschen vor dem Einfügen, keine 30-Tage-Löschung, Hauptberuf immer 1); Aufstiege 5/5 erkannt (kein Eintrag im Gildenabgleich, keiner bei `upsertCharacters`, gleiche Stufe zählt, alte Stufe 0 zählt, keine 30-Tage-Löschung) |
| `game-icons-test.php`, `api-client-test.php` | 25/25; 94/94 und 5/5 |
| Oberfläche (Playwright, 62/62, 1440 px und iPhone 13, Testdaten danach entfernt) | Berufe: Spalten Beruf, Name, Fertigkeit, Art, Spieler; 12 Zeilen nur mit deutschen Namen, 12 Balken (225/225 = 100 %, 192/225 = 85 %), Vorgabe Fertigkeit absteigend, 12 Verweise auf die Armory; Filter Beruf Kochkunst 2, Hauptberuf 6, Nebenberuf 6, Name 2 Zeilen; unbekannter Filterwert ohne Fehler. Roster: 8 Balken, M01 50/60 = 83 %, Sortierung nach Stufe. Box auf Dashboard und Roster mit Titel „Aufstiege“, 2 Einträgen in richtiger Reihenfolge und den gespeicherten Zeiten; ein Eintrag von vor 40 Tagen war schon vom echten Cron-Lauf gelöscht; nicht auf „Meine Charaktere“. Armory mit ID: „Bergbau“, „Erste Hilfe“; Stand ohne ID: „Tailoring“. Menüpunkt vorhanden; keine Überbreite auf 3 Seiten; Gast (lokal ohne Roster-Recht) 403 und keine Box; 0 Skript- und HTTP-Fehler |
| ACP-Option (Playwright, 8/8) | Feld mit Grenzen 1/255, Wert 60, Bezeichnung und Beschreibung; gespeichert 50 → M01 100 %, M02 17/50 = 34 %; zurück auf 60 → 83 % |
| Hinweis ohne Daten | Seite 200 ohne Tabelle, Hinweis „Noch keine Berufsdaten …“; Zeilen danach wieder eingespielt |
| Build, Lint, Releases | `build-roster.sh` grün (295 Sprachvariablen referenziert; die 7 übrigen sind Beschreibungen von ACP-Optionen, die der Core selbst nutzt) |

Beim Testen gefunden und behoben:
- Box zeigte die Zeit des Charakter-Datensatzes statt der Zeit des Aufstiegs: Die Abfrage las `l.time` und `c.*`, die
  Charaktertabelle hat ebenfalls `time`. Jetzt `l.time AS levelUpTime`; die UI-Prüfung vergleicht die Zeiten.
- Im Test selbst: Die Offiziers-Zuordnung legte c4 mit Stufe 1 an; der Battle.net-Abgleich mit Stufe 24 war dann
  richtig ein Aufstieg. Der Test nutzt jetzt die Stufe aus den Fixtures.
- Kopfzeile der Berufe lautet jetzt „Letzter Armory-Abruf: …“ statt „Stand: letzter Armory-Abruf …“.

**Nicht geprüft:** Neuinstallation ohne Vorversion (nur Update; die Anweisungen für `objectType` und `box` stehen in
beiden Blöcken von `package.xml`); echte Abrufe mit der Blizzard-API (lokal Platzhalter, Abrufe mit Attrappe); die
Armory einer Bewerbung mit gespeichertem Stand (lokal keine; gleiche Bausteine wie die Roster-Armory, dort mit und
ohne ID geprüft); ob das Dashboard auf der Zielseite die Startseite ist; Safari auf einem echten iPhone.

## Versionshinweise 0.9.0 (2026-12-11)

Wunsch des Inhabers vom 2026-12-11 (mit Bildschirmfotos von Gilden-Roster und Armory-Seite): Rollen-Symbole aus dem
Repository statt der bisherigen Symbole in der Bewerbung; Klassen- und Volks-Symbole im Gilden-Roster und auf der
Armory-Seite; dort auch Tank, Heiler oder Schaden; „die eigenen Charaktere müssen eine Art Bearbeitung bekommen in der
die Rolle ausgewählt werden kann. Zusätzlich brauche ich in der Charakterbearbeitung noch eine Auswahl der
Spezialisierung des Charakters. Es sollen nur valide Kombinationen möglich sein.“ Plan freigegeben am 2026-12-11
(„Ja, Plan freigegeben, mit Hinweis ab Stufe 10“); Entscheidungen: Rollen wie vorgeschlagen, „Verstärkung Schamane ist
kein Tank“; bearbeiten darf „nur Besitzer“; die Symbole sind „selbst erstellt“. Recherche:
`docs/blizzard-api-forever.md` Abschnitt 7.

- **Spezialisierungen und Rollen** (`GameData`, ohne WCF-Abhängigkeit): je Klasse die 3 Spezialisierungen der API
  (27, IDs aus `static-forever-eu`) und ihre erlaubten Rollen. Nur „Wilder Kampf“ (Druide) erlaubt Tank oder Schaden,
  jede andere Spezialisierung genau eine Rolle. `GameData::normalize()` prüft jede Kombination und setzt bei einer
  eindeutigen Spezialisierung die Rolle selbst; eine Rolle ohne Spezialisierung ist erlaubt, wenn die Klasse sie hat.
- **Datenbank:** `wcf1_lootandorder_character_to_user` bekommt `specializationID` und `role` (beide optional, über das
  bestehende Datenbankskript, auch beim Update). Die Wahl gehört zur Zuordnung: Wechselt der Besitzer eines Charakters
  (Battle.net oder ACP-Zuordnung), werden beide Werte geleert; beim selben Besitzer bleiben sie.
- **Neue Seite „Charakter bearbeiten“** (`LootAndOrderCharacterEditForm`, Form-Builder des Core), erreichbar über
  „Bearbeiten“ in „Meine Charaktere“ (Benutzermenü bleibt markiert). Nur für eigene Charaktere; fremde und unbekannte
  IDs ergeben 404, Gäste 403 (Core, vor dem Laden des Charakters). Auswahl „Spezialisierung“ (nur die der Klasse) und
  „Rolle“ (nur die der Klasse, mit Symbol). Ein kleines Skript sperrt Rollen, die nicht zur gewählten Spezialisierung
  passen, und wählt eine eindeutige Rolle aus; geprüft wird auf dem Server. Ohne gespeicherte Wahl ist die
  Spezialisierung mit den meisten Talentpunkten aus dem gespeicherten Armory-Stand vorausgewählt (kein API-Abruf;
  Beschreibung nennt den Vorschlag); gespeichert wird erst mit „Absenden“. Danach Erfolgsmeldung in „Meine
  Charaktere“.
- **„Meine Charaktere“:** neue Spalte „Rolle“ mit Rollen-Symbol, Spezialisierung und Schaltfläche „Bearbeiten“.
- **Gilden-Roster:** Klasse und Volk mit Symbol (Platzhalter gleicher Größe für Völker ohne Symbol: Nachtelf,
  Himmelsgeborene); neue Spalte „Rolle“ mit Symbol und Spezialisierung, Filter „Rolle“ (Tank, Heiler, Schaden). Die
  Spalte ist nicht sortierbar. Auf schmalen Bildschirmen scrollt die Tabelle wie bisher waagrecht im Container des
  Core, mit der 7. Spalte etwas weiter.
- **Armory-Seite:** im Kopf Volk und Klasse mit Symbol, dazu Rolle und Spezialisierung des Besitzers.
- **Gildenabgleich:** Nach einem erfolgreichen Abgleich holt er fehlende oder veraltete Klassen- und Volks-Symbole der
  Mitglieder (`CharacterArmory::storeGameIcons()`); sind alle aktuell, gibt es keine Anfrage. Ein Fehler dabei landet
  im Fehlerprotokoll und ändert den Status des Abgleichs nicht.
- **Rollen-Symbole:** PNG des Inhabers (`assets/icons/roles/`, „selbst erstellt“) unverändert als
  `images/lootandorder/roles/{tank,healer,damage}-{32,64}.png` im Paket (32 px, für hohe Pixeldichte 64 px). Template
  `__lootAndOrderRoleIcon` und Stile `lootAndOrderCharacter.scss`, auch für das Bewerbungspaket ab 0.2.3.
- **Armory-Daten:** `ArmoryData::talents()` übernimmt die Spezialisierungs-ID (`ArmoryData::VERSION` bleibt 1; ältere
  Stände werden über die Namen der Spezialisierungen in allen installierten Sprachen zugeordnet).
- **Sprachen:** 27 Spezialisierungen (Namen aus der API, de/en), 3 Rollen, Texte der Bearbeitung.
- **Build:** prüft `GameData` gegen die Fixtures (`tests/roster/game-data-test.php`, 148 Prüfungen), die Namen der
  Spezialisierungen in beiden Sprachen gegen die API-Antworten, die Rollen gegen `GameData`, Format und Größe der
  6 PNG. Neu: Jede Seite und jedes Formular hat ihr Template im Paket, mit der Namensregel des Core (`…Edit` → `…Add`);
  diese Regel hätte den unten genannten HTTP-500-Fehler vor dem Test gefunden. `files.tar` enthält jetzt `images/`.
- **Lizenztext** des Pakets nennt jetzt auch die Rollen-Symbole („alle Rechte vorbehalten, Nutzung nur für Loot &
  Order“, LICENSE Teil 2, wie beim Avatar-Paket).
- Paket (lokaler Build) 117 082 Byte, SHA-256 `1b4d36fc0e7f707341ac4934c90d641400698ce67c2484d259a0a624614812b5`
  (= zuletzt lokal installiert und getestet).

## Tests 0.9.0 (lokal, 2026-12-11)

Lokale Instanz mit Core 6.2.9; Update 0.8.4 → 0.9.0 `step=success` (Spalten angelegt, 6 PNG unter
`images/lootandorder/roles/`, Seite registriert). Erfundene Charaktere (M01–M08). Für den Druiden-Fall wurde Charakter
M07 lokal vorübergehend dem Testadministrator zugeordnet; danach Zuordnung entfernt und alle Rollen geleert. Zum
erneuten Einspielen nach Korrekturen wurde lokal die Versionsnummer in `wcf1_package` auf 0.8.4 zurückgesetzt (wie
in `docs/development-environment.md` 5c-36).

| Prüfung | Ergebnis |
|---|---|
| Einheitstests | `game-data-test` 148/148 (Tabelle gegen 9 Klassen-Antworten, alle 27 × 3 Kombinationen, Vorschlag inkl. Gleichstand); `armory-data-test` 62/62 (Talente mit ID) |
| `game-icons-test.php` (lokale Instanz, Guzzle-Handler, Rücksetzen) | 25/25; neu: Gildenabgleich mit Fixture holt Medien der 5 Klassen der Mitglieder und speichert 5 Klassen- und 3 Volks-Symbole (Volk 96 ohne Anfrage); bei HTTP 500 der Klassenmedien bleibt der Status „ok“, nichts gespeichert, ein Eintrag im Fehlerprotokoll. Registry, Charaktertabelle und Symbole danach unverändert (Prüfsummen) |
| Besitzerwechsel (PHP in der lokalen Instanz, Transaktion zurückgerollt, 8/8) | ACP-Zuordnung an Benutzer 1, Wahl 134/Tank gespeichert; ungültige Kombination und fremder Benutzer abgelehnt; erneute Zuordnung an denselben Benutzer behält die Wahl; Zuordnung an einen anderen Benutzer leert sie, der alte Besitzer kann nichts mehr setzen. Der Battle.net-Weg (`linkBattleNetAccount`) hat dieselben zwei SQL-Zeilen, dort nur durch Lesen des Codes geprüft |
| Bearbeitung (Playwright, 27/27) | Priester: nur Disziplin/Heilig/Schattenmagie, nur Heiler/Schaden; Vorschlag Disziplin aus altem Armory-Stand (Namensabgleich) samt Beschreibung; vor dem Absenden nichts gespeichert; Schattenmagie → Schaden automatisch, Heiler gesperrt; gespeichert, Erfolgsmeldung, Liste zeigt Symbol und Spezialisierung. Manipulierter Wert „tank“ abgelehnt. Druide: Wilder Kampf erlaubt Tank und Schaden (vorher gewählter Schaden bleibt), gespeichert als Tank; Server lehnt Wiederherstellung + Tank ab (Sperre im DOM aufgehoben); Wiederherstellung ohne Rolle → Heiler. Fremder und unbekannter Charakter 404; Gast 403 für vorhandene und unbekannte ID; 0 Skript- und Serverfehler |
| Gilden-Roster, Armory, Breite (30/30, 1440 px und iPhone 13) | Spalte „Rolle“; 8 Zeilen mit 15 Symbolen + 1 Platzhalter (Volk 96); 0 defekte Bilder; Rollen-Symbole mit Alternativtext; Filter Heiler → 1 Zeile; Armory-Kopf mit 2 Symbolen, Rolle und Spezialisierung, ohne Rolle nur Platzhalter; keine Überbreite auf 4 Seiten; iPhone: Tabelle im Core-Container waagrecht scrollbar (962 px Inhalt in 348 px) |
| Bewerbungen 0.2.3 mit Roster 0.9.0 | siehe `docs/applications-package.md` „Tests 0.2.3“ (24/24) |
| Build, Lint, Releases | `build-roster.sh` grün (Sprachvariablen 273 referenziert; die 6 übrigen sind Beschreibungen von ACP-Optionen, die der Core selbst nutzt), `lint.sh` ok; `releases.sh check` grün bis auf die Versionshinweise, die mit diesem Abschnitt kommen |

Beim Testen gefunden und behoben:
- HTTP 500 beim Aufruf der Bearbeitung: Der Core leitet aus `…EditForm` das Template `…Add` ab
  (`AbstractPage::show()`, 6.2.9). Template-Name jetzt ausdrücklich gesetzt; neue Build-Prüfung (Gegenprobe: ohne
  Korrektur schlägt der Build an).
- Absenden landete bei 404: Ohne `formObject` setzt der Core die Formular-Aktion ohne ID
  (`AbstractFormBuilderForm::setFormAction()`); jetzt mit der Charakter-ID.
- Doppelter Titel „Spezialisierung und Rolle“ (Seite und Abschnitt): Seitentitel jetzt „Charakter bearbeiten“.
- Rolle im Armory-Kopf saß 3 px höher als die übrigen Angaben; jetzt gleiche Ausrichtung (Textmitte je 284,9 px).
- Im Testskript selbst: Die Prüfung des manipulierten Werts wartete nicht auf die Navigation und schlug einmal fehl;
  mit Warten auf die Antwort des POST 3 von 3 Läufen grün (Meldung des Core „Wählen Sie eine der angebotenen Optionen
  aus.“).

**Nicht geprüft:** echter Gildenabgleich und echter Symbolabruf mit der Blizzard-API (lokal ist kein API-Client
eingetragen; der Abgleich ist mit Attrappe getestet, `storeGameIcons()` selbst mit echtem Abruf unter 0.8.4); Safari
auf einem echten iPhone; Absenden ohne JavaScript (der Core setzt das Sicherheitstoken per Skript, das gilt für alle
Formulare des Core).

## Versionshinweise 0.8.4 (2026-12-11)

Anlass: Rückmeldung des Inhabers zum Bewerbungsformular (2026-12-11): „Es sollen unterstützende Icons eingebaut werden.
Suche und implementiere im besten Fall kleine offizielle Icons für die Rollen (Tank, Heiler, Schaden) und für die
jeweiligen Klassen und Rassen.“ Recherche mit eigenen Abrufen: `docs/blizzard-api-forever.md` Abschnitt 6.

- **Neu `CharacterArmory::storeGameIcons()`**: holt fehlende oder über 30 Tage alte Symbole und speichert sie in
  `wcf1_lootandorder_armory_image` (ohne Charakter, also öffentlich wie die Item-Symbole; 7 Tage Browser-Cache über
  die bestehende `LootAndOrderArmoryImageAction`). Der Browser lädt nichts von Blizzard.
  - **Klassen** (`class-<id>`): offiziell über `/data/wow/media/playable-class/{id}` (neue Client-Methode
    `BlizzardApiClient::getPlayableClassMedia()`, parallel wie `getItemMedia()`).
  - **Völker** (`race-<id>`): Die API hat dafür keinen Medien-Endpunkt (404). Die Symbole liegen aber auf Blizzards
    Bildserver im Verzeichnis der Klassensymbole; `CharacterArmory::RACE_ICONS` nennt die einzeln geprüften
    Dateinamen (Mensch, Orc, Zwerg, Untoter, Tauren, Gnom, Troll). Die Adresse wird aus einem Klassensymbol der
    API-Antwort gebildet (`ArmoryData::siblingIconUrl()`, nur `render.worldofwarcraft.com`, nur `[a-z0-9_].jpg`).
    **Ohne Symbol:** Nachtelf und beide Himmelsgeborenen-Völker (kein Dateiname gefunden); dort bleibt nur der Text.
  - `CharacterArmory::gameIconKeys()` liefert die Schlüssel; Völker ohne bekanntes Symbol werden nie abgefragt.
- `CharacterArmory::isValidImageKey()` erlaubt zusätzlich `class-<1–999>` und `race-<1–999>`.
- Die 30-Tage-Löschung der Armory-Bilder (`deleteExpired()`) erfasst auch diese Symbole; sie werden beim nächsten
  Bedarf neu geholt.
- Keine Sprach-, Tabellen-, Recht- oder PIP-Änderung; die Armory-Seiten sind unverändert.
- Paket (lokaler Build) 74 498 Byte, SHA-256 `612deb09c2a72dd6f23780465409a9d993ba228a8769cd2c3c0f08b5bdff8623`.

## Tests 0.8.4 (lokal, 2026-12-11)

- Build mit allen Prüfungen grün; Armory-Logik 62/62 (neu: Klassensymbol aus der echten Antwort, Volksadresse im
  selben Verzeichnis, 7 abgelehnte Dateinamen bzw. Hosts), übrige Einheitstests unverändert grün.
- **Neu `tests/roster/game-icons-test.php`** (lokale Instanz, Guzzle-Handler, Transaktion mit Rücksetzen): 21/21 –
  Schlüsselregeln; erster Abruf 2 Klassenmedien + 3 Bilder, keine Anfrage für Volk 96; gespeichert ohne Charakter;
  zweiter Aufruf ohne Anfrage; fehlt nur ein Volk, wird eine Klasse nur für das Verzeichnis abgefragt; nach Ablauf
  neu geladen; fremder Host in der Antwort: nichts geladen, nichts gespeichert.
- API-Client-Test 94/94.
- **Echter Abruf** in der lokalen Instanz (Token nur im Speicher des Prozesses, über die Umgebung geholt; danach kein
  Token in der Registry): `storeGameIcons()` für 9 Klassen und 10 Völker → 9 Klassen- und 7 Volks-Symbole gespeichert,
  alle JPEG 56 × 56 (2 135–3 050 Byte); Nachtelf und 95/96 ohne Abfrage.
- Auslieferung: `class-2` HTTP 200, `image/jpeg`, `max-age=604800`, `nosniff`; `race-96` und `class-0` 404.
- Update 0.8.3 → 0.8.4 lokal `step=success`. Regression der Armory (Profil-Box „Main-Charakter“, Gilden-Roster,
  3 Seiten direkt): je 19 Slots, alle Bilder, Tooltip, 0 Skriptfehler; einziger HTML-Unterschied zum Stand vom
  2026-12-10 ist der Hinweis „Die Daten konnten nicht aufgefrischt werden“, weil die lokalen Testdaten älter als
  3 Stunden sind und lokal kein API-Client eingetragen ist (nicht durch 0.8.4).

## Versionshinweise 0.8.3 (2026-12-10)

Anlass: Stufe 2 des Bewerbungs-Pakets (Bewerbungen 0.2.0, Entscheidung E17 in `docs/application-concept.md` §9) zeigt
die Armory des Bewerber-Charakters auf der Status- und der Detailseite der Bewerbung. Entscheidung des Inhabers vom
2026-12-10 („Ja zu allen drei Empfehlungen“): eigener Armory-Stand je Bewerbung im Bewerbungs-Paket, gebaut aus den
Bausteinen des Rosters, **keine** Zeilen in der Charaktertabelle des Rosters. Vorgabe: Die Armory über die Box
„Main-Charakter“ im Profil und über das Gilden-Roster muss unverändert erhalten bleiben.

- **Neu `lib/system/lootandorder/ArmoryView.class.php`:** die Aufbereitung der Armory-Daten für das Template
  (Slots, Werte-Gruppen, Talentpunkte, Berufe, Bild-URLs), bisher private Methoden von
  `LootAndOrderCharacterPage`. Die Logik wurde unverändert verschoben; die Seite ruft jetzt
  `ArmoryView::variables()` auf.
- **Neu `templates/__lootAndOrderArmoryDoll.tpl`** (Ausrüstungspuppe, Figur, Hinweis, Kennzahlen-Kacheln) und
  **`__lootAndOrderArmoryPanels.tpl`** (Werte, Talente, Berufe, Quellenzeile, Tooltip-Skript). Beide greifen nicht auf
  `$character` zu (Name und Stufe als Parameter `armoryName`, `armoryLevel`). `lootAndOrderCharacter.tpl` bindet beide
  ein.
- `CharacterArmory::storeItemIcons()` und `markIcons()` sind jetzt öffentlich (vorher privat), damit das
  Bewerbungs-Paket Gegenstandssymbole im selben Bildspeicher ablegt.
- **Build-Prüfung angepasst** (`scripts/build-roster.sh`): Die Prüfung der klein geschriebenen Qualität liest jetzt
  `ArmoryView`; neu: Die Charakterseite bindet beide Bausteine ein, und keiner enthält `$character`.
- Keine Sprach-, Tabellen-, Recht- oder PIP-Änderung.
- Paket (lokaler Build, Stand des Commits) 72 991 Byte, SHA-256
  `a5be8873423f7620376c1698202d3f2128253ca50fb1b48262dac7c2e4afc943`. Getestet wurde das Archiv `342452dd…`
  (72 951 Byte); es unterscheidet sich nur durch den Kopfkommentar von `style/lootAndOrderArmory.scss` (zwei Zeilen in
  einem `/* … */`-Block, nach dem Test ergänzt). Nachgewiesen: Mit dem alten Kommentar ergibt der Build wieder genau
  `342452dd…` (der Build ist reproduzierbar).

## Tests 0.8.3 (lokal, 2026-12-10)

- Build mit allen Prüfungen grün; Einheitstests grün: Charakterdaten 33/33, Antwortform 20/20, Slug 12/12,
  Rangnamen 33/33, Armory-Daten 53/53, Bildzuschnitt 12/12, SCSS-Kompilierung; 233 Sprachvariablen.
- **Regression der Einstiege** (Vorgabe des Inhabers): 0.8.2 aus `releases/` installiert (Prüfsumme gleich),
  Ausgangsstand aufgenommen, dann Update auf 0.8.3 (`step=success`). Geprüft mit einem Playwright-Skript: Klick auf den
  Namen in der Box „Main-Charakter“ im Profil öffnet die Armory des Mains, Klick auf einen Namen im Gilden-Roster (8
  Links) öffnet dessen Armory, dazu drei Armory-Seiten direkt. Für alle 5 Aufnahmen ist das normalisierte HTML des
  Armory-Bereichs vor und nach dem Update gleich, auch nach der Installation des Bewerbungs-Pakets 0.2.0. Je Seite
  19 Slots, Bilder 17/17 bzw. 8/8 geladen, Tooltip-Dialog öffnet, 0 JavaScript-Fehler.
- Testdaten: lokale, erfundene Armory-Fixtures; kein Abruf bei Blizzard (lokal ist kein API-Client eingerichtet).
- **Nicht ausgeführt:** der Integrationstest `armory-refresh-test` (braucht eine eingerichtete API). Die geänderten
  Methoden `storeItemIcons()`/`markIcons()` wurden nur in der Sichtbarkeit geändert, nicht im Inhalt.

## Versionshinweise 0.8.2 (2026-12-10)

Anlass: Fehler 500 der ACP-Übersicht auf der Testinstanz nach dem Update auf 0.8.1 (Abschnitt oben).

- **Korrektur:** `lootAndOrderCharacterOverview.tpl` übergibt `expireDays` an
  `wcf.acp.lootandorder.profileRefresh.armoryExpired`.
- **Neue Build-Prüfung** (`scripts/build-roster.sh`): Für jeden Aufruf `{lang …}x{/lang}` in einem Template mit eigener
  Seite oder eigenem Formular muss jede Variable der Sprachvariable x als Argument übergeben, im Template gesetzt
  (`foreach`, `assign`, `capture`) oder von der Seite zugewiesen sein. Zugewiesene Variablen zählen nur je Template und
  nur auf der obersten Ebene von `assign([…])`; sonst hätte `expireDays` aus „Meine Charaktere“ bzw. aus dem Array
  `profileRefreshRules` den Fehler verdeckt (beides beim Entwickeln der Prüfung beobachtet). Eingebundene Templates
  ohne eigene Seite (Listener, Bausteine `__…`) werden übersprungen. Die PHP-Aufrufe von `getDynamicVariable` (3)
  wurden von Hand geprüft: alle Variablen übergeben.
- Keine Sprach-, Tabellen- oder PIP-Änderung.
- Paket (lokaler Build) 71 886 Byte, SHA-256 `e02dd37002f845bc94af0360143bced2233e0358260f7e328bc0bc3b03134eba`.

## Tests 0.8.2 (lokal, 2026-12-10)

- **Nachgestellt:** lokal 0.8.1 mit einem Status des Profil-Cronjobs, der `armoryExpired` enthält (wie auf der
  Testinstanz): ACP-Übersicht HTTP 500. Nach dem Update auf 0.8.2: HTTP 200, Zeile „0 Armory-Einträge (Daten und
  Bilder) älter als 30 Tage gelöscht“, Abschnitt „Armory im Hintergrund“ vorhanden. Der künstliche Status wurde danach
  entfernt.
- **Gegenprobe der Build-Prüfung:** ohne die Korrektur bricht der Build ab mit
  `lootAndOrderCharacterOverview.tpl:67 wcf.acp.lootandorder.profileRefresh.armoryExpired: ['expireDays']`; mit ihr
  158 geprüfte Aufrufe ohne Befund, alle übrigen Prüfungen grün.
- Update 0.8.1 → 0.8.2 lokal ohne Fehler.

## Versionshinweise 0.8.1 (2026-12-10)

Auftrag des Projektverantwortlichen (2026-12-10): „Ja, Hintergrundabruf per Cronjob bauen“. Mit 0.8.0 rief die
Armory-Seite selbst bei Blizzard ab, wenn der Stand älter als 1 Stunde war; der Besucher wartete dann auf 8 Anfragen
(Profil und 7 Unterseiten) und das Laden der Bilder.

Neu:
- **Cronjob** `de.pf90.lootandorder.roster.armoryRefresh` (`LootAndOrderArmoryRefreshCronjob`, Ausdruck
  `*/15 * * * *`) mit `ArmoryRefresh::run()`: Je Lauf höchstens 10 Charaktere der eingestellten Region
  (`BATCH_SIZE`) und höchstens 20 Sekunden (`TIME_BUDGET`, geprüft vor jedem Charakter). Damit höchstens
  40 Charaktere je Stunde mit je 8 API-Anfragen (Bilder zusätzlich, Charakterbilder höchstens täglich, Symbole nach
  29 Tagen).
- **Fällig** ist ein Charakter ohne Armory-Daten oder mit Daten älter als 45 Minuten (`REFRESH_AGE`), damit bei einem
  Lauf alle 15 Minuten jeder Stand etwa stündlich erneuert wird. Reihenfolge: ältester Stand zuerst.
- **Wartezeiten nach Fehlern** (gemessen an `lastAttempt`): Netzwerk- oder API-Fehler und fehlende Zugangsdaten
  10 Minuten (`CharacterArmory::RETRY_AFTER`, wie die Seite); Charakter nicht gefunden oder andere Blizzard-ID
  6 Stunden (`ArmoryRefresh::RETRY_AFTER`), damit ein gelöschter oder umbenannter Charakter nicht jeden Lauf belegt.
- **Abbruch beim ersten API-Fehler** oder bei fehlenden Zugangsdaten: Ist Blizzard nicht erreichbar, scheitern die
  übrigen Charaktere ebenso; der Lauf hört auf, statt das Zeitbudget mit Fehlversuchen zu füllen. Der letzte Stand
  jedes Charakters bleibt erhalten.
- **Seite ohne Wartezeit:** Sie ruft nur noch selbst ab, wenn kein brauchbarer Stand vorliegt: keiner, älter als
  3 Stunden (`CharacterArmory::MAX_AGE`, Rückfall bei ausgefallenem Cronjob oder großer Gilde) oder in einer anderen
  Sprache. Der Satz unter der Armory sagt jetzt „im Hintergrund etwa stündlich aufgefrischt“.
- **ACP-Übersicht**, neuer Abschnitt „Armory im Hintergrund“: Regeln mit den Werten aus den Konstanten, letzter Lauf
  (Zeit, Ergebnis, abgefragt/aktualisiert/nicht gefunden, bei einem Fehler die Meldung) und Zahl der fälligen
  Charaktere.
- 7 neue Sprachvariablen je Sprache; geändert `wcf.lootandorder.armory.source`.
- Build: `armory-refresh-test.php` im Syntax-Check, Ergebnis-Sprachvariablen aus den `RESULT_*`-Konstanten geprüft,
  jede Klasse aus `cronjob.xml` muss im Paket liegen.

Keine Tabellenänderung; der Status des letzten Laufs liegt in der Registry (`armoryRefresh`).
Paket (lokaler Build) 71 886 Byte, SHA-256 `b8086db1105d3f1331d71c7a65b778f4dbb88b4ea39b57dbd39e2c14d9175c7e`.

Bekannte Einschränkung (Nebenwirkung, nicht behoben): Jeder erfolgreiche Armory-Abruf übernimmt wie seit 0.8.0 das
Profil (`ProfileRefresh::applyProfile` → `CharacterStore::upsertCharacters`) und setzt dabei `lastUpdate`. Mit dem
Cronjob geschieht das für jedes Gildenmitglied etwa stündlich, der Gildenabgleich läuft ebenfalls stündlich. Die
Slug-Prüfung der Kontoantwort (0.1.2) vergleicht aber nur Charaktere mit `lastRosterSeen >= lastUpdate`. Die Zahl
„Slug laut Gildenabgleich“ in der ACP-Übersicht wird deshalb meist 0 von 0 zeigen. Die Frage, die diese Zahl klären
sollte, ist seit 2026-12-09 beantwortet (`docs/blizzard-api-forever.md` §4, Befund 2); die Regelzählung
(`lowercase(name-surname)`) ist nicht betroffen. Eine Korrektur bräuchte eine Spalte für die Quelle des Slugs.
Entscheidung des Projektverantwortlichen (2026-12-10): „Slug-Prüfung so lassen, keine Korrektur nötig“.

## Tests 0.8.1 (lokal, 2026-12-10)

- **Integrationstest** `tests/roster/armory-refresh-test.php` (neu; läuft als `www-data` in einer zurückgerollten
  Transaktion, Guzzle-Handler statt Blizzard, Antworten aus den bereinigten Fixtures `armory-*-mNN.json`, Bilder mit GD
  erzeugt): **29/29**. Geprüft: Kandidaten und Reihenfolge, Obergrenze, nur eingestellte Region, Rückstand, Lauf 1
  (gespeicherter Status, Bilder lokal), Seite danach ohne Anfrage, Lauf 2 ohne Fälligkeit, Fälligkeit nach
  45 Minuten, Zeitbudget, API-Fehler (Abbruch, alter Stand bleibt, nächster Versuch nach 10 Minuten), nicht gefunden
  (6 Stunden), Rückfall der Seite nach 3 Stunden, andere Sprache. Registry-Einträge werden wiederhergestellt; nach
  dem Test unverändert 8 Charaktere und 102 Bilder.
- **Mutationsprüfung** des Integrationstests: 5 von 6 Mutationen erkannt (Seite ruft schon nach 45 Minuten selbst ab,
  kein Zeitbudget, kurze Wartezeit auch für „nicht gefunden“, kein Abbruch beim Fehler, Sprache ignoriert). Nicht
  erkannt: `<=` statt `<` an der Altersgrenze (1 Sekunde Unterschied, ohne Bedeutung).
- `api-client-test.php` 94/94 und 5/5 (ohne Zugangsdaten), `armory-data-test.php` 53/53, `armory-image-test.php`
  12/12; Build mit allen Prüfungen grün, Lint ohne Befund.
- `character-store-test.php` 91/91 mit leeren Roster-Tabellen (vorher gesichert, danach wieder eingespielt, Zeilen
  je Tabelle vorher und nachher gleich). 91 statt 92 wie bis 0.6.1: Die Prüfung „ohne Zugangsdaten: notConfigured“
  läuft nur, wenn keine Zugangsdaten eingetragen sind; die lokale Instanz hat seit 0.8.0 Platzhalter-Zugangsdaten.
- **Update** 0.8.0 → 0.8.1 auf der lokalen Instanz ohne Fehler; Cronjob registriert (`*/15`).
- **Echter Cron-Lauf** über den WoltLab-Mechanismus (Stände künstlich auf etwa 50 Minuten gealtert, nächste
  Ausführung vorgezogen, Startseite im Browser aufgerufen):
  - Erster Versuch: Ergebnis „Fehler“ nach 1 Charakter (cURL-Fehler 7: der lokale Proxy der Testumgebung lief nach
    einem Neustart auf einem anderen Port). Der Abbruch griff wie vorgesehen: 1 Charakter mit Status `error`, die
    übrigen 7 behielten ihren Stand. Nebenbefund: Die Fehlermeldung enthält wie beim Profil-Cronjob die Adresse
    ohne Query, also den Slug des Charakters; sie steht nur in der Registry und in der ACP-Übersicht.
  - Nach Korrektur der Proxy-Option: Ergebnis „erfolgreich“, 7 abgefragt, 7 aktualisiert, 0 nicht gefunden. Der
    Charakter mit Status `error` wurde richtig übersprungen (letzter Versuch 216 Sekunden zuvor, Wartezeit
    600 Sekunden).
  - Zweiter Lauf nach Ablauf der 600 Sekunden: Ergebnis „erfolgreich“, 1 abgefragt, 1 aktualisiert. Erneuert wurde
    nur der Charakter mit Status `error`; die übrigen 7 (507 Sekunden alt) blieben unberührt. Seine Armory-Seite
    zeigte danach keinen Hinweis mehr (240 ms, 16 belegte Plätze).
- **Seite ohne Abruf:** Armory-Seiten von 3 Charakteren mit frischem Stand angemeldet geladen in 103–162 ms,
  `lastFetch` und `lastAttempt` aller Charaktere vorher und nachher gleich (kein Abruf). Der Charakter mit Status
  `error` und einem 55 Minuten alten Stand lud in 672 ms ohne Abruf und zeigte den Stand mit dem Hinweis, dass das
  Auffrischen fehlgeschlagen ist.
- **Browser-Regression** (`armory-browser`-Ablauf: 19 Plätze, Symbole geladen, Tooltip und Dialog, 5 Breiten ohne
  Überlauf): 0 Anfragen an fremde Hosts; keine Antwort ≥ 400 und kein Konsolenfehler außer dem erwarteten 404 für
  eine unbekannte ID (das Skript blendet nur diesen aus).
- **ACP-Abschnitt** „Armory im Hintergrund“ im Browser: Regeltext mit 10/20 s/45 min/6 h/3 h, „Vor 2 Minuten –
  erfolgreich“, „7 abgefragt: 7 aktualisiert, 0 nicht gefunden oder mit anderer ID“, „1 Charakter … älter als
  45 Minuten“.

## Versionshinweise 0.8.0 (2026-12-10)

Auftrag des Projektverantwortlichen (2026-12-10): „Überall dort wo ein Charakter über Battle.net angezeigt und gelistet
wird auf den Charakter Namen klicken können, um dann dessen Armory Page zu sein. Die Armory Page soll in das Roster
integriert werden eine eigene aufrufbare Seite sein. Ein Armory ist in der passenden Home Assistant Integration von mir
bereits gebaut und beinhaltet für WOW Forever Charakter. Adaptiere das.“

Vorlage: Karte „WoW Arsenal“ der Integration HA-WOW 0.35.0 (`custom_components/wow_character/frontend/wow-arsenal-card.js`,
`parsers.py`: `equipment()`, `tooltip()`, `clean_text()`, `media_url()`, `icon_url()`). Übernommen: Aufbau (Plätze links
und rechts der Figur, Waffenreihe darunter), Qualitätsfarben nur als Rand, Tooltip wie im Spiel beim Überfahren und als
Dialog beim Antippen, Kacheln mit Kennzahlen, Regeln für Tooltip-Texte. Angepasst an die Forever-Antworten
(`docs/blizzard-api-forever.md` §5) und an WoltLab (Template, SCSS mit den Stilvariablen, Core-Dialog).

Neu:
- **Seite „Armory“** `index.php?loot-and-order-character/<id>-<name>/` (Controller `LootAndOrderCharacterPage`,
  `page.xml` Kennung `de.pf90.lootandorder.roster.Character`, Elternseite Gilden-Roster). Inhalt: Kopf mit Avatar,
  Spielversion, Stufe, Volk, Klasse; Fraktion, Regelsatz, Gilde mit Rang, Spieler (verknüpfter Benutzer), Stand;
  19 Ausrüstungsplätze mit Symbol, Name und Platz, Tooltip (Bindung, Platz/Typ, Rüstung, Schaden, Werte, Verzauberungen,
  Sockel, Effekte, Set, Beschreibung, Haltbarkeit, Anforderungen, Verkaufspreis); Ganzkörperbild; Kacheln Stufe,
  Talentpunkte, Erfolgspunkte, Reittiere, ehrenhafte Siege; Werte (28 in 7 Gruppen, Basiswert, wenn abweichend);
  Talentpunkte je Baum; Berufe mit Balken.
- **Links:** Charaktername im Gilden-Roster (Grid View), in „Meine Charaktere“, in der Profil-Box „Main-Charakter“
  (nur wenn der Betrachter die Armory sehen darf), in der ACP-Übersicht und der ACP-Zuordnung (Link ins Frontend).
- **Sichtbarkeit** (`CharacterArmory::canView()`): Gildenmitglieder für alle mit dem Recht, das Roster zu sehen
  (`user.lootandorder.canViewRoster`); Charaktere außerhalb der Gilde nur für den verknüpften Benutzer und für Benutzer
  mit dem Recht der ACP-Übersicht (`admin.configuration.canEditOption`). Ohne Recht: 403 bei Gildenmitgliedern, sonst
  404 (die Existenz fremder Charaktere wird nicht verraten).
- **Abruf beim Aufruf** der Seite, wenn der Stand älter als 1 Stunde ist (nach einem Fehler frühestens nach
  10 Minuten erneut): Profil (nur bei gleicher Blizzard-ID; aktualisiert dabei die Roster-Daten wie der Profil-Cronjob),
  dann die 7 Unterseiten gleichzeitig. Bei einem Fehler bleibt der letzte Stand sichtbar, mit Hinweis.
- **Bilder lokal:** Avatar, Ganzkörperbild (auf die Figur zugeschnitten, als WebP, `ArmoryImageProcessor`) und
  Item-Symbole werden beim Abruf gespeichert und über `index.php?loot-and-order-armory-image/&key=…` ausgeliefert
  (ETag/304, `nosniff`, `noindex`; Charakterbilder mit derselben Sichtprüfung wie die Seite). Der Browser lädt dadurch
  nichts von Blizzard-Servern (Datenschutz, keine Fremdanfragen). Charakterbilder höchstens einmal am Tag neu,
  Item-Symbole nach 29 Tagen. Nur Adressen unter `https://render.worldofwarcraft.com/` (PNG, JPEG, WebP, höchstens
  4 MiB, Inhalt geprüft).
- **Sprache:** Texte werden in der Standardsprache des Forums abgerufen (`de` → `de_DE`, sonst `en_US`); ändert sich die
  Standardsprache, gilt der Stand als veraltet.
- **30-Tage-Regel:** Armory-Daten und Bilder, die 30 Tage nicht neu abgerufen wurden, löscht der stündliche
  Profil-Cronjob (`CharacterArmory::deleteExpired()`, Zahl in der ACP-Übersicht); mit dem Charakter verschwinden sie
  über den Fremdschlüssel.
- **Datenbank:** neue Tabellen `wcf1_lootandorder_character_armory` (Daten als JSON, Stand, Status) und
  `wcf1_lootandorder_armory_image`; bei der Deinstallation entfernt.
- **Stil:** `style/lootAndOrderArmory.scss` im files.tar; der Core kompiliert es in jeden Stil. Nur Stilvariablen
  (`var(--wcf…)`), Qualitätsfarben des Spiels nur als Rand. Bis 768 px Breite Symbole senkrecht neben der Figur, Namen
  im Tooltip.

Bewusst weggelassen (nicht vorhanden oder nicht belegt): Itemlevel, aktive Spezialisierung und Titel (Forever liefert
sie nicht), Erfolgszahl (`total_quantity` passt nicht zur Liste), Laufgeschwindigkeit und Manaregeneration im Kampf
(Einheit unbelegt). Berufsnamen bleiben englisch, weil die API sie so liefert.

Build: files.tar enthält `style/`; neue Prüfungen `armory-data-test.php`, `armory-image-test.php`, SCSS-Testkompilat
(mit `LO_WCF_DIR`), Sprachvariablen der Plätze, Werte, Wertegruppen und Status aus den Konstanten, Qualitätsklassen im
SCSS gleich `ArmoryData::QUALITIES`, jedes eingebundene Paket-Template vorhanden. CI und Release installieren dafür
`php-gd`.

## Tests 0.8.0 (lokal, 2026-12-10)

Lokale Instanz (WoltLab Suite 6.2.9) mit echtem Gildenabgleich (8 Charaktere) über den Proxy; Zugangsdaten nur als
Netzwerk-Geheimnis der Umgebung.
- **Build** `scripts/build-roster.sh` mit `LO_WCF_DIR` (gepinnter WCF-Checkout): XSD, PHP-Syntax, Logiktests 33/33,
  20/20, 12/12, 33/33, `armory-data-test.php` 53/53, `armory-image-test.php` 12/12, SCSS kompiliert, Sprachvariablen
  226 verwendet, 232 je Sprache. Zwei Läufe byte-gleich. `scripts/ci/lint.sh` ohne Befund.
- **Installation:** Update 0.7.2 → 0.8.0 erfolgreich; Deinstallation entfernt beide neuen Tabellen und die Dateien;
  0.7.2 aus `releases/` neu installiert und auf 0.8.0 aktualisiert; danach auch Neuinstallation von 0.8.0. Jeweils
  ohne Seitenfehler. `style/lootAndOrderArmory.scss` steht im Datei-Log und ist im kompilierten Stil enthalten.
- **Browser** (angemeldet als Administrator, nach der Neuinstallation): Gilden-Roster 8 Links; Klick führt auf die
  Armory. Alle 8 Charaktere HTTP 200, alle Bilder geladen (8–17 je Seite), **0 Anfragen an fremde Hosts**, keine
  Konsolenfehler. Charakter 1: 19 Plätze, 16 belegt, alle 16 mit Itemnamen, Talentpunkte 41 (10 + 31, deckt sich mit
  einem direkten API-Abruf), Qualitätsränder berechnet (#1eff00, #0070dd). Breiten 1920, 1440, 1024, 768, 390: kein
  waagerechtes Überlaufen, kein Platz außerhalb des Bereichs. Tooltip beim Überfahren erscheint und verschwindet,
  Klick öffnet den Dialog. ACP-Übersicht 8 Links. Unbekannte ID 404.
- **Sichtbarkeit** (Gast ohne Roster-Recht): Gildenmitglied 403, Charakter außerhalb der Gilde 404, ungültige ID 404;
  Charakterbilder 403, unbekannter Bildschlüssel 404; Item-Symbol 200 mit `Cache-Control: private, max-age=604800`,
  ETag, `nosniff`, `X-Robots-Tag: noindex`, erneute Anfrage mit `If-None-Match` 304. Mit vorübergehend verknüpften
  Charakteren (danach aus der Sicherung zurückgesetzt): „Meine Charaktere“ 2 Links, Profil-Box verlinkt, Besitzer
  sieht seinen Charakter außerhalb der Gilde (200), Spieler wird auf der Armory verlinkt; Gäste sehen die Profil-Box
  nicht (wie bisher nur mit Roster-Recht).
- **Horde-Stil** 1.0.1 (aus `releases/style/`, lokal importiert und vorübergehend Standard): derselbe Browserlauf ohne
  Befund (5 Breiten, Tooltip, Dialog, 0 Fremdanfragen, keine Konsolenfehler). Kontrast (WCAG, berechnete Farben):
  Itemname 11,86:1, Platzname 5,76:1, Fakten/Kacheln/Hinweis 6,49:1, Basiswerte und Berufsstufe 7,01:1, im Tooltip
  Bonus 14,28:1, Fußzeile 7,01:1. Im Core-Standardstil „WoltLab Suite Core 6.0“ liegen die gedimmten Texte
  (`wcfContentDimmedText` des Core) bei 4,44–4,64:1, der Platzname auf dem Hover-Hintergrund bei 4,14:1; Bonus im
  Tooltip 5,22:1. Danach wieder Stil 1 als Standard.
- **Laufzeit:** erster Aufruf je Charakter 2,5–4,9 s (Abruf bei Blizzard während der Anfrage), danach etwa 0,7 s.
  Speicher für 8 Charaktere: 84 KB Daten, 102 Bilder mit 383 KB.
- `api-client-test.php` 5/5 und 94/94. `character-store-test.php` 91/91 mit leeren Roster-Tabellen; mit den 8 echten
  Gildencharakteren der lokalen Instanz schlagen 2 Prüfungen fehl, die eine Instanz ohne Gilde voraussetzen (Zählung
  aller Gildencharaktere), unabhängig von 0.8.0.
- **Beim Testen gefunden und behoben:** Abrufe ohne `locale` (Itemnamen, Tooltips, Talente, Fraktion leer); Qualitäts-
  klassen im SCSS großgeschrieben, die Seite gibt sie klein aus (Ränder ohne Farbe; jetzt im Build geprüft);
  `{user object=…}` verlangt ein `UserProfile` (HTTP 500 bei verknüpften Charakteren); Symbolraster bei 390 px breiter
  als der Bereich; `Cache-Control: public` verwirft der Core (Middleware `EnforceCacheControlPrivate`), jetzt nicht mehr
  gesetzt.
- **Nicht geprüft:** Betrachter mit Roster-Recht ohne Administratorrechte (die Regel ist dieselbe wie für Gäste mit
  Recht, im Code `canView()`), ein Stand in englischer Standardsprache, Fehlerfälle der API im Browser (Hinweise
  „Fehler“, „nicht gefunden“, „veraltet“; die Zweige sind im Template, die Status im Code), Dunkelmodus des Core,
  Testinstanz (Installation nur nach Freigabe).

## Versionshinweise 0.7.2 (2026-12-10)

Anlass: Rückmeldung des Projektverantwortlichen am 2026-12-10 mit einem Bild des Rangdialogs im Spiel (Rang 1
Gildenmeister, 2 Offizier, 3 Veteran, 4 Mitglied, 5 Initiand, 6 Twink Offizier, 7 Twink): „Es gibt mehr als die
abgerufenen Ränge 0 - 3. Woher kommt das Delta und wie lässt es sich schließen?“ Freigabe: „Ja, 0.7.2 so bauen.“

Befund:
- Die API liefert keine Rangliste und keine Rangzahl, nur je Mitglied die Rangnummer (gespeicherte echte Antworten
  vom 2026-12-09: Gildenobjekt mit Verweisen nur auf Roster, Erfolge und Aktivität; im Roster je Mitglied nur
  `character` und `rank`; Erfolge und Aktivität ohne Rangdaten). Ränge ohne Mitglieder fehlen deshalb; 0.7.1 zeigte
  Felder nur bis zur höchsten besetzten Nummer (Testinstanz: 0–3), die Ränge 5–7 des Spiels fehlten.
- Die API zählt ab 0 (0 = Gildenmeister, belegt in Abschnitt „Auswertung der Verknüpfung“), das Spiel ab 1. Das
  Roster zeigte deshalb seit 0.1.1 für API-Rang 3 „Rang 3“, im Spiel heißt dieser Rang „Rang 4“.
- Laut Drittquellen hat das Spiel höchstens 10 Rangplätze einschließlich Gildenmeister
  (guildorder.com, Seiten „Guild Ranks and the Member Cap“ und „Guild Ranks and Permissions“); eine offizielle
  Blizzard-Quelle dafür liegt nicht vor. Die einzige Quelle für Zahl und Namen der Ränge ist der Spielclient selbst.

Änderungen:
- **Nummern wie im Spiel:** Überall, wo eine Rangnummer angezeigt wird, steht jetzt die Nummer des Spiels (API-Nummer
  + 1): Beschriftung der Felder im ACP, „Rang n“ für Ränge ohne Namen (Gilden-Roster, Meine Charaktere, Box
  „Main-Charakter“, ACP-Übersicht, ACP-Zuordnung), Zeile „Ränge im Roster“ der ACP-Übersicht. Rang 1 ohne Namen heißt
  weiter „Gildenmeister“. Neue Methoden `GuildRankNames::displayNumber()` und `getFallbackLabel()`; die
  Sprachvariable `wcf.lootandorder.character.guildRank` erhält dafür `number`.
- **Immer 10 Felder** (`GuildRankNames::GAME_RANKS`), auch für unbesetzte Ränge; weitere Felder nur, falls Roster oder
  Option eine höhere Nummer enthalten (Obergrenze wie bisher 100). Hinter jedem Feld die Mitgliederzahl.
- **Hinweis ohne Gildenabgleich:** Statt die Felder auszublenden, zeigt das Formular einen Hinweis, dass die
  Mitgliederzahlen nach dem ersten Abgleich erscheinen; Namen lassen sich schon vorher eintragen
  (Sprachvariable `….noRanks`, Text neu).
- **Speicherung unverändert:** Feldnamen und gespeicherter Wert nutzen weiter die API-Nummer (ab 0). Werte aus 0.7.0
  und 0.7.1 bleiben gültig; ein Wert `3=Mitglied` erscheint jetzt im Feld „Rang 4“.
- Beschreibung der Option und Meldung zu nicht erkannten Zeilen (de, en) neu; englische Beschreibung der
  ACP-Übersicht um „(one field per rank)“ ergänzt (in 0.7.1 nur deutsch). Datenbank unverändert.

Einrichtung: Die Namen in die Felder „Rang 1“ bis „Rang n“ genau so eintragen, wie sie im Rangdialog des Spiels
stehen; nicht genutzte Rangplätze leer lassen.

## Tests 0.7.2 (lokal, 2026-12-10)

- **Build** `scripts/build-roster.sh`: XSD für alle PIP-Dateien, PHP-Syntax, Sprachvariablen vollständig (144
  verwendet, 150 je Sprache), Logiktests 33/33, 20/20, 12/12 und `guild-rank-names-test.php` 33/33 (neu:
  `displayNumber()`, immer 10 Felder, Nummern 1–10, höhere Nummern aus Roster oder Option). Archiv 43 746 Byte,
  SHA-256 `bffccb8f…`.
- **Mutationsprüfung** der Änderungen: 8 gezielte Fehler (kein Versatz um 1, keine festen 10 Felder, Anzeige-Nummer
  gleich API-Nummer, keine Obergrenze, hohe benannte Nummer ignoriert, hohe Roster-Nummer ignoriert, 8 statt 10
  Rangplätze, Mitgliederzahlen verloren), alle 8 vom Test erkannt.
- **Update** 0.7.1 → 0.7.2 über das ACP der lokalen Instanz (synthetische Fixture-Gilde: API-Rang 0 ×1, 3 ×7; Option
  vorher `0=Gildenleitung`, `1=Offizier`, `2=Veteran der Gilde`): erfolgreich, keine Seitenfehler; Wert erhalten,
  Vorlagen identisch mit dem Paket, Sprachvariable mit `{#$number}` (de, en). Formular: 10 Felder „Rang 1“ bis
  „Rang 10“ (Beschriftung als `label`), vorbelegt „Gildenleitung“, „Offizier“, „Veteran der Gilde“ in Rang 1–3,
  Mitgliederzahlen 1 bei Rang 1 und 7 bei Rang 4, sonst „derzeit kein Mitglied“; kein Hinweis (Abgleich vorhanden).
  Gilden-Roster: 1× „Gildenleitung“, 7× „Rang 4“ (vorher „Rang 3“); ACP-Übersicht „Rang 1: Gildenleitung“,
  „Rang 4: Rang 4 – 7 Mitglieder“.
- **Namen wie im Spiel gespeichert** (Rang 1–7 aus dem Bild des Inhabers, Rang 8–10 leer): gespeichert
  `0=Gildenmeister` … `6=Twink`; Gilden-Roster 1× „Gildenmeister“, 7× „Mitglied“; ACP-Übersicht „Rang 1:
  Gildenmeister“, „Rang 4: Mitglied“. Bildschirmfoto: `docs/images/roster-rank-names-acp.png`.
- **Felder geleert** (Rang 1 und 4): gespeichert ohne `0=` und `3=`; Roster „Gildenmeister“ (Rückfall für Rang 1) und
  7× „Rang 4“; Übersicht „kein Name hinterlegt“ bei beiden.
- **Schmaler Bildschirm** (390 px breit): kein waagerechtes Überlaufen der Seite; die Felder werden schmal, lange
  Namen wie „Twink Offizier“ sind im Feld nur angeschnitten sichtbar (Eingabe und Speicherung nicht betroffen).
- `api-client-test.php` 94/94; `scripts/ci/lint.sh` ohne Befund.
- **Nicht geprüft:** der Hinweis ohne Gildenabgleich im Browser (lokale Testdaten hätten gelöscht werden müssen; die
  Bedingung ist „keine Mitgliederzahlen“), `character-store-test.php` (Speicherschicht unverändert, braucht leere
  Testdaten), Rangfilter des Gilden-Rosters einzeln (nutzt `getGuildRankLabel()` wie die Spalte).

## 0.8.0 auf der Testinstanz (2026-12-10)

Freigabe: „Ja, 0.8.0 auf der Testinstanz installieren“. Update von Paket 18 über das ACP mit
`scripts/testenv/install-package.cjs`, Anmeldung `claude_test`, `LO_POST_GAP_MS=20000`: 11:54:04–11:56:56 UTC,
6 POST-Anfragen zur Installation, alle HTTP 200, keine Sperre der Firewall, Paketliste danach 0.8.0, keine Seitenfehler.
Archiv byte-gleich mit dem lokal getesteten (SHA-256 `96b8ac99…`); CI-Lauf auf `b47267d` grün.

Danach geprüft (11:57–11:58 UTC; die Aufrufe haben die Armory-Daten wie vorgesehen bei Blizzard abgerufen und
gespeichert, sonst nichts geändert):
- Gilden-Roster: 8 Namen verlinkt (als Gast und als `claude_test`).
- Alle 8 Armory-Seiten HTTP 200, erster Aufruf 2,1–3,0 s; belegte Plätze 16, 12, 16, 15, 13, 14, 7, 8, jeweils alle mit
  Itemnamen; alle Bilder geladen (8–17 je Seite); Talente vorhanden; Qualitätsränder berechnet (#1eff00, #0070dd,
  #f2f5f8); keine Hinweise.
- **0 Anfragen an fremde Hosts**, keine Antwort ≥ 400, keine Konsolenfehler.
- Tooltip beim Überfahren und Dialog beim Klick; bei 1440 und 390 px kein Platz außerhalb des Bereichs. Horde-Stil
  wie lokal; der verknüpfte Spieler wird verlinkt.
- Gast: Armory eines Gildenmitglieds HTTP 200 (die Gruppe „Jeder“ hat dort das Roster-Recht, Entscheidung des
  Inhabers vom 2026-12-09), unbekannte ID 404.

## 0.7.2 auf der Testinstanz (2026-12-10)

Freigabe: „Ja, 0.7.2 auf der Testinstanz installieren.“ Update von Paket 18 über das ACP mit
`scripts/testenv/install-package.cjs`, Anmeldung `claude_test`, `LO_POST_GAP_MS=20000`: 08:02:51–08:05:02 UTC,
7 POST-Anfragen, keine Sperre der Firewall, Paketliste danach 0.7.2, keine Seitenfehler. Archiv byte-gleich mit dem
lokal getesteten (SHA-256 `bffccb8f…`); CI-Lauf auf `868b678` grün.

Danach nur lesend geprüft (08:05 UTC, nichts gespeichert):
- Option „Rangnamen“: 10 Felder „Rang 1“ bis „Rang 10“ (Beschriftung als `label`), Mitgliederzahlen 1 bei Rang 1 und 7
  bei Rang 4, sonst „derzeit kein Mitglied“. Der Inhaber hatte unter 0.7.1 bereits Namen gespeichert (API-Nummern
  1, 2, 3); sie stehen jetzt in den Feldern Rang 2 „Offizier“, Rang 3 „Veteran“ und Rang 4 „Mitglied“ und passen
  damit zum Rangdialog im Spiel. Rang 1 und Rang 5–10 sind leer.
- ACP-Übersicht „Ränge im Roster“: „Rang 1: Gildenmeister – 1 Mitglied (kein Name hinterlegt)“, „Rang 4: Mitglied –
  7 Mitglieder“.
- Gilden-Roster: 8 Zeilen, 1× „Gildenmeister“ (Rückfall für Rang 1), 7× „Mitglied“, keine Skriptfehler.

Zuordnung bestätigt: „Ja, die 7 Mitglieder sind im Spiel Mitglied.“ (Inhaber, 2026-12-10). Damit ist „Spiel = API + 1“
für beide besetzten Ränge belegt (API 0 = Rang 1 Gildenmeister, API 3 = Rang 4 Mitglied); für unbesetzte Ränge folgt
sie aus derselben Reihenfolge.

Der Inhaber hat danach Rang 5–7 eingetragen. Nachprüfung nur lesend um 08:29 UTC: Rang 2 „Offizier“, 3 „Veteran“,
4 „Mitglied“, 5 „Initiand“, 6 „Twink Offizier“, 7 „Twink“, Rang 1 und 8–10 leer. Das entspricht dem Rangdialog im
Spiel (Rang 1 erscheint über den Rückfall als „Gildenmeister“). Gilden-Roster 1× „Gildenmeister“, 7× „Mitglied“,
keine Skriptfehler.

## 0.7.1 auf der Testinstanz (2026-12-10)

Freigabe: „Ja, 0.7.1 auf der Testinstanz installieren.“ Update von Paket 18 über das ACP mit
`scripts/testenv/install-package.cjs`, Anmeldung `claude_test`, `LO_POST_GAP_MS=20000`: 07:40:28–07:42:41 UTC,
7 POST-Anfragen, keine Sperre der Firewall, Paketliste danach 0.7.1, keine Seitenfehler. Archiv byte-gleich mit dem
lokal getesteten (SHA-256 `57cc43e6…`).

Danach nur lesend geprüft (07:43 UTC, nichts gespeichert):
- Option „Rangnamen“: 4 Felder (Rang 0–3), das alte Textfeld ist weg. Beschriftung „Rang n“ als `label`, Felder leer
  (auf der Testinstanz waren noch keine Namen eingetragen), Platzhalter „Gildenmeister“ / „Rang 1“ / „Rang 2“ /
  „Rang 3“, `maxlength` 50, dahinter „1 Mitglied“ / „derzeit kein Mitglied“ / „derzeit kein Mitglied“ /
  „7 Mitglieder“. Neue Beschreibung der Option angezeigt.
- ACP-Übersicht „Ränge im Roster“: Rang 0 „Gildenmeister“ (1), Rang 3 „Rang 3“ (7), beide „kein Name hinterlegt“;
  Hinweis „(ein Feld je Rang)“.
- Gilden-Roster: 8 Zeilen, 1× „Gildenmeister“, 7× „Rang 3“, keine Skriptfehler.

Die Namen trägt der Inhaber im ACP in die Felder ein.

## 0.7.0 auf der Testinstanz (2026-12-10)

Freigabe: „zu 1: Ja, 0.7.0 auf der Testinstanz installieren.“ Update von Paket 18 über das ACP mit
`scripts/testenv/install-package.cjs`, Anmeldung `claude_test`, `LO_POST_GAP_MS=20000`: 07:21:26–07:22:27 UTC,
7 POST-Anfragen, keine Sperre der Firewall, Paketliste danach 0.7.0, keine Seitenfehler. Archiv byte-gleich mit dem
lokal getesteten (SHA-256 `27d6974f…`).

Danach nur lesend geprüft:
- ACP-Übersicht, „Ränge im Roster“: Rang 0 „Gildenmeister“ mit 1 Mitglied, Rang 3 „Rang 3“ mit 7 Mitgliedern, beide
  „kein Name hinterlegt“.
- Gilden-Roster: 8 Zeilen, 1× „Gildenmeister“, 7× „Rang 3“, keine Skriptfehler.

Das entspricht dem Verhalten ohne Rangnamen. Die Namen trägt der Inhaber unter Optionen → Loot & Order → Gilde →
„Rangnamen“ ein (z. B. `0=…` und `3=…`).

Frage des Inhabers am 2026-12-10: „Kommen die Rangnamen nicht direkt über die API?“ Antwort: nein, belegt durch die
gespeicherten echten Antworten vom 2026-12-09 (`tests/fixtures/blizzard-forever/`; das Bereinigungsskript ersetzt nur
Namen und IDs und entfernt keine Felder): Das Gildenobjekt hat 13 Felder (u. a. `id`, `name`, `faction`, `ruleset`,
`member_count` und Links zu Roster, Erfolgen und Aktivität), aber keines zu Rängen; im Roster hat jedes Mitglied nur
`rank` als Zahl; Erfolge und Aktivität enthalten nichts zu Rängen. Einen Link auf einen Endpunkt für Rangnamen gibt es
im Gildenobjekt nicht.

## Versionshinweise 0.7.1 (2026-12-10)

Anlass: Rückmeldung des Projektverantwortlichen am 2026-12-10 zu 0.7.0: „Der Freitext mit einem Eintrag pro Seite ist
ok, aber bietet erhebliches Potenzial für Fehler. Lassen sich an Hand der abgerufenen Anzahl an Rängen über die API
eine entsprechende Anzahl an Eingabefelder erzeugen, in dem die Zahl n bereits vorbelegt, nur lesbar und gesperrt ist
oder ein Text vor dem Feld. Das Feld dahinter selbst ist beschreibbar mit dem Namen. Wenn es leer ist, bleibt Rang N
im Roster stehen.“

- **Eigener Optionstyp** `lootAndOrderGuildRankNames` (Klasse `wcf\system\option\LootAndOrderGuildRankNamesOptionType`,
  ACP-Vorlage `lootAndOrderGuildRankNamesOptionType`) statt `textarea`. Der Core findet die Klasse über den Namen
  des Optionstyps (`OptionHandler`, WoltLab Suite 6.2.9); keine Core-Datei geändert.
- **Ein Feld je Rang:** Vor jedem Feld steht fest „Rang n“ als Beschriftung (`inputPrefix`, kein Eingabefeld, also
  nicht änderbar), dahinter das Textfeld für den Namen (höchstens 50 Zeichen), danach die Zahl der Mitglieder aus
  dem letzten Gildenabgleich. Als Platzhalter zeigt das leere Feld, was im Roster erscheint („Gildenmeister“ bzw.
  „Rang n“).
- **Welche Felder:** jede Nummer von 0 bis zur höchsten Nummer, die im Roster vorkommt oder schon einen Namen hat.
  Die API liefert nur Ränge, die Mitglieder haben (Roster: je Mitglied nur `rank` als Zahl). Ränge ohne Mitglieder
  erscheinen deshalb mit „derzeit kein Mitglied“ dazwischen (Testinstanz: Felder 0–3 bei belegten Rängen 0 und 3).
  Ränge oberhalb der höchsten belegten Nummer kennt das Paket nicht; sie bekommen erst ein Feld, wenn ein Mitglied
  den Rang hat. Ohne Gildenabgleich und ohne Namen erscheint ein Hinweis statt der Felder.
- **Leeres Feld:** Rang ohne Namen, im Roster wie bisher „Rang n“ (Rang 0: „Gildenmeister“, wie seit 0.1.1).
- **Speicherung unverändert:** Der Optionswert bleibt Text „Nummer=Name“ je Zeile (aufsteigend); Anzeige,
  ACP-Übersicht und `GuildRankNames::parse()` wie in 0.7.0. Eingaben werden bereinigt: Leerraum und Zeilenumbrüche
  zu einem Leerzeichen, Ränder entfernt, auf 50 Zeichen gekürzt; Felder mit Nummern außerhalb 0–99 oder ohne Text
  werden verworfen. Ungültige Zeilen kann das Formular nicht mehr erzeugen.
- **Übernahme aus 0.7.0:** Beim Update bleibt der gespeicherte Wert erhalten, die Felder sind damit vorbelegt. Zeilen,
  die 0.7.0 nicht erkannt hat, gehen beim nächsten Speichern verloren (sie hatten nie eine Wirkung).
- Neue Methoden `GuildRankNames::formRanks()`, `fromFormInput()` und `getMemberCounts()`; Logiktest erweitert.
- Sprachvariablen (de, en): Beschreibung der Option neu, neu `….rank`, `….members` und `….noRanks`. Datenbank
  unverändert.

## Tests 0.7.1 (lokal, 2026-12-10)

- **Build** `scripts/build-roster.sh`: XSD für alle PIP-Dateien, PHP-Syntax, Sprachvariablen vollständig (144
  verwendet, 150 je Sprache), Logiktests 33/33, 20/20, 12/12 und `guild-rank-names-test.php` 29/29 (neu:
  `formRanks()`, `fromFormInput()`, Rundweg Formular → Option → `parse()`, „=“ im Namen). Archiv 43 240 Byte,
  SHA-256 `57cc43e6…`; ein zweiter Build ergab dasselbe Archiv.
- **Mutationsprüfung** der neuen Methoden: 8 gezielte Fehler (Felder erst ab der kleinsten Nummer statt ab 0,
  benannte Ränge ohne Mitglieder ohne Feld, Mitgliederzahlen verloren, keine Obergrenze 99, leere Felder
  gespeichert, Leerraum und Zeilenumbrüche nicht bereinigt, Nummern über 99 angenommen, Nicht-Texte angenommen), alle
  8 vom Test erkannt.
- **Update** 0.7.0 → 0.7.1 über das ACP der lokalen Instanz (synthetische Fixture-Gilde: Rang 0 ×1, Rang 3 ×7),
  vorher Option mit dem Freitext `0=Gildenleitung`, `3=Mitglied`, `kaputt` belegt: erfolgreich, keine Seitenfehler;
  Optionstyp umgestellt, Wert erhalten. Das Formular zeigt 4 Felder (Rang 0–3) mit „Gildenleitung“, leer, leer,
  „Mitglied“; Platzhalter „Gildenmeister“ bzw. „Rang n“; `maxlength` 50; Mitgliederzahlen 1 / derzeit kein Mitglied /
  derzeit kein Mitglied / 7. Die Beschriftung „Rang n“ ist ein `label`, kein Eingabefeld.
- **Speichern** über das Formular: Rang 1 „Offizier“, Rang 2 „␣␣Veteran⇥der Gilde␣“, Rang 3 geleert → gespeichert
  `0=Gildenleitung`, `1=Offizier`, `2=Veteran der Gilde` (die Zeile `kaputt` entfällt). Gilden-Roster zeigt für die
  7 Mitglieder „Rang 3“; ACP-Übersicht „Ränge im Roster“ entsprechend. Bildschirmfoto des Formulars:
  `docs/images/roster-rank-names-acp.png`.
- **Fehlerfall:** ungültiger Gilden-Slug im selben Formular → Fehlermeldung am Feld, nichts gespeichert, der
  eingetippte Rangname bleibt im Feld stehen.
- **Endgültiges Archiv** als Update installiert (lokale Paketversion dafür auf 0.7.0 zurückgesetzt): Vorlage und
  10 Sprachvariablen identisch mit dem Paket.
- `api-client-test.php` 94/94; `scripts/ci/lint.sh` ohne Befund.
- **Nicht geprüft:** der Hinweis ohne Ränge im Browser (dafür hätten die lokalen Testdaten gelöscht werden müssen;
  die Logik `formRanks([], []) === []` ist im Logiktest), `character-store-test.php` mit 0.7.1 (Speicherschicht
  unverändert; der Test braucht ebenfalls leere Testdaten) und die Darstellung des Formulars auf schmalen
  Bildschirmen.

## Versionshinweise 0.7.0 (2026-12-10)

Anlass: Rückmeldung des Projektverantwortlichen am 2026-12-10: „Im aktuellen Roster-Plugin wird nur der Gildenmeister
als Rang angezeigt, der Rest ist nummeriert. Das muss gefixt werden.“ Ursache: Die Blizzard-API liefert den Gildenrang
nur als Zahl; Rangnamen fehlen in Roster und Gildenobjekt (Prüfung 2 in `docs/blizzard-api-forever.md`, Fixture
`tests/fixtures/blizzard-forever/guild-roster.json`). Bis 0.6.1 zeigte das Paket deshalb „Gildenmeister“ für 0 und
„Rang n“ für alle anderen Ränge. Die Namen kann nur die Gilde selbst liefern.

- **Neue Option** „Rangnamen“ (Optionen → Loot & Order → Gilde, `lootandorder_guild_rank_names`, Textfeld,
  Standard leer): eine Zeile je Rang im Format `Nummer=Name` (auch `Nummer: Name`). Leere Zeilen und Zeilen mit `#`
  am Anfang werden übersprungen. Als ungültig zählen Zeilen ohne dieses Format, Nummern über 99, leere Namen und
  doppelte Nummern (es gilt die erste Zeile). Namen werden auf 50 Zeichen gekürzt und bei der Ausgabe HTML-kodiert.
- **Anzeige:** Ränge mit Namen zeigen den Namen, Ränge ohne Namen wie bisher „Gildenmeister“ (0) bzw. „Rang n“. Das
  gilt überall, wo der Rang erscheint: Gilden-Roster (Spalte und Filter), Meine Charaktere, Box „Main-Charakter“,
  ACP-Übersicht, ACP-Zuordnung. Alle Stellen laufen jetzt über `Character::getGuildRankLabel()` bzw.
  `GuildRankNames::getLabel()`; zwei Vorlagen nutzten bisher die Sprachvariable direkt.
- **ACP-Übersicht:** neue Zeile „Ränge im Roster“ beim Gildenabgleich: jede vorkommende Rangnummer mit Namen und
  Anzahl der Mitglieder, Hinweis „kein Name hinterlegt“ und Zahl der nicht erkannten Zeilen der Option. So sieht der
  Inhaber, welche Nummern es in seiner Gilde gibt (auf der Testinstanz bisher 0 und 3).
- **Sortierung** bleibt nach Rangnummer (0 zuerst), wie im Spiel.
- Neue Klasse `GuildRankNames`, Logiktest `tests/roster/guild-rank-names-test.php` (im Build).
- Datenbank unverändert; neue Sprachvariablen für Option und ACP-Übersicht (de, en).

Einrichtung: Die Rangnamen der Gilde trägt der Inhaber im ACP ein. Die Nummern entsprechen der Reihenfolge der Ränge
im Spiel (0 = Gildenmeister); welche Nummern belegt sind, zeigt die ACP-Übersicht.

## Tests 0.7.0 (lokal, 2026-12-10)

- **Build** `scripts/build-roster.sh`: XSD für alle PIP-Dateien, PHP-Syntax, Sprachvariablen vollständig (141
  verwendet, 147 je Sprache), Logiktests 33/33, 20/20, 12/12 und neu `guild-rank-names-test.php` 14/14. Archiv
  41 504 Byte, SHA-256 `27d6974f…`.
- **Mutationsprüfung** des neuen Logiktests: 8 gezielte Fehler im Parser (doppelte Nummern erlaubt, keine
  Obergrenze, Kommentare nicht übersprungen, leere Namen erlaubt, keine Sortierung, keine Kürzung, Leerraum nicht
  zusammengefasst, Doppelpunkt nicht erkannt), alle 8 vom Test erkannt.
- **Update** 0.6.1 → 0.7.0 über das ACP der lokalen Instanz: erfolgreich, keine Seitenfehler; Option angelegt, Wert
  leer.
- **Browser** (lokale Instanz, synthetische Fixture-Gilde: Rang 0 ×1, Rang 3 ×7):
  - Ohne Rangnamen: ACP-Übersicht, ACP-Tabelle und Gilden-Roster zeigen „Gildenmeister“ und „Rang 3“, die Übersicht
    „kein Name hinterlegt“ bei beiden – wie 0.6.1.
  - Über das ACP-Optionsformular gespeichert: `0=Gildenleitung`, `3=<b>Fett</b> Mitglied`, `kaputt`, `3=Doppelt`.
    Ergebnis: Roster zeigt „Gildenleitung“ (1×) und „<b>Fett</b> Mitglied“ (7×) als Text, nirgends rohes HTML; die
    Übersicht meldet „2 Zeilen … nicht erkannt“ (die Zeile ohne Format und die doppelte Nummer).
  - Box „Main-Charakter“ im Profil (vorübergehend ein Main für den lokalen Administrator, danach wieder entfernt):
    zeigt den Rangnamen. „Meine Charaktere“: HTTP 200, keine Fehler.
  - Nicht einzeln im Browser geprüft: Rangfilter des Gilden-Rosters, ACP-Zuordnung und die Rangspalte von „Meine
    Charaktere“ (lokal ohne eigene Charaktere des Administrators). Sie nutzen dieselbe Methode
    `getGuildRankLabel()`.
  - Option wieder geleert: Anzeige zurück auf „Gildenmeister“ / „Rang 3“.
- **Integrationstests:** `character-store-test.php` 92/92 (vorher die lokalen Browser-Testdaten entfernt und danach
  wieder angelegt), `api-client-test.php` 94/94 und 5/5.

## Versionshinweise 0.6.1 (2026-12-09)

Anlass: Tests für den API-Client (eigene Aufgabe aus Phase 3, vom Projektverantwortlichen am 2026-12-09 bestätigt:
„Ja als nächstes angehen“). Der neue Test hat zwei Schwächen in `BlizzardApiClient` gefunden, die 0.6.1 behebt:

- **HTTP-Fehler 5xx:** Bisher fing der Client nur `ClientException` (4xx) mit eigenem Text ab. Ein 500 oder 503 lief
  in den allgemeinen Zweig, und die Meldung enthielt den ganzen Text von Guzzle samt Antwort des Servers (z. B. eine
  HTML-Fehlerseite) und der URL mit Query. Diese Meldung landet im Status von Gildenabgleich und Profilaktualisierung
  in der ACP-Übersicht. Jetzt gilt für 4xx und 5xx dasselbe Format `HTTP 503 for GET https://…/pfad`
  (`BadResponseException`, gemeinsame Basisklasse beider Fälle in Guzzle 7). Die ursprüngliche Exception bleibt als
  Vorgänger erhalten.
- **Kaputter Registry-Eintrag des App-Tokens:** `JSON::decode()` des Core wirft bei ungültigem JSON eine
  `SystemException`. Die Aufrufer fangen nur `BlizzardApiException`, also wäre jeder Abruf bis zum Löschen des
  Eintrags fehlgeschlagen, auch im Cronjob. Jetzt gilt ein unlesbarer Eintrag wie kein Eintrag, und es wird ein neues
  Token geholt. Der Eintrag wird nur vom Paket selbst geschrieben; ein solcher Fall ist bisher nicht aufgetreten.
- **Neuer Test** `tests/roster/api-client-test.php` (Integrationstest gegen eine lokale Instanz, siehe „Tests 0.6.1“).
  Der Build prüft seine PHP-Syntax und die von `character-store-test.php`. Ausführen kann ihn die CI nicht, weil er
  eine installierte Instanz mit Datenbank braucht.
- Sonst keine Änderungen (keine Sprachvariablen, keine Datenbank).

## Tests 0.6.1 (lokal, 2026-12-09)

`tests/roster/api-client-test.php`, als `www-data` gegen die lokale Instanz:

- Es setzt eigene, erfundene Zugangsdaten und die Region `us` als Konstanten vor dem Laden von WoltLab;
  `options.inc.php` definiert nur fehlende Konstanten. Die ACP-Werte der Instanz bleiben unberührt.
- HTTP-Antworten kommen aus Guzzles `MockHandler`, eingesetzt in die private Eigenschaft des Clients. Keine Anfrage
  geht an Blizzard.
- Registry und Core-Klassen (`JSON`, `StringUtil`) sind echt. Eine neue PHP-Anfrage wird nachgestellt, indem die
  Registry geschrieben und ihr Cache geleert wird.
- Der Teil ohne Zugangsdaten läuft als eigener Prozess.
- Der Registry-Eintrag `appToken` wird am Ende wiederhergestellt; lokal gab es vorher keinen.

| Prüfung | Ergebnis |
|---|---|
| `scripts/build-roster.sh` | gültig; Logiktests 33, 20 und 12 Prüfungen, 0 Fehler; 39 508 Byte, SHA-256 `9d008b93c63ce3eec939b4e2700fe6e6160e04ee4d1b102b6eb825df8b802785` |
| `tests/roster/api-client-test.php` gegen den Client von 0.6.0 | 94 Prüfungen, **3 Fehler**: Meldung bei 500 und bei 503 (Guzzle-Text mit Antwort des Servers statt `HTTP <Status> for …`), kaputter Registry-Eintrag |
| `tests/roster/api-client-test.php` gegen 0.6.1 (installiert per Update 0.6.0 → 0.6.1, `step=success`) | 94 Prüfungen, 0 Fehler (davon 5 im Teil ohne Zugangsdaten) |
| – Token-Anfrage | POST an `https://oauth.battle.net/token`, Basic-Auth aus getrimmter Client-ID und Secret, `grant_type=client_credentials` |
| – Abruf | `https://us.api.blizzard.com/profile/wow/character/m01?namespace=profile-forever-us`, Bearer-Token, Secret nicht gesendet; Slug kodiert (`../a b` → `..%2Fa%20b`) |
| – zweiter Abruf in derselben Anfrage | kein zweites Token, auch wenn die Registry das neue Token noch nicht liefert (Verhalten von `RegistryHandler::set()`, siehe 0.1.1) |
| – Registry | Schlüssel `token`, `expires` (= jetzt + `expires_in`), `clientId` als SHA-256; weder Secret noch Client-ID im Klartext; neue Anfrage nutzt das gespeicherte Token |
| – Ablauf | 301 s Rest: weiterverwenden; 300 s Rest: erneuern |
| – erneuern statt verwenden | andere Client-ID, fehlende Schlüssel, Liste, kein JSON |
| – `expires_in` fehlt / als Text | 3600 s |
| – fehlerhafte Token-Antwort (ohne, leeres, nicht-Text-`access_token`, 404) | `Token response without access_token`, kein Abruf, nichts gespeichert |
| – Token 401 | `HTTP 401 for POST https://oauth.battle.net/token`, keine Zugangsdaten in der Meldungskette |
| – 404 bei Profil, Status, Gilde, Roster, Kontoübersicht | je `null`; Kontoübersicht mit dem Benutzer-Token |
| – 401, 403, 429, 500, 503 | `HTTP <Status> for GET <URL ohne Query>`, Vorgänger erhalten, kein Token in der Meldungskette |
| – Verbindungsfehler | `Request failed for GET <URL>: cURL error 28 …` |
| – 200 ohne JSON-Objekt (abgeschnitten, HTML, leer, `null`, Text, Zahl) | `Invalid JSON from <URL>`, also Fehler und nicht „nicht gefunden“ |
| – `userinfo` | 200 → Daten; 404 → `userinfo returned 404`; keine Token-Anfrage |
| – ohne Zugangsdaten (eigener Prozess) | `isConfigured()` falsch; ungültige Region → `eu`; ein gespeichertes Token wird nicht verwendet (Hash passt nicht); `Blizzard API client is not configured`, keine Anfrage |
| Gegenprobe (je ein Fehler eingebaut, danach zurückgesetzt) | alle 10 gemeldet: Ablaufpuffer 299 s, ohne Client-ID-Vergleich, ohne Token-Kopie der Anfrage, 404 nicht als `null`, Registry nicht geschrieben, Secret in der Registry, Query in Meldungen, ohne Konfigurationsprüfung, nur `ClientException` (Stand 0.6.0), kaputter Eintrag wirft; danach Client identisch mit dem Paket |
| `tests/roster/character-store-test.php` (Regression, Fixture-Daten vorher entfernt und danach wieder eingespielt) | 92 Prüfungen, 0 Fehler |
| Fehlerprotokoll | ein sauberer Testlauf erzeugt keinen Eintrag (vorher und nachher 19 lokale Einträge des Tages; 6 davon aus den Gegenproben dieses Tests, die übrigen aus früheren lokalen Tests) |
| Registry danach | wie vorher: nur `guildSync` und `profileRefresh` |

Nicht geprüft (bewusst nicht im Client, nur festgehalten): Lehnt Blizzard ein gespeichertes, noch nicht abgelaufenes
App-Token mit 401 ab, verwirft der Client es nicht. Abrufe schlagen dann bis zum Ablauf fehl (höchstens etwa 24
Stunden laut `expires_in` aus Phase 2). Ein Wechsel der Client-ID verwirft das Token bereits. Ob ein solcher Fall bei
Blizzard vorkommt, ist nicht belegt; deshalb kein Code auf Verdacht.

## Versionshinweise 0.6.0 (2026-12-09)

Anlass (Projektverantwortlicher, 2026-12-09): „Ja, mit der 30-Tage-Aktualisierung weitermachen“. Grundlage:
`docs/guild-plugins-evaluation.md` §2.6 und §6 Entscheidung 2 (Blizzard: Daten innerhalb von 30 Tagen aktualisieren
oder löschen; 404 ist auf Forever im Normalbetrieb häufig und löscht nicht sofort).

- **Neuer Cronjob** „Frischt Charakterdaten älter als 7 Tage gestaffelt auf …“ (stündlich, zufällige Minute;
  `ProfileRefresh`):
  - **Fällig** ist ein Charakter der eingestellten Region, dessen letzte erfolgreiche Aktualisierung (`lastUpdate`,
    aus Gildenabgleich, Kontoübersicht oder Profil) älter als 7 Tage ist. Nach einem erfolglosen Versuch folgt der
    nächste frühestens nach 24 Stunden. Die ältesten kommen zuerst, höchstens 10 je Lauf.
  - Gildenmitglieder frischt normalerweise schon der stündliche Gildenabgleich auf. Fällig werden in der Praxis
    verknüpfte Charaktere außerhalb der Gilde, Gildenmitglieder nur bei längerem Ausfall des Gildenabgleichs.
  - **Abruf** `/profile/wow/character/{slug}` mit dem App-Token:
    - 200 mit derselben Blizzard-ID: Name, Nachname, Stufe, Klasse, Volk und Fraktion übernehmen. Rang und Zuordnung
      bleiben unberührt.
    - 200 mit anderer ID (Name inzwischen an einen anderen Charakter vergeben): nichts übernehmen (Blizzard-FAQ:
      ID-Vergleich).
    - 404: Daten behalten, später erneut versuchen.
    - Unlesbare Antwort: wie 404.
    - Fehler der API (z. B. 503): Lauf abbrechen, Text im Status.
  - **Löschen:** Charaktere, deren letzte erfolgreiche Aktualisierung älter als 30 Tage ist, werden samt Zuordnung
    gelöscht. Das läuft in jedem Lauf, auch ohne API-Zugangsdaten und nach API-Fehlern, damit die Frist immer gilt.
- **Umsetzung der Entscheidung 2:** Das Paket speichert keine „Profildetails“ getrennt von den Basisdaten (§2.6
  meinte Zusatzdaten wie letzter Login und Berufe, die das Paket nicht abruft). Die gespeicherten Charakterdaten
  selbst sind die Blizzard-Daten, für die die 30-Tage-Vorgabe gilt. Deshalb wird nach 30 Tagen ohne erfolgreiche
  Aktualisierung der Charakter gelöscht. Folgen:
  - Ein verknüpfter Charakter außerhalb der Gilde, dessen Profil dauerhaft 404 liefert, verschwindet nach 30 Tagen
    aus „Meine Charaktere“. Laut Community betrifft das Stufe unter 10 und deaktiviertes „Spieldaten teilen“.
    „Charaktere neu einlesen“ übernimmt ihn jederzeit wieder, weil die Kontoübersicht ihn trotzdem liefert.
  - Fällt der Gildenabgleich 30 Tage lang aus, werden auch Gildenmitglieder gelöscht, die nicht per Profil
    aufgefrischt werden konnten. Der nächste erfolgreiche Abgleich legt sie ohne Zuordnung neu an.
  - Die Konto-ID des Battle.net-Kontos bleibt gespeichert (keine Charakterdaten). Sie wird für die Regel „ein
    Konto, ein Benutzer“ gebraucht.
- **Datenbank:** neue Spalten `lastProfileAttempt` und `profileStatus` (`ok`, `notFound`, `idMismatch`, `invalid`) in
  `wcf1_lootandorder_character`, Index auf `lastUpdate`.
- **ACP-Übersicht:** neuer Abschnitt „Aktualisierung der Charakterdaten (30-Tage-Regel)“. Er zeigt den letzten Lauf
  mit Ergebnis und Anzahlen sowie „Offen“: Charaktere mit Daten älter als 7 Tage, davon in höchstens 7 Tagen zur
  Löschung fällig. Die Zahlen im Text kommen aus den Konstanten von `ProfileRefresh`.
- **„Meine Charaktere“:** Die Beschreibung nennt die 30-Tage-Regel und den Weg „Charaktere neu einlesen“.
- 8 neue Sprachvariablen je Sprache (141 statt 133), eine erweitert. Die Phrasenprüfung im Build liest die
  Laufergebnisse aus `ProfileRefresh`.
- Paket 39 384 Byte, SHA-256 `e3346c7db985c727c1141157299e3d9ab87b984ea37e4532dc7cd4bd7d8e64fa`.

## Tests 0.6.0 (lokal, 2026-12-09)

Lokale Instanz wie bei 0.5.0, ohne API-Zugangsdaten. Profilabrufe im Test kommen aus den Phase-2-Fixtures
(`character-profile-m01…m08.json`) über einen eingesetzten Abruf, nicht von Blizzard.

| Prüfung | Ergebnis |
|---|---|
| `scripts/build-roster.sh` | gültig; 136 Sprachvariablen verwendet, je 141 vorhanden |
| Logiktests `character-data-test`, `response-shape-test`, `slug-check-test` | 33, 20 und 12 Prüfungen, 0 Fehler |
| `tests/roster/character-store-test.php` (neu, 19 Prüfungen) | 92 Prüfungen, 0 Fehler |
| – fällig nach 7 Tagen, Begrenzung je Lauf | 8 Fixture-Charaktere fällig; Abfrage mit Grenze 3 liefert 3 |
| – erster Lauf (geänderte Stufe, 404, fremde ID, unlesbar) | 8 abgefragt: 5 aktualisiert (Stufe und `lastUpdate` neu, Rang und Besitzer unverändert), je 1 `notFound`, `idMismatch` (Name unverändert), `invalid`; 0 gelöscht |
| – eine Stunde später / einen Tag später | 0 abgefragt / die 3 erfolglosen erneut |
| – API-Fehler 503 | Ergebnis `error`, Text gespeichert, Charakter unverändert |
| – ohne Zugangsdaten | Ergebnis `notConfigured`, 0 abgefragt |
| – 30 Tage ohne Erfolg | die 3 erfolglosen gelöscht, die Offiziers-Zuordnung von `m5` mit; aufgefrischte bleiben; „Offen“ zählte sie vorher als bald fällig |
| Gegenprobe (Fehler absichtlich eingebaut, danach zurückgesetzt): Löschung abgeschaltet / ID-Vergleich entfernt | je 3 Fehlschläge im Test; danach Dateien identisch mit dem Paket, Test wieder 92/0 |
| Update 0.5.0 → 0.6.0 | `step=success`; zweiter Cronjob eingetragen (stündlich, Minute 46, aktiv) |
| Cronjob-Klasse lokal ausgeführt | Ergebnis `notConfigured`, 0 abgefragt, 0 gelöscht (Testdaten jünger als 30 Tage) |
| ACP-Übersicht | neuer Abschnitt mit Regeln (10 / 7 Tage / 24 Stunden / 30 Tage), letztem Lauf und „Offen: 0 … davon 0“ |
| „Meine Charaktere“ | Beschreibung mit 30-Tage-Hinweis |
| Skriptfehler | keine |

Nicht lokal prüfbar: der echte Profilabruf bei Blizzard (lokal keine Zugangsdaten). `getCharacterProfile()` gibt es
seit 0.1.0; der Endpunkt lieferte in Phase 2 für 8/8 Mitglieder 200 mit identischer ID.

## Versionshinweise 0.5.0 (2026-12-09)

Anlass (Projektverantwortlicher, 2026-12-09): „Ja, mit der ACP-Zuordnung weitermachen“. Grundlage:
`docs/guild-plugins-evaluation.md` §3 Punkt 4 und §6 Entscheidung 1 („Battle.net zuerst; manuelle Zuordnung im ACP
bleibt Rückfallweg“).

- **ACP-Seite „Charaktere zuordnen (Loot & Order)“** unter Benutzer › Benutzerverwaltung
  (`LootAndOrderCharacterAssignForm`, Form Builder des Core):
  - Auswahl eines Gildenmitglieds mit Filterfeld. Angeboten werden nur Charaktere aus dem Gilden-Roster der
    eingestellten Region ohne Battle.net-Nachweis, jeweils mit Stufe, Klasse, Rang und gegebenenfalls dem bisher
    zugeordneten Benutzer.
  - Benutzerfeld des Core (Eingabe des Benutzernamens).
  - Darunter die Liste „Zuordnungen durch Offiziere“ mit Benutzer, „Zugeordnet von“, „Zugeordnet am“ und dem Knopf
    „Entfernen“ (POST mit Token, `aria-label` mit Charakternamen).
- **Neues Gruppenrecht** `admin.lootandorder.canAssignCharacters` („Kann Charaktere Benutzern zuordnen“; Gruppe
  bearbeiten › Reiter „Administrative Rechte“ › Bereich „Benutzer“ › Abschnitt „Loot & Order“).
  - Standard: nur Administratorgruppen (`admindefaultvalue`, laut Core `UserGroup::isAdminGroup`).
  - Für Offiziere: Recht in deren Gruppe auf „Ja“ setzen, zusammen mit „Kann die Administrationsoberfläche aufrufen“.
  - Die bisherige ACP-Übersicht bleibt beim Recht für Optionen; ein Offizier ohne dieses Recht sieht nur „Charaktere
    zuordnen“.
- **Regeln** (`CharacterStore::isAssignableByOfficer`, `assignCharacterByOfficer`, `removeOfficerAssignment`):
  - Zuordenbar: im Gilden-Roster und nicht per Battle.net nachgewiesen. Eine bestehende Offiziers-Zuordnung wird
    ersetzt. Beim Wechsel des Benutzers gehen Main-Kennzeichen, Zeitpunkt und „Zugeordnet von“ auf den neuen Stand;
    beim selben Benutzer bleibt alles.
  - Prüfung und Schreiben in einer Transaktion mit Zeilensperre (`SELECT … FOR UPDATE`), damit ein gleichzeitiger
    Battle.net-Nachweis nicht überschrieben wird. Ein Charakter, der zwischen Anzeige und Speichern nicht mehr
    zuordenbar ist, wird mit Fehlermeldung abgelehnt.
  - Battle.net-Nachweis hat weiterhin Vorrang: Verknüpft der Besitzer später, ersetzt der Nachweis die Zuordnung
    („Zugeordnet von“ wird geleert).
  - Entfernen wirkt nur auf Offiziers-Zuordnungen. Battle.net-Zuordnungen und unbekannte IDs liefern 404.
  - Der Benutzer sieht den Charakter in „Meine Charaktere“ mit Nachweis „Offizier“ und kann ihn als Main wählen.
- **Neue Löschregel** (bis 0.20.1; ab 0.21.0 ruht die Zuordnung, s. „Versionshinweise 0.21.0“) (Entscheidung zur Umsetzung, nicht vorab abgestimmt): Verlässt ein Charakter laut Gildenabgleich
  die Gilde (zweimal in Folge nicht im Roster, §2.6), endet die Offiziers-Zuordnung. Danach löscht die
  Datensparsamkeitsregel den Datensatz. Begründung: Ohne Gildenzugehörigkeit und ohne Battle.net-Nachweis werden die
  Daten nie wieder aktualisiert, die 30-Tage-Vorgabe (§2.6) wäre nicht einzuhalten. Battle.net-Zuordnungen bleiben
  unverändert bestehen.
- **Datenbank:** neue Spalte `assignedBy` in `wcf1_lootandorder_character_to_user` (Fremdschlüssel auf `wcf1_user`,
  `ON DELETE SET NULL`, mit Index). Wird ein Offizier gelöscht, bleibt die Zuordnung bestehen, „Zugeordnet von“
  zeigt dann „–“.
- **Korrektur während der Entwicklung:** Die Auswahl-Labels waren zunächst doppelt kodiert. Der Form Builder gibt
  Labels als HTML aus, die dynamische Sprachvariable kodiert die Werte aber bereits selbst. Gefunden mit einem
  präparierten Namen (`X<b>` / `<img …>`); siehe Tests.
- 18 neue Sprachvariablen je Sprache (133 statt 115). Die Phrasenprüfung im Build liest den Ergebniswert von
  „Entfernen“ (`removed`) aus der Aktion.
- Paket 35 663 Byte, SHA-256 `91fde6fa9931996257696b986d6ee71db1ba5326c91fb57ec966e8844153cfde`.

## Tests 0.5.0 (lokal, 2026-12-09)

Lokale Instanz wie bei 0.4.0; Testdaten wie dort (`M02`, `M03` per Battle.net mit `TestAdmin` verknüpft). Zusätzlich
eine lokale Testgruppe „Offiziere“ (nur ACP-Zugang und das neue Recht) mit dem Benutzer `lo-officer`.

| Prüfung | Ergebnis |
|---|---|
| `scripts/build-roster.sh` | gültig; 128 Sprachvariablen verwendet, je 133 vorhanden |
| Logiktests `character-data-test`, `response-shape-test`, `slug-check-test` | 33, 20 und 12 Prüfungen, 0 Fehler |
| `tests/roster/character-store-test.php` (neu, 20 Prüfungen: zuordenbar nur ohne Battle.net-Nachweis, in der Region und in der Gilde; Zuordnen, erneut zum selben Benutzer, Main wählbar, Neuzuordnung setzt Main/Zeit/„Zugeordnet von“ zurück; Battle.net-Charakter und unbekannter Benutzer abgelehnt ohne Änderung; Entfernen nur für Offiziers-Zuordnungen; Gilde verlassen beendet die Offiziers-Zuordnung, Battle.net-Zuordnung bleibt; Battle.net-Nachweis leert „Zugeordnet von“; gelöschter Offizier → `NULL`) | 73 Prüfungen, 0 Fehler |
| Update 0.4.0 → 0.5.0 | `step=success`; Spalte `assignedBy` mit Fremdschlüssel `SET NULL` angelegt |
| Werte des neuen Rechts nach der Installation | Administratorgruppe 1, alle anderen Gruppen 0 |
| Deinstallation und Neuinstallation 0.5.0 | danach 0 Tabellen und 0 Gruppenrechte des Pakets; Neuinstallation `step=success`, Integrationstest erneut 73/0 |
| ACP-Menü als `TestAdmin` | „Charaktere (Loot & Order)“ und „Charaktere zuordnen (Loot & Order)“ |
| Auswahl | 6 Charaktere (8 Gildenmitglieder ohne die 2 Battle.net-Charaktere) |
| leeres Absenden | Pflichtfeld-Fehler an beiden Feldern, nichts gespeichert |
| unbekannter Benutzername | Fehler am Benutzerfeld, nichts gespeichert. Der Core meldet „Bitte füllen Sie dieses Eingabefeld aus“: `UserFormField::readValue()` übernimmt nur vorhandene Benutzer |
| Battle.net-Charakter per direktem POST | Fehlermeldung, nichts gespeichert (weiterhin 2 Battle.net-Zuordnungen) |
| `M04` → `TestAdmin` | „Der Eintrag wurde gespeichert.“; Liste: „M04 Surname, 24, Magier, Rang 3, TestAdmin, TestAdmin, Vor einem Moment“; Auswahl zeigt „(zugeordnet: TestAdmin)“; „Meine Charaktere“ zeigt `M04` mit „Offizier“ |
| Entfernen | „Die Zuordnung wurde entfernt.“, Liste leer |
| Entfernen-Aktion: GET / POST ohne Token / POST mit Token und ID 0, −1, unbekannt, Battle.net-Charakter | 404 / 400 / je 404 |
| als `lo-officer` | Menü nur „Charaktere zuordnen“; ACP-Übersicht 403; `M05` zugeordnet („Zugeordnet von lo-officer“) und wieder entfernt |
| HTML in Charakternamen (Test-Datensatz `X<b>` / `<img src=x onerror=…>`, danach gelöscht) | erster Lauf: doppelt kodiert angezeigt (behoben); nach der Korrektur einfach kodiert, als Text sichtbar, kein Element im Label, kein Dialog |
| Skriptfehler | keine |

## Versionshinweise 0.4.0 (2026-12-09)

Anlass (Projektverantwortlicher, 2026-12-09): „Ja, mit der Profil-Sidebar weitermachen“.

- **Box „Main-Charakter“** in der Seitenleiste des Benutzerprofils. Sie zeigt den Main des Profilinhabers: Name,
  Stufe, Klasse, Volk und Gilde. Die Gilde zeigt den Rang, „nicht in der Gilde“ oder „noch nicht abgeglichen“, mit
  derselben Regel wie „Meine Charaktere“. Dazu kommt der Knopf „Zum Gilden-Roster“. Die Box nutzt das Core-Markup
  der Profil-Boxen (`section.box`, `dl.plain.dataList` wie die Statistik-Box) und keine eigenen Styles.
- **Wann die Box erscheint** – nur wenn alle Bedingungen gelten:
  - der Betrachter hat das Gruppenrecht `user.lootandorder.canViewRoster`. Ohne das Recht (z. B. Gäste) sieht er
    weder die Box noch, ob ein Main existiert;
  - das Profil ist nicht geschützt (`isProtected()`). Die Core-Sidebar blendet ihre Boxen in diesem Fall ebenfalls aus;
  - der Profilinhaber hat einen Main gewählt.
- **Umsetzung** nach den Erweiterungspunkten des Core 6.2.9, ohne Core-Dateien zu ändern:
  - Event-Listener `LootAndOrderUserPageMainCharacterListener` auf `wcf\page\UserPage`, Ereignis `assignVariables`
    (neues PIP `eventListener.xml`). Er lädt den Main über `CharacterStore::getMainCharacter()` (eine Abfrage, nur bei
    erfülltem Recht und ungeschütztem Profil).
  - Template-Listener auf `userSidebar`, Ereignis `boxes` (neues PIP `templateListener.xml`). Er bindet
    `__lootAndOrderUserSidebarMainCharacter.tpl` ein.
- Build: Die XSDs `eventListener.xsd` und `templateListener.xsd` sind auf 6.2.9 festgelegt (SHA-256). Neue Prüfung:
  Die Listener-Klasse und das eingebundene Template müssen im Paket liegen. Gegenprobe: Ein falscher Template-Name
  bricht den Build ab.
- 2 neue Sprachvariablen je Sprache (115 statt 113).
- Keine Tabellenänderung.
- Paket 31 265 Byte, SHA-256 `dec25a67e7268ff9323232c94ea3157ea84e532b318a8ddd2a3feee093c7e247`.

## Tests 0.4.0 (lokal, 2026-12-09)

Lokale Instanz wie bei 0.3.0; Testdaten wie dort (`M02`, `M03` mit `TestAdmin` verknüpft, ohne Main).

| Prüfung | Ergebnis |
|---|---|
| `scripts/build-roster.sh` | gültig (inkl. `eventListener.xml`, `templateListener.xml`); 110 Sprachvariablen verwendet, je 115 vorhanden |
| Logiktests `character-data-test`, `response-shape-test`, `slug-check-test` | 33, 20 und 12 Prüfungen, 0 Fehler |
| `tests/roster/character-store-test.php` (neu: `getMainCharacter` liefert den Main, keinen ohne Main, für Benutzer 0, nach dem Entfernen und nach Besitzerwechsel) | 53 Prüfungen, 0 Fehler |
| Update 0.3.0 → 0.4.0 | `step=success` |
| Profil `TestAdmin` ohne Main | keine Box |
| Main `M03` in „Meine Charaktere“ gesetzt, danach Profil | 1 Box: „Name M03 Surname, Stufe 35, Klasse Priester, Volk Untoter, Gilde Rang 3“; Knopf führt zum Gilden-Roster (200) |
| dasselbe Profil als Gast | keine Box |
| dasselbe Profil mobil (iPhone 13) | Box unter dem Profilinhalt, lesbar |
| Main wieder entfernt | keine Box (Ausgangszustand) |
| Skriptfehler | keine |

Nicht lokal geprüft: ein geschütztes Profil und ein zweiter angemeldeter Benutzer ohne Admin-Rechte. Für den
geschützten Fall sorgen zwei Stellen: Die Box liegt im Core-Template innerhalb von `{if !$user->isProtected()}`, und
der Listener fragt dann nicht ab. Das Gruppenrecht ist dasselbe wie beim Gilden-Roster (dort mit Gast 403 geprüft).

## 0.4.0 auf der Testinstanz (2026-12-09)

Update von 0.3.0 (Paket 18) als `claude_test`, POST-Abstand 20 s, 14:35–14:37 UTC: alle Schritte bis `step=success`,
keine Skriptfehler. CI-Build (Lauf 48325471966) gleich dem lokalen Build: 31 265 Byte, SHA-256 `dec25a67…c7e247`.
Danach nur lesend geprüft; es wurden nur Zahlen und Vergleichsergebnisse ausgegeben, keine Namen.

| Prüfung | Ergebnis |
|---|---|
| Gilden-Roster | 8 Zeilen, 1 mit Spieler, 1 mit „Main“: Der Projektverantwortliche hat inzwischen einen Main gewählt |
| Profil des verknüpften Spielers (als `claude_test`) | 200, 1 Box „Main-Charakter“ mit 5 Angaben |
| Box gegen Roster-Zeile mit „Main“ | Name, Stufe, Klasse, Volk und Rang jeweils gleich; Knopf führt zum Gilden-Roster |
| eigenes Profil `claude_test` (keine Charaktere) | 200, keine Box |
| Profil des verknüpften Spielers als Gast | 200, **Box sichtbar** (siehe Befund) |
| Fehlerprotokoll | weiterhin 2 Einträge (die alten von 0.1.0) |

**Befund Gastzugriff:** Gäste sehen auf der Testinstanz inzwischen auch das Gilden-Roster (200, 8 Zeilen; bei 0.2.0
war es 403). Ursache ist der Wert des Gruppenrechts `user.lootandorder.canViewRoster`: Gruppe 1 („Jeder“) steht auf
„ja“, Gruppe 2 („Gäste“) auf „nein“. Gäste gehören beiden Gruppen an, und bei Ja/Nein-Rechten gilt „ja“, wenn eine
der Gruppen es hat. Die Box folgt damit dem Recht wie vorgesehen.
Das Paket-Update hat den Wert nicht gesetzt:
- Der Core-PIP (`UserGroupOptionPackageInstallationPlugin::saveOption`) schreibt Gruppenwerte nur beim Anlegen einer
  neuen Option. Bei einer bestehenden Option aktualisiert er nur die Optionszeile.
- Lokal steht nach demselben Update 0.3.0 → 0.4.0 weiterhin „Jeder“ = 0 und „Gäste“ = 0.

Wer den Wert wann geändert hat, ist nicht festgestellt. Ob Gäste Roster und Main sehen sollen, entscheidet der
Projektverantwortliche; nicht geändert. **Entschieden 2026-12-09:** „Es ist richtig, dass jeder das Roster sehen
kann“.

## Versionshinweise 0.3.0 (2026-12-09)

Anlass (Projektverantwortlicher, 2026-12-09): „Ja, mit der Main-Auswahl weitermachen“.

- **Main-Auswahl** in „Meine Charaktere“: neue Spalte „Main“ mit dem Knopf „Als Main festlegen“ je Charakter. Beim
  aktuellen Main stehen der Hinweis „Main“ am Namen und der Knopf „Main entfernen“. Der Main steht oben in der
  Liste; ein Erklärsatz unter der Überschrift sagt, wo er erscheint (Gilden-Roster). Alle anderen Charaktere gelten als
  Twinks. Erfolgsmeldung nach dem Speichern bzw. Entfernen.
- **Speichern** (`LootAndOrderCharacterMainAction`, `CharacterStore::setMainCharacter`):
  - nur per POST mit Sicherheitstoken und nur angemeldet;
  - nur für Charaktere, die dem Benutzer zugeordnet sind; sonst Fehler 404 und keine Änderung;
  - höchstens ein Main je Benutzer: Ein Aufruf setzt den gewählten Charakter und nimmt allen anderen des Benutzers
    das Kennzeichen (eine Anweisung in einer Transaktion);
  - `characterID=0` entfernt den Main.
- Bestehende Regeln bleiben: Beim erneuten Einlesen desselben Benutzers bleibt der Main erhalten. Wechselt ein
  Charakter den Besitzer, verliert er das Kennzeichen. Fällt der Main aus dem Konto, hat der Benutzer keinen Main mehr.
- Barrierefreiheit: Jeder Knopf trägt den Charakternamen im `aria-label` („M03 Surname als Main festlegen“), weil
  der sichtbare Text in jeder Zeile gleich ist.
- 7 neue Sprachvariablen je Sprache (113 statt 106). Die Phrasenprüfung im Build liest die beiden Ergebniswerte
  (`saved`, `removed`) aus der Aktion.
- Integrationstest: Bricht das Laden von WoltLab ab (z. B. Datenbank nicht erreichbar), endet der Test jetzt mit
  Exit-Code 1. Bisher war es 0, weil der Fehlerhandler des Core mit 0 beendet.
- Keine Tabellenänderung, kein neues PIP.
- Paket 30 253 Byte, SHA-256 `d980a5177bb6178602f9d03d79f8cfcff5b70e691fe2199ed481e0af2ca4dfba`.

## Tests 0.3.0 (lokal, 2026-12-09)

Lokale Instanz wie bei 0.2.0; Testdaten wie dort (`M02`, `M03` mit `TestAdmin` verknüpft), diesmal **ohne** Main.

| Prüfung | Ergebnis |
|---|---|
| `scripts/build-roster.sh` | gültig; 108 Sprachvariablen verwendet, je 113 vorhanden |
| Logiktests `character-data-test`, `response-shape-test`, `slug-check-test` | 33, 20 und 12 Prüfungen, 0 Fehler |
| `tests/roster/character-store-test.php` (neu: Main setzen, wechseln mit nur einem Main, fremder und unbekannter Charakter abgelehnt ohne Änderung, Entfernen mit 0, Entfernen ohne Charaktere; Schritt 2 nutzt jetzt `setMainCharacter`) | 49 Prüfungen, 0 Fehler |
| Abbruch-Wächter des Integrationstests | Datenbank gestoppt: Exit-Code 1 („aborted before the summary“); vorhandene Fixture-Daten: weiterhin Exit-Code 2 |
| Update 0.2.0 → 0.3.0 | `step=success` |
| „Meine Charaktere“: Main setzen (`M03`), wechseln (`M02`), entfernen | jeweils Erfolgsmeldung; Hinweis „Main“ und Knopf „Main entfernen“ nur beim Main, Main zuerst; nach dem Entfernen kein Main |
| Gilden-Roster nach dem Wechsel | „TestAdmin Main“ bei `M02`, „TestAdmin“ bei `M03` |
| `aria-label` der Knöpfe | „M03 Surname als Main festlegen“, „M02 Surname als Main festlegen“ |
| Aufruf per GET | 404 |
| POST ohne Sicherheitstoken | 400 |
| POST mit Token: unbekannte ID, negative ID, fremder Charakter (`M01`, ohne Besitzer) | je 404; danach weiterhin kein Main in der Datenbank (`isMain = 1`: 0 Zeilen) |
| Skriptfehler | keine |

## 0.3.0 auf der Testinstanz (2026-12-09)

Update von 0.2.0 (Paket 18) als `claude_test`, POST-Abstand 20 s, 14:19–14:21 UTC: alle Schritte bis `step=success`,
keine Skriptfehler. Danach nur lesend geprüft. Ein Main wurde **nicht** gesetzt: Das ist die Wahl des
Projektverantwortlichen, und `claude_test` hat keine Charaktere.

| Prüfung | Ergebnis |
|---|---|
| Gilden-Roster | 8 Zeilen, 1 mit Spieler, 0 mit „Main“ (noch keiner gewählt) |
| Main-Aktion per GET | 404 |
| „Meine Charaktere“ als `claude_test` | 200, keine Charaktere, keine Main-Knöpfe |
| Cronjob-Protokoll, Gildenabgleich | letzter Lauf 14:22:30 UTC „Erfolgreich“, gut eine Stunde nach dem Lauf um 13:26:24 UTC: Der stündliche Abgleich läuft weiter von selbst |
| Fehlerprotokoll | weiterhin 2 Einträge (die alten von 0.1.0) |

Offen: Der Projektverantwortliche wählt in „Meine Charaktere“ einen Main; danach steht „Main“ im Gilden-Roster.

## Versionshinweise 0.2.0 (2026-12-09)

Anlass (Projektverantwortlicher, 2026-12-09): „Ja, mit der Roster-Seite weitermachen“. Phase 3 sieht eine
Roster-Seite als List View vor (`docs/guild-plugins-evaluation.md` §2.3, §3 Nr. 5). Umgesetzt ist sie als **Grid View**
des Core (6.2, wie die Moderationsliste `ModerationQueueGridView`): Ein Roster ist eine Tabelle mit festen Spalten, und
die Grid View bringt Sortierung per Spaltenkopf, Filterdialog und Seitenblättern ohne eigenes JavaScript mit.

- **Seite „Gilden-Roster“** (`LootAndOrderRosterPage`, `LootAndOrderRosterGridView`, `RosterCharacterList`):
  - Zeigt alle Charaktere mit Rang aus dem letzten Gildenabgleich in der eingestellten Region.
  - Spalten: Name (Vor- und Nachname), Stufe, Klasse, Volk, Rang, Spieler. Der Spieler steht nur bei verknüpften
    Charakteren, als Link aufs Profil. Hat er den Charakter als Main markiert, steht ein Hinweis „Main“ daneben.
  - Sortierbar nach Name, Stufe, Rang und Spieler; Standard: Rang aufsteigend (Gildenmeister zuerst).
  - Filter: Name (Teiltext), Stufe (von–bis), Klasse, Volk und Rang (nur Werte, die im Roster vorkommen), Spieler
    (mit/ohne).
  - 50 Zeilen je Seite. Über der Tabelle steht der Zeitpunkt des letzten erfolgreichen Gildenabgleichs bzw. „noch
    nicht abgeglichen“.
- **Gruppenrecht** `user.lootandorder.canViewRoster` („Kann das Gilden-Roster sehen“, ACP: Benutzergruppe → Benutzer →
  Loot & Order). Standard: **Gäste nein, alle registrierten Gruppen ja** (Core-PIP: `userdefaultvalue` gilt für alle
  Gruppen außer „Jeder“ und „Gäste“). Geprüft wird es von der Seite und zusätzlich in `isAccessible()` der Grid View,
  weil der Core die Zeilen beim Sortieren und Filtern über eine eigene Schnittstelle (`core/grid-views/rows`)
  nachlädt.
- **Menüeintrag** „Gilden-Roster“ unter „Mitglieder“ im Hauptmenü. Er ist nur mit dem Recht sichtbar (Seitenrecht in
  `page.xml`) und lässt sich im ACP unter Darstellung → Menüs verschieben oder abschalten.
- `Character::getGuildRankLabel()`; 13 neue Sprachvariablen je Sprache (106 statt 95).
- **Update-Weg:** Die Anweisungen für `0.*` kommen um `userGroupOption` und `menuItem` erweitert. Keine
  Tabellenänderung.
- Noch **ohne** Main-Auswahl: Die Spalte zeigt „Main“, sobald ein Main gesetzt ist; die Auswahl in „Meine Charaktere“
  folgt als Nächstes.
- Paket 29 085 Byte, SHA-256 `6fa91a632afdff4d0b79469852f5bc9ace8ed57b5facaaf906187bc1254b4bcb`.

## Tests 0.2.0 (lokal, 2026-12-09)

Lokale Instanz wie bei 0.1.2 (Core 6.2.9, PHP 8.3.6, MariaDB 10.11.14). Testdaten: Gildenabgleich mit dem bereinigten
Roster-Fixture (8 Mitglieder `M01 … M08`), zwei Charaktere (`M02`, `M03`) mit `TestAdmin` verknüpft, `M02` per SQL als
Main markiert (eine Auswahl gibt es noch nicht).

| Prüfung | Ergebnis |
|---|---|
| `scripts/build-roster.sh`: XSD 6.2.9 (zusätzlich `menuItem.xsd`, `userGroupOption.xsd`, SHA-256 gepinnt), PHP-Syntax, Sprachvariablen (zusätzlich Gruppenrecht mit Beschreibung) | gültig; 101 verwendet, je 106 vorhanden |
| Logiktests `character-data-test`, `response-shape-test`, `slug-check-test` | 33, 20 und 12 Prüfungen, 0 Fehler |
| `tests/roster/character-store-test.php` (neu: `RosterCharacterList` mit 8 Mitgliedern, Besitzer bei verknüpftem Charakter, Ranglabel Gildenmeister, andere Region ausgeschlossen) | 43 Prüfungen, 0 Fehler; Instanz danach unverändert |
| Update 0.1.2 → 0.2.0 | `step=success`; Recht (Werte je Gruppentyp: Jeder 0, Gäste 0, Benutzer 1, übrige 1), Menüeintrag unter `com.woltlab.wcf.MembersList`, Seite mit Recht angelegt |
| Seite als Gast | HTTP 403, kein Menüeintrag |
| Seite als `TestAdmin` | 200; Spalten Name, Stufe, Klasse, Volk, Rang, Spieler; 8 Zeilen, `M01` „Gildenmeister“ zuerst; `M02` „TestAdmin Main“, `M03` „TestAdmin“; keine Skriptfehler |
| Sortierung per Klick auf „Stufe“ | 10, 10, 17, 24, 25, 25, 35, 49 |
| Filter per URL: Spieler „mit“, Rang 0, Name „m0“ | 2, 1 und 8 Zeilen |
| Filterdialog: Felder; Klasse „Priester“ | Name, Stufe, Klasse, Volk, Rang, Spieler; Klassen-Auswahl nur mit vorkommenden Klassen; 3 Zeilen, Filterknopf „Klasse: Priester“ |
| Ungültige Filterwerte (`player=x`, `classID=999`) | 200, Filter ignoriert, 8 Zeilen |
| Zeilen-Schnittstelle `core/grid-views/rows` | als Gast 403 `permission_denied`, als `TestAdmin` 200 mit 8 Zeilen |
| Handy (iPhone 13) | Seite ohne horizontalen Überlauf; die Tabelle scrollt waagerecht im Container des Core (`gridView__tableContainer`, `overflow-x: auto`) |
| ACP: Benutzergruppe „Benutzer“ | Reiter „Loot & Order“ mit „Kann das Gilden-Roster sehen“, Wert „Ja“, Beschreibung angezeigt |
| Deinstallation | Tabellen, Recht samt Kategorie, Menüeintrag, Seiten und Phrasen entfernt (je 0) |
| Neuinstallation 0.2.0 | 3 Tabellen, Recht, Kategorie, Menüeintrag, 2 Seiten, 16 neue Phrasen; Integrationstest erneut 43/43; Seitentest wie oben |

## 0.2.0 auf der Testinstanz (2026-12-09)

Update von 0.1.2 (Paket 18) als `claude_test`, POST-Abstand 20 s, 13:55–13:57 UTC: alle Schritte bis `step=success`,
keine Skriptfehler. Danach nur lesend geprüft. Ausgegeben wurden nur Zählwerte und nicht personenbezogene Spalten;
die Namen stehen nicht im Repository.

| Prüfung | Ergebnis |
|---|---|
| Seite als Gast | HTTP 403, kein Menüeintrag; Zeilen-Schnittstelle 403 |
| Seite als `claude_test` | 200; Stand „letzter Gildenabgleich“ 13:37:40 UTC; Spalten Name, Stufe, Klasse, Volk, Rang, Spieler |
| Inhalt | 8 Zeilen: 1 × „Gildenmeister“ (erste Zeile), 7 × „Rang 3“. Stufen 49, 17, 35, 24, 25, 25, 10, 10; Klassen Paladin 1, Jäger 1, Priester 3, Magier 1, Druide 2. Das stimmt mit dem Roster aus Phase 2 überein (Fixture `guild-roster.json`) |
| Spieler | 1 Zeile mit Spieler (der Gildenmeister, verknüpft durch den Projektverantwortlichen), kein Main-Hinweis (noch keine Auswahl) |
| Menüeintrag „Gilden-Roster“ | vorhanden |
| Fehlerprotokoll | weiterhin 2 Einträge (die alten von 0.1.0) |

## Versionshinweise 0.1.2 (2026-12-09)

Anlass (Projektverantwortlicher, 2026-12-09): „Ja, 0.1.2 mit Slug-Prüfung bauen“. Die Kontoantwort
`/profile/user/wow` enthält kein Feld `slug`. Der Parser nimmt den Slug aus `character.href`, und ob er dem
Roster-Slug entspricht, war nicht belegt (Befund 2 in `docs/blizzard-api-forever.md` §4).

- **Slug-Prüfung** (`AccountProfileReport::checkSlugs`): Bei jeder Verknüpfung bzw. jedem Neu-Einlesen zählt das
  Paket **ohne Werte**:
  - wie viele übernommene Charaktere der Regel `lowercase(name-surname)` folgen (Phase 2: 8/8 im Roster), wie viele
    nur `lowercase(name)` haben, wie viele anders gebildet sind und wie viele keinen Nachnamen haben;
  - bei wie vielen der Slug dem Wert gleicht, den der Gildenabgleich für denselben Charakter gespeichert hat.
    Verglichen wird nur, wo der Gildenabgleich als letzte Quelle geschrieben hat (`lastRosterSeen >= lastUpdate`,
    neue Methode `CharacterStore::getRosterSlugs`), und zwar **vor** dem Speichern der Kontodaten.
- **ACP-Übersicht**, Abschnitt „Letzte Battle.net-Kontoantwort“: neue Zeilen „Slug-Regel“ und „Slug laut
  Gildenabgleich“. Eine noch mit 0.1.1 eingelesene Antwort zeigt „nicht erfasst (Antwort vor Version 0.1.2
  eingelesen)“; bei HTTP 404 entfallen die Zeilen.
- 5 neue Sprachvariablen je Sprache (95 statt 90). Keine Tabellenänderung, kein neues PIP; Update-Weg `0.*` wie bisher.
- Paket 25 841 Byte, SHA-256 `59675c7abc91faef0d555ef3c9515f901069f72f60cb1db1d47f45dc4abf5064`.

Nach dem Update auf der Testinstanz muss der Projektverantwortliche einmal „Charaktere neu einlesen“; erst dann
stehen die Zahlen in der ACP-Übersicht.

## Tests 0.1.2 (lokal, 2026-12-09)

Lokale Instanz wie bei 0.1.1 (Core 6.2.9, PHP 8.3.6, MariaDB 10.11.14).

| Prüfung | Ergebnis |
|---|---|
| `scripts/build-roster.sh`: XSD 6.2.9, PHP-Syntax, Sprachvariablen | gültig; 90 verwendet, je 95 vorhanden |
| `php tests/roster/character-data-test.php` | 33 Prüfungen, 0 Fehler |
| `php tests/roster/response-shape-test.php` | 20 Prüfungen, 0 Fehler |
| `php tests/roster/slug-check-test.php` (neu: synthetische Kontoantwort, Roster-Vergleich, Einordnung je Fall, Umlaute, nur Zahlen im Ergebnis) | 12 Prüfungen, 0 Fehler. Der erste Lauf hatte 3 Fehler im Test selbst (Array-Vergleich mit `===` prüft die Schlüsselreihenfolge), korrigiert. Gegenprobe mit `strtolower` statt `mb_strtolower`: Umlaut-Fall schlägt fehl, wie erwartet |
| `tests/roster/character-store-test.php` (neu: `getRosterSlugs` vor dem ersten Abgleich leer, danach 7 Roster-Slugs; ein später aus anderer Quelle geschriebener Charakter zählt nicht; unbekannte ID und andere Region) | 39 Prüfungen, 0 Fehler; Instanz danach unverändert |
| Update 0.1.1 → 0.1.2 über das ACP | `step=success`, keine Skriptfehler |
| ACP-Übersicht mit Bericht aus der synthetischen Antwort (Roster-Slugs: M01 gleich, X02 absichtlich anders) | „6 geprüft: 6 folgen der Regel …, 0 nur Name, 0 anders, 0 ohne Nachnamen“, „1 von 2 gleich“; keine Skriptfehler |
| ACP-Übersicht mit Bericht im Format von 0.1.1 | „nicht erfasst (Antwort vor Version 0.1.2 eingelesen)“ |
| Registry-Eintrag `accountProfileShape` nach den Darstellungstests | auf den vorherigen Wert zurückgesetzt, gleich geprüft |

Nicht lokal prüfbar: die Zahlen für die echte Kontoantwort. Sie folgen auf der Testinstanz nach Update und Neu-Einlesen.

## 0.1.2 auf der Testinstanz (2026-12-09)

Update von 0.1.1 (Paket 18) als `claude_test`, POST-Abstand 20 s, 13:32–13:34 UTC: alle Schritte bis `step=success`,
keine Skriptfehler. Danach nur lesend geprüft (ACP-Übersicht, Cronjob-Protokoll, Fehlerprotokoll):

| Prüfung | Ergebnis |
|---|---|
| Version in der Paketliste | 0.1.2 (Paket 18) |
| Abschnitt „Letzte Battle.net-Kontoantwort“ | „1 Spielkonto, 6 Charaktere, davon 6 übernommen“; „Slug-Regel: nicht erfasst (Antwort vor Version 0.1.2 eingelesen)“, wie erwartet, weil die Antwort noch mit 0.1.1 eingelesen wurde |
| **Cronjob** „Gleicht die Gildenzugehörigkeit mit dem Gilden-Roster der Blizzard-API ab“ | Cronjob-Protokoll: Lauf um 13:26:24 UTC, „Erfolgreich“. Der Eintrag im Cronjob-Protokoll belegt einen Lauf durch den Cronjob, nicht durch den Knopf oder eine Verknüpfung. Die bekannten manuellen Auslöser lagen früher (Knopf 13:04 UTC, Neu-Einlesen 13:15:47 UTC). Die ACP-Übersicht zeigt denselben Zeitpunkt als letzten Abruf: erfolgreich, 8 Mitglieder |
| Fehlerprotokoll | weiterhin nur die 2 Einträge des abgebrochenen ersten Installationsversuchs von 0.1.0 |

Neu einlesen durch den Projektverantwortlichen (13:37:40 UTC), danach nur lesend geprüft:

| Prüfung | Ergebnis |
|---|---|
| Inhalt | „1 Spielkonto, 6 Charaktere, davon 6 übernommen“ |
| **Slug-Regel** | „6 geprüft: 6 folgen der Regel „Name-Nachname“ in Kleinbuchstaben, 0 nur Name, 0 anders, 0 ohne Nachnamen“ |
| **Slug laut Gildenabgleich** | „1 von 1 gleich“. Nur der Gildenmeister hat einen Slug aus dem Gildenabgleich; die übrigen 5 verknüpften Charaktere sind nicht in der Gilde (wie bei 0.1.1 gesehen) |
| Aufbau der Antwort | zeilengleich mit `tests/fixtures/blizzard-forever/account-profile-shape.txt` |
| Gildenabgleich | 13:37:40 UTC erfolgreich, 8 Mitglieder (ausgelöst durch das Neu-Einlesen; das Cronjob-Protokoll zeigt als letzten Cronjob-Lauf weiterhin 13:26:24 UTC) |
| Fehlerprotokoll | weiterhin 2 Einträge (die alten von 0.1.0) |

Ergebnis: Der Slug aus der Kontoantwort folgt bei allen 6 Charakteren der Roster-Regel und gleicht beim Gildenmeister
dem Roster-Slug. Befund 2 in `docs/blizzard-api-forever.md` §4 ist damit belegt. Für Umlaute und Apostrophe bleibt
die Regel ungeprüft (keine solchen Namen im Bestand).

## Versionshinweise 0.1.1 (2026-12-09)

Anlass (Projektverantwortlicher, 2026-12-09, mit Bildschirmfoto von „Meine Charaktere“): „Ja, 0.1.1 mit
ACP-Übersicht bauen. Auf dem Bild stimmt die Darstellung beim Charakter [Name] nicht. Er ist der Gildenmeister der
Gilde.“ Ursache: 0.1.0 kannte das Gilden-Roster noch nicht. Jeder Charakter hatte keinen Rang, und die Seite zeigte
das als „nicht in der Gilde“. Diese Aussage war falsch, denn die Gildenzugehörigkeit war schlicht unbekannt.

- **Gildenabgleich** (`GuildRosterSync`, `CharacterStore::applyGuildRoster`) nach den Löschregeln aus §2.6:
  - Ein Abruf von `/data/wow/guild/<slug>/roster` setzt Rang, Stufe, Klasse, Volk und Namen aller Mitglieder.
  - Ein Mitglied, das fehlt, verliert den Rang erst beim **zweiten Fehlen in Folge**.
  - Ohne Zuordnung zu einem Benutzer wird ein Charakter danach gelöscht; ein verknüpfter Charakter bleibt mit
    „nicht in der Gilde“.
  - Ein fehlgeschlagener, leerer oder unlesbarer Abruf (HTTP-Fehler, 404, keine lesbaren Mitglieder) **ändert
    nichts** und zählt nicht als Fehlen.
  - Der Status steht in der Registry: Zeit, Ergebnis, Mitgliederzahl, letzter Erfolg, Fehlermeldung ohne
    Zugangsdaten.
  - Wann abgeglichen wird:
    - stündlich per Cronjob `de.pf90.lootandorder.roster.guildRoster` (zufällige Minute, `@hourly`; WoltLab führt
      Cronjobs bei Seitenaufrufen aus);
    - nach jeder Battle.net-Verknüpfung;
    - über den Knopf „Gilde jetzt abgleichen“ in der ACP-Übersicht.
- **Gildenspalte:**
  - Rang 0 heißt „Gildenmeister“ (vom Projektverantwortlichen bestätigt, die API liefert keine Rangnamen), andere
    Ränge weiterhin „Rang <n>“.
  - Vor dem ersten erfolgreichen Abgleich steht „noch nicht abgeglichen“ statt „nicht in der Gilde“.
- **ACP-Übersicht** „Benutzer › Charaktere (Loot & Order)“, nur lesend, für Administratoren mit
  `admin.configuration.canEditOption` (dieselben, die die Zugangsdaten verwalten). Inhalt:
  - Status des Gildenabgleichs mit Knopf „Gilde jetzt abgleichen“ (POST mit CSRF-Token);
  - Aufbau der letzten Antwort von `/profile/user/wow`: nur Feldnamen, Typen und Anzahl, keine Werte und kein Bezug
    zu einem Benutzer (`ResponseShape`, `AccountProfileReport`; Feldnamen, die keine Bezeichner sind, erscheinen
    als `?`);
  - verknüpfte Battle.net-Konten mit Benutzer, Region, Zahl der Charaktere und Zeitpunkten, ohne Konto-ID;
  - alle gespeicherten Charaktere mit Gilde, Benutzer, Nachweis und Main-Kennzeichen.

  Das ACP-Menü entsteht in WoltLab 6.2 über das Ereignis `ItemCollecting` (`AcpMenuItemCollectingListener` des Core).
  Das Paket hängt sich über `lib/bootstrap/de.pf90.lootandorder.roster.php` dort ein, nicht über `acpMenu.xml`.
- **Korrekturen:**
  - Ein Registry-Wert, der erst in derselben Anfrage geschrieben wurde, war beim erneuten Lesen noch `null`. Das
    betraf den Status des Gildenabgleichs und das App-Token: Beim allerersten Abruf hätte das Paket in derselben
    Anfrage ein zweites Token geholt. Ursache im Core 6.2.9: `RegistryHandler::set()` aktualisiert den eigenen Cache
    nicht, solange für das Paket noch kein Eintrag geladen war, und schreibt erst beim Ende der Anfrage. Beide
    Klassen halten den Wert jetzt zusätzlich im Speicher.
  - Eine Quelle ohne Nachnamen überschreibt einen bekannten Nachnamen nicht mehr mit einem Leerwert.
- **Update-Weg:** Die Anweisungen für `0.*` kommen um `acpTemplate` und `cronjob` erweitert. Keine Änderung an den
  Tabellen; vorhandene Konten und Zuordnungen bleiben erhalten (geprüft).
- Paket 24 358 Byte, SHA-256 `8231c1bdfec87979314256d2d30c8cf5dbac1dee52e26cfc0d1da448c1da9c14` (zwei Builds
  byte-gleich).

## Auswertung der Verknüpfung (Testinstanz, 0.1.0, 2026-12-09)

Quelle: Rückmeldung und Bildschirmfoto des Projektverantwortlichen sowie das Fehlerprotokoll der Instanz. Die
Charakternamen stehen nicht im Repository.

| Befund | Beleg |
|---|---|
| Token-Tausch, `https://oauth.battle.net/userinfo` und `/profile/user/wow` (`profile-forever-eu`) funktionieren | Meldung „Battle.net-Konto verknüpft: 6 Charaktere aus 1 Spielkonto übernommen.“; Fehlerprotokoll: nur die zwei Einträge des abgebrochenen ersten Installationsversuchs (12:34 UTC), keiner danach |
| Parser liest die Kontoantwort | 6 Charaktere mit zweiteiligem Namen, Stufe (1–49), Klasse und Volk; alle Klassen und Völker übersetzt, also IDs aus dem statischen Index |
| Rang 0 = Gildenmeister | Angabe des Projektverantwortlichen; Stufe 49, Paladin, Untoter stimmen mit dem Roster-Mitglied Rang 0 aus Phase 2 überein (Fixture `M01`). Von den 6 Charakteren stand in der Phase-2-Abfrage nur dieser im Roster |
| Gildenspalte falsch | Alle 6 zeigten „nicht in der Gilde“, weil 0.1.0 keinen Gildenabgleich hatte; behoben in 0.1.1 |
| Feldaufbau der Antwort | belegt nach „Charaktere neu einlesen“ mit 0.1.1 (13:15:47 UTC): eigenes Feld `surname`, Slug nur im Link `character.href`, kein Realm, zusätzlich `ruleset`, `gender`, `protected_character`; alle vom Parser gelesenen Felder vorhanden, 6/6 übernommen. Einzelheiten: `docs/blizzard-api-forever.md` §4 |

## Tests 0.1.1 (lokal, 2026-12-09)

Lokale Instanz wie bei 0.1.0 (Core 6.2.9, PHP 8.3.6, MariaDB 10.11.14).

| Prüfung | Ergebnis |
|---|---|
| `scripts/build-roster.sh`: XSD 6.2.9 (zusätzlich `cronjob.xsd`), PHP-Syntax | gültig, ohne Fehler |
| `php tests/roster/character-data-test.php` | 28 Prüfungen, 0 Fehler |
| `php tests/roster/response-shape-test.php` (neu: Zusammenführen von Listen, gemischte Typen, keine Werte in der Beschreibung, Schlüssel ohne Bezeichnerform als `?`, Tiefenbegrenzung, Textdarstellung) | 20 Prüfungen, 0 Fehler (eine falsch erwartete Einrückung im Test selbst korrigiert) |
| Sprachvariablen de/en (zusätzlich ACP-Templates und Ergebnisse des Abgleichs) | 85 verwendet, je 90 vorhanden |
| `tests/roster/character-store-test.php` (neu: Gildenabgleich mit Roster-Fixture, zweimaliges Fehlen, unlesbare Antworten, Rückkehr, Nachname; Vorbedingung „keine Fixture-IDs auf der Instanz“) | 36 Prüfungen, 0 Fehler; Datenbank und Registry danach unverändert. Der erste Lauf fand den Registry-Fehler (siehe Korrekturen) |
| Update 0.1.0 → 0.1.1 (0.1.0 aus Commit `1f06469` neu gebaut, byte-gleich `392f7b7a…`) mit vorhandenem Konto und Main-Charakter | ohne Fehler; Konto, Zuordnung und Main erhalten; Cronjob und ACP-Template angelegt; Bootstrap in `lib/bootstrap.php` eingetragen |
| Deinstallation 0.1.1 | Tabellen, Cronjob, ACP-Template, Registry-Einträge und Bootstrap entfernt |
| Darstellung ohne Abgleich (Konto mit 3 Fixture-Charakteren) | Gildenspalte „noch nicht abgeglichen“ (Frontend und ACP); ACP-Übersicht mit Feldaufbau, Konto und Charakteren; keine Skriptfehler |
| Darstellung nach Abgleich mit dem Roster-Fixture | `M01` „Gildenmeister“, übrige „Rang 3“; ACP: 8 Mitglieder, „Abgleich erfolgreich“ |
| ACP-Menü | „Charaktere (Loot & Order)“ unter „Benutzer“, aktiv markiert |
| Knopf „Gilde jetzt abgleichen“ mit Platzhalter-Zugangsdaten | Meldung „Abruf fehlgeschlagen; nichts geändert.“, Status „HTTP 401 for POST https://oauth.battle.net/token“ (Anfrage mit Platzhalterwerten an Blizzard, keine echten Zugangsdaten); GET 404, POST ohne Token 400 |
| Cronjob-Klasse direkt ausgeführt | Status „error“ (Platzhalter), Mitgliederzahl und letzter Erfolg des vorigen Abgleichs bleiben erhalten |

Nicht lokal prüfbar: echter Roster-Abruf über den Cronjob bzw. den Knopf und der Feldaufbau der echten Kontoantwort.
Beides folgt auf der Testinstanz.

CI-Lauf auf `ae6622d` grün und byte-gleich: 24 358 Byte, SHA-256 `8231c1bd…`.

## 0.1.1 auf der Testinstanz (2026-12-09)

Update von 0.1.0 (Paket 18) als `claude_test`, POST-Abstand 20 s, 13:01–13:03 UTC: alle Schritte 200 bis
`step=success`, keine Skriptfehler.

ACP-Übersicht vor und nach einem Klick auf „Gilde jetzt abgleichen“ (Namen bei der Auswertung maskiert, nicht im
Repository):

| | vorher | nachher |
|---|---|---|
| Gildenabgleich | „noch nie“ | „Abgleich erfolgreich“, 8 Mitglieder (wie in Phase 2), 13:04 UTC |
| Verknüpfte Konten | 1 (6 Charaktere) | unverändert |
| Charaktere | 6, alle „noch nicht abgeglichen“ | 13. Der Charakter mit Stufe 49, Paladin, Untoter: **„Gildenmeister“**. Die übrigen 5 verknüpften: „nicht in der Gilde“, wie im Roster. Dazu 7 Gildenmitglieder ohne Benutzer mit „Rang 3“ |
| Letzte Kontoantwort | „noch kein Konto verknüpft oder neu eingelesen“ | unverändert |

Damit zeigt die Seite „Meine Charaktere“ des Projektverantwortlichen den Gildenmeister richtig an: Sie nutzt
dieselbe Spalte wie die ACP-Übersicht.

Neu einlesen durch den Projektverantwortlichen (13:15:47 UTC): Die ACP-Übersicht zeigt „1 Spielkonto, 6 Charaktere,
davon 6 übernommen“ und den Feldaufbau. Damit ist Phase-2-Prüfung 5 vollständig belegt (Auswertung in
`docs/blizzard-api-forever.md` §4). Nachtest der Logik ohne Paketänderung (Archiv unverändert, byte-gleich
`8231c1bd…`):

| Prüfung | Ergebnis |
|---|---|
| `php tests/roster/character-data-test.php` (neu: synthetische Kontoantwort im festgehaltenen Aufbau) | 33 Prüfungen, 0 Fehler |
| Gegenprobe: Parser liest `surname` nicht (Kopie in einem Testverzeichnis) | 2 Prüfungen schlagen fehl, wie erwartet |

Offen:

- Slug der Charaktere aus der Kontoantwort: Wert nicht festgehalten (s. Befund 2 in §4 des Prüfprotokolls).
  Vorschlag für die nächste Paketversion: Die ACP-Übersicht zählt ohne Werte, bei wie vielen Charakteren
  Slug = `lowercase(name-surname)` gilt.
- Ob der stündliche Cronjob läuft, zeigt der Zeitpunkt „Letzter Abruf“ in den folgenden Stunden. WoltLab führt
  Cronjobs nur bei Seitenaufrufen aus.
  **Erledigt** (2026-12-09, siehe „0.1.2 auf der Testinstanz“): Der Cronjob lief um 13:26:24 UTC von selbst.

## Versionshinweise 0.1.0 (2026-12-09)

- **Einstellungen** im ACP unter „Konfiguration › Optionen › Loot & Order“:
  - Tab „Blizzard-API“: Client-ID, Client-Secret, Region (EU/US/KR/TW, Standard EU), Namespace Profil-API (Standard
    `profile-forever-eu`) und Namespace statische Daten (Standard `static-forever-eu`).
  - Tab „Gilde“: Gilden-Slug (Standard `loot-and-order`).
  - Die Beschreibung der Client-ID zeigt die Redirect-URL, die im Blizzard-API-Client eingetragen werden muss.
  - Zugangsdaten kommen nur ins ACP, nicht ins Repository (AGENTS.md).
- **Battle.net-Verknüpfung** (`wcf\action\LootAndOrderBattleNetAction`, URL `index.php?loot-and-order-battle-net/`):
  - Nur für angemeldete Benutzer, kein Login-Ersatz. Ohne Zugangsdaten antwortet die Seite mit 404, wie es die
    Core-Basisklasse vorsieht.
  - Ablauf über die Core-Basisklasse `AbstractOauth2AuthAction` (6.2.9) mit `state`-Prüfung. Scope `openid wow.profile`.
    Die Client-Authentifizierung beim Token-Tausch läuft per HTTP-Basic, wie in Blizzards Dokumentation gezeigt.
  - Gelesen werden die Konto-ID (`https://oauth.battle.net/userinfo`, Feld `sub`) und die Charaktere des Kontos (`/profile/user/wow` im
    eingestellten Profil-Namespace).
  - Gespeichert werden nur die Konto-ID und die Charakterdaten. BattleTag und Benutzer-Token werden nicht gespeichert.
  - Ein Battle.net-Konto gehört höchstens einem Benutzer. Ist es schon mit einem anderen Benutzer verknüpft, erscheint
    die Meldung „bereits mit einem anderen Benutzerkonto verknüpft“.
- **Seite „Meine Charaktere“** im Benutzermenü unter „Benutzerkonto verwalten“
  (`index.php?loot-and-order-character-list/`):
  - Knöpfe „Mit Battle.net verknüpfen“, „Charaktere neu einlesen“ und „Verknüpfung aufheben“. Aufheben geht nur per
    POST mit CSRF-Token.
  - Tabelle mit Name, Stufe, Klasse, Volk, Gilde (Rang) und Nachweis (Battle.net/Offizier).
  - Klassen- und Volksnamen sind Sprachvariablen nach Blizzard-ID (9 Klassen, 10 Völker aus dem statischen Index).
    Unbekannte IDs erscheinen als Zahl.
- **Datenbank** (Database-PIP, `acp/database/install_de.pf90.lootandorder.roster.php`; bei der Deinstallation entfernt):
  - `wcf1_lootandorder_character`: Schlüssel (Region, Blizzard-Charakter-ID).
  - `wcf1_lootandorder_character_to_user`: ein Benutzer je Charakter, Nachweisart, Main-Kennzeichen.
  - `wcf1_lootandorder_battlenet_account`: ein Konto je Benutzer, Konto eindeutig je Region.
  - Fremdschlüssel mit `ON DELETE CASCADE` auf `wcf1_user`: Wird ein Benutzer gelöscht, verschwinden sein Konto und
    seine Zuordnungen.
- **Regeln beim Speichern** (`CharacterStore`, §2.6/§6):
  - Ein Battle.net-Nachweis hat Vorrang vor einer Zuordnung durch Offiziere.
  - Wechselt der Besitzer, wird das Main-Kennzeichen zurückgesetzt.
  - Ein Charakter, der nicht mehr im Konto ist, verliert die Zuordnung.
  - Ein Charakter ohne Gildenrang und ohne Zuordnung wird gelöscht.
- Voraussetzung: WoltLab Suite Core 6.2.9; 7.0.0 Alpha 1 ist ausgeschlossen. Keine Abhängigkeit von Forum, Kalender oder
  den anderen Loot-&-Order-Paketen.
- Paket 15 826 Byte, SHA-256 `392f7b7ad6f6483c567bfaaf8e80fc2bf97f8fa7105a5fdeda2de2cea74c3339` (zwei Builds
  byte-gleich).

## Einrichtung (Projektverantwortlicher)

1. Paket installieren (CI-Artefakt `pakete-<commit>` oder nach dem Merge `releases/roster/<version>/`).
2. Im Blizzard Developer Portal beim API-Client die Redirect-URL aus der Beschreibung der Option „Client-ID“
   eintragen. Für die Testinstanz ist das `https://woltlab.pf90.de/index.php?loot-and-order-battle-net/`.
3. Client-ID und Client-Secret im ACP eintragen (Konfiguration › Optionen › Loot & Order).
4. „Meine Charaktere“ → „Mit Battle.net verknüpfen“.

## Tests 0.1.0 (lokal, 2026-12-09)

Lokale Instanz: WoltLab Suite Core 6.2.9, PHP 8.3.6, MariaDB 10.11.14.

| Prüfung | Ergebnis |
|---|---|
| `scripts/build-roster.sh`: XSD 6.2.9 (package, option, page, userMenu, language de/en) | gültig |
| PHP-Syntax aller Paketdateien | ohne Fehler |
| `php tests/roster/character-data-test.php` (Umwandlung der API-Antworten, bereinigte Fixtures) | 28 Prüfungen, 0 Fehler |
| Sprachvariablen: jede in PHP/Templates/XML verwendete Variable in de und en, gleiche Menge in beiden | 54 verwendet, je 59 vorhanden (5 Optionsbeschreibungen zusätzlich) |
| Reproduzierbarkeit: zwei Builds | byte-gleich |
| Installation über das ACP | ohne Fehler; 3 Tabellen, 6 Optionen, Seite, Benutzermenüpunkt angelegt |
| Deinstallation | Tabellen, Optionen und Sprachvariablen entfernt; Neuinstallation ohne Fehler |
| `tests/roster/character-store-test.php /var/www/wsc` (als `www-data`; Integrationstest in einer Transaktion, die zurückgerollt wird) | 21 Prüfungen, 0 Fehler; Instanz danach unverändert |
| ACP-Seite „Loot & Order“ | 2 Tabs, 6 Felder, Region mit 4 Werten, Redirect-URL in der Beschreibung der Client-ID |
| Gast ruft Verknüpfung bzw. „Meine Charaktere“ auf | 403 |
| Angemeldet, ohne Zugangsdaten: Verknüpfung | 404 (`isEnabled()` der Core-Basisklasse) |
| Angemeldet, mit Platzhalter-Zugangsdaten: Verknüpfung | 302 auf `https://oauth.battle.net/authorize` mit `response_type=code`, `scope=openid wow.profile`, `redirect_uri`, `state` (32 Hex-Zeichen) |
| Rückkehr mit falschem `state` | Core-Meldung „Die Anfrage konnte nicht zugeordnet werden …“ |
| Rückkehr mit `error=access_denied` | Core-Meldung „Da Sie die Berechtigungen verweigert haben …“ |
| „Verknüpfung aufheben“ über das Formular | Konto und Battle.net-Zuordnungen entfernt, Charakter außerhalb der Gilde gelöscht, Gildencharaktere und Offiziers-Zuordnung bleiben |
| POST auf das Aufheben ohne CSRF-Token / GET | 400 / 404 |
| Darstellung „Meine Charaktere“ mit 3 Testcharakteren | Main zuerst, Klassen/Völker übersetzt, unbekannte IDs als Zahl, keine Skriptfehler |

Der Integrationstest zeigt auch, dass MariaDB die Zuweisungen in `INSERT … ON DUPLICATE KEY UPDATE` von links nach
rechts auswertet. Davon hängt das Zurücksetzen von `isMain` und `time` beim Besitzerwechsel ab. Ohne diese Reihenfolge
schlüge die Prüfung „isMain reset on owner change“ fehl.

Hinweis zum Test „falscher `state`“: Wie die Core-Basisklasse prüft die Action den `state` erst nach dem Token-Tausch
(der Code wird so verbraucht). Dabei ging eine Token-Anfrage mit den Platzhalter-Zugangsdaten an `oauth.battle.net`.
Es wurden keine echten Zugangsdaten verwendet.

CI-Lauf auf `634fc52` (Workflow „CI“, Jobs `lint` und `build` grün) baute dasselbe Archiv: 15 826 Byte, SHA-256
`392f7b7ad6f6483c567bfaaf8e80fc2bf97f8fa7105a5fdeda2de2cea74c3339`.

Nicht lokal prüfbar, offen für die Testinstanz:

- echter Token-Tausch;
- Antwort von `https://oauth.battle.net/userinfo`;
- Struktur von `/profile/user/wow` im Namespace `profile-forever-eu` (Phase-2-Prüfung 5).

Der Parser (`CharacterData::fromAccountProfile`) erwartet die Struktur der WoW-Profil-API (`wow_accounts[].characters[]`
mit `id`, `name`, `level`, `playable_class.id`, `playable_race.id`, `faction.type`, Slug aus `character.href`). Für
Forever ist diese Struktur nicht dokumentiert. Liefert die echte Antwort eine andere Struktur, zeigt die Seite
„0 Charaktere übernommen“, und der Parser wird mit der bereinigten Antwort als Fixture angepasst.

## 0.1.0 auf der Testinstanz (2026-12-09)

Installiert als `claude_test` mit `scripts/testenv/install-package.cjs`, POST-Abstand 20 s (`LO_POST_GAP_MS=20000`).

1. **Erster Versuch abgebrochen:**
   - Ablauf: 12:31:08 und 12:31:28 POST 200 (Fortschritt 20 % und 36 %). Um 12:31:48 antwortete der Server auf den
     nächsten Schritt mit **HTTP 503**.
   - Kurz danach antworteten ACP-Seiten mit 502. Die Startseite lieferte um 12:32:15 keine Antwort (Verbindung
     abgebrochen), ab 12:32:51 wieder 200.
   - Zustand danach, nur lesend geprüft: Paket 17 stand in der Paketliste, ohne Installationsdatum. Die Dateien waren
     da, die Tabellen nicht. „Meine Charaktere“ antwortete direkt aufgerufen mit 500 (Abfrage auf
     `wcf1_lootandorder_character` scheiterte). Optionen und Benutzermenüpunkt fehlten. Das übrige Forum lief
     (Startseite 200), und nichts verlinkte auf die Seite.
   - Ursache nicht feststellbar, kein Zugriff auf die Serverprotokolle. Derselbe Schritt lief beim zweiten Versuch mit
     200 durch. Das spricht gegen einen Fehler im Paket und für eine vorübergehende Störung des Servers.
2. **Aufgeräumt:** Paket 17 über das ACP deinstalliert (12:35–12:36, alle Schritte 200). Danach antwortete
   `index.php?loot-and-order-character-list/` mit 404, die Dateien waren also entfernt.
3. **Zweiter Versuch:** 12:37–12:39, alle Schritte 200 bis `step=success`, **Paket 18**, 0.1.0, keine Skriptfehler.

Prüfung danach (als `claude_test`; nur Login-POST, sonst GET; Anfragen an Battle.net/Blizzard im Browser blockiert):

| Prüfung | Ergebnis |
|---|---|
| ACP „Loot & Order“ (Option-Kategorie 101) | 6 Felder; Client-ID und Client-Secret leer |
| Redirect-URL in der Beschreibung der Client-ID | `https://woltlab.pf90.de/index.php?loot-and-order-battle-net/` |
| „Meine Charaktere“ | 200; Hinweise „noch nicht eingerichtet“ und „noch keine Charaktere“; Menüpunkt in der Seitenleiste |
| Verknüpfung ohne Zugangsdaten | 404 |
| Gast: Verknüpfung / „Meine Charaktere“ | 403 / 403 |

Offen (Projektverantwortlicher):

- Redirect-URL im Blizzard-API-Client eintragen.
- Client-ID und Client-Secret im ACP eintragen.
- Einmal „Mit Battle.net verknüpfen“.

Danach wird die Antwort von `/profile/user/wow` ausgewertet (Phase-2-Prüfung 5): Zahl der übernommenen Charaktere
und Struktur, bereinigt als Fixture.
