// Inhalt des Guides „Gemütlicher Schlafsack“ (WoW Forever). Nur hier ändern, dann
// node scripts/build-guide-articles.cjs ausführen. Erlaubtes Markup in Texten: <b>, <em>, Entitäten,
// Gegenstandslinks [item=NUMMER]Name[/item] (Paket Roster; Nummern und Namen: docs/guide-item-links.md).
// Quellen: siehe sources unten; Stand der Recherche 16.12.2026.
G.push({
id: 'gemuetlicher-schlafsack',
title: 'Guide: Gemütlicher Schlafsack',
name: 'Gemütlicher Schlafsack',
category: 'Einsteiger',
categoryID: 4,
lead: 'Eine versteckte Questreihe ohne Questgeber: Ihr klickt sechs Gegenstände in fünf Zonen auf zwei Kontinenten an. Gekämpft wird nicht, die Arbeit ist die Reise. Am Ende steht der Gemütliche Schlafsack, auf dem ihr euch bis zu 3 % mehr Erfahrung erschlaft. Ab Stufe 14 startbar.',
facts: [['Stufe 14', 'Mindeststufe'], ['6 / 5', 'Stationen / Zonen'], ['+3 %', 'EP nach 3 Minuten'], ['2 Std.', 'Buffdauer'], ['1 Std.', 'Abklingzeit'], ['ca. 90 Min.', 'Zeitbedarf (Method)']],
status: 'Stand 16.12.2026. Sechs Guides gegeneinander und gegen die Questdaten von Wowhead geprüft; Belohnungen am 29.12.2026 mit den Spieldaten von Blizzard abgeglichen. Wo die Quellen sich widersprechen, steht das am Ende des Artikels.',

coords: [
 'Alle Angaben beziehen sich auf die <b>Zonenkarte</b> (Taste M) der genannten Zone, nicht auf die Kontinentkarte. Die erste Zahl ist <b>X</b> (von links 0 nach rechts 100), die zweite <b>Y</b> (von oben 0 nach unten 100). „49,4 / 12,9“ liegt also knapp links der Mitte am oberen Kartenrand (Bild zu Station 5).',
 'Die <b>TomTom-Befehle</b> sind für das gleichnamige Addon. Die Zahl hinter # ist die Karten-ID der Zone; damit funktioniert der Befehl unabhängig von der Spielsprache. Die IDs stammen aus dem Method-Guide.',
 '<b>Achtung bei Station 6:</b> 87,3 / 49,6 gilt auf der Karte <b>Vorgebirge des Hügellands</b>. Der Thoradinswall liegt an der Grenze zum Arathihochland; auf dessen Karte stimmen die Zahlen nicht.'
],
prep: [
 ['Vor dem Start', [
  'Ruhestein auf <b>Orgrimmar</b> oder <b>Unterstadt</b> setzen (Allianz: Sturmwind oder Eisenschmiede).',
  'Pflicht ist nur Stufe 14. Für die Horde empfiehlt Method <b>mindestens Stufe 30</b>, weil der Weg nach Loch Modan durch Allianzgebiet mit hochstufigen Gegnern führt.',
  'Katzengestalt (Druide) und Geisterwolf (Schamane), beide ab Stufe 20, beschleunigen die Reise (Warcraft Tavern).',
  'Vor dem Verlassen einer Zone im Questlog prüfen, ob die Quest wirklich weitergeschaltet wurde.'
 ]],
 ['Was euch erwartet', [
  'Keine NPCs: Jede Station ist ein <b>anklickbares Objekt</b> in der Welt.',
  'Drei Kletter- und Sprungstellen: Erdhaufen (Steinkrallengebirge), Statuette am Damm (Loch Modan), Thoradinswall.',
  'Wer in Kalimdor stirbt, kann nicht als Geist in die Östlichen Königreiche laufen: Wiederbelebt wird dort, wo ihr gestorben seid (Conquest Capped).',
  'Auf PvP-Realms gehören feindliche Spieler zur Rechnung, besonders am Damm in Loch Modan.'
 ]]
],
stepsIntro: 'Die Gegenstände stehen mit ihrem englischen Namen (in allen geprüften Guides gleich) und dem deutschen Namen laut deutschsprachiger Guides. Im Spiel geprüft sind die deutschen Namen nicht. Achtet auf das anklickbare Objekt.',
// pts: Punkte auf der Zonenkarte. k:'sub' = Orientierungspunkt (grau), side/dy = Lage der Beschriftung im Bild.
// way: TomTom-Befehle; wayl: Beschriftung je Befehl (sonst place). map: Nummer der Karte im Spiel für den Karten-Befehl
// [karte=…] (Paket Roster ab 0.37.0), full: Name des Punkts dort, sonst l.
steps: [
 { n: 1, zone: 'Brachland', map: 1413, en: 'The Barrens', place: 'Verbrannter Turm südlich von Camp Taurajo',
   pts: [{ x: 46.1, y: 74.3, l: 'Verbrannter Turm' }], way: ['/way #1413 46.12 74.32'],
   obj: 'Burned-Out Remains (Ausgebrannte Überreste) in den Trümmern des Turms',
   objShort: 'Burned-Out Remains',
   quest: 'annehmen: <b>[quest=79007]…und diese Notiz, die Ihr gefunden habt.[/quest]</b> (79007)',
   go: 'Startpunkt. Von Orgrimmar über das Wegekreuz nach Süden Richtung Camp Taurajo.' },
 { n: 2, zone: 'Westfall', map: 1436, en: 'Westfall', place: 'Gehöft der Alexstons, am Wagenwrack',
   pts: [{ x: 37.1, y: 50.1, l: 'Wagenwrack' }], way: ['/way #1436 37.14 50.13'],
   obj: 'Nailed Plank (Festgenagelte Planke) neben dem Wagenwrack',
   objShort: 'Nailed Plank',
   quest: 'abgeben, annehmen: <b>[quest=79192]Trittsteine[/quest]</b> (Stepping Stones, 79192)',
   go: "Zeppelin Orgrimmar → Grom'gol-Basislager (Schlingendorntal). Laut Method von dort ins Wasser und an der Küste entlang nach Norden schwimmen; Warcraft Tavern nennt alternativ die Straße.",
   tip: "Auf dem Rückweg nach Grom'gol warnt Method vor feindlichen Naga im Wasser." },
 { n: 3, zone: 'Steinkrallengebirge', map: 1442, en: 'Stonetalon Mountains', place: 'Verlassenes Lager, Bergpfad nordöstlich von Sonnenfels',
   pts: [{ x: 50.9, y: 52.3, l: 'Pfad', full: 'Einstieg Bergpfad', k: 'sub' }, { x: 40.6, y: 52.4, l: 'Lager', side: 'left', dy: 5 }],
   way: ['/way #1442 50.9 52.3', '/way #1442 40.6 52.4'], wayl: ['Einstieg Bergpfad', 'Lager'], wayp: [0, 1],
   obj: 'Pocket Litter (Taschenmüll) auf einer Kiste im Lager',
   objShort: 'Pocket Litter',
   quest: 'abgeben, annehmen: <b>[quest=79980]Weg hier[/quest]</b> (Scramble, 79980)',
   go: "Grom'gol → Zeppelin nach Orgrimmar, Flug zum Wegekreuz, westwärts ins Steinkrallengebirge. Dem Pfad bei 50,9 / 52,3 bergauf folgen bis zum Lager.",
   tip: 'Hier gibt es die 12-Platz-Tasche und die Zutaten für die optionale Lagerfeuer-Quest (siehe Quests und Belohnungen).' },
 { n: 4, zone: 'Steinkrallengebirge', map: 1442, en: 'Stonetalon Mountains', place: 'Felsvorsprung nördlich des Lagers',
   pts: [{ x: 40.6, y: 52.4, l: 'Lager', k: 'sub' }, { x: 39.6, y: 49.8, l: 'Erdhaufen' }], way: ['/way #1442 39.61 49.88'],
   obj: 'Mound of Dirt (Erdhaufen) auf dem Vorsprung',
   objShort: 'Mound of Dirt',
   quest: 'abgeben, annehmen: <b>[quest=79974]Feuchte Angelegenheit[/quest]</b> (Wet Job, 79974)',
   go: 'Vom Lager nach Norden den Hang hinauf, dann von der Kante auf den Vorsprung springen.',
   tip: 'Der Sprung geht leicht zu weit. Erst den Erdhaufen anvisieren, dann springen.' },
 { n: 5, zone: 'Loch Modan', map: 1432, en: 'Loch Modan', place: 'Staudamm am Nordrand der Zone',
   pts: [{ x: 49.4, y: 12.9, l: 'Statuette am Damm' }], way: ['/way #1432 49.45 12.91'],
   obj: 'Carved Figurine (Geschnitzte Figur) auf den Steinköpfen, die Richtung Sumpfland blicken',
   objShort: 'Carved Figurine',
   quest: "abgeben, annehmen: <b>[quest=79975]Adlerfaust[/quest]</b> (Eagle's Fist, 79975)",
   go: 'Zeppelin Orgrimmar → Unterstadt, dann südwärts durch Silberwald, Vorgebirge des Hügellands und Arathihochland, über die Brücke ins Sumpfland und nach Loch Modan. Ohne Reittier laut Method etwa 40 Minuten.',
   tip: 'Von der Mitte des Damms auf den Vorsprung fallen lassen. Die Wachen am Damm sind laut Method hochstufig, laut Warcraft Tavern Stufe 30; Method warnt unterwegs vor Gegnern bis Stufe 60.' },
 { n: 6, zone: 'Vorgebirge des Hügellands', map: 1424, en: 'Hillsbrad Foothills', place: 'Thoradinswall, Seite des Hügellands',
   pts: [{ x: 87.3, y: 49.6, l: 'Umgestürzter Wagen' }], way: ['/way #1424 87.36 49.62'],
   obj: 'Messenger Bag (Kuriertasche), hängend; direkt darunter der Hastily Rolled-Up Satchel (Hastig eingerollter Beutel)',
   objShort: 'Messenger Bag, dann Satchel darunter',
   quest: 'Kuriertasche: Adlerfaust abgeben, <b>[quest=79976]Das muss der Ort sein[/quest]</b> annehmen (79976). Danach den Beutel darunter anklicken: Quest fertig, <b>[item=211527]Gemütlicher Schlafsack[/item]</b> erhalten.',
   go: 'Zurück durch Sumpfland und Arathihochland nach Norden zum Thoradinswall. Über den umgestürzten Wagen auf die Mauer klettern, dann mehrere Sprünge (Warcraft Tavern zählt sechs).',
   tip: 'Oben durch den Raum in der Mauer, unter dem Frachtnetz hindurch, dann nach rechts schauen. Erst die Kuriertasche, dann den Beutel.' }
],
route: {
 nodes: [
  { n: 1, z: 'Brachland', c: '46,1 / 74,3', x: 100, y: 80 },
  { n: 2, z: 'Westfall', c: '37,1 / 50,1', x: 265, y: 255 },
  { n: 3, z: 'Steinkrallen', c: '40,6 / 52,4', x: 440, y: 80 },
  { n: 4, z: 'Steinkrallen', c: '39,6 / 49,8', x: 620, y: 80 },
  { n: 5, z: 'Loch Modan', c: '49,4 / 12,9', x: 780, y: 255 },
  { n: 6, z: 'Thoradinswall', c: '87,3 / 49,6', x: 920, y: 255 }
 ],
 legs: ['Zeppelin, Küste', 'Zeppelin, Flug', 'zu Fuß, Sprung', 'Zeppelin, Landweg', 'Sumpfland, Arathi'],
 alt: 'Routenschema Horde, keine Landkarte: Brachland 46,1 / 74,3 → Westfall 37,1 / 50,1 → Steinkrallengebirge 40,6 / 52,4 und 39,6 / 49,8 → Loch Modan 49,4 / 12,9 → Thoradinswall 87,3 / 49,6. Reisen per Zeppelin, Flug und zu Fuß.'
},
alliance: {
 intro: 'Die Allianz läuft dieselben Koordinaten an, nur Station 1 und 2 sind vertauscht. Ab Station 3 ist alles gleich.',
 rows: [
  ['1', 'Westfall, Gehöft der Alexstons · 37,1 / 50,1', 'Burned-Out Remains (Ausgebrannte Überreste) im Wagenwrack', 'annehmen: [quest=79008]…und diese Notiz, die Ihr gefunden habt.[/quest] (79008)'],
  ['2', 'Brachland, verbrannter Turm südlich von Camp Taurajo · 46,1 / 74,3', 'Nailed Plank (Festgenagelte Planke)', 'abgeben, annehmen: [quest=79192]Trittsteine[/quest] (79192)']
 ],
 travel: [
  '<b>Westfall → Brachland:</b> Schiff Beutebucht–Ratschet. Der Landweg durch Dämmerwald und Schlingendorntal ist laut Method der gefährlichste Teil; mehrere Tode sind einzuplanen. Alternative laut Warcraft Tavern: Schiff Menethil–Theramore.',
  '<b>Steinkrallengebirge → Loch Modan:</b> Ruhestein Eisenschmiede, ostwärts durch Dun Morogh.',
  '<b>Loch Modan → Thoradinswall:</b> durch Sumpfland und Arathihochland, oder Schiff Menethil–Süderstade und ostwärts.',
  'Beta-Fehler laut Conquest Capped: Männliche Nachtelfen passten nicht unter das Frachtnetz am Thoradinswall, auch nicht in Tiergestalt. Ob das behoben ist, war nicht zu klären.'
 ]
},
quests: [
 ['79007 / 79008', '[quest=79007]…und diese Notiz, die Ihr gefunden habt.[/quest] / …and that note you found', 'Station 2', '[item=2459]Hurtigkeitstrank[/item], [item=3388]Geringes Trollblutelixier[/item]; 1.750 EP (Conquest Capped)'],
 ['79192', '[quest=79192]Trittsteine[/quest] / Stepping Stones', 'Station 3', '[item=221498]Alter Werkzeugkasten[/item] (Tasche mit 12 Plätzen), [item=2901]Spitzhacke[/item], [item=4470]Einfaches Holz[/item], [item=4471]Feuerstein und Zunder[/item]'],
 ['79980', '[quest=79980]Weg hier[/quest] / Scramble', 'Station 4', 'Wahl: [item=281660]Eiserner Stern[/item], [item=217314]Mondsichtgewehr[/item] oder [item=217315]Präzisionsbogen[/item]; dazu [item=3464]Gefiederter Pfeil[/item], [item=3465]Explosivgeschoss[/item], [item=216619]Studentenfutter[/item]'],
 ['79974', '[quest=79974]Feuchte Angelegenheit[/quest] / Wet Job', 'Station 5', '[item=5432]Hickory-Pfeife[/item], [item=20709]Klarer Rumsey-Rum[/item]'],
 ['79975', "[quest=79975]Adlerfaust[/quest] / Eagle's Fist", 'Station 6, Kuriertasche', 'keine Gegenstände'],
 ['79976', '[quest=79976]Das muss der Ort sein[/quest] / This Must Be The Place', 'Station 6, Beutel', '[item=211527]Gemütlicher Schlafsack[/item], [item=216619]Studentenfutter[/item] (5 Stück); 1.950 EP (Conquest Capped)']
],
questsIntro: 'Questnamen wie in der Datenbank von Wowhead (deutsch und englisch), Belohnungen laut den Spieldaten von Blizzard (29.12.2026). Stückzahlen und Erfahrung stammen aus den Guides.',
rekindle: 'Am Lagerfeuer des verlassenen Lagers im Steinkrallengebirge könnt ihr mit <em>Einfaches Holz</em> und <em>Feuerstein und Zunder</em> (beides aus „Trittsteine“) die Quest [quest=80001]Neu entfachen[/quest] (Rekindle, 80001) erledigen. Für den Schlafsack ist sie nicht nötig. Zeigt das Feuer ein blaues Fragezeichen, lässt sich aber nicht anklicken, brennt es noch und muss erst ausgehen (Conquest Capped).',
bag: {
 intro: 'Ihr legt den Schlafsack auf den Boden und tretet darauf. Pro Minute Liegen erhaltet ihr einen Stapel mit 1 % mehr Erfahrung: nach 1 Minute +1 %, nach 2 Minuten +2 %, nach 3 Minuten das Maximum von +3 %. Der Bonus gilt für alle Erfahrung, auch aus Quests. Wer erneut schläft, solange der Buff noch läuft, hat laut Method und Warcraft Tavern schon nach einer Minute wieder alle drei Stapel.',
 rules: [
  '<b>Buffdauer 2 Stunden</b> (Method, Warcraft Tavern, Conquest Capped nach Korrektur am 07.11.2026). wow.gg nennt 1 Stunde.',
  '<b>Abklingzeit 1 Stunde</b> (Conquest Capped, Warcraft Tavern, wow.gg).',
  'Der Schlafsack gilt als Ort zum Ausruhen: Ihr sammelt erholte Erfahrung wie im Gasthaus und könnt dort ausloggen.',
  'Nicht nutzbar in Städten und Gasthäusern. Der Schlafsack verschwindet, wenn ihr euch etwa 100 Meter entfernt (Warcraft Tavern; die englischen Guides nennen „yards“).',
  'Gruppenmitglieder können sich mit hineinlegen. Spieler mit und ohne PvP-Markierung teilen keinen Schlafsack (Warcraft Tavern).',
  'Der Buff bleibt laut Warcraft Tavern auch nach dem Tod erhalten.',
  'Seit dem Hotfix vom 17.11.2026 (Conquest Capped): nicht beritten nutzbar, dafür an mehr Stellen platzierbar.',
  '<b>Studentenfutter</b> gibt in Forever keine erholte Erfahrung wie in Season of Discovery, sondern heilt euch.'
 ]
},
diffs: [
 '<b>Lager im Steinkrallengebirge:</b> 40,6 / 52,4 bei wow.gg und Conquest Capped, 41 / 52 bei Mein-MMO; Method nennt 54,63 / 52,44. Verwendet: 40,6 / 52,4 (drei Quellen; liegt passend 2,6 Einheiten südlich des Erdhaufens).',
 '<b>Buffdauer:</b> 2 Stunden bei Method, Warcraft Tavern und Conquest Capped (nach Korrektur am 07.11.); 1 Stunde bei wow.gg (Stand 06.11.). Verwendet: 2 Stunden.',
 '<b>Deutsche Questnamen:</b> wow.gg nennt „Steinstufen“, „Alarmstufe Rot“, „Drecksarbeit“ und „Hier muss es sein“. Wowhead und Conquest Capped nennen „Trittsteine“, „Weg hier“, „Feuchte Angelegenheit“ und „Das muss der Ort sein“. Verwendet: Wowhead (Namen aus den Spieldaten).',
 '<b>12-Platz-Tasche:</b> Wowhead nennt „Stabile Vesperdose“, Method „Old Toolbox“, Conquest Capped beide. Verwendet: Alter Werkzeugkasten (Old Toolbox), so steht es in den Spieldaten von Blizzard.',
 '<b>Trollblut-Trank:</b> Wowhead nennt „Starker Trollbluttrank“, Warcraft Tavern und Conquest Capped „Lesser“ (gering). Verwendet: Geringes Trollblutelixier (Lesser Troll’s Blood Elixir), so steht es in den Spieldaten von Blizzard.',
 '<b>Belohnungen von „Trittsteine“ und „Weg hier“:</b> Bis zum 29.12.2026 standen hier nach Wowhead auch „Bauernschaufel“ und „Silberstern“. Laut den Spieldaten von Blizzard gibt es bei „Trittsteine“ keine Bauernschaufel, und bei „Weg hier“ steht statt des Silbersterns der Eiserne Stern zur Wahl.',
 '<b>Studentenfutter:</b> wow.gg nennt 5 Stück, Warcraft Tavern 3 aus „Weg hier“ und 5 am Ende. Verwendet: 5 am Ende; für „Weg hier“ keine Zahl.',
 '<b>Abklingzeit:</b> 1 Stunde in den Forever-Guides. „Fast 3 Stunden“ bei Mein-MMO beschreibt Season of Discovery (2024).',
 '<b>Station 6:</b> wow.gg beschriftet sein Bild mit der Karte des Arathihochlands. Die Koordinaten 87,3 / 49,6 gelten in allen Quellen für das Vorgebirge des Hügellands.'
],
sourcesNote: 'Abgerufen am 16.12.2026. Die Texte sind eigene Zusammenfassungen, die gezeichneten Grafiken eigene schematische Darstellungen: Sie zeigen die Lage der Punkte auf dem 0–100-Raster der Zonenkarte, aber keine Spielgrafik. Wer angemeldet ist und die Karten der Gilde sehen darf, sieht an den Stationen stattdessen die Karte der Zone (© Blizzard Entertainment). Fremde Texte und Bilder von Guides wurden nicht übernommen. Icy Veins und Playnews ließen sich nicht abrufen und sind nicht berücksichtigt.',
sources: [
 ['Method', 'How to Unlock the Cozy Sleeping Bag in WoW Forever', 'https://www.method.gg/wow-forever/how-to-unlock-the-cozy-sleeping-bag-in-wow-forever', 'Roguery, 12.11.2026; Koordinaten mit Nachkommastellen, Karten-IDs, Reisewege'],
 ['Conquest Capped', 'WoW Forever Gemütlicher Schlafsack Guide', 'https://conquestcapped.com/guides/de/wow-forever/wow-forever-cozy-sleeping-bag/', 'Sibop, aktualisiert 25.11.2026; Boost-Anbieter'],
 ['wow.gg', 'Gemütlicher Schlafsack', 'https://wow.gg/de/guides/cozy-sleeping-bag', 'Fouren, aktualisiert 06.11.2026'],
 ['Warcraft Tavern', 'Cozy Sleeping Bag Guide', 'https://www.warcrafttavern.com/forever/guides/cozy-sleeping-bag/', 'Luxrah; Reisewege, Regeln des Schlafsacks'],
 ['Wowhead', 'This Must Be The Place (Quest 79976) und Vorgänger', 'https://www.wowhead.com/forever/quest=79976/this-must-be-the-place', 'Questnamen deutsch und englisch, Belohnungen'],
 ['Mein-MMO', 'WoW-Spieler feiern das Item „Gemütlicher Schlafsack“', 'https://mein-mmo.de/wow-spieler-gemuetlicher-schlafsack-zwingt-euch-zur-pause/', '12.02.2024, Season of Discovery; nur für deutsche Objektnamen herangezogen']
]
});
