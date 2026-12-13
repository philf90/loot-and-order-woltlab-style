# Loot & Order – QA-Bericht v0.8.1

Datum: 2026-12-12
Geprüfte Paketbasis: `loot-and-order-trophy-assets-v0.8.1.zip`

## Zusammenfassung

Die finale Qualitätsprüfung aus v0.8.0 hatte für `grossfamilie` einen inhaltlichen Fehler identifiziert: Der Himmelsgeborene war drakonisch dargestellt. Nach Blizzard-Beschreibung sind die Himmelsgeborenen Windformer jedoch Nachfahren von Hochelfen mit Wind-/Elementar-Bezug, nicht drachenartige Wesen.

Mit v0.8.1 wurde `grossfamilie` daher ersetzt. Das neue native HD-Artwork erfüllt die folgenden QA-Kriterien:

- fünf klar unterscheidbare Horde-Völker als Gemeinschaft: Troll, Orc, Tauren, Untoter/Forsaken und Himmelsgeborener Windformer
- gemeinsames Auftreten **unter dem Gildenbanner**
- **kein Siegespokal** im Motiv
- Himmelsgeborener Windformer als hochelfenartige, humanoide Figur mit langen Ohren, elfischen Gesichtszügen und Wind-/Luftmagie-Akzenten
- einheitlicher Rahmen-, Material- und Lichtstil passend zu den Chargen 3–6
- native HD-Quelle mit 1254 × 1254 px; Ableitungen in 64, 128, 256 und 512 px neu erzeugt

## Technische Prüfung

| Prüfkriterium | Ergebnis |
|---|---|
| ZIP-Integrität | bestanden |
| 44 eindeutige Trophäen-IDs | bestanden |
| 44 HD-Originale | bestanden |
| 176 PNG-Größenvarianten | bestanden |
| Bildabmessungen | bestanden |
| Manifest, CSV und SHA-256 aktualisiert | bestanden |
| `grossfamilie` ersetzt und Größen neu abgeleitet | bestanden |

## Ergebnis

v0.8.1 ist die korrigierte Fassung des kumulativen Asset Packs. Der in QA v0.8.0 dokumentierte Pflichtfehler wurde behoben.
