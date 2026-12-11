# Roster 0.11.0: Plan (Rezeptsuche B2)

Stand: **2026-12-11**. Status: **freigegeben** (Inhaber 2026-12-11: „Ja“ auf die Frage nach R4 = ja und den
Vorschlägen R1, R2, R3 und R5); **umgesetzt und lokal getestet** (2026-12-11, `docs/roster-package.md`
„Versionshinweise 0.11.0“ mit den Abweichungen vom Plan und „Tests 0.11.0“), auf der Testinstanz installiert (2026-12-11). Geändert am 2026-12-11 nach Rückmeldung des Inhabers zu R4: „Ich möchte
die Symbole der Gegenstände haben.“ Auftrag des Inhabers: „Ok schreibe den Plan
dafür“ (B2 aus `docs/guild-plugins-open-items.md` O4, nach Roster 0.10.0). Bisherige Entscheidung zu B2 (2026-12-11):
„Entscheidungen alle wie vorgeschlagen“, also nach 0.10.0 und mit deutschen Rezeptnamen über statische Abrufe.

Kennzeichnung: **geprüft** = im Quelltext (Repository oder Core 6.2.9) oder in einer API-Antwort selbst belegt;
**offen** = nicht geprüft oder erst bei der Umsetzung zu klären.

## 1. Ziel

Eine Suche „Wer kann Goldbarren herstellen?“: Mitglieder geben einen Rezept- oder Gegenstandsnamen ein und sehen,
welche Charaktere der Gilde das Rezept kennen. Deutsche Namen, gleiche Sichtbarkeit wie Roster und Berufe.

## 2. Befunde

1. **Bekannte Rezepte je Charakter (geprüft, Fixtures und Bewertung vom 2026-12-11):** `/professions` liefert je
   Beruf und Stufe `known_recipes` mit `id` und `name`. Der Name ist englisch, auch mit `locale=de_DE`. Beispiel
   Fixture m01: 87 Einträge in 5 Berufen. Bei den 7 Mitgliedern waren es 347 Einträge, 202 verschiedene Rezepte.
   Je Beruf gibt es in WoW Forever genau eine Stufe (`tier`), z. B. 2938 für Schmiedekunst.
2. **Heute verworfen (geprüft):** `ArmoryData::professions()` übernimmt die Rezepte nicht; im Roster-Paket gibt es
   keinen Code für Rezepte.
3. **Einzelabruf je Rezept (geprüft, `/data/wow/recipe/1846`, `static-forever-eu`, de_DE):** deutscher Rezeptname
   („Gold verhütten“), Beschreibung, hergestellter Gegenstand mit ID und Namen (`crafted_item`: 3577 „Goldbarren“),
   Reagenzien mit Menge („Golderz“ × 1), `crafted_quantity`. Nur dieser Abruf enthält den Gegenstand; die Frage
   „Wer kann Goldbarren herstellen?“ trifft den Rezeptnamen „Gold verhütten“ nicht.
4. **Katalog je Berufsstufe (geprüft, ein Abruf am 2026-12-11:
   `/data/wow/profession/164/skill-tier/2938`, `static-forever-eu`, de_DE, HTTP 200, 79 563 Byte):** 33 Kategorien
   mit 507 Rezepten, je Rezept `id` und deutscher Name, Kategorie (z. B. „Waffensteine“). Alle 97 Schmiederezepte der
   Mitglieder sind enthalten. **Kein** hergestellter Gegenstand, keine Reagenzien. 23 Namen kommen doppelt vor.
5. **Nicht-Herstellungs-Einträge (geprüft, Namen in den Antworten der Mitglieder):** `known_recipes` enthält auch die
   Berufe selbst („Herbalism“, „Skinning“, „Fishing“, „Mining“). **Geklärt (Abschnitt 4, Nachtrag):** ob deren Einzelabruf ein `crafted_item`
   hat; Vorschlag: Rezepte ohne hergestellten Gegenstand nicht in der Suche zeigen.
6. **Fraktionsvarianten (geklärt, kommen nicht vor; Abschnitt 4, Nachtrag):** In der Retail-API gibt es neben `crafted_item` auch `alliance_crafted_item` und
   `horde_crafted_item`. In der Antwort für 1846 kommt nur `crafted_item` vor; ob andere Rezepte in Forever die
   Varianten haben, ist nicht geprüft. Vorschlag: `crafted_item`, sonst `horde_crafted_item`, sonst
   `alliance_crafted_item`.
7. **Grid View (geprüft, Core 6.2.9):** `TextFilter::applyFilter()` setzt `{Spalte} LIKE ?`
   (`lib/system/view/filter/TextFilter.class.php`). Eine eigene Unterklasse kann Rezept- und Gegenstandsnamen mit
   `OR` durchsuchen.
8. **API-Client (geprüft):** `BlizzardApiClient` hat gleichzeitige Abrufe im statischen Namespace (`requestMany()`,
   z. B. `getItemMedia()`); ein `getRecipes(list<int>)` folgt demselben Muster.
9. **Gegenstandssymbole (geprüft):**
   - `CharacterArmory::storeItemIcons()` speichert Symbole lokal unter dem Schlüssel `item-{Medien-ID}` (Tabelle
     `wcf1_lootandorder_armory_image`, ausgeliefert über die eigene Bildseite) und holt sie neu, wenn sie älter als
     29 Tage sind (`ProfileRefresh::EXPIRE_AGE` 30 Tage minus `IMAGE_TTL` 1 Tag); `deleteExpired()` löscht Bilder nach
     30 Tagen ohne neuen Abruf. Symbole der Ausrüstung und der Rezepte teilen sich damit Tabelle und Schlüssel.
   - Medien-ID = Gegenstands-ID: in den Ausrüstungs-Fixtures bei 39 von 39 Gegenständen; für den hergestellten
     Gegenstand 3577 („Goldbarren“) liefert `/data/wow/media/item/3577` (`static-forever-eu`, ein Abruf am
     2026-12-11, HTTP 200) die Medien-ID 3577 und ein Symbol auf `render.worldofwarcraft.com` (`icons/56/…jpg`), also
     auf dem Bildserver, den die Armory schon nutzt.
   - Kosten je Gegenstand: ein Medienabruf und ein Bild; erneut alle 29 Tage.
10. **Abrufkontingent (laut Doku, nicht selbst geprüft):** 36 000 je Stunde und 100 je Sekunde
   (`docs/guild-plugins-evaluation.md`).

## 3. Entscheidungen des Inhabers (alle freigegeben 2026-12-11)

| Nr. | Frage | Vorschlag |
|---|---|---|
| R1 | Datenquelle der deutschen Namen | **Einzelabruf je bekanntem Rezept** (202 einmalig, danach nur neu gelernte). Bringt Gegenstand und Reagenzien. Alternative: Katalog je Berufsstufe (etwa 12 Abrufe, alle Rezepte, aber ohne Gegenstand, die Suche nach „Goldbarren“ fände dann nichts) |
| R2 | Ort | eigene Seite „Rezepte“ unter „Mitglieder“, mit Verweis von der Seite „Berufe“ |
| R3 | Reagenzien anzeigen | ja, als Zeile unter dem Gegenstand („1 × Golderz“); kostet keinen weiteren Abruf |
| R4 | Gegenstandssymbole | **entschieden: ja** (Inhaber 2026-12-11) |
| R5 | Sichtbarkeit | wie Roster und Berufe (`user.lootandorder.canViewRoster`) |

## 4. Umsetzung (R1–R5 wie entschieden)

**Nachtrag nach dem Fixture-Abruf (2026-12-11, 197 Rezepte, geprüft):** 21 Verzauberungen haben Reagenzien, aber
keinen hergestellten Gegenstand. Die Regel aus Befund 5 („ohne Gegenstand nicht zeigen“) würde sie verstecken. Die
Seite zeigt deshalb alle Rezepte **mit Reagenzien**; ausgeschlossen sind nur die 5 Berufszauber ohne Reagenzien
(Angeln, Bergbau, Entzaubern). Bei Verzauberungen steht statt des Gegenstands die Beschreibung des Rezepts, das Symbol
bleibt ein leerer Rahmen. Fraktionsvarianten kommen in keiner Antwort vor (Befund 6); der Code liest sie trotzdem
als Rückfall.

### 4.1 Daten

- **Neue Tabelle `wcf1_lootandorder_character_recipe`:** `characterID` (Fremdschlüssel, CASCADE), `recipeID`,
  `professionID`, `time`; eindeutig (`characterID`, `recipeID`); Index auf `recipeID`.
- **Neue Tabelle `wcf1_lootandorder_recipe`** (Spieldaten, keine Personendaten): `recipeID` (Primärschlüssel),
  `professionID`, `name`, `craftedItemID`, `craftedItemName`, `craftedQuantity`, `reagents` (JSON: ID, Name, Menge),
  `locale`, `status` (`pending`, `ok`, `notFound`), `lastFetch`, `lastAttempt`.
- **`ArmoryData::professions()`:** je Beruf zusätzlich `recipes` (Liste der Rezept-IDs, ohne Namen).
  `ArmoryData::VERSION` bleibt 1 (wie bei 0.10.0, wegen `ApplicationArmory::read()`).

### 4.2 Erfassen

- **`CharacterArmory::refresh()`** ersetzt nach den Berufszeilen auch die Rezeptzeilen des Charakters in derselben
  Art: löschen und einfügen in einer Transaktion; 404 = keine Rezepte, API-Fehler lässt die alten Zeilen. Neue
  Rezept-IDs legt er in `wcf1_lootandorder_recipe` mit `status = pending` und dem englischen Namen als Rückfall an.
- Nur Roster-Charaktere; die Armory der Bewerbungen schreibt nicht in diese Tabellen.
- **Löschen:** Rezeptzeilen wie die Berufszeilen nach 30 Tagen ohne neuen Abruf (`CharacterArmory::deleteExpired()`),
  mit dem Charakter per Fremdschlüssel. Katalogeinträge bleiben (Spieldaten).

### 4.3 Deutsche Namen nachladen

- **Neuer Cronjob `LootAndOrderRecipeRefreshCronjob`** (alle 15 Minuten), Klasse `RecipeRefresh` nach dem Muster von
  `ArmoryRefresh`:
  - holt Katalogeinträge mit `status = pending` oder anderer Sprache (`CharacterArmory::getLocale()`), höchstens 25
    je Lauf, gleichzeitig über `BlizzardApiClient::getRecipes()`, mit Zeitbudget;
  - 404 → `notFound`, Wiederholung nach 7 Tagen; API-Fehler → Lauf bricht ab, nächster Versuch nach 15 Minuten;
  - danach im selben Lauf die **Symbole** der hergestellten Gegenstände von Rezepten, die ein Gildenmitglied kennt:
    fehlende oder ältere als 29 Tage über `CharacterArmory::storeItemIcons()`, höchstens 25 Gegenstände je Lauf;
    ein Fehler bei den Symbolen ändert die Namen nicht (wie bei der Armory: Symbole sind Beiwerk);
  - Status im ACP neben den anderen Läufen (zuletzt, Ergebnis, Anzahl offener Namen und Symbole).
- **Abrufe:** einmalig etwa 202 Rezepte (bei 25 je Lauf etwa 2 Stunden), danach nur neu gelernte Rezepte. Dazu je
  hergestelltem Gegenstand ein Medienabruf und ein Bild, also einmalig höchstens etwa 2 × 202 Anfragen (weniger, weil
  nicht jedes Rezept einen Gegenstand hat und Symbole aus der Armory schon vorhanden sein können), danach dieselbe
  Menge alle 29 Tage, verteilt auf die Läufe. Keine Abrufe beim Seitenaufruf.

### 4.4 Seite „Rezepte“

- `LootAndOrderRecipeListPage` mit Grid View `LootAndOrderRecipeGridView`; eine Zeile je Rezept, das mindestens ein
  Gildenmitglied (`guildRank IS NOT NULL`) kennt und das Reagenzien hat (siehe Nachtrag oben).
- Spalten: Rezept, Gegenstand (mit Symbol wie in der Armory, mit Menge, darunter Reagenzien; ohne gespeichertes
  Symbol ein leerer Rahmen gleicher Größe), Beruf (deutscher Name aus 0.10.0), „Bekannt bei“
  (Charaktere mit Verweis auf die Armory, Spieler mit Main-Kennzeichen; nachgeladen für die sichtbaren Zeilen),
  Anzahl. Sortierung nach Rezept, Beruf, Anzahl.
- Filter: **Suche** (eigener Textfilter über Rezept- und Gegenstandsname), Beruf (Auswahl).
- Noch nicht übersetzte Einträge zeigen den englischen Namen; im Kopf „Deutsche Namen: X von Y geladen“.
- Recht `user.lootandorder.canViewRoster` in `isAccessible()`; `page.xml`, `menuItem.xml` unter
  `com.woltlab.wcf.MembersList`; Verweis auf der Seite „Berufe“.

### 4.5 Version, Doku, Lizenz

- `release.conf`: `RO_VERSION=0.11.0`; Bewerbungspaket unverändert.
- Fixtures: Antworten `/data/wow/recipe/{id}` für die Rezepte der Fixtures m01/m03/m07 (Spieldaten, keine
  Personendaten), dazu die vorhandene Antwort für 1846; Einzelabrufe nur lesend, Anzahl in der Fixtures-README.
- Versionshinweise und Tests in `docs/roster-package.md`; Stand in README, ROADMAP und O4.
- Keine neuen Bilder; die Lizenz bleibt.

## 5. Tests

| Test | Was | Wo |
|---|---|---|
| `armory-data-test.php` | Rezept-IDs je Beruf aus m01/m03/m07; Daten ohne Rezepte bleiben lesbar | Build |
| neuer `recipe-data-test.php` | Auswertung von `/data/wow/recipe/{id}`: Name, Gegenstand (mit Fraktionsvarianten), Menge, Reagenzien, kein Gegenstand | Build |
| `armory-refresh-test.php` (erweitert) | Rezeptzeilen ersetzt; 404 leert; Fehler lässt alte Zeilen; neue IDs als `pending` im Katalog | lokale Testinstanz, Transaktion zurückgerollt |
| neuer `recipe-refresh-test.php` | Lauf füllt `pending`, Obergrenze, 404 und Wiederholung, Abbruch bei Fehler, Sprachwechsel; Symbole: fehlende geholt, vorhandene nicht erneut, ältere als 29 Tage erneut, Fehler bei Symbolen lässt Namen | lokale Testinstanz, Guzzle-Handler mit Fixtures |
| Oberfläche (Playwright) | Suche „Goldbarren“ findet „Gold verhütten“, Symbole geladen und keine kaputten Bilder, Beruf-Filter, „Bekannt bei“, Gast ohne Recht 403, iPhone ohne Überbreite | lokal |
| Testinstanz (nach Freigabe) | Update 0.10.0 → 0.11.0, Nachladen der Namen, Suche | https://woltlab.pf90.de |

## 6. Abnahmekriterien

1. Das Update von 0.10.0 läuft ohne Fehler; Roster, Berufe und Armory (auch der Bewerbungen) bleiben unverändert.
2. „Rezepte“ steht unter „Mitglieder“, sichtbar mit dem Roster-Recht. Die Suche nach einem Gegenstand („Goldbarren“)
   oder einem Rezept findet die Charaktere, die es kennen.
3. Nach dem ersten Armory-Lauf stehen alle bekannten Rezepte in der Liste; die deutschen Namen sind spätestens nach
   etwa 2 Stunden Hintergrundläufen geladen. Bis dahin zeigt die Seite englische Namen und den Fortschritt.
4. Jeder Gegenstand mit gespeichertem Symbol zeigt es; die Symbole kommen vom eigenen Server, nicht von Blizzard.
5. Im Betrieb gibt es nur Abrufe für neu gelernte Rezepte und neue oder ablaufende Symbole, keine beim
   Seitenaufruf.
6. Rezepte eines Charakters verschwinden mit ihm und 30 Tage nach dem letzten erfolgreichen Abruf.

## 7. Ablauf und Freigaben

1. Freigabe dieses Plans (mit R1–R5).
2. Lesende statische Abrufe für die Fixtures (Rezepte der drei Fixture-Charaktere, Medien einiger Gegenstände).
3. Umsetzung in Commits (Daten und Erfassen, Nachladen, Seite, Version und Doku); lokale Tests; Push, CI grün.
4. **Freigabe nötig:** Testinstanz; Abnahme; PR; Zielseite. Jede Freigabe gilt nur für ihren Schritt (AGENTS.md).

## 8. Offen

- ~~Ob Einträge wie „Herbalism“ im Einzelabruf ein `crafted_item` haben (Befund 5) und ob es Fraktionsvarianten gibt
  (Befund 6).~~ Geklärt durch den Fixture-Abruf 2026-12-11, siehe Nachtrag in Abschnitt 4.
- Die Zielseite ist im Wartungsmodus (Entscheidung des Inhabers 2026-12-11). Dort laufen die Hintergrundabrufe nur,
  wenn ein angemeldeter Administrator Seiten aufruft; das Nachladen der Namen dauert dann länger.
- Ob Symbole von Gegenständen, die kein Gildenmitglied mehr herstellen kann, gelöscht werden: Vorschlag ja, über die
  bestehende 30-Tage-Regel der Bilder (sie werden dann nicht mehr erneuert).
- Aufwand: Schätzung etwas über 0.10.0 (zwei Tabellen, ein Cronjob mit Namen und Symbolen, eine Seite, ein eigener
  Filter).
