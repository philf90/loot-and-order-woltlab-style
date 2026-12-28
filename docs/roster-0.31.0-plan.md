# Roster 0.31.0: Suche im Auktionshaus und Preishinweis (Umfang, Befunde, Umsetzung)

Stand: **2026-12-28**. Auftrag des Inhabers: „Ergänzung und ggf Verbesserung. Lassen sich auf der Werkbank einzelne Items suchen? Eventuell auch items, die
nicht durch Gildenmitglieder hergestellt werden können aber im Auktionshaus gelistet sind? Zudem ist ein Hinweis zu den auf der Werkbank angezeigten Preisen
hilfreich.“ Umfang mit zwei Entwurfsbildern vorgelegt und freigegeben („Ja“ auf „Soll ich Roster 0.31.0 so bauen, lokal testen und auf den Entwicklungsbranch
pushen?“). Baut auf `docs/roster-0.30.0-plan.md` auf.

## 1. Umfang

1. Sichtbares Suchfeld oben auf der Werkbank, in jeder Ansicht. Bisher lag die Suche im Filterdialog und fand nur Rezepte der Gilde.
2. Vierte Ansicht „Auktionshaus“: alle angebotenen Gegenstände mit günstigstem Angebot, Stückzahl und Bezug zur Gilde (wer es herstellen kann, für wie viele Rezepte
   es Material ist).
3. Preishinweis in allen Ansichten über der Liste, Einzelheiten zum Aufklappen. Bisher stand er klein darunter.
4. „ab“ vor dem Preis, wenn es nur Varianten gibt.

Nicht enthalten: Preisverlauf, Gegenstände ohne Angebot, Händlerpreise (liefert die API nicht).

## 2. Befunde (geprüft 2026-12-28)

- **Umfang:** 7.459 verschiedene Gegenstände (6.042 Einzelstücke, 1.417 Handelswaren) in 321.689 Angeboten, Datenstand 15:14:47 UTC. 4.801 mit reinem Angebot, 2.658 nur
  als Variante. Um 16:14:51 UTC 7.472 Gegenstände.
- **Namen:** Die Angebote nennen nur Nummern. `/data/wow/search/item` liefert zu vielen Nummern auf einmal Namen und Qualität (100 und 250 je Anfrage gehen, 500 ergibt
  HTTP 403).
- **Lücke in Forever:** 3.125 der 7.459 fehlen in `static-forever-eu` (Stichprobe mit Einzelabruf: 30 von 30 HTTP 404). `static-classic1x-eu` kennt 2.859 davon, vor allem
  Rüstungen und Waffen; 266 nennt keiner von beiden.
- **Wie zuverlässig ist Classic?** Bei 787 Gegenständen, die beide kennen, stimmen 778 Namen und 769 Qualitäten überein. Ein Classic-Name kann also vereinzelt
  abweichen; das steht im Hinweis der Ansicht.
- **Symbole:** `media/item/{id}` in `static-forever-eu` antwortet auch für Gegenstände ohne Namen (20 von 20).

## 3. Umsetzung

- **Lesen:** `AuctionReader` merkt sich zusätzlich je Gegenstand den günstigsten Preis und die Stücke, Varianten getrennt. Preisregel der Rezepte unverändert.
- **Speichern:** `wcf1_lootandorder_market_item` enthält alle angebotenen Gegenstände statt nur Material und Box. Ohne Angebot bleibt ein Gegenstand 30 Tage gespeichert
  (Name und Symbol), steht aber nicht in der Suche.
- **Namen:** neue Klasse `MarketItemNames`, im selben Cronjob, höchstens 1.500 je Lauf, erst Forever, dann Classic. Ohne Ergebnis nächster Versuch nach einem Tag.
- **Suche:** jedes Wort muss im Namen vorkommen, Reihenfolge und Großschreibung egal. Der Suchbegriff steht in der Adresse.
- **Rechte:** wie die übrige Werkbank (`canViewGuildHall`), auch über die Schnittstelle zum Nachladen. Keine personenbezogenen Daten.

## 4. Abweichungen vom Entwurf

- Gibt es einen Gegenstand rein und als Variante, steht der reine Preis oben und darunter „Varianten ab … (… Stück)“. Im Entwurf stand nur ein Preis. Die Stückzahl zählt
  nur die reinen Stücke. Bei 176 von 1.451 solchen Gegenständen ist die Variante günstiger.
- Der Text zu „ab“ sagt nur, dass sich die Stücke unterscheiden können. Auch Angebote, die sich nur im Feld `context` unterscheiden, sind Varianten; ob sie andere
  Werte haben, nennt die API nicht.
- Platzhalter „Im Auktionshaus suchen“, weil der längere Text auf dem Handy abgeschnitten war.
- Während des ersten Ladens nennt die Seite die Zahl der noch namenlosen Gegenstände, danach die Zahl derer ohne Namen in den Einzelheiten.
- Keine Stil-Version nötig: Pergament und Qualitätsfarben von Stil 1.1.9 gelten auch hier.
