# Loot & Order – Trophäen-Asset-Pack v1.0.1

Release: 2026-12-12 · Ziel: `philf90/loot-and-order-woltlab-style`

## Inhalt

36 Katalogeinträge aus „Trophäen-Vorschläge Loot & Order“ (Claude-Artefakt), einschließlich neun Einzelwappen für den Sammelposten Klassenwappen: insgesamt 44 Artworks. Optionale berufsspezifische Zusatzvarianten sind nicht Teil des vereinbarten Umfangs.

- 44 Originale (1254 × 1254 px) unter `reference/trophies/`.
- 176 PNG-Ableitungen unter `assets/trophies/64/`, `128/`, `256/` und `512/`.
- `assets/trophies/manifest.json`: stabile IDs, Bedingungen, Pfade, Chargen und Versionsstand.
- `docs/trophy-asset-mapping.csv`: eindeutige Zuordnung für WoltLab; UTF-8 mit BOM, Semikolon als Trennzeichen.
- `docs/qa-report-v1.0.0.md`: finale Prüfung. Der Bericht v0.8.1 bleibt als Historie erhalten.
- `docs/trophy-release-notes-v1.0.0.md`: Release Notes und Commit-Vorschlag.
- `docs/trophy-assets-sha256.txt`: Prüfsummen aller Archivdateien außer der Prüfsummendatei selbst.

## Integration

1. ZIP im Repository-Wurzelverzeichnis entpacken; relative Pfade beibehalten.
2. Falls eine frühere Version im Repo liegt, die Trophäendateien und Dokumentation ersetzen. Die alte `reference/trophies/charge-02-sheet-source.png` kann entfernt werden, sofern keine anderen Abhängigkeiten bestehen; dieses Paket enthält sie nicht mehr.
3. Optional vor dem Commit im Repo-Wurzelverzeichnis `sha256sum -c docs/trophy-assets-sha256.txt` ausführen.
4. In WoltLab ACP die Trophäen anhand der CSV zuordnen und jeweils vorzugsweise die 256-Pixel-PNG als Bild-Datei verwenden. 64 px ist die kompakte Variante; 512 px für größere Darstellung.
5. Vergabebedingungen und Plugin-/Style-Integration separat konfigurieren und testen. Dieses Paket installiert keine Trophäen und enthält keine Änderungen an WoltLab-Plugin-Code, Build-Skripten oder bestehenden Style-Dateien.

Die Bedingung Fertigkeit 300 für „Meister seines Fachs“ ist im ursprünglichen Konzept ausdrücklich als noch nicht für Forever belegt markiert; vor Aktivierung prüfen. Schwellenwerte und andere Vergabebedingungen werden nicht durch dieses Grafikpaket validiert.

## Vollständige Zuordnung

| Trophäe | Kategorie | ID | ACP-Datei (256 px) |
|---|---|---|---|
| Erster Funke | Lager & Forum | `erster-funke` | `assets/trophies/256/erster-funke.png` |
| Stimme im Kriegsrat | Lager & Forum | `stimme-im-kriegsrat` | `assets/trophies/256/stimme-im-kriegsrat.png` |
| Gehört am Lagerfeuer | Lager & Forum | `gehoert-am-lagerfeuer` | `assets/trophies/256/gehoert-am-lagerfeuer.png` |
| Ein Mond im Lager | Lager & Forum | `ein-mond-im-lager` | `assets/trophies/256/ein-mond-im-lager.png` |
| Ein Jahr unter dem Banner | Lager & Forum | `ein-jahr-unter-dem-banner` | `assets/trophies/256/ein-jahr-unter-dem-banner.png` |
| Trophäensammler | Lager & Forum | `trophaeensammler` | `assets/trophies/256/trophaeensammler.png` |
| Blut und Ehre | Charakter & Treue | `blut-und-ehre` | `assets/trophies/256/blut-und-ehre.png` |
| Unter dem Banner | Charakter & Treue | `unter-dem-banner` | `assets/trophies/256/unter-dem-banner.png` |
| Großfamilie | Charakter & Treue | `grossfamilie` | `assets/trophies/256/grossfamilie.png` |
| Erste Narben | Stufen | `erste-narben` | `assets/trophies/256/erste-narben.png` |
| Kampferprobt | Stufen | `kampferprobt` | `assets/trophies/256/kampferprobt.png` |
| Veteran der Steppe | Stufen | `veteran-der-steppe` | `assets/trophies/256/veteran-der-steppe.png` |
| Sturmerprobt | Stufen | `sturmerprobt` | `assets/trophies/256/sturmerprobt.png` |
| Eisenhart | Stufen | `eisenhart` | `assets/trophies/256/eisenhart.png` |
| Gipfel der Macht | Stufen | `gipfel-der-macht` | `assets/trophies/256/gipfel-der-macht.png` |
| Heerschar | Stufen | `heerschar` | `assets/trophies/256/heerschar.png` |
| Frisch aufgestiegen | Stufen | `frisch-aufgestiegen` | `assets/trophies/256/frisch-aufgestiegen.png` |
| Schildwall | Rollen & Klassen | `schildwall` | `assets/trophies/256/schildwall.png` |
| Heilende Hände | Rollen & Klassen | `heilende-haende` | `assets/trophies/256/heilende-haende.png` |
| Vielseitig | Rollen & Klassen | `vielseitig` | `assets/trophies/256/vielseitig.png` |
| Wappen der Druiden | Rollen & Klassen | `klassenwappen-druid` | `assets/trophies/256/klassenwappen-druid.png` |
| Wappen der Jäger | Rollen & Klassen | `klassenwappen-hunter` | `assets/trophies/256/klassenwappen-hunter.png` |
| Wappen der Magier | Rollen & Klassen | `klassenwappen-mage` | `assets/trophies/256/klassenwappen-mage.png` |
| Wappen der Paladine | Rollen & Klassen | `klassenwappen-paladin` | `assets/trophies/256/klassenwappen-paladin.png` |
| Wappen der Priester | Rollen & Klassen | `klassenwappen-priest` | `assets/trophies/256/klassenwappen-priest.png` |
| Wappen der Schurken | Rollen & Klassen | `klassenwappen-rogue` | `assets/trophies/256/klassenwappen-rogue.png` |
| Wappen der Schamanen | Rollen & Klassen | `klassenwappen-shaman` | `assets/trophies/256/klassenwappen-shaman.png` |
| Wappen der Hexenmeister | Rollen & Klassen | `klassenwappen-warlock` | `assets/trophies/256/klassenwappen-warlock.png` |
| Wappen der Krieger | Rollen & Klassen | `klassenwappen-warrior` | `assets/trophies/256/klassenwappen-warrior.png` |
| Klassensammler | Rollen & Klassen | `klassensammler` | `assets/trophies/256/klassensammler.png` |
| Geselle | Berufe & Rezepte | `geselle` | `assets/trophies/256/geselle.png` |
| Experte | Berufe & Rezepte | `experte` | `assets/trophies/256/experte.png` |
| Meister seines Fachs | Berufe & Rezepte | `meister-seines-fachs` | `assets/trophies/256/meister-seines-fachs.png` |
| Feldkoch | Berufe & Rezepte | `feldkoch` | `assets/trophies/256/feldkoch.png` |
| Feldscher | Berufe & Rezepte | `feldscher` | `assets/trophies/256/feldscher.png` |
| Geduld des Anglers | Berufe & Rezepte | `geduld-des-anglers` | `assets/trophies/256/geduld-des-anglers.png` |
| Rezeptbuch | Berufe & Rezepte | `rezeptbuch` | `assets/trophies/256/rezeptbuch.png` |
| Einziger seiner Art | Berufe & Rezepte | `einziger-seiner-art` | `assets/trophies/256/einziger-seiner-art.png` |
| Gildenleitung | Gildenrang | `gildenleitung` | `assets/trophies/256/gildenleitung.png` |
| Offizier | Gildenrang | `offizier` | `assets/trophies/256/offizier.png` |
| Gründungsmitglied | Ehrungen | `gruendungsmitglied` | `assets/trophies/256/gruendungsmitglied.png` |
| Bezwinger | Ehrungen | `bezwinger` | `assets/trophies/256/bezwinger.png` |
| Helfende Hand | Ehrungen | `helfende-hand` | `assets/trophies/256/helfende-hand.png` |
| Werber | Ehrungen | `werber` | `assets/trophies/256/werber.png` |

## Katalog-Erweiterung v1.0.1

Grafikstand unverändert v1.0.0. Öffne `docs/trophy-preview.html` nach dem Entpacken im Browser. Galerie, Kategorie- und Umsetzungsfilter, Suche, vier PNG-Größen, Zuordnungstabelle und CSV-Export. Details und Testumfang: `docs/trophy-preview-release-v1.0.1.md`.
