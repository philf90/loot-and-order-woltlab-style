# Loot & Order – Katalog-Erweiterung v1.0.1

Release: 2026-12-12 · Grafikstand v1.0.0 · Ziel-Repository `philf90/loot-and-order-woltlab-style`

## Neu

- `docs/trophy-preview.html`: interaktiver, responsiver Offline-Katalog in dunklem rot-goldenem Horde-Stil.
- Alle 44 Artworks in sieben Kategorien; neun separate Klassenwappen, vollständige Bedingungen, Vergabe-/Umsetzungsarten und stabile IDs aus dem Manifest.
- Kombinierbare Kategorie-, Such- und Umsetzungsfilter; echte 64-, 128-, 256- und 512-Pixel-PNGs; Galerie- und Zuordnungstabellenansicht.
- Vollständige Dateizuordnung einschließlich HD-Originalpfad und QA-Hinweis (soweit vorhanden), ACP-PNG-Download, Kopierfunktion, gefilterter CSV-Export.
- Keine externen Bibliotheken oder Netzwerkabhängigkeiten. Die Daten sind im HTML eingebettet, Bildpfade sind relativ zum Repository.

## Verwendung

ZIP im Repository-Wurzelverzeichnis entpacken und `docs/trophy-preview.html` mit einem Browser öffnen. Ordnerstruktur beibehalten; nicht nur die HTML-Datei verschieben. Die Dateipfade bleiben stabil. Die im Browser angezeigte Bildgröße kann auf schmalen Bildschirmen visuell reduziert sein. Für den WoltLab-Upload weiterhin 256 px verwenden. Der Katalog ist eine Vorschau und installiert keine Trophäen oder Vergaberegeln.

## Prüfung

- Ausgangsarchiv: 227 Dateien, alle 226 SHA-256-Einträge geprüft; alle 44 IDs, 44 HD-Originale und 176 PNG-Varianten vorhanden, Abmessungen geprüft.
- Browserprüfung in Chromium mit eingebettetem HTML und über den Testbrowser bereitgestellten relativen Bildpfaden: 44 Einträge, 7 Kategorien mit korrekten Zählungen, Suche (inkl. Großfamilie/grossfamilie), Umsetzungsfilter, vier PNG-Auflösungen am Beispiel Schildwall, Tabelle, aufklappbare Zuordnungen, CSV-Export, Reset, Leerzustand, mobile Breite 390 px, keine JS-Fehler im geprüften Ablauf.
- Einschränkung: direkte file://- und localhost-Navigation sind in der Testumgebung gesperrt; daher kein direkter lokaler Dateiaufruf und kein Live-WoltLab-Test. Clipboard-Zugriff und Download der einzelnen PNGs wurden nicht separat im Browser getestet. Offline-Funktion beruht auf eingebetteten Daten und relativen Dateipfaden, ohne Fetch-Aufruf.
- Das separate kompakte Vorschau-ZIP enthält dieselbe HTML-Datei, die 176 Anzeige-PNGs und die Referenzdokumentation, jedoch keine 44 HD-Master. Links zu HD-Mastern sind dort nicht verfügbar; entsprechende Hinweise stehen im Katalog.
- Alle 220 aktiven PNGs im vollständigen Release bleiben byte-identisch zu v1.0.0. Der historische Artwork-QA-Bericht v1.0.0 bleibt unverändert. Manifestversion und Prüfsummen werden auf 1.0.1 aktualisiert.

## Commit-Vorschlag

`feat(assets): add interactive trophy preview catalog v1.0.1`
