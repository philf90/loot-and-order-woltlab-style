# Loot & Order – Finaler QA-Bericht v1.0.0

Datum: 2026-12-12 · Basis: v0.8.1 · Prüfung: lokal am Archiv, keine Live-Installation

## Technische Abnahme

| Prüfkriterium | Ergebnis |
|---|---|
| Abdeckung des ursprünglichen Claude-Katalogs | 36/36 Positionen, 44/44 Artworks |
| Eindeutige IDs und Originale | 44/44; keine pixelidentischen Originale |
| PNG-Originalgrößen | 44/44 mit 1254 × 1254 px |
| PNG-Ableitungen | 176/176; 64, 128, 256, 512 px |
| Pixelvergleich mit LANCZOS-Ableitung | 176/176 identisch |
| Manifest und CSV-Zuordnung | 44/44 konsistent |
| Ausgangsarchiv CRC und SHA-256 | bestanden; 225/225 Prüfsummen |
| Aktive Bilddateien gegenüber v0.8.1 | 220/220 byte-identisch übernommen |
| Release-Archiv und Prüfsummen | bestanden |

Die native Herkunft ist aus der dokumentierten Generierungshistorie übernommen; Auflösung und Pixelgleichheit wurden technisch geprüft, native Herkunft lässt sich aus Pixelmaßen allein nicht beweisen.

## Visuelle Sichtprüfung

Alle 44 Motive wurden in einer gemeinsamen Übersicht mit 128- und 64-Pixel-Varianten betrachtet. Die Metallrahmen, roten Edelsteine und rot-goldene Material-/Lichtsprache sind konsistent. Die Motive passen grundsätzlich zu ihren Trophäennamen; farbliche Akzente unterscheiden insbesondere Tank, Heiler und magische Klassen. Bei 64 px gehen feine Details verloren, insbesondere bei Gruppen, Sammlermotiven und komplexen Wappen. Veteran der Steppe und Sturmerprobt sind ähnlich, unterscheiden sich durch Landschaft bzw. Blitze; Großfamilie und Heerschar durch fünf Völker ohne Pokal bzw. drei Helden mit Pokal. Die Größenvarianten sind technisch korrekt; für die visuelle Hauptdarstellung 256 px bevorzugen.

## Korrektur Großfamilie

Die Fassung aus v0.8.1 wurde unverändert übernommen und mit dem bereitgestellten korrigierten Original byteweise verglichen. Sie zeigt Troll, Orc, Tauren, Untoten und eine elfische Windformer-Interpretation unter dem Horde-Banner, ohne Siegespokal und ohne drakonische Merkmale. Die frühere Pflichtkorrektur gilt gestalterisch als umgesetzt. Die Figur ist ein eigenständiges Artwork, kein offizielles Blizzard-Modell und keine pixelgenaue Reproduktion einer offiziellen Charaktervorlage.

Referenz aus der vorherigen Korrektur: [Blizzard – WoW: Forever, Lernt die neuen Himmelsgeborenen kennen](https://news.blizzard.com/de-de/article/24302071/wow-forever-lernt-die-neuen-himmelsgeborenen-kennen).

## Einschränkungen und Freigabe

Freigabe als Grafikpaket zur Repository-Übergabe. Eine Live-Prüfung in WoltLab, aktuelle Repository-Abhängigkeiten, Vergabeautomation und spielmechanische Bedingungen sind nicht Teil dieser Abnahme. Insbesondere Fertigkeit 300 für „Meister seines Fachs“ bleibt gemäß Claude-Konzept vor Aktivierung zu prüfen. Die optionale interaktive HTML-Vorschau ist nicht Teil dieses Releases. Die veraltete Charge-2-Bildtafel wurde aus dem Archiv entfernt; alle aktiven Assets und Dateipfade bleiben erhalten.
