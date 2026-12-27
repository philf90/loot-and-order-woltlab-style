# Diskussionsthemen für Artikel und Kategorie „News“

Stand: 2026-12-27, auf Testinstanz und Zielseite eingerichtet. Beide Instanzen melden Core und
Forum 6.2.10. Den Forum-Quelltext haben wir nicht eingesehen; Aussagen zum Forum stammen aus dem ACP und der Beobachtung.

## Aufbau

| Baustein | Einstellung |
|---|---|
| Forum „Guides & Hilfe“ | unter „Willkommen bei Loot & Order“; „Kann Themen starten“: Registrierte Benutzer und Gildenmitglied Nein, Offizier und Administratoren Ja (wie „Ankündigungen“). Grund: Artikel sind öffentlich, die Foren unter „Gildenleben“ nicht |
| Artikel-Kategorie „News“ | oberste Ebene, an erster Stelle |
| ACP → Optionen → CMS → Artikel → Diskussionsthema | „Einheitliches Forum für alle Kategorien verwenden“ = Nein (`wbb_article_thread_single_board`) |
| Feld „Forum“ je Artikel-Kategorie | News → „Ankündigungen“; Hilfe, Guides, Einsteiger, Klassen, Dungeons & Raids, Berufe → „Guides & Hilfe“ |
| Startbeitrag | Sprachvariable `wbb.thread.articleThread.message` (Deutsch und Englisch) mit „Eigene Version verwenden“: Original ohne das Zitat des Teasers, den die Artikelkarte schon zeigt. Gilt nur für danach angelegte Themen |
| Bestehende Artikel | „Anzeigen aktualisieren“ → „Diskussions-Themen für Artikel aktualisieren“ (`wbb\system\worker\ArticleThreadsRebuildDataWorker`) |

```sh
export LO_POST_GAP_MS=20000   # dazu WSC_ADMIN_USER, WSC_ADMIN_PASSWORD
node scripts/testenv/create-guild-boards.cjs <baseUrl>            # legt nur fehlende Foren an
node scripts/testenv/create-article-categories.cjs <baseUrl>      # legt nur fehlende Kategorien an
node scripts/testenv/set-acp-option.cjs <baseUrl> wbb_article_thread_single_board 0
LO_DRY_RUN=1 node scripts/testenv/article-threads.cjs <baseUrl> boards   # Probelauf
node scripts/testenv/article-threads.cjs <baseUrl> boards
node scripts/testenv/article-threads.cjs <baseUrl> message   # vor rebuild
node scripts/testenv/article-threads.cjs <baseUrl> rebuild
```

**Achtung beim Löschen:** Wird ein Artikel endgültig gelöscht, verschwindet auch sein Thema (HTTP 404), damit auch die
Antworten darin. Im Papierkorb des Artikels war das Thema für Administratoren noch aufrufbar. Beobachtet auf der
Testinstanz am 2026-12-27. Das ACP empfiehlt für „Anzeigen aktualisieren“ den Wartungsmodus; bei 5 Artikeln lief der
Lauf ohne ihn in 2 Anfragen durch.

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
| 11:24 | Startbeitrag ohne Zitat (zweite Freigabe: „Ja, erst Testinstanz, dann Zielseite“) | beide Sprachen zurückgelesen |
| 11:25 | Testartikel 7 in „News“ veröffentlicht | sofort Thema 17 in „Ankündigungen“ (14), Startbeitrag mit Karte, ohne Zitat |
| 11:26 | Testartikel endgültig gelöscht | Thema 17 mitgelöscht, „Ankündigungen“ wieder leer, Themen 12–16 unberührt |

Befunde:

- **Datum und Autor:** Jedes Thema trägt Titel, Autor und Zeitpunkt seines Artikels. Die Themen erscheinen in „Letzte
  Aktivitäten“ zum Artikeldatum, nicht als neu.
- **Artikel unverändert:** Titel, Kategorie, Zeitpunkt, Status, Kommentar-Häkchen, Autor und Teaserlänge vorher und
  nachher gleich (5 von 5).
- **Artikelseite:** „0 Antworten“ statt „0 Kommentare“, Kasten „Über den Artikel diskutieren“ (am Telefon unter dem
  Artikel). Angemeldete sehen unter dem Artikel „Antworten“ mit Antwortfeld; der Kommentarbereich entfällt.
- **Gast:** Forum 33 und die geprüften Themen 12, 13 und 16 HTTP 200, kein „Thema erstellen“; Artikel 6 und Thema 16 bei
  1440 px und auf dem iPhone 13 ohne seitliches Scrollen; keine Skriptfehler.
- **Kosmetisch:** Die Themen 12–16 der Testinstanz zeigen den Teaser noch zweimal (vor der Textänderung angelegt).

Nicht geprüft: Artikel ohne Kommentar-Häkchen, zeitgesteuerte Veröffentlichung, Sicht als Mitglied und Offizier,
Abschicken einer Antwort, Benachrichtigungen an Abonnenten.

## Zielseite (2026-12-27)

Konto `lao_bot`, 20 s Abstand, ohne Wartungsmodus, Zeiten in UTC. Vorher: 5 Artikel mit je 0 Kommentaren, Option auf Ja
ohne Forum und Kategorien.

| Zeit | Was | Ergebnis |
|---|---|---|
| 11:28–11:31 | Forum „Guides & Hilfe“ | ID 22 unter 3 |
| 11:31–11:34 | Kategorie „News“ | ID 19, vor „Hilfe“ |
| 11:34 | Startbeitrag ohne Zitat | beide Sprachen zurückgelesen |
| 11:35 | Option auf Nein | nachgelesen; 18 übrige Felder der Seite unverändert |
| 11:35–11:42 | Forum je Kategorie | 7 von 7: News → 4, übrige → 22 |
| 11:42–11:43 | Nachhol-Lauf | 100 %; Themen 4–8 zu den Artikeln 1–5, Datum und Autor wie beim Artikel |

Prüfung danach: Artikel 1–5 unverändert (Titel, Kategorie, Zeitpunkt, Status, Häkchen, Autor, Teaserlänge). Als Gast
Forum 22, Themen 4–8 und Artikel 1–5 HTTP 200, kein „Thema erstellen“; Themen bei 1440 px und auf dem iPhone 13 ohne
seitliches Scrollen, je eine Artikelkarte, kein Zitat; keine Skriptfehler. Der News-Weg ist nur auf der Testinstanz
geprüft. „Ankündigungen“ antwortet Gästen mit HTTP 404, solange es leer ist („Es ist kein Thema in diesem Forum
vorhanden.“); auf der Testinstanz war es mit Thema 17 HTTP 200.

Zurück: Option wieder auf Ja (ohne Forum und Kategorien entstehen keine neuen Themen), Themen 4–8 und Forum 22 löschen,
Kategorie „News“ löschen, „Eigene Version verwenden“ auf Nein. Nicht erprobt.

Offen:

- Rechte vom 2026-12-25: „Gildenleben“ ist für „Registrierte Benutzer“ gesperrt und nur für „Gildenmitglied“ offen.
  Offiziere und Administratoren ohne diese Gruppe sind nach der Verrechnung in `docs/guild-forum-structure.md`
  ausgesperrt (nicht mit einem Konto geprüft).
- Artikelrechte haben nur Administratoren. Für News durch Offiziere (Entscheidung offen):
  `admin.content.article.canManageOwnArticles`, `admin.content.cms.canUseMedia`, für Uploads
  `admin.content.cms.canManageMedia`.
- Dashboard-Box „Neu bei Loot & Order“ zeigt weiter die 3 neuesten Artikel aller Kategorien.
