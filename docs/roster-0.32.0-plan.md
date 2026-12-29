# Roster 0.32.0: Gegenstandslinks (Umfang, Befunde, Umsetzung)

Stand: **2026-12-28**. Freigabe des Inhabers: „Plan freigegeben mit deinen Empfehlungen, baue Roster 0.32.0“. Der Plan lag als Artefakt mit gerenderten Bildern vor;
dieses Dokument hält Entscheidungen, Befunde und Abweichungen fest.

## 1. Entscheidungen

| Nr. | Frage | Entscheidung |
|---|---|---|
| E1 | Einfügen | Knopf im Editor mit Suche; er setzt `[item=NUMMER]Name[/item]` |
| E2 | Umfang des Verzeichnisses | alle Gegenstände aus WoW Forever, ergänzt um Classic, ohne die 5.124 der Classic-Saison (Nummern ab 190000) |
| E3 | Blizzard liefert für Forever keine Werte | Werte aus der Armory der Gilde, sonst Name, Symbol und Hinweis; nie Werte aus Classic |
| E4 | Rechte | sehen: wer den Beitrag sieht; einfügen: wer schreiben darf, je Gruppe über die erlaubten BBCodes im ACP einschränkbar |
| E5 | Klick | Tooltip auf der eigenen Seite, kein fremder Dienst |
| E6 | Auktionspreis im Tooltip | vorerst nein |
| E7 | Vorhandene vier Guides | nach der Abnahme in einem eigenen Schritt mit eigener Freigabe |

## 2. Befunde (geprüft 2026-12-28, nur lesend, Region Europa)

- **Stichprobe:** 77 verschiedene Stücke, die die Gilde gerade trägt. 45 haben Werte in Forever, 22 nur in der Armory, 10 tragen einen Zufallszusatz wie „des Adlers“ und
  bekommen nur Name, Symbol und Hinweis.
- **Forever gegen getragene Ausrüstung:** 45 von 45 gleich. **Classic:** 11 von 28 gleich, deshalb E3. Zehn der 17 Abweichungen sind Zufallszusätze, sieben echte
  Unterschiede.
- **Namen:** Forever und Classic kennen zusammen 73 der 77. Die übrigen vier sind neue Stücke von Forever und kommen über die Armory ins Verzeichnis. **Symbole:** 77 von 77.
- **Suche von Blizzard:** findet nur ganze Wörter („Kupferbarren“, nicht „kupf“). Deshalb ein eigenes Verzeichnis.
- Rund 500 Namen gibt es mehrfach, z. B. „Sulfuras, Hand von Ragnaros“ (17182 und 289295). Welche Nummer im Spiel vorkommt, sagt die API nicht; die Trefferliste zeigt
  Qualität und Nummer.

## 3. Umsetzung

- **Verzeichnis** (`ItemDirectory`, Tabelle `wcf1_lootandorder_item`): einmal pro Woche seitenweise gelesen, erst Forever, dann Classic. Ein Lauf hört nach 20 Sekunden
  auf, der nächste macht dort weiter. Aus der Armory der Gildenmitglieder kommen Stücke dazu, die beide nicht kennen, und Werte, die Forever nicht liefert, nur bei gleichem
  Namen ohne Zufallszusatz (`isVariant`). Verzauberung, Sockel, Abnutzung und Stand des Sets entfallen, der Träger wird nicht genannt.
- **Werte und Symbole** (`ItemDetails`): nur für Gegenstände in Beiträgen, höchstens 25 je Lauf, neu nach 28 Tagen. Welche das sind, weiß der Core über die eingebetteten
  Objekte der Beiträge. Seitenaufrufe fragen nie bei Blizzard nach. Im Editor geschieht das bei der Auswahl und für die Symbole der Treffer: nur für angemeldete Benutzer, höchstens
  60-mal in zehn Minuten.
- **Cronjob** `LootAndOrderItemRefreshCronjob`, alle 15 Minuten (`ItemRefresh`); Stand in der ACP-Übersicht.
- **BBCode** `item` (`LootAndOrderItemBBCode`): Den Namen bestimmt das Verzeichnis, nicht der Beitrag. Kennt es die Nummer nicht, steht der Text aus dem Beitrag da.
  Vereinfachtes HTML (E-Mails, Feeds) und ACP: nur der Name.
- **Knopf und Suche:** `js/lootandorder/itemPicker.js`, eingebunden über `shared_wysiwyg`, also überall, wo der Editor des Core steht. Endpunkte `lootandorder/roster/items`,
  `…/items/icons` und `…/items/{id}/prepare`.
- **Tooltip:** `js/lootandorder/itemTooltip.js` ersetzt das Skript in `__lootAndOrderRecipeTooltipScript` (Werkbank, Rezepte). Maus: Einblendung. Tippen, Klick und Tastatur: Dialog.
  Es lädt erst, wenn ein Gegenstand auf der Seite steht.
- **Deinstallation:** `ItemUninstallGuard` meldet BBCode, eingebettete Objekte und Einbindungen ab, bevor der Core etwas löscht. In Beiträgen bleibt das Kürzel mit dem Namen.
- **Farben:** Die Farben des Spiels sind auf Pergament teils unlesbar. Der Name mischt sie deshalb mit der Schriftfarbe (20 bis 45 % Spielfarbe).

## 4. Abweichungen vom Entwurf und Hinweise

- Die Symbole der Trefferliste lädt der Dialog kurz nach dem Tippen in einem Zug nach. Bis dahin, und für Gäste bis zum ersten Speichern, steht dort nur der Rahmen in der Farbe der
  Qualität. Im Entwurf waren sie sofort da.
- Die Einblendung steht im Browserfenster über dem Gegenstand, wenn darunter zu wenig Platz ist.
- Beim Bearbeiten schreibt der Core die Nummer in Anführungszeichen: `[item='901']…[/item]`. Beides funktioniert.
- Markierter Text übernimmt beim Zitieren nur den Namen, wie bei allen BBCodes des Core. Reine Text-Mails enthalten den Text zwischen den Marken.
- Nach der Installation ist das Verzeichnis erst nach zwei bis drei Läufen vollständig; bis zum ersten sagt die Suche, dass es aufgebaut wird.

## 5. Offen

- Forum und Konversationen (Einfügen, Zitieren): lokal nicht installiert, Prüfung auf der Testinstanz.
- Safari und Firefox: nicht geprüft.
- E7: Guides nachrüsten.
- Datenschutz: nur Spieldaten, kein Träger. Nach meiner Einschätzung keine Änderung der Datenschutzerklärung nötig; keine Rechtsberatung.
