# Diskussionsthemen für Artikel und Kategorie „News“

Stand: 2026-12-27, Testinstanz fertig und geprüft, **Zielseite noch nicht umgestellt**. Beide Instanzen melden Core und
Forum 6.2.10. Den Forum-Quelltext haben wir nicht eingesehen; Aussagen zum Forum stammen aus dem ACP und der Beobachtung.

## Aufbau

| Baustein | Einstellung |
|---|---|
| Forum „Guides & Hilfe“ | unter „Willkommen bei Loot & Order“; „Kann Themen starten“: Registrierte Benutzer und Gildenmitglied Nein, Offizier und Administratoren Ja (wie „Ankündigungen“). Grund: Artikel sind öffentlich, die Foren unter „Gildenleben“ nicht |
| Artikel-Kategorie „News“ | oberste Ebene, an erster Stelle |
| ACP → Optionen → CMS → Artikel → Diskussionsthema | „Einheitliches Forum für alle Kategorien verwenden“ = Nein (`wbb_article_thread_single_board`) |
| Feld „Forum“ je Artikel-Kategorie | News → „Ankündigungen“; Hilfe, Guides, Einsteiger, Klassen, Dungeons & Raids, Berufe → „Guides & Hilfe“ |
| Bestehende Artikel | „Anzeigen aktualisieren“ → „Diskussions-Themen für Artikel aktualisieren“ (`wbb\system\worker\ArticleThreadsRebuildDataWorker`) |

```sh
export LO_POST_GAP_MS=20000   # dazu WSC_ADMIN_USER, WSC_ADMIN_PASSWORD
node scripts/testenv/create-guild-boards.cjs <baseUrl>            # legt nur fehlende Foren an
node scripts/testenv/create-article-categories.cjs <baseUrl>      # legt nur fehlende Kategorien an
node scripts/testenv/set-acp-option.cjs <baseUrl> wbb_article_thread_single_board 0
LO_DRY_RUN=1 node scripts/testenv/article-threads.cjs <baseUrl> boards   # Probelauf
node scripts/testenv/article-threads.cjs <baseUrl> boards
node scripts/testenv/article-threads.cjs <baseUrl> rebuild
```

`update-guild-board-acl.cjs` hier nicht verwenden: Es gleicht alle Foren an die Vorgabe an und würde auf der Zielseite
dort eingestellte Rechte entfernen, die nicht in der Vorgabe stehen.

## Testinstanz (2026-12-27)

Freigabe des Inhabers: „Ja“ auf die Frage, das Forum „Guides & Hilfe“ und die Kategorie „News“ anzulegen, die
Diskussionsthemen einzustellen und den Nachhol-Lauf zu starten. Konto `claude_test`, 20 s Abstand, Zeiten in UTC.

| Zeit | Was | Ergebnis |
|---|---|---|
| 10:54–10:58 | Forum | ID 33 unter 13 |
| 10:58–11:00 | Kategorie „News“ | ID 19, vor „Hilfe“ |
| 11:01 | Option auf Nein | nachgelesen; 18 übrige Felder der Seite unverändert |
| 11:03–11:10 | Forum je Kategorie | 7 von 7 gesetzt und zurückgelesen |
| 11:10–11:11 | Nachhol-Lauf | 100 %; Themen 12–16 zu den Artikeln 2–6 |
| 11:12 | zweiter Nachhol-Lauf | weiter genau 5 Themen, keine Dubletten |

Befunde:

- **Datum und Autor:** Jedes Thema trägt Titel, Autor und Zeitpunkt seines Artikels. Die Themen erscheinen in „Letzte
  Aktivitäten“ zum Artikeldatum, nicht als neu.
- **Artikel unverändert:** Titel, Kategorie, Zeitpunkt, Status, Kommentar-Häkchen, Autor und Teaserlänge vorher und
  nachher gleich (5 von 5).
- **Artikelseite:** „0 Antworten“ statt „0 Kommentare“, Kasten „Über den Artikel diskutieren“ (am Telefon unter dem
  Artikel). Angemeldete sehen unter dem Artikel „Antworten“ mit Antwortfeld; der Kommentarbereich entfällt.
- **Gast:** Forum 33 und die geprüften Themen 12, 13 und 16 HTTP 200, kein „Thema erstellen“; Artikel 6 und Thema 16 bei
  1440 px und auf dem iPhone 13 ohne seitliches Scrollen; keine Skriptfehler.
- **Kosmetisch:** Der Startbeitrag zeigt den Teaser zweimal (Artikelkarte und Zitat). Das ist der Standardtext der
  Sprachvariable `wbb.thread.articleThread.message`, im ACP änderbar.

Nicht geprüft: neuer Artikel in „News“ (Thema in „Ankündigungen“), Artikel ohne Kommentar-Häkchen, Sicht als Mitglied und
Offizier, Abschicken einer Antwort, Benachrichtigungen an Abonnenten.

## Zielseite (nur gelesen, 2026-12-25)

- Option auf Ja ohne Forum und Kategorien, also keine Diskussionsthemen. 5 Artikel, alle mit 0 Kommentaren.
- „Gildenleben“: „Registrierte Benutzer“ Nein, nur „Gildenmitglied“ Ja. Offiziere und Administratoren ohne diese Gruppe
  sind nach der Verrechnung in `docs/guild-forum-structure.md` ausgesperrt (nicht mit einem Konto geprüft).
- Artikelrechte haben nur Administratoren. Für News durch Offiziere (Entscheidung offen):
  `admin.content.article.canManageOwnArticles`, `admin.content.cms.canUseMedia`, für Uploads
  `admin.content.cms.canManageMedia`.
