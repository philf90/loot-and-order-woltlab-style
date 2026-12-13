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

## 3. Vorschlag: Gruppe „Gildenmitglied“ (offen, Entscheidung des Inhabers)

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

## 5. Offene Entscheidungen

1. Gruppe „Gildenmitglied“ wie in §3 anlegen (zuerst Test)?
2. Stufe 1 (A) einrichten, Stufe 2 (C) planen?
3. Zählt die Offiziers-Zuordnung ohne Battle.net als Nachweis (heute zählt die Trophäe beide Wege)?
4. „Testgruppe Raid (QS)“ auf dem Testsystem löschen?
5. Die 18 abweichenden ACP-Optionen ohne Gruppenrechte in einem eigenen Schritt angleichen?
