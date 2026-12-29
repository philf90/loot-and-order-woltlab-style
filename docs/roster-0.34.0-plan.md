# Roster 0.34.0: Plan (Questgeber, Abgabeort und Karte)

Status: **Entwurf vom 2026-12-29, nicht freigegeben, nichts gebaut.** Bilder stehen im privaten Artefakt „Plan Roster 0.34.0“. Kartenbilder gehören nicht in dieses öffentliche Repo.

Vorgabe des Inhabers: „Primär wichtig ist eine Darstellung einer Karte bzw ein kartenausschnitt für die questgeber und die Koordinaten. Selbst erstellte Karten sind daher vermutlich wenig sinnvoll“.

## Entscheidungen

| Nr. | Frage | Empfehlung | Alternative |
|---|---|---|---|
| E1 | Woher kommen die Karten? | eigene Bildschirmfotos der Zonenkarte aus dem Forever-Client | fertige Kartenbilder von Wowhead (Classic-Stand) |
| E2 | Woher kommen die Orte? | von Hand mit Quelle für die 25 Quests der Guides | auf ein eigenes Addon warten |
| E3 | Wo erscheint die Karte? | Tooltip, neue Questseite, Stationen im Schlafsack-Guide | nur Tooltip |
| E4 | Wer trägt Orte ein? | Offiziere und Administratoren, eigenes Recht | alle Mitglieder mit Freigabe |
| E5 | Wer sieht die Karten? | jeder, der den Beitrag sieht; Urheberhinweis und Schalter für alle Karten | nur Mitglieder |
| E6 | Zwei verschiedene Angaben? | ein Punkt, Abweichung auf der Questseite | beide Punkte |
| E7 | Eigenes Addon? | ja, als 0.35.0 nach der Abnahme | dauerhaft von Hand |

## Befunde vom 2026-12-29

- **Orte:** 25 Quests, 50 Orte: 41 mit Punkt, 5 umherlaufend (Rexxar), 4 offen. Quellen: Guide-Quellen des Schlafsack-Artikels, Method, Warcraft Tavern.
  Abweichungen: Goretooth 47,6 / 47,4 (Y); Emberstrife 55,0 / 84,0 und 56,2 / 86,4; Eitrigg 34,6 / 38,5 und 34,3 / 39,1.
- **Spieldateien (Build 1.60.1.71619):** Kacheln unter `worldmap/orgrimmar` lassen sich zusammensetzen, zeigen aber den Stadtplan späterer Erweiterungen; Thrall (32,0 / 37,8) liegt darauf neben der Stadt.
  `worldmap/barrens` enthält nur die unentdeckte Grundkarte. Der Lizenzvertrag untersagt nicht genehmigtes „Data Mining“.
- **Classic-Karten:** Kargath, Camp Taurajo und Tal der Weisheit liegen auf den Classic-Karten an der erwarteten Stelle.
- **Recht:** Blizzards Rechts-FAQ bejaht Bildschirmfotos und Bilder auf Fanseiten „within certain limits“: privat, nicht kommerziell, Hinweise behalten, nicht verändern, jederzeit widerruflich. Keine Rechtsberatung.
- **Wowhead und Warcraft Wiki** sperren automatische Abrufe und sind keine Datenquelle für das Paket.
- **Nicht geprüft:** Kartenanzeige im Forever-Client (Annahme: wie in Classic nur entdeckte Gebiete), Lizenz und Abdeckung von Questie und „All The Things“, Addon-Schnittstelle des Forever-Clients, deutsche NPC-Namen.

## Umsetzung

1. **Karten:** Tabelle für Zonenkarten (Karten-ID, Name, Datei, Kartenrand). Hochladen im ACP, Rand einmal markieren. Die Datei bleibt unverändert; Ausschnitt per CSS, Punkt als eigenes Element.
2. **Orte:** Tabelle für Questorte (Quest, Beginn oder Abgabe, Zone, X, Y, Name, Hinweis, fester Ort oder umherlaufend, Quelle, Bearbeiter, Zeit). Startdaten unten; Updates überschreiben keine geänderten Orte.
3. **Anzeige:** ein Baustein für Tooltip, Questseite und Guide-Stationen (eigenes Kürzel). Bilder laden erst beim Öffnen.
4. **Abnahme:** jede Karte an mindestens zwei bekannten Stellen prüfen; 390 bis 1920 px, Tastatur, Kontrast, Rechte, fehlende und abgeschaltete Karten, Neuinstallation, Update, Deinstallation, alle Prüfgruppen.

Zurückgestellt: Zielorte als dritter Punkt (drei weitere Karten), Karte gemeinsamer Quests in der Gildenhalle (nach dem Addon), Reiseroute, frei verschiebbare Karte.

Benötigt: elf Bildschirmfotos (Brachland, Westfall, Steinkrallengebirge, Loch Modan, Vorgebirge des Hügellands, Ödland, Orgrimmar, Desolace, Westliche Pestländer, Düstermarschen, Winterquell). Zum Start genügen Brachland, Orgrimmar und Ödland.

## Startdaten

| Quest | Beginn | Abgabe |
|---|---|---|
| 79007 | Brachland 46,1 / 74,3 | Westfall 37,1 / 50,1 |
| 79008 | Westfall 37,1 / 50,1 | Brachland 46,1 / 74,3 |
| 79192 | Westfall 37,1 / 50,1 (Allianz: Brachland 46,1 / 74,3) | Steinkrallengebirge 40,6 / 52,4 |
| 79980 | Steinkrallengebirge 40,6 / 52,4 | Steinkrallengebirge 39,6 / 49,8 |
| 79974 | Steinkrallengebirge 39,6 / 49,8 | Loch Modan 49,4 / 12,9 |
| 79975 | Loch Modan 49,4 / 12,9 | Vorgebirge des Hügellands 87,3 / 49,6 |
| 79976 | Vorgebirge des Hügellands 87,3 / 49,6 | Vorgebirge des Hügellands 87,3 / 49,6 |
| 80001 | Steinkrallengebirge 40,6 / 52,4 | Steinkrallengebirge 40,6 / 52,4 |
| 98325 | offen | Ödland, Goretooth 5,8 / 47,6 |
| 4903 | Ödland, Goretooth 5,8 / 47,6 | Ödland, Goretooth 5,8 / 47,6 |
| 4941 | Ödland, Goretooth 5,8 / 47,6 | Orgrimmar, Thrall 32,0 / 37,8 |
| 4974 | Orgrimmar, Thrall 32,0 / 37,8 | Orgrimmar, Thrall 32,0 / 37,8 |
| 6566 | Orgrimmar, Thrall 32,0 / 37,8 | Orgrimmar, Thrall 32,0 / 37,8 |
| 6567 | Orgrimmar, Thrall 32,0 / 37,8 | läuft umher: Desolace, Rexxar |
| 6568 | läuft umher: Desolace, Rexxar | Westl. Pestländer, Myranda 50,8 / 77,8 |
| 6569 | Westl. Pestländer, Myranda 50,8 / 77,8 | Westl. Pestländer, Myranda 50,8 / 77,8 |
| 6570 | Westl. Pestländer, Myranda 50,8 / 77,8 | Düstermarschen, Emberstrife 55,0 / 84,0 |
| 6582 | Düstermarschen, Emberstrife 55,0 / 84,0 | Düstermarschen, Emberstrife 55,0 / 84,0 |
| 6583 | Düstermarschen, Emberstrife 55,0 / 84,0 | Düstermarschen, Emberstrife 55,0 / 84,0 |
| 6584 | Düstermarschen, Emberstrife 55,0 / 84,0 | Düstermarschen, Emberstrife 55,0 / 84,0 |
| 6585 | Düstermarschen, Emberstrife 55,0 / 84,0 | Düstermarschen, Emberstrife 55,0 / 84,0 |
| 6601 | Düstermarschen, Emberstrife 55,0 / 84,0 | läuft umher: Desolace, Rexxar |
| 6602 | läuft umher: Desolace, Rexxar | läuft umher: Desolace, Rexxar |
| 96266 | Winterquell, Thera Duskwhisper 52,9 / 40,4 | offen |
| 97252 | offen | offen |
