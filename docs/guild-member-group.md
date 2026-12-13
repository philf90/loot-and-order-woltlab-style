# Gruppe für Gildenmitglieder: Rechtevergleich, Vorschlag, Zuweisung

Stand: **2026-12-13**. Auftrag des Inhabers (2026-12-13): (1) Gruppenrechte des Live-Systems holen und mit dem
Testsystem vergleichen, (2) Testsystem bei Unterschieden anpassen, (3) Vorschlag für eine neue Gruppe für
Gildenmitglieder auf Basis von „Registrierte Benutzer“, (4) Vorschläge zur automatischen Zuweisung unter Bewertung aller
vorhandenen Mittel, (5) Ergebnis als Artefakt. Gehört zum offenen Punkt O2 (`docs/guild-plugins-open-items.md`).

Kennzeichnung: **geprüft** = selbst belegt (ACP-Abzug, Core-Quelltext 6.2.9 Commit `a0c961b3`, Projektquelltext),
**offen** = nicht geprüft oder nicht entschieden.

## 1. Vergleich Live ↔ Test (geprüft, nur lesend)

Werkzeug: `scripts/testenv/dump-group-permissions.cjs` (neu). Liest je Gruppe alle Felder von „Benutzergruppe
bearbeiten“, die Gruppenrechte (ACL) aller Foren sowie der Artikel-, Kalender- und Medien-Kategorien, die Paketliste
und die automatischen Gruppenzuweisungen. Zuordnung über Namen (IDs weichen ab, z. B. „Offizier“ Live 6, Test 7).

| Lauf | System | Konto | POST außer Anmeldung |
|---|---|---|---|
| 08:27–08:42 UTC | Live `https://lootandorder.de` | `lao_bot` | nur Hintergrund-Anfragen des Core (`ajax-proxy`, Aktion `ACLOptionAction::loadAll`, liest nur `ACLHandler::getPermissions`; auf dem Testsystem mitgeschnitten) beim Öffnen der Berechtigungsreiter, 20 s Abstand; nichts gespeichert |
| 08:51 UTC | Live, `--no-acl` (nach Korrektur des Skripts, s. u.) | `lao_bot` | keine |
| 07:59–08:50 UTC | Test `https://woltlab.pf90.de` | `claude_test` | wie oben |

Ergebnis vor der Angleichung:

| Bereich | Live | Test | Befund |
|---|---|---|---|
| Pakete | 15 | 15 | gleich (Name und Version) |
| Gruppen | 6 | 7 | Test zusätzlich „Testgruppe Raid (QS)“ (0 Mitglieder) |
| Gruppen-Stammdaten (Name, Beschreibung, Priorität, Online-Markierung, Teamseite, Erwähnung, 2FA) | – | – | gleich |
| Gruppenrechte | 253 je Gruppe (Gäste 66) | 251 (Gäste 65) | 2 Rechte nur auf Live sichtbar; 3 Werte abweichend (Tabelle §2) |
| Foren-ACL | 19 Foren | 31 Foren (19 gleichnamig, 12 Testforen) | 5 Foren abweichend |
| Artikel-/Kalender-/Medien-Kategorien | 6 / 1 / 0 | 6 / 1 / 0 | gleich, keine Gruppeneinträge |
| Automatische Gruppenzuweisungen | 0 | 0 | gleich |

Ursache der 2 nur auf Live sichtbaren Rechte (`mod.board.canMarkAsDoneThread`, `user.board.canMarkAsDoneOwnThread`):
ACP-Option `wbb_module_thread_marking_as_done` („Themen als erledigt markieren“) Live 1, Test 0. Gefunden mit einem
Abgleich aller 295 ACP-Optionen beider Systeme (nur lesend, Werte nur als SHA-256 verglichen, nicht ausgegeben).
Dabei weichen 18 weitere Optionen ab, die keine Gruppenrechte sind (nicht angeglichen, §2).

Korrektur am Skript während der Arbeit: „Zugängliche Benutzergruppen“ der Administratorengruppe besteht aus gesperrten
Kästchen plus versteckten Feldern; die erste Fassung las nur den letzten versteckten Wert (Live „3“, Test „6“). Nach
der Korrektur: auf beiden Systemen alle Gruppen (Test zusätzlich die Testgruppe). Gruppen-IDs werden im Vergleich in
Namen übersetzt.

Lesart (geprüft, `UserGroupOptionHandler::readData`): Hat eine Gruppe für ein Recht keinen eigenen Wert, zeigt das ACP
den Wert von „Jeder“. Verglichen wurde, was das ACP anzeigt.

## 2. Angleichung des Testsystems (2026-12-13)

Nur Testsystem, Konto `claude_test`, `LO_POST_GAP_MS=20000`. Jede Änderung nach dem Speichern neu geladen und
nachgelesen.

| Zeit (UTC) | Werkzeug | Änderung | Nachweis |
|---|---|---|---|
| 08:52 | `set-acp-option.cjs` (neu) | `wbb_module_thread_marking_as_done` 0 → 1 (Optionsseite 80) | nachgelesen 1; die übrigen 36 Felder der Seite unverändert (SHA-256) |
| 08:53 | `set-group-options.cjs` (neu) | „Jeder“: `user.board.canMarkAsDoneOwnThread` 0 → 1 | nachgelesen; 263 Felder, keine unerwartete Änderung |
| 08:54 | `set-group-options.cjs` | „Offizier“: `mod.board.canMarkAsDoneThread` 0 → 1; `user.board.canMarkAsDoneOwnThread` zeigte nach der Änderung an „Jeder“ bereits 1 (kein eigener Wert, Anzeige von „Jeder“) und ist jetzt als eigener Wert gespeichert | nachgelesen; 266 Felder, keine unerwartete Änderung |
| 08:55–09:17 | `update-guild-board-acl.cjs` mit den Live-ACL der 19 Gildenforen als Vorgabe | Vorstellungen, Gildenleben, Taverne: Gäste alle 19 Rechte „Nein“; Abwesenheiten: Gäste nur „Forum betreten“ Nein (vorher zusätzlich „Forum sehen“); Offiziersbereich: zusätzlich Gäste „Forum sehen“ Nein; 14 Foren unverändert | Skript liest jedes geänderte Forum nach dem Speichern zurück |
| 08:54 | Abzug `--no-acl` | Gruppenrechte aller 6 gemeinsamen Gruppen | 253/253 je Gruppe, 0 Abweichungen |
| 09:19–09:40 | Abzug komplett (`dump-group-permissions.cjs`) | – | Vergleich mit Live: Pakete, Gruppen-Stammdaten, 253 Rechte je Gruppe, Foren-ACL der 19 Foren, 7 Kategorien: **0 Abweichungen**. Übrig nur Testdaten: „Testgruppe Raid (QS)“ (deshalb auch ein Eintrag mehr in „Zugängliche Benutzergruppen“ der Administratoren) und 12 Testforen ohne Gruppeneinträge |

Bewusst nicht angeglichen (Entscheidung offen): „Testgruppe Raid (QS)“ (nur Test, Beschreibung „Kann nach der
Abnahme gelöscht werden“); die 12 Testforen; 18 weitere ACP-Optionen ohne Gruppenrechte (`module_smiley`,
`show_version_number`, `external_link_target_blank`, `url_omit_index_php`, `cookie_prefix`, `mail_from_name`,
`password_min_score`, `signature_secret`, `captcha_type`, `recaptcha_publickey_v3`, `recaptcha_privatekey_v3`,
`share_buttons_providers`, `message_force_secure_images`, `message_sidebar_user_options`,
`article_show_about_author`, `lootandorder_client_id`, `lootandorder_client_secret`, ein Feld von
`lootandorder_guild_rank_names`).

## 3. Vorschlag: Gruppe „Gildenmitglied“ (entschieden 2026-12-13, auf dem Testsystem angelegt)

Anlage über ACP → „Registrierte Benutzer“ bearbeiten → „Kopieren“ (`UserGroupCopyAction` → `CopyUserGroup`, geprüft):
Mitglieder **nein**, Berechtigungen **ja** (alle Werte 1:1), Objekt-Berechtigungen **ja** (alle Einträge in
`wcf1_acl_option_to_group` 1:1, danach Cache geleert). Der Core macht aus dem Gruppentyp „Registrierte“ den Typ
„Sonstige“ und nennt die Kopie „Registrierte Benutzer (2)“; danach umbenennen.

| Einstellung | Vorschlag |
|---|---|
| Name | Gildenmitglied (Einzahl wie „Offizier“) |
| Beschreibung | Mitglieder der Gilde Loot & Order mit mindestens einem nachgewiesenen Charakter im Gildenroster. |
| Priorität | 50 (Registrierte 10, Offizier/Moderatoren 100, Administratoren 1000). Der Core nutzt sie für Teamseite, Legende der Online-Markierung und die Wahl des Benutzerrangs (geprüft: `TeamPage`, `UsersOnlineList`, `UserProfileAction`) |
| Teamseite, Erwähnung, 2FA-Pflicht | Nein (wie „Registrierte Benutzer“) |
| Online-Markierung | `%s` |
| Rechte | wie „Registrierte Benutzer“: 71 von 217 Ja/Nein-Rechten Ja, kein `admin.*`/`mod.*`; Roster sehen Ja, „Zuletzt online“ Nein, bewerben Ja, Bewerbungen verwalten Nein, Charaktere zuordnen Nein |
| Foren-ACL (Kopie) | „Ankündigungen“: Themen starten Nein; „Gildeninfo & Regeln“: Themen starten, Antworten, auf eigene Themen antworten Nein |

Wichtig: Mit gleichen Rechten wie „Registrierte Benutzer“ ändert die Gruppe für niemanden etwas. Gruppenrechte werden
zugunsten von „Ja“ verrechnet, nur „Nie“ setzt sich durch (geprüft: `BooleanUserGroupOptionType::merge`). Ein Bereich
nur für Mitglieder entsteht, indem „Registrierte Benutzer“ dort „Nein“ bekommt und „Gildenmitglied“, „Offizier“,
„Administratoren“ „Ja“ (Forenregel in `docs/guild-forum-structure.md`). Gäste gehören im Core immer auch zu „Jeder“
(`User::getGroupIDs`); wegen „Jeder“ = Ja sehen Gäste das Roster, laut `docs/roster-package.md` gewollt.

## 4. Automatische Zuweisung: Bewertung (geprüft, Empfehlung offen)

Mitgliedschaft technisch: mindestens ein Eintrag in `wcf1_lootandorder_character_to_user`, dessen Charakter beim
letzten Roster-Abruf in der Gilde war (`guildRank IS NOT NULL`; `TrophyConditionSql::GUILD_CHARACTERS`). Zuordnung per
Battle.net-Verknüpfung oder durch Offiziere im ACP. Fehlt ein Charakter in zwei Abrufen in Folge, wird der Rang
entfernt, Offiziers-Zuordnungen enden (`CharacterStore::applyGuildRoster`). Roster-Abruf `@hourly` (zufällige Minute).

Core: `UserGroupAssignmentCronjob` (`*/10 * * * *`, höchstens 1000 je Lauf) und `UserGroupAssignmentHandler::checkUsers`
(bei Registrierung, Profiländerung, Aktivitätspunkten u. a.) fügen nur hinzu (`deleteOldGroups => false`), entfernen
nie. Bedingungen der Zuweisung: Benutzername, E-Mail, Benutzergruppe, Sprache, Registrierungsdatum, Avatar, Signatur,
Titelbild, Status, Aktivitätspunkte, erhaltene Likes, Profilfelder, **Trophäen**, Trophäenpunkte. Formular braucht
`admin.user.canManageGroupAssignment` (Live: nur Administratoren).

| Weg | Hinzufügen | Entfernen | Aufwand | Bewertung |
|---|---|---|---|---|
| A Core-Zuweisung, Bedingung „Trophäen“: „Unter dem Banner“ (Roster-Bedingung „mind. 1 Gildencharakter“, wird entzogen) | automatisch, bis ca. 75 min (Roster 60 + Trophäen-Cronjob 5 + Zuweisung 10) | nein | kein Code | **Sofortlösung**; hängt an der Trophäe |
| A+ Benutzer-Massenbearbeitung: Bedingungen „Benutzergruppe“ + „Trophäen: nicht ‚Unter dem Banner‘“, Aktion „Aus Benutzergruppen entfernen“ | – | per Klick | kein Code | Ergänzung zu A; braucht `admin.user.canEditUser` (Live: nur Administratoren) |
| B Roster-Bedingungen zusätzlich für `com.woltlab.wcf.condition.userGroupAssignment` (und `…userSearch`) anmelden | automatisch, bis ca. 70 min | nein | klein (objectType.xml; Klassen erfüllen `IUserCondition`; Sprachschlüssel `wcf.user.condition.conditionGroup.lootAndOrder` vorhanden) | ohne Trophäen-Abhängigkeit, Entfernen bleibt offen |
| C Roster-Abgleich einer konfigurierbaren Gruppe (O2) | automatisch | automatisch | mittel (Option, Abgleich nach Roster-Abruf und bei Verknüpfen/Trennen/Zuordnen, `addToGroups`/`removeFromGroups`, Tests) | **Dauerlösung** |
| D Moderierte Benutzergruppe (`com.woltlab.wcf.moderatedUserGroup` installiert) | auf Antrag, Gruppenleiter | durch Gruppenleiter | kein Code | nur für Ausnahmen |
| E Bewerbungs-Paket bei Übernahme | nur neue Bewerber | nein | klein | widerspricht E15, nicht empfohlen |
| F Profilfeld als Bedingung | Selbstangabe | nein | kein Code | nicht nachgewiesen, nicht empfohlen |
| G Gamification-Plugin | – | – | – | kennt keine Gildendaten (Quelltext nicht eingesehen) |
| H Manuell im ACP | manuell | manuell | kein Code | braucht `admin.user.canEditUser`, Offizier hat es nicht |

Empfehlung: Stufe 1 = A (+ A+ bei Austritten), zuerst auf dem Testsystem; Stufe 2 = C als Roster-Version mit Plan und
Freigabe, danach A deaktivieren.

## 5. Entscheidungen des Inhabers (2026-12-13)

„Zu 1: Gruppe soll Gildenmitglied heißen / Zu 2: Weg C soll implementiert werden / Zu 3: ja, dann ist es identisch zu
heute / Zu 4: ja, löschen / Zu 5: Nein, nicht angleichen“.

| Nr. | Frage | Entscheidung | Stand |
|---|---|---|---|
| 1 | Gruppe wie in §3 anlegen | ja, Name „Gildenmitglied“ | Testsystem: angelegt 10:22–10:23 UTC (ID 8) mit `scripts/testenv/create-guild-member-group.cjs`, `LO_POST_GAP_MS=20000`; Nachweis §6. Zielseite: angelegt 11:14–11:15 UTC (ID 7); Nachweis §7 |
| 2 | Weg | **C** (Roster-Abgleich mit Entfernen), statt Stufe 1 (A) | Roster 0.15.0 gebaut und lokal getestet (`docs/roster-0.15.0-plan.md`, `docs/roster-package.md` „Versionshinweise 0.15.0“, „Tests 0.15.0“); Testinstanz und Zielseite: installiert, Option auf „Gildenmitglied“, je 1 Mitglied = 1 Inhaber der Trophäe (2026-12-13) |
| 3 | Offiziers-Zuordnung ohne Battle.net zählt | ja, identisch zur Trophäe „Unter dem Banner“ | umgesetzt: dieselbe SQL-Bedingung (`TrophyConditionSql::GUILD_CHARACTERS`), im Test gegen die Trophäen-Menge verglichen |
| 4 | „Testgruppe Raid (QS)“ löschen | ja | Testsystem: gelöscht 10:23:54 UTC mit `scripts/testenv/delete-user-group.cjs` (vorher 0 Mitglieder laut Gruppenliste, laut Abschlussabgleich in keiner ACL); Gruppenliste danach ohne ID 6 |
| 5 | 18 ACP-Optionen ohne Gruppenrechte angleichen | nein | unverändert |

Folge aus Entscheidung 2: Die Gruppe gehört dem Paket. Wer keinen Gildencharakter (mehr) zugeordnet hat, wird
entfernt, auch wenn er von Hand eingetragen wurde (§4 Weg C). Ausnahmen von Hand bräuchten eine zweite Gruppe.

## 6. Nachweis Testsystem: Kopie gleich „Registrierte Benutzer“

Abzug mit `dump-group-permissions.cjs` (Testsystem, 10:26–10:47 UTC, Konto `claude_test`, `LO_POST_GAP_MS=20000`; 70
Nicht-GET-Anfragen, alle POST: Anmeldung und lesendes `ajax-proxy` der ACL), verglichen mit dem Abschlussabzug aus §2:

| Prüfung | Ergebnis |
|---|---|
| Gruppenliste | 7 Gruppen: „Gildenmitglied“ (ID 8, 0 Mitglieder, Priorität 50) neu, „Testgruppe Raid (QS)“ (ID 6) entfernt |
| Gruppenrechte „Gildenmitglied“ ↔ „Registrierte Benutzer“ | 253/253 gleich, 0 Abweichungen; 71 × Ja, kein `admin.*`/`mod.*`-Recht gewährt |
| Grunddaten | Name, Beschreibung (§3), Priorität 50, Online-Markierung `%s`, Teamseite, Erwähnung und 2FA-Pflicht Nein (bei „Registrierte Benutzer“ zeigt das ACP diese drei Felder nicht) |
| Foren- und Kategorie-ACL | Einträge für eine der beiden Gruppen an 2 Foren („Ankündigungen“, „Gildeninfo & Regeln“), dort gleich; Kategorien ohne Einträge |
| Übrige Gruppen | unverändert bis auf „Zugängliche Benutzergruppen“ der Administratoren (`1,2,3,4,5,6,7` → `1,2,3,4,5,7,8`, vom Core beim Anlegen und Löschen nachgeführt); ACL aller 31 Foren und 7 Kategorien für die übrigen Gruppen unverändert |

## 7. Nachweis Zielseite: Kopie gleich „Registrierte Benutzer“, Foren-ACL seitdem geändert

Abzug mit `dump-group-permissions.cjs` (Zielseite, 12:22–12:37 UTC, Konto `lao_bot`, `LO_POST_GAP_MS=20000`, Freigabe
„Ja“ des Inhabers; 46 Nicht-GET-Anfragen, alle POST: Anmeldung und lesendes `ajax-proxy` der ACL), verglichen mit
den Abzügen vom Morgen (Gruppenrechte 08:51 UTC ohne ACL, Foren-ACL 08:27 und 08:54 UTC):

| Prüfung | Ergebnis |
|---|---|
| Gruppenliste | 7 Gruppen; „Gildenmitglied“ (ID 7, 1 Mitglied, Priorität 50) neu; Mitgliederzahlen der übrigen unverändert |
| Gruppenrechte „Gildenmitglied“ ↔ „Registrierte Benutzer“ | 253/253 gleich, 0 Abweichungen; 71 × Ja, kein `admin.*`/`mod.*`-Recht gewährt |
| Übrige Gruppen | Gruppenrechte unverändert bis auf „Zugängliche Benutzergruppen“ der Administratoren (`1,2,3,4,5,6` → `1,2,3,4,5,6,7`, vom Core beim Anlegen nachgeführt: `UserGroupEditor::updateAccessibleGroups`); automatische Zuweisungen 0; Pakete 15, geändert nur Paket 13 (Roster 0.15.0) |
| Foren-ACL „Ankündigungen“ (4), „Gildeninfo & Regeln“ (5) | Einträge beider Gruppen gleich (wie kopiert) |
| Foren-ACL „Offiziersbereich“ (19) | **neu** bei beiden Gruppen: „Forum sehen“ Nein. Morgens nicht vorhanden; bei „Gildenmitglied“ vorhanden, also vor dem Kopieren (11:15 UTC) gesetzt |
| Foren-ACL „Gildenleben“ (9), „Taverne“ (15) | **neu** nur bei „Registrierte Benutzer“: „Forum sehen“ Nein; bei „Gildenmitglied“ kein Eintrag, also nach dem Kopieren gesetzt |
| Kategorien | ohne Gruppeneinträge |

Diese drei ACL-Änderungen stammen nicht aus Skripten dieser Arbeitssitzung (gegen die Zielseite liefen nur
Abzüge, `create-guild-member-group.cjs`, die Paketinstallation und `set-guild-member-group.cjs`; keines schreibt
Foren-ACL). Wie WoltLab Suite Forum ein „Nein“ der einen Gruppe mit fehlendem Eintrag der anderen für ein Mitglied
beider Gruppen verrechnet, ist hier nicht am Quelltext geprüft (Forum-Quelltext liegt nicht vor). Offen beim
Inhaber: Absicht der Änderungen; falls „Gildenleben“ und „Taverne“ nur für Gildenmitglieder sein sollen, ausdrücklich
„Gildenmitglied: Forum sehen = Ja“ setzen und mit einem Mitglieds- und einem Nicht-Mitglieds-Konto gegenprüfen
(auch Direktaufruf der Forum-Adresse, da „Forum betreten“ ein eigenes Recht ist).

**Rückmeldung des Inhabers:** Die drei Einträge hat er selbst gesetzt; „Gildenleben“ und „Taverne“ sollen nur für
Gildenmitglieder sichtbar sein.

Prüfung danach (Zielseite, nur lesend, 2 POST: Anmeldung und `background-queue-perform` des Core):

- Verrechnung im Core (`CategoryPermissionHandler::getPermissions`, WSC 6.2.9 Zeilen 37–65, und
  `Category::getPermission` Zeilen 212–236): Über alle Gruppen des Benutzers werden nur **vorhandene** Einträge
  per ODER verknüpft; eine Gruppe ohne Eintrag trägt nichts bei; das allgemeine Recht greift nur, wenn keine Gruppe
  einen Eintrag hat. Für Foren (WoltLab Suite Forum) liegt der Quelltext nicht vor; das Verhalten wurde deshalb
  beobachtet:
- Gast: Forenübersicht verlinkt Foren 3, 4, 5, 7, 8; Foren 9, 15, 19 → HTTP 403.
- `lao_bot` (ausdrücklich nur Gruppe 4 Administratoren, also 1, 3, 4; nicht in „Gildenmitglied“): Übersicht
  verlinkt 3–8, 19–21, nicht 9 und 15; Direktaufruf 9, 15 und deren Unterforen 10, 14, 16, 18 → HTTP 403;
  19 → 200. „Forum sehen“ = Nein bei „Registrierte Benutzer“ sperrt damit auch den Direktaufruf, und
  „Administratoren“ ohne Eintrag hebt es nicht auf.
- Folgerung (nicht am Mitgliedskonto geprüft): Das Gildenmitglied steht ebenfalls in „Registrierte Benutzer“; da
  „Gildenmitglied“ an 9 und 15 keinen Eintrag hat, sieht es die beiden Foren derzeit sehr wahrscheinlich ebenfalls
  nicht. Abhilfe: an Forum 9 und 15 für „Gildenmitglied“ „Forum sehen“ = Ja (Unterforen erben).

**Nach der Korrektur durch den Inhaber** (Zielseite, 12:58–13:00 UTC, nur lesend; Nicht-GET: Anmeldung,
`background-queue-perform`, lesendes `ajax-proxy` der ACL):

| Forum | „Registrierte Benutzer“ | „Gildenmitglied“ |
|---|---|---|
| Gildenleben (9) | Forum sehen Nein, Forum betreten Nein | Forum sehen Ja, Forum betreten Ja |
| Taverne (15) | Forum sehen Nein | Forum sehen Ja, Forum betreten Ja |

Je Forum 3 Gruppen mit Einträgen (zusätzlich „Gäste“), keine Einträge einzelner Benutzer. Zugriff: Gast auf
9, 10, 14, 15, 16, 19 → 403; `lao_bot` (nicht Mitglied) Übersicht 3–8, 19–21, Direktaufruf 9, 10, 14, 15, 16 → 403,
19 → 200. Sicht eines Gildenmitglieds nicht von hier prüfbar (kein Mitgliedskonto).

**Test mit Testkonto des Inhabers (13:09–13:24 UTC, nur lesend; Nicht-GET: Anmeldung, `background-queue-perform`):**
Das Konto (Benutzer-ID 3, vom Inhaber angelegt, aktiviert, nicht gesperrt) war um 13:09:56 ausdrücklich in
„Gildenmitglied“. Der stündliche Roster-Abgleich (Cronjob „Gleicht die Gildenzugehörigkeit …“, Lauf 13:12:22 UTC,
nächster 14:11 UTC) hat es entfernt – wie in Entscheidung 2 (Weg C, mit Entfernen) vorgesehen, da dem Konto kein
Gildencharakter zugeordnet ist. ACP-Übersicht danach: „1 Mitglied (hinzugefügt 0, entfernt 1)“; das echte Mitglied
blieb in der Gruppe. Der Forentest lief 13:10–13:19 und damit überwiegend **nach** dem Entfernen; er belegt die Sicht
eines registrierten Nicht-Mitglieds, nicht die eines Gildenmitglieds:

- Forenübersicht 3–8; Gildenleben, Taverne, Offiziersbereich und alle Unterforen (9–21) → 403.
- „Ankündigungen“ (4) und „Vorstellungen“ (6) zeigen die normale Forenseite mit „Es ist kein Thema in diesem Forum
  vorhanden.“, aber mit HTTP-Status 404 (auch für Gäste bzw. Admin; leere Foren). Für Besucher unauffällig.
- Kalender: `/calendar/upcoming-event-list/` (Menü „Anstehende Termine“) und `/calendar/event-participation-list/`
  (Menü „Teilnahme“) → echte 404 „Seite nicht gefunden“, für Gast und angemeldet; dieselben Seiten über
  `/calendar/index.php?upcoming-event-list/` → 200. `/forum/…` und Seiten im Hauptverzeichnis funktionieren mit
  umgeschriebenen Adressen. Die URL-Umschreibung greift also im Verzeichnis `/calendar/` nicht (Testinstanz ohne
  Umschreibung: Menü verlinkt `index.php?…`). Seit wann, ist nicht bekannt.

Für einen gültigen Mitgliedstest muss das Konto unmittelbar vorher wieder in die Gruppe und der Test vor dem
nächsten Abgleich (Minute 11 jeder Stunde UTC) abgeschlossen sein; Mitgliedschaft vor und nach dem Test prüfen.

**Mitgliedstest, gültig (13:32:06–13:41:28 UTC, nur lesend; Nicht-GET: Anmeldung, `background-queue-perform`):**
Der Inhaber hat das Testkonto wieder in „Gildenmitglied“ aufgenommen; Mitgliedschaft geprüft um 13:32:06, 13:40:57
und 13:41:36 UTC (jeweils Gruppe 7). Ergebnis als Gildenmitglied:

- Forenübersicht 3–18 (zusätzlich zum Nicht-Mitglied: Gildenleben, Taverne und alle Unterforen); Offiziersbereich
  19–21 → 403.
- Gildenleben (9) und Taverne (15) → 200; Unterforen 10–14 und 16–18 zeigen die Forenseite („Es ist kein Thema in
  diesem Forum vorhanden.“, Status 404 wie bei jedem leeren Forum) **mit** Schaltfläche „Neues Thema“.
- „Ankündigungen“ (4), „Gildeninfo & Regeln“ (5): keine Schaltfläche „Neues Thema“ (ACL „Thema erstellen“ Nein, wie
  vorgesehen); „Vorstellungen“ (6): mit Schaltfläche.
- Kalender nach Korrektur der Umschreibregeln durch den Inhaber: „Anstehende Termine“ und „Teilnahme“ → 200.
- Alle übrigen Menüseiten → 200.

**Automatische Entfernung und Sicht danach (14:12–14:30 UTC, nur lesend):** Der für 14:11 UTC fällige Roster-Abgleich
lief erst um 14:24:39 UTC, ausgelöst durch den ersten Seitenaufruf danach (WoltLab führt fällige Cronjobs bei
Besuchen aus; zwischen 13:40:29 und 14:24:39 lief kein Cronjob). Mitgliedschaft des Testkontos: Gruppe 7 bei jeder
Prüfung 14:12:35–14:23:22, ohne Gruppe 7 ab 14:25:32; ACP-Übersicht „1 Mitglied (hinzugefügt 0, entfernt 1)“.
Test als registriertes Nicht-Mitglied 14:25:32–14:30:15 UTC (danach weiterhin ohne Gruppe 7):

- Forenübersicht 3–8; Gildenleben, Taverne und alle Unterforen (9–18) sowie Offiziersbereich (19–21) → 403.
- Willkommen, Gildeninfo & Regeln, Bewerbungen → 200 ohne „Neues Thema“; Ankündigungen, Vorstellungen: leere
  Forenseite (Status 404).
- Alle 15 Menüseiten → 200, Kalender eingeschlossen.

Damit ist der Ablauf Mitglied → automatische Entfernung → Nicht-Mitglied auf der Zielseite belegt.
