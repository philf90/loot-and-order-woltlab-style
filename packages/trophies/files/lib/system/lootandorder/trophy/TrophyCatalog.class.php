<?php

namespace wcf\system\lootandorder\trophy;

/**
 * Katalog der Gilden-Trophäen (Trophäen-Paket ab 0.1.0, docs/roster-0.13.0-plan.md §3.2 und §3.3; Entscheidung des
 * Inhabers 2026-12-12: alle 36 Katalogeinträge, Klassenwappen als 9 Einzeltrophäen, eigene Bilder, Entzug nur bei
 * Zustands-Trophäen). Schlüssel = Bild-ID des Grafikpakets (`assets/trophies/manifest.json`, Bild
 * `images/lootandorder/trophies/<schlüssel>.png`). Ohne Core aufrufbar (Build-Prüfung gegen das Manifest).
 *
 * Bedingungen: Objekttyp der Definition `com.woltlab.wcf.condition.trophy` => gespeicherte Daten, genau wie sie das
 * ACP-Formular speichern würde (Core: AbstractIntegerCondition `greaterThan`; Roster 0.13.0: Felder der
 * Trophäen-Bedingungen, Auswahlwerte als Zeichenkette).
 *
 * @license MIT
 */
final class TrophyCatalog
{
    /**
     * Kategorien in Anzeigereihenfolge: Schlüssel => [Deutsch, Englisch].
     */
    public const CATEGORIES = [
        'forum' => ['Lager & Forum', 'Camp & forum'],
        'loyalty' => ['Charakter & Treue', 'Character & loyalty'],
        'levels' => ['Stufen', 'Levels'],
        'roles' => ['Rollen & Klassen', 'Roles & classes'],
        'professions' => ['Berufe & Rezepte', 'Professions & recipes'],
        'ranks' => ['Gildenrang', 'Guild rank'],
        'honours' => ['Ehrungen', 'Honours'],
    ];

    private const ROSTER = 'de.pf90.lootandorder.roster.trophy.';

    /**
     * Klassen-ID (Blizzard) => [Bild-Schlüssel, Titel de, Titel en, Beschreibung de, Beschreibung en].
     */
    private const CRESTS = [
        11 => ['druid', 'Wappen der Druiden', 'Crest of the Druids', 'Der Hauptcharakter in der Gilde ist ein Druide.', 'The main character in the guild is a druid.'],
        3 => ['hunter', 'Wappen der Jäger', 'Crest of the Hunters', 'Der Hauptcharakter in der Gilde ist ein Jäger.', 'The main character in the guild is a hunter.'],
        8 => ['mage', 'Wappen der Magier', 'Crest of the Mages', 'Der Hauptcharakter in der Gilde ist ein Magier.', 'The main character in the guild is a mage.'],
        2 => ['paladin', 'Wappen der Paladine', 'Crest of the Paladins', 'Der Hauptcharakter in der Gilde ist ein Paladin.', 'The main character in the guild is a paladin.'],
        5 => ['priest', 'Wappen der Priester', 'Crest of the Priests', 'Der Hauptcharakter in der Gilde ist ein Priester.', 'The main character in the guild is a priest.'],
        4 => ['rogue', 'Wappen der Schurken', 'Crest of the Rogues', 'Der Hauptcharakter in der Gilde ist ein Schurke.', 'The main character in the guild is a rogue.'],
        7 => ['shaman', 'Wappen der Schamanen', 'Crest of the Shamans', 'Der Hauptcharakter in der Gilde ist ein Schamane.', 'The main character in the guild is a shaman.'],
        9 => ['warlock', 'Wappen der Hexenmeister', 'Crest of the Warlocks', 'Der Hauptcharakter in der Gilde ist ein Hexenmeister.', 'The main character in the guild is a warlock.'],
        1 => ['warrior', 'Wappen der Krieger', 'Crest of the Warriors', 'Der Hauptcharakter in der Gilde ist ein Krieger.', 'The main character in the guild is a warrior.'],
    ];

    private function __construct()
    {
    }

    /**
     * Alle Trophäen in Anzeigereihenfolge: Schlüssel => [category, title => [de, en], description => [de, en],
     * auto (automatisch vergeben), revoke (automatisch entziehen), conditions].
     *
     * @return array<string, array{category: string, title: array{0: string, 1: string}, description: array{0: string, 1: string}, auto: bool, revoke: bool, conditions: array<string, array<string, mixed>>}>
     */
    public static function trophies(): array
    {
        $t = [];
        $add = static function (string $key, string $category, array $title, array $description, array $conditions, bool $revoke = false) use (&$t): void {
            $t[$key] = [
                'category' => $category,
                'title' => $title,
                'description' => $description,
                'auto' => $conditions !== [],
                'revoke' => $revoke,
                'conditions' => $conditions,
            ];
        };

        // Lager & Forum: Bedingungen des Core, nie entziehen
        $add('erster-funke', 'forum', ['Erster Funke', 'First Spark'], ['Hat den ersten Beitrag zum Gildenleben geleistet.', 'Made the first contribution to guild life.'], ['com.woltlab.wcf.activityPoints' => ['greaterThan' => 0]]);
        $add('stimme-im-kriegsrat', 'forum', ['Stimme im Kriegsrat', 'Voice in the War Council'], ['Ist im Forum regelmäßig zu hören.', 'Is heard regularly in the forum.'], ['com.woltlab.wcf.activityPoints' => ['greaterThan' => 250]]);
        $add('gehoert-am-lagerfeuer', 'forum', ['Gehört am Lagerfeuer', 'Heard at the Campfire'], ['Die Beiträge kommen bei der Gilde an.', 'The posts resonate with the guild.'], ['com.woltlab.wcf.likesReceived' => ['greaterThan' => 25]]);
        $add('ein-mond-im-lager', 'forum', ['Ein Mond im Lager', 'A Moon in Camp'], ['Seit einem Monat dabei.', 'Has been with us for a month.'], ['com.woltlab.wcf.registrationDateInterval' => ['greaterThan' => 30]]);
        $add('ein-jahr-unter-dem-banner', 'forum', ['Ein Jahr unter dem Banner', 'A Year under the Banner'], ['Ein Jahr Loot & Order.', 'One year of Loot & Order.'], ['com.woltlab.wcf.registrationDateInterval' => ['greaterThan' => 365]]);
        $add('trophaeensammler', 'forum', ['Trophäensammler', 'Trophy Collector'], ['Zehn Trophäen errungen.', 'Earned ten trophies.'], ['com.woltlab.wcf.trophyPoints' => ['greaterThan' => 9]]);

        // Charakter & Treue: Zustand, entziehen
        $add('blut-und-ehre', 'loyalty', ['Blut und Ehre', 'Blood and Honour'], ['Hat das Battle.net-Konto verknüpft und die Charaktere nachgewiesen.', 'Linked the Battle.net account and proved the characters.'], [self::ROSTER . 'battleNet' => ['battleNet' => 1]], true);
        $add('unter-dem-banner', 'loyalty', ['Unter dem Banner', 'Under the Banner'], ['Kämpft mit mindestens einem Charakter für Loot & Order.', 'Fights for Loot & Order with at least one character.'], [self::ROSTER . 'guildCharacters' => ['minCharacters' => 1]], true);
        $add('grossfamilie', 'loyalty', ['Großfamilie', 'Extended Family'], ['Drei oder mehr Charaktere in der Gilde.', 'Three or more characters in the guild.'], [self::ROSTER . 'guildCharacters' => ['minCharacters' => 3]], true);

        // Stufen: Erfolg, nicht entziehen (außer „Frisch aufgestiegen“, die wandert)
        foreach ([
            ['erste-narben', 10, 'Erste Narben', 'First Scars', 'Ein Gildencharakter hat Stufe 10 erreicht. Ab hier zeigt die Armory Ausrüstung und Berufe.', 'A guild character reached level 10. From here the armory shows equipment and professions.'],
            ['kampferprobt', 20, 'Kampferprobt', 'Battle-Tested', 'Ein Gildencharakter hat Stufe 20 erreicht.', 'A guild character reached level 20.'],
            ['veteran-der-steppe', 30, 'Veteran der Steppe', 'Veteran of the Barrens', 'Ein Gildencharakter hat Stufe 30 erreicht.', 'A guild character reached level 30.'],
            ['sturmerprobt', 40, 'Sturmerprobt', 'Storm-Hardened', 'Ein Gildencharakter hat Stufe 40 erreicht.', 'A guild character reached level 40.'],
            ['eisenhart', 50, 'Eisenhart', 'Iron-Willed', 'Ein Gildencharakter hat Stufe 50 erreicht.', 'A guild character reached level 50.'],
        ] as [$key, $level, $de, $en, $descDe, $descEn]) {
            $add($key, 'levels', [$de, $en], [$descDe, $descEn], [self::ROSTER . 'level' => ['minLevel' => $level, 'minCount' => 1]]);
        }
        $add('gipfel-der-macht', 'levels', ['Gipfel der Macht', 'Peak of Power'], ['Ein Gildencharakter hat die Höchststufe erreicht.', 'A guild character reached the maximum level.'], [self::ROSTER . 'level' => ['maxLevel' => 1, 'minCount' => 1]]);
        $add('heerschar', 'levels', ['Heerschar', 'Warhost'], ['Drei Gildencharaktere auf Höchststufe.', 'Three guild characters at the maximum level.'], [self::ROSTER . 'level' => ['maxLevel' => 1, 'minCount' => 3]]);
        $add('frisch-aufgestiegen', 'levels', ['Frisch aufgestiegen', 'Freshly Risen'], ['Hat in den letzten 7 Tagen eine Stufe gewonnen. Wandert von selbst weiter.', 'Gained a level within the last 7 days. Moves on by itself.'], [self::ROSTER . 'levelUp' => ['days' => 7]], true);

        // Rollen & Klassen: Rolle und Klasse sind Zustand (entziehen), Klassensammler ist Erfolg
        $add('schildwall', 'roles', ['Schildwall', 'Shield Wall'], ['Steht als Tank in vorderster Reihe.', 'Stands in the front line as a tank.'], [self::ROSTER . 'roleClass' => ['roles' => ['tank']]], true);
        $add('heilende-haende', 'roles', ['Heilende Hände', 'Healing Hands'], ['Hält die Gruppe am Leben.', 'Keeps the group alive.'], [self::ROSTER . 'roleClass' => ['roles' => ['healer']]], true);
        $add('vielseitig', 'roles', ['Vielseitig', 'Versatile'], ['Kann Tank, Heiler und Schaden.', 'Can tank, heal and deal damage.'], [self::ROSTER . 'roleClass' => ['roles' => ['tank', 'healer', 'damage']]], true);
        foreach (self::CRESTS as $classID => [$image, $de, $en, $descDe, $descEn]) {
            $add('klassenwappen-' . $image, 'roles', [$de, $en], [$descDe, $descEn], [self::ROSTER . 'roleClass' => ['classID' => (string)$classID]], true);
        }
        $add('klassensammler', 'roles', ['Klassensammler', 'Class Collector'], ['Fünf verschiedene Klassen auf Stufe 20 oder höher.', 'Five different classes at level 20 or higher.'], [self::ROSTER . 'level' => ['minLevel' => 20, 'minCount' => 1, 'minClasses' => 5]]);

        // Berufe & Rezepte: Erfolg, nicht entziehen (außer „Einziger seiner Art“, Zustand)
        $add('geselle', 'professions', ['Geselle', 'Journeyman'], ['Ein Hauptberuf auf Fertigkeit 150.', 'A primary profession at skill 150.'], [self::ROSTER . 'profession' => ['profession' => 'primary', 'minSkill' => 150]]);
        $add('experte', 'professions', ['Experte', 'Expert'], ['Ein Hauptberuf auf Fertigkeit 225.', 'A primary profession at skill 225.'], [self::ROSTER . 'profession' => ['profession' => 'primary', 'minSkill' => 225]]);
        $add('meister-seines-fachs', 'professions', ['Meister seines Fachs', 'Master of the Craft'], ['Ein Hauptberuf auf Fertigkeit 300.', 'A primary profession at skill 300.'], [self::ROSTER . 'profession' => ['profession' => 'primary', 'minSkill' => 300]]);
        $add('feldkoch', 'professions', ['Feldkoch', 'Field Cook'], ['Kochkunst auf 150.', 'Cooking at 150.'], [self::ROSTER . 'profession' => ['profession' => '185', 'minSkill' => 150]]);
        $add('feldscher', 'professions', ['Feldscher', 'Field Medic'], ['Erste Hilfe auf 150.', 'First Aid at 150.'], [self::ROSTER . 'profession' => ['profession' => '129', 'minSkill' => 150]]);
        $add('geduld-des-anglers', 'professions', ['Geduld des Anglers', 'Patience of the Angler'], ['Angeln auf 150.', 'Fishing at 150.'], [self::ROSTER . 'profession' => ['profession' => '356', 'minSkill' => 150]]);
        $add('rezeptbuch', 'professions', ['Rezeptbuch', 'Recipe Book'], ['Kennt 100 Rezepte über alle eigenen Gildencharaktere.', 'Knows 100 recipes across all own guild characters.'], [self::ROSTER . 'recipes' => ['minRecipes' => 100]]);
        $add('einziger-seiner-art', 'professions', ['Einziger seiner Art', 'One of a Kind'], ['Kennt ein Rezept, das sonst niemand in der Gilde beherrscht.', 'Knows a recipe nobody else in the guild has mastered.'], [self::ROSTER . 'recipes' => ['uniqueRecipe' => 1]], true);

        // Gildenrang: Zustand, entziehen
        $add('gildenleitung', 'ranks', ['Gildenleitung', 'Guild Leadership'], ['Führt Loot & Order.', 'Leads Loot & Order.'], [self::ROSTER . 'rank' => ['rankBadge' => 'leadership']], true);
        $add('offizier', 'ranks', ['Offizier', 'Officer'], ['Trägt Verantwortung für die Gilde.', 'Carries responsibility for the guild.'], [self::ROSTER . 'rank' => ['rankBadge' => 'officer']], true);

        // Ehrungen: manuell durch Offiziere
        $add('gruendungsmitglied', 'honours', ['Gründungsmitglied', 'Founding Member'], ['War von Anfang an dabei.', 'Has been there from the start.'], []);
        $add('bezwinger', 'honours', ['Bezwinger', 'Vanquisher'], ['Für einen Schlachtzugs- oder Dungeonerfolg der Gilde.', 'For a raid or dungeon success of the guild.'], []);
        $add('helfende-hand', 'honours', ['Helfende Hand', 'Helping Hand'], ['Hat anderen geholfen, ob mit Handwerk, Gold oder Begleitung.', 'Helped others, with crafting, gold or company.'], []);
        $add('werber', 'honours', ['Werber', 'Recruiter'], ['Hat ein neues Mitglied für die Gilde gewonnen.', 'Won a new member for the guild.'], []);

        return $t;
    }
}
