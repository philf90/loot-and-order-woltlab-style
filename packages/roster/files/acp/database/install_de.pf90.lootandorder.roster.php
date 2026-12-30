<?php

/**
 * Datenbanktabellen des Roster-Pakets (docs/roster-package.md §3).
 *
 * - lootandorder_character: Charakterdaten aus der Blizzard-API. Schlüssel ist die Blizzard-Charakter-ID je Region
 *   (Phase 2: ID in Roster, Profil und /status identisch). Löschregeln: docs/guild-plugins-evaluation.md §2.6.
 *   Ab 0.14.0 mit `lastLogin` (Zeitpunkt „zuletzt online“ aus dem Charakterprofil).
 * - lootandorder_character_to_user: Zuordnung Charakter → Forenbenutzer (höchstens ein Benutzer je Charakter),
 *   Nachweisart „battlenet“ (Besitznachweis) oder „officer“ (manuell, Rückfallweg). Ab 0.9.0 mit der vom Besitzer
 *   gewählten Spezialisierung (Blizzard-ID, GameData::SPECIALIZATIONS) und Rolle (GameData::ROLES); beides gehört zur
 *   Zuordnung und entfällt mit ihr bzw. beim Wechsel des Benutzers. Ab 0.21.0 ruht eine Zuordnung durch Offiziere,
 *   solange der Charakter nicht in der Gilde ist (CharacterStore::ACTIVE_ASSIGNMENT).
 * - lootandorder_battlenet_account: verknüpftes Battle.net-Konto je Benutzer (nur die Konto-ID, keine BattleTag).
 * - lootandorder_character_armory (ab 0.8.0): zwischengespeicherte Armory-Daten je Charakter (aufbereitetes JSON aus
 *   ArmoryData, kein Rohabruf); Löschung mit dem Charakter und spätestens nach 30 Tagen ohne Abruf.
 * - lootandorder_armory_image (ab 0.8.0): lokal zwischengespeicherte Bilder der Armory (Charakterbilder, Item-Symbole),
 *   damit der Browser keine Bilder von Blizzard-Servern lädt; Löschung wie oben.
 * - lootandorder_character_level_up (ab 0.10.0): Aufstiege (alte und neue Stufe, Zeitpunkt des Abrufs, der die neue
 *   Stufe zuerst sah), geschrieben von CharacterStore; Löschung mit dem Charakter und nach 30 Tagen (ProfileRefresh).
 * - lootandorder_character_profession (ab 0.10.0): Berufe je Roster-Charakter aus dem Armory-Abruf (CharacterArmory)
 *   für das Berufe-Verzeichnis; Löschung mit dem Charakter und nach 30 Tagen ohne Abruf (wie die Armory).
 * - lootandorder_character_recipe (ab 0.11.0): bekannte Rezepte je Roster-Charakter aus dem Armory-Abruf
 *   (CharacterArmory) für das Rezept-Verzeichnis; Löschung mit dem Charakter und nach 30 Tagen ohne Abruf.
 * - lootandorder_recipe (ab 0.11.0): Rezept-Katalog (Spieldaten, keine Personendaten) mit Namen in der Forensprache,
 *   hergestelltem Gegenstand und Reagenzien aus /data/wow/recipe/{id} (RecipeRefresh); bleibt bestehen. Ab 0.18.0 mit
 *   dem Tooltip des hergestellten Gegenstands aus /data/wow/item/{id}.
 * - lootandorder_talent_tree (ab 0.27.0): die 27 Talentbäume (Spieldaten, keine Personendaten) in der Forensprache aus
 *   /data/wow/talent-tree/ (TalentTreeRefresh); bleibt bestehen. Die Ränge je Charakter stehen in den Armory-Daten.
 * - lootandorder_character_activity, …_character_quest, …_character_boss_kill (ab 0.28.0): offene Quests und
 *   Dungeon-Siege je Charakter und der Login, zu dem sie gehören (CharacterActivity); Löschung mit dem Charakter und nach
 *   30 Tagen ohne Bestätigung bei Blizzard.
 * - lootandorder_character_statistic, …_character_statistic_gain (ab 0.29.0): ausgewählte Statistikwerte je Charakter und ihr
 *   Zuwachs je Monat (CharacterStatistics); Löschung wie bei den Quests, der Zuwachs außerdem nach dem Folgemonat.
 * - lootandorder_character_reputation (ab 0.38.0): Ruf je Charakter der Gilde und Fraktion (CharacterReputation); Löschung wie bei den
 *   Quests, außerdem sofort, wenn der Besitzer die Anzeige abschaltet.
 * - lootandorder_character_attunement (ab 0.39.0): erledigte Quests der Einstimmung für Onyxias Hort je Charakter der Gilde ab Stufe 55
 *   (RaidAttunement); Löschung wie bei den Quests, außerdem sofort, wenn der Besitzer die Quests verbirgt.
 * - lootandorder_quest (ab 0.28.0): Quest-Katalog (Spieldaten, keine Personendaten) mit Titel, Gebiet und Typ in der
 *   Forensprache aus /data/wow/quest/{id} (QuestRefresh); Quests, die niemand mehr offen hat, entfallen nach 30 Tagen.
 * - lootandorder_market_item (ab 0.30.0): Preise des Auktionshauses für das Material der Rezepte und die Waren der Box
 *   „Marktpreise“, ab 0.31.0 für alle angebotenen Gegenstände (MarketRefresh, MarketItemNames), nur der letzte Stand, keine
 *   Personendaten.
 * - lootandorder_recipe_value (ab 0.30.0): daraus berechnete Werte je Rezept für die Werkbank.
 * - lootandorder_item (ab 0.32.0): Verzeichnis der Gegenstände (Spieldaten, keine Personendaten) für die Links in Beiträgen, mit den Werten
 *   der verlinkten (ItemDirectory, ItemDetails, ItemRefresh); bleibt bestehen.
 * - lootandorder_quest_directory (ab 0.33.0): Verzeichnis aller Quests aus WoW Forever (Spieldaten, keine Personendaten) für die Links in
 *   Beiträgen, mit den Angaben der verlinkten und der offenen (QuestDirectory, QuestDetails, QuestLinkRefresh), ab 0.35.0 auch mit Beginn
 *   und Abgabe (QuestPlaceRefresh); bleibt bestehen.
 * - lootandorder_quest_map (ab 0.36.0): Karten der Zonen für den Quest-Tooltip, im ACP hochgeladen (QuestMaps); keine Personendaten.
 *
 * Wird bei Installation und Update ausgeführt (idempotent, DatabaseTableChangeProcessor); die Tabellen entfernt der
 * Core bei der Deinstallation über das SQL-Log des Pakets.
 *
 * @license MIT
 */

use wcf\system\database\table\column\BigintDatabaseTableColumn;
use wcf\system\database\table\column\DefaultFalseBooleanDatabaseTableColumn;
use wcf\system\database\table\column\IntDatabaseTableColumn;
use wcf\system\database\table\column\MediumblobDatabaseTableColumn;
use wcf\system\database\table\column\MediumtextDatabaseTableColumn;
use wcf\system\database\table\column\NotNullInt10DatabaseTableColumn;
use wcf\system\database\table\column\NotNullVarchar191DatabaseTableColumn;
use wcf\system\database\table\column\ObjectIdDatabaseTableColumn;
use wcf\system\database\table\column\SmallintDatabaseTableColumn;
use wcf\system\database\table\column\TextDatabaseTableColumn;
use wcf\system\database\table\column\TinyintDatabaseTableColumn;
use wcf\system\database\table\column\VarcharDatabaseTableColumn;
use wcf\system\database\table\DatabaseTable;
use wcf\system\database\table\index\DatabaseTableForeignKey;
use wcf\system\database\table\index\DatabaseTableIndex;
use wcf\system\database\table\index\DatabaseTablePrimaryIndex;

return [
    DatabaseTable::create('wcf1_lootandorder_character')
        ->columns([
            ObjectIdDatabaseTableColumn::create('characterID'),
            VarcharDatabaseTableColumn::create('region')
                ->length(2)
                ->notNull(),
            IntDatabaseTableColumn::create('blizzardCharacterID')
                ->length(10)
                ->notNull(),
            NotNullVarchar191DatabaseTableColumn::create('slug'),
            VarcharDatabaseTableColumn::create('name')
                ->length(100)
                ->notNull(),
            VarcharDatabaseTableColumn::create('surname')
                ->length(100)
                ->notNull()
                ->defaultValue(''),
            TinyintDatabaseTableColumn::create('level')
                ->length(3)
                ->notNull()
                ->defaultValue(0),
            SmallintDatabaseTableColumn::create('classID')
                ->length(5)
                ->notNull()
                ->defaultValue(0),
            SmallintDatabaseTableColumn::create('raceID')
                ->length(5)
                ->notNull()
                ->defaultValue(0),
            VarcharDatabaseTableColumn::create('faction')
                ->length(20)
                ->notNull()
                ->defaultValue(''),
            // Rang im Gilden-Roster (0 = Gildenleitung); NULL = nicht (mehr) im Roster der eingestellten Gilde
            TinyintDatabaseTableColumn::create('guildRank')
                ->length(3)
                ->defaultValue(null),
            // Zeitpunkt des letzten erfolgreichen Roster-Abrufs, in dem der Charakter enthalten war
            NotNullInt10DatabaseTableColumn::create('lastRosterSeen')
                ->defaultValue(0),
            // aufeinanderfolgende erfolgreiche Roster-Abrufe ohne den Charakter
            TinyintDatabaseTableColumn::create('rosterMissingCount')
                ->length(3)
                ->notNull()
                ->defaultValue(0),
            // ab 0.21.0: Abruf, in dem der Charakter zuerst fehlte (0 = fehlt nicht); Austritt frühestens
            // CharacterStore::LEAVE_AFTER danach
            NotNullInt10DatabaseTableColumn::create('rosterMissingSince')
                ->defaultValue(0),
            // letzter erfolgreicher Abruf von Daten dieses Charakters (Roster, Profil oder Battle.net-Kontoübersicht)
            NotNullInt10DatabaseTableColumn::create('lastUpdate')
                ->defaultValue(0),
            NotNullInt10DatabaseTableColumn::create('time')
                ->defaultValue(0),
            // letzter Profilabruf der 30-Tage-Aktualisierung (ProfileRefresh) und sein Ergebnis
            NotNullInt10DatabaseTableColumn::create('lastProfileAttempt')
                ->defaultValue(0),
            VarcharDatabaseTableColumn::create('profileStatus')
                ->length(20)
                ->notNull()
                ->defaultValue(''),
            // ab 0.22.0: Fehler der API in Folge (RefreshBackoff)
            TinyintDatabaseTableColumn::create('profileFailures')
                ->length(3)
                ->notNull()
                ->defaultValue(0),
            // ab 0.14.0: `last_login_timestamp` des Charakterprofils in Sekunden (laut Blizzard-Forum der Zeitpunkt des
            // Ausloggens, nicht belegt); NULL = noch nie aus einem Profil gelesen. Anzeige nur mit dem Gruppenrecht
            // user.lootandorder.canViewLastLogin
            IntDatabaseTableColumn::create('lastLogin')
                ->length(10)
                ->defaultValue(null),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()
                ->columns(['characterID']),
            DatabaseTableIndex::create('lastUpdate')
                ->columns(['lastUpdate']),
            DatabaseTableIndex::create('regionCharacter')
                ->type(DatabaseTableIndex::UNIQUE_TYPE)
                ->columns(['region', 'blizzardCharacterID']),
            DatabaseTableIndex::create('slug')
                ->columns(['slug']),
            DatabaseTableIndex::create('guildRank')
                ->columns(['guildRank']),
        ]),

    DatabaseTable::create('wcf1_lootandorder_character_to_user')
        ->columns([
            NotNullInt10DatabaseTableColumn::create('characterID'),
            NotNullInt10DatabaseTableColumn::create('userID'),
            VarcharDatabaseTableColumn::create('verification')
                ->length(20)
                ->notNull()
                ->defaultValue('battlenet'),
            DefaultFalseBooleanDatabaseTableColumn::create('isMain'),
            NotNullInt10DatabaseTableColumn::create('time')
                ->defaultValue(0),
            // Offizier, der die Zuordnung vorgenommen hat (nur bei „officer“; NULL bei Battle.net oder gelöschtem Benutzer)
            IntDatabaseTableColumn::create('assignedBy')
                ->length(10)
                ->defaultValue(null),
            // ab 0.9.0: Auswahl des Besitzers auf „Meine Charaktere“ (NULL = nicht angegeben)
            SmallintDatabaseTableColumn::create('specializationID')
                ->length(5)
                ->defaultValue(null),
            VarcharDatabaseTableColumn::create('role')
                ->length(10)
                ->defaultValue(null),
            // ab 0.28.0: Der Besitzer blendet die offenen Quests und (ab 0.39.0) die Einstimmung aus (Vorgabe sichtbar)
            DefaultFalseBooleanDatabaseTableColumn::create('hideQuests'),
            // ab 0.29.0: Der Besitzer lässt den Charakter nicht in den Bestwerten der Ruhmeshalle nennen (Vorgabe sichtbar)
            DefaultFalseBooleanDatabaseTableColumn::create('hideStatistics'),
            // ab 0.38.0: Der Besitzer lässt den Ruf nicht auf der Armory-Seite zeigen (Vorgabe sichtbar)
            DefaultFalseBooleanDatabaseTableColumn::create('hideReputation'),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()
                ->columns(['characterID']),
            DatabaseTableIndex::create('userID')
                ->columns(['userID']),
            DatabaseTableIndex::create('assignedBy')
                ->columns(['assignedBy']),
        ])
        ->foreignKeys([
            DatabaseTableForeignKey::create()
                ->columns(['characterID'])
                ->referencedTable('wcf1_lootandorder_character')
                ->referencedColumns(['characterID'])
                ->onDelete('CASCADE'),
            DatabaseTableForeignKey::create()
                ->columns(['userID'])
                ->referencedTable('wcf1_user')
                ->referencedColumns(['userID'])
                ->onDelete('CASCADE'),
            DatabaseTableForeignKey::create()
                ->columns(['assignedBy'])
                ->referencedTable('wcf1_user')
                ->referencedColumns(['userID'])
                ->onDelete('SET NULL'),
        ]),

    DatabaseTable::create('wcf1_lootandorder_battlenet_account')
        ->columns([
            NotNullInt10DatabaseTableColumn::create('userID'),
            VarcharDatabaseTableColumn::create('region')
                ->length(2)
                ->notNull(),
            // Battle.net-Konto-ID („sub“/„id“ aus /oauth/userinfo)
            NotNullVarchar191DatabaseTableColumn::create('accountID'),
            NotNullInt10DatabaseTableColumn::create('time')
                ->defaultValue(0),
            NotNullInt10DatabaseTableColumn::create('lastUpdate')
                ->defaultValue(0),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()
                ->columns(['userID']),
            DatabaseTableIndex::create('regionAccount')
                ->type(DatabaseTableIndex::UNIQUE_TYPE)
                ->columns(['region', 'accountID']),
        ])
        ->foreignKeys([
            DatabaseTableForeignKey::create()
                ->columns(['userID'])
                ->referencedTable('wcf1_user')
                ->referencedColumns(['userID'])
                ->onDelete('CASCADE'),
        ]),

    DatabaseTable::create('wcf1_lootandorder_character_armory')
        ->columns([
            NotNullInt10DatabaseTableColumn::create('characterID'),
            // ArmoryData::fromResponses() als JSON; leer, solange noch kein Abruf gelungen ist
            MediumtextDatabaseTableColumn::create('data'),
            // letzter erfolgreicher Abruf (Grundlage der Anzeige und der 30-Tage-Löschung)
            NotNullInt10DatabaseTableColumn::create('lastFetch')
                ->defaultValue(0),
            // letzter Abrufversuch und sein Ergebnis (CharacterArmory::STATUS_*)
            NotNullInt10DatabaseTableColumn::create('lastAttempt')
                ->defaultValue(0),
            VarcharDatabaseTableColumn::create('status')
                ->length(20)
                ->notNull()
                ->defaultValue(''),
            // ab 0.22.0: Fehler der API in Folge (RefreshBackoff)
            TinyintDatabaseTableColumn::create('failures')
                ->length(3)
                ->notNull()
                ->defaultValue(0),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()
                ->columns(['characterID']),
            DatabaseTableIndex::create('lastFetch')
                ->columns(['lastFetch']),
        ])
        ->foreignKeys([
            DatabaseTableForeignKey::create()
                ->columns(['characterID'])
                ->referencedTable('wcf1_lootandorder_character')
                ->referencedColumns(['characterID'])
                ->onDelete('CASCADE'),
        ]),

    DatabaseTable::create('wcf1_lootandorder_armory_image')
        ->columns([
            // z. B. „character-<characterID>-avatar|main“ oder „item-<mediaID>“ (ArmoryImages::isValidKey())
            VarcharDatabaseTableColumn::create('imageKey')
                ->length(64)
                ->notNull(),
            // Charakterbilder: Charakter (Löschung mit ihm); Item-Symbole: NULL
            IntDatabaseTableColumn::create('characterID')
                ->length(10)
                ->defaultValue(null),
            VarcharDatabaseTableColumn::create('mimeType')
                ->length(20)
                ->notNull()
                ->defaultValue(''),
            MediumblobDatabaseTableColumn::create('data'),
            // ab 0.27.0: Maße in Pixeln (Gildenfoto); NULL = von einer älteren Version gespeichert
            SmallintDatabaseTableColumn::create('width')
                ->length(5)
                ->defaultValue(null),
            SmallintDatabaseTableColumn::create('height')
                ->length(5)
                ->defaultValue(null),
            NotNullInt10DatabaseTableColumn::create('time')
                ->defaultValue(0),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()
                ->columns(['imageKey']),
            DatabaseTableIndex::create('characterID')
                ->columns(['characterID']),
            DatabaseTableIndex::create('time')
                ->columns(['time']),
        ])
        ->foreignKeys([
            DatabaseTableForeignKey::create()
                ->columns(['characterID'])
                ->referencedTable('wcf1_lootandorder_character')
                ->referencedColumns(['characterID'])
                ->onDelete('CASCADE'),
        ]),

    DatabaseTable::create('wcf1_lootandorder_character_level_up')
        ->columns([
            ObjectIdDatabaseTableColumn::create('levelUpID'),
            NotNullInt10DatabaseTableColumn::create('characterID'),
            TinyintDatabaseTableColumn::create('oldLevel')
                ->length(3)
                ->notNull()
                ->defaultValue(0),
            TinyintDatabaseTableColumn::create('newLevel')
                ->length(3)
                ->notNull()
                ->defaultValue(0),
            NotNullInt10DatabaseTableColumn::create('time')
                ->defaultValue(0),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()
                ->columns(['levelUpID']),
            // je Charakter und erreichter Stufe ein Eintrag (INSERT IGNORE): zwei gleichzeitige Abrufe, die denselben
            // Aufstieg sehen (Armory-Seite und Cronjob), schreiben ihn nur einmal
            DatabaseTableIndex::create('characterLevel')
                ->type(DatabaseTableIndex::UNIQUE_TYPE)
                ->columns(['characterID', 'newLevel']),
            DatabaseTableIndex::create('time')
                ->columns(['time']),
        ])
        ->foreignKeys([
            DatabaseTableForeignKey::create()
                ->columns(['characterID'])
                ->referencedTable('wcf1_lootandorder_character')
                ->referencedColumns(['characterID'])
                ->onDelete('CASCADE'),
        ]),

    DatabaseTable::create('wcf1_lootandorder_character_profession')
        ->columns([
            ObjectIdDatabaseTableColumn::create('characterProfessionID'),
            NotNullInt10DatabaseTableColumn::create('characterID'),
            // Blizzard-Berufs-ID (GameData::PROFESSIONS, Sprachvariable wcf.lootandorder.profession.<id>)
            NotNullInt10DatabaseTableColumn::create('professionID'),
            // Name aus der API (englisch), nur für Berufe ohne Sprachvariable
            VarcharDatabaseTableColumn::create('name')
                ->length(100)
                ->notNull()
                ->defaultValue(''),
            SmallintDatabaseTableColumn::create('skill')
                ->length(5)
                ->notNull()
                ->defaultValue(0),
            SmallintDatabaseTableColumn::create('maxSkill')
                ->length(5)
                ->notNull()
                ->defaultValue(0),
            DefaultFalseBooleanDatabaseTableColumn::create('isPrimary'),
            // letzter erfolgreicher Armory-Abruf (30-Tage-Löschung wie lootandorder_character_armory.lastFetch)
            NotNullInt10DatabaseTableColumn::create('time')
                ->defaultValue(0),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()
                ->columns(['characterProfessionID']),
            DatabaseTableIndex::create('characterProfession')
                ->type(DatabaseTableIndex::UNIQUE_TYPE)
                ->columns(['characterID', 'professionID']),
            DatabaseTableIndex::create('professionID')
                ->columns(['professionID']),
            DatabaseTableIndex::create('time')
                ->columns(['time']),
        ])
        ->foreignKeys([
            DatabaseTableForeignKey::create()
                ->columns(['characterID'])
                ->referencedTable('wcf1_lootandorder_character')
                ->referencedColumns(['characterID'])
                ->onDelete('CASCADE'),
        ]),

    DatabaseTable::create('wcf1_lootandorder_character_recipe')
        ->columns([
            NotNullInt10DatabaseTableColumn::create('characterID'),
            NotNullInt10DatabaseTableColumn::create('recipeID'),
            // Blizzard-Berufs-ID, unter der der Charakter das Rezept kennt (wie lootandorder_character_profession)
            NotNullInt10DatabaseTableColumn::create('professionID'),
            // letzter erfolgreicher Armory-Abruf (30-Tage-Löschung wie lootandorder_character_profession.time)
            NotNullInt10DatabaseTableColumn::create('time')
                ->defaultValue(0),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()
                ->columns(['characterID', 'recipeID']),
            DatabaseTableIndex::create('recipeID')
                ->columns(['recipeID']),
            DatabaseTableIndex::create('time')
                ->columns(['time']),
        ])
        ->foreignKeys([
            DatabaseTableForeignKey::create()
                ->columns(['characterID'])
                ->referencedTable('wcf1_lootandorder_character')
                ->referencedColumns(['characterID'])
                ->onDelete('CASCADE'),
        ]),

    DatabaseTable::create('wcf1_lootandorder_recipe')
        ->columns([
            NotNullInt10DatabaseTableColumn::create('recipeID'),
            NotNullInt10DatabaseTableColumn::create('professionID')
                ->defaultValue(0),
            // Name in der Sprache `locale`; bis zum ersten Abruf der englische Name aus /professions
            NotNullVarchar191DatabaseTableColumn::create('name')
                ->defaultValue(''),
            // Beschreibung (bei Verzauberungen anstelle eines Gegenstands angezeigt)
            TextDatabaseTableColumn::create('description'),
            // hergestellter Gegenstand (0 = keiner, z. B. Verzauberungen); zugleich Medien-ID des Symbols
            NotNullInt10DatabaseTableColumn::create('craftedItemID')
                ->defaultValue(0),
            NotNullVarchar191DatabaseTableColumn::create('craftedItemName')
                ->defaultValue(''),
            SmallintDatabaseTableColumn::create('craftedQuantity')
                ->length(5)
                ->notNull()
                ->defaultValue(0),
            // RecipeData::parse()['reagents'] als JSON
            TextDatabaseTableColumn::create('reagents'),
            // mindestens ein Reagenz (RecipeData::parse()['isCraftable']); nur solche Rezepte zeigt das Verzeichnis
            DefaultFalseBooleanDatabaseTableColumn::create('isCraftable'),
            // Sprache des Namens (CharacterArmory::LOCALES); leer = noch nicht abgerufen
            VarcharDatabaseTableColumn::create('locale')
                ->length(5)
                ->notNull()
                ->defaultValue(''),
            // RecipeRefresh::STATUS_* („pending“, „ok“, „notFound“)
            VarcharDatabaseTableColumn::create('status')
                ->length(20)
                ->notNull()
                ->defaultValue('pending'),
            NotNullInt10DatabaseTableColumn::create('lastFetch')
                ->defaultValue(0),
            NotNullInt10DatabaseTableColumn::create('lastAttempt')
                ->defaultValue(0),
            // ab 0.22.0: Fehler der API in Folge (RefreshBackoff)
            TinyintDatabaseTableColumn::create('failures')
                ->length(3)
                ->notNull()
                ->defaultValue(0),
            // letzter Versuch, das Symbol des Gegenstands zu holen (RecipeRefresh; verhindert, dass ein Gegenstand ohne
            // Symbol bei Blizzard jeden Lauf erneut abgefragt wird)
            NotNullInt10DatabaseTableColumn::create('lastIconAttempt')
                ->defaultValue(0),
            // ab 0.18.0: Tooltip des hergestellten Gegenstands (ArmoryData::tooltip() aus `preview_item` von
            // /data/wow/item/{id}, Sprache `locale`) als JSON; null = noch nicht abgerufen oder bei Blizzard unbekannt
            TextDatabaseTableColumn::create('craftedItemTooltip'),
            // ab 0.18.0: letzter erfolgreicher Abruf und letzter Versuch des Tooltips (RecipeRefresh)
            NotNullInt10DatabaseTableColumn::create('lastItemFetch')
                ->defaultValue(0),
            NotNullInt10DatabaseTableColumn::create('lastItemAttempt')
                ->defaultValue(0),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()
                ->columns(['recipeID']),
            DatabaseTableIndex::create('status')
                ->columns(['status']),
        ]),

    DatabaseTable::create('wcf1_lootandorder_talent_tree')
        ->columns([
            // Blizzard-ID (GameData::SPECIALIZATIONS)
            NotNullInt10DatabaseTableColumn::create('specializationID'),
            NotNullInt10DatabaseTableColumn::create('treeID')
                ->defaultValue(0),
            NotNullVarchar191DatabaseTableColumn::create('name')
                ->defaultValue(''),
            // TalentTreeData::parse()['talents'] als JSON; null = noch nie erfolgreich abgerufen
            MediumtextDatabaseTableColumn::create('talents'),
            // Sprache der Texte (CharacterArmory::LOCALES)
            VarcharDatabaseTableColumn::create('locale')
                ->length(5)
                ->notNull()
                ->defaultValue(''),
            // 0 = zum Neuabruf vorgemerkt (TalentTreeRefresh::markOutdated())
            NotNullInt10DatabaseTableColumn::create('lastFetch')
                ->defaultValue(0),
            NotNullInt10DatabaseTableColumn::create('lastAttempt')
                ->defaultValue(0),
            // Fehlversuche in Folge (RefreshBackoff)
            TinyintDatabaseTableColumn::create('failures')
                ->length(3)
                ->notNull()
                ->defaultValue(0),
            // letzter Versuch, fehlende Symbole der Talente zu holen
            NotNullInt10DatabaseTableColumn::create('lastIconAttempt')
                ->defaultValue(0),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()
                ->columns(['specializationID']),
        ]),

    DatabaseTable::create('wcf1_lootandorder_character_activity')
        ->columns([
            NotNullInt10DatabaseTableColumn::create('characterID'),
            // Login (lootandorder_character.lastLogin), zu dem die gespeicherten Quests gehören; 0 = noch keine
            NotNullInt10DatabaseTableColumn::create('questLogin')
                ->defaultValue(0),
            // letzte Bestätigung: Abruf oder Armory-Abruf mit unverändertem Login
            NotNullInt10DatabaseTableColumn::create('questTime')
                ->defaultValue(0),
            // dasselbe für die Dungeon-Siege
            NotNullInt10DatabaseTableColumn::create('bossKillLogin')
                ->defaultValue(0),
            NotNullInt10DatabaseTableColumn::create('bossKillTime')
                ->defaultValue(0),
            // ab 0.29.0: dasselbe für die Statistikwerte
            NotNullInt10DatabaseTableColumn::create('statisticLogin')
                ->defaultValue(0),
            NotNullInt10DatabaseTableColumn::create('statisticTime')
                ->defaultValue(0),
            // ab 0.38.0: dasselbe für den Ruf
            NotNullInt10DatabaseTableColumn::create('reputationLogin')
                ->defaultValue(0),
            NotNullInt10DatabaseTableColumn::create('reputationTime')
                ->defaultValue(0),
            // ab 0.39.0: dasselbe für die Einstimmung
            NotNullInt10DatabaseTableColumn::create('attunementLogin')
                ->defaultValue(0),
            NotNullInt10DatabaseTableColumn::create('attunementTime')
                ->defaultValue(0),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()
                ->columns(['characterID']),
        ])
        ->foreignKeys([
            DatabaseTableForeignKey::create()
                ->columns(['characterID'])
                ->referencedTable('wcf1_lootandorder_character')
                ->referencedColumns(['characterID'])
                ->onDelete('CASCADE'),
        ]),

    DatabaseTable::create('wcf1_lootandorder_character_quest')
        ->columns([
            NotNullInt10DatabaseTableColumn::create('characterID'),
            NotNullInt10DatabaseTableColumn::create('questID'),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()
                ->columns(['characterID', 'questID']),
            DatabaseTableIndex::create('questID')
                ->columns(['questID']),
        ])
        ->foreignKeys([
            DatabaseTableForeignKey::create()
                ->columns(['characterID'])
                ->referencedTable('wcf1_lootandorder_character')
                ->referencedColumns(['characterID'])
                ->onDelete('CASCADE'),
        ]),

    DatabaseTable::create('wcf1_lootandorder_character_boss_kill')
        ->columns([
            ObjectIdDatabaseTableColumn::create('bossKillID'),
            NotNullInt10DatabaseTableColumn::create('characterID'),
            // Blizzard-ID der Statistik des Endgegners
            NotNullInt10DatabaseTableColumn::create('statisticID'),
            // Name aus der API, z. B. „Siege über Bazzalan (Flammenschlund)“ (ActivityData::splitBossKillName())
            NotNullVarchar191DatabaseTableColumn::create('name')
                ->defaultValue(''),
            // Anzahl der Siege nach diesem Eintrag; je gestiegener Anzahl ein neuer Eintrag
            NotNullInt10DatabaseTableColumn::create('quantity')
                ->defaultValue(0),
            // Zeitpunkt laut Blizzard; taugt als Tag, nicht als Uhrzeit (docs/blizzard-api-forever.md)
            NotNullInt10DatabaseTableColumn::create('time')
                ->defaultValue(0),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()
                ->columns(['bossKillID']),
            DatabaseTableIndex::create('characterStatistic')
                ->type(DatabaseTableIndex::UNIQUE_TYPE)
                ->columns(['characterID', 'statisticID', 'quantity']),
            DatabaseTableIndex::create('time')
                ->columns(['time']),
        ])
        ->foreignKeys([
            DatabaseTableForeignKey::create()
                ->columns(['characterID'])
                ->referencedTable('wcf1_lootandorder_character')
                ->referencedColumns(['characterID'])
                ->onDelete('CASCADE'),
        ]),

    // erledigte Quests der Einstimmung (ab 0.39.0)
    DatabaseTable::create('wcf1_lootandorder_character_attunement')
        ->columns([
            NotNullInt10DatabaseTableColumn::create('characterID'),
            NotNullInt10DatabaseTableColumn::create('questID'),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()
                ->columns(['characterID', 'questID']),
        ])
        ->foreignKeys([
            DatabaseTableForeignKey::create()
                ->columns(['characterID'])
                ->referencedTable('wcf1_lootandorder_character')
                ->referencedColumns(['characterID'])
                ->onDelete('CASCADE'),
        ]),

    // Ruf bei den Fraktionen (ab 0.38.0)
    DatabaseTable::create('wcf1_lootandorder_character_reputation')
        ->columns([
            NotNullInt10DatabaseTableColumn::create('characterID'),
            // Blizzard-ID der Fraktion
            NotNullInt10DatabaseTableColumn::create('factionID'),
            NotNullVarchar191DatabaseTableColumn::create('name')
                ->defaultValue(''),
            // 0 Hasserfüllt bis 7 Ehrfürchtig
            SmallintDatabaseTableColumn::create('tier')
                ->length(5)
                ->notNull()
                ->defaultValue(3),
            VarcharDatabaseTableColumn::create('tierName')
                ->length(100)
                ->notNull()
                ->defaultValue(''),
            // Fortschritt innerhalb der Stufe
            NotNullInt10DatabaseTableColumn::create('value')
                ->defaultValue(0),
            NotNullInt10DatabaseTableColumn::create('valueMax')
                ->defaultValue(0),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()
                ->columns(['characterID', 'factionID']),
        ])
        ->foreignKeys([
            DatabaseTableForeignKey::create()
                ->columns(['characterID'])
                ->referencedTable('wcf1_lootandorder_character')
                ->referencedColumns(['characterID'])
                ->onDelete('CASCADE'),
        ]),

    DatabaseTable::create('wcf1_lootandorder_character_statistic')
        ->columns([
            NotNullInt10DatabaseTableColumn::create('characterID'),
            // Blizzard-ID (ActivityData::STATISTICS)
            NotNullInt10DatabaseTableColumn::create('statisticID'),
            NotNullInt10DatabaseTableColumn::create('value')
                ->defaultValue(0),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()
                ->columns(['characterID', 'statisticID']),
        ])
        ->foreignKeys([
            DatabaseTableForeignKey::create()
                ->columns(['characterID'])
                ->referencedTable('wcf1_lootandorder_character')
                ->referencedColumns(['characterID'])
                ->onDelete('CASCADE'),
        ]),

    DatabaseTable::create('wcf1_lootandorder_character_statistic_gain')
        ->columns([
            NotNullInt10DatabaseTableColumn::create('characterID'),
            // Monat als Zahl, z. B. 202701 (CharacterStatistics::month())
            NotNullInt10DatabaseTableColumn::create('month'),
            NotNullInt10DatabaseTableColumn::create('statisticID'),
            NotNullInt10DatabaseTableColumn::create('gain')
                ->defaultValue(0),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()
                ->columns(['characterID', 'month', 'statisticID']),
            DatabaseTableIndex::create('month')
                ->columns(['month']),
        ])
        ->foreignKeys([
            DatabaseTableForeignKey::create()
                ->columns(['characterID'])
                ->referencedTable('wcf1_lootandorder_character')
                ->referencedColumns(['characterID'])
                ->onDelete('CASCADE'),
        ]),

    DatabaseTable::create('wcf1_lootandorder_quest')
        ->columns([
            NotNullInt10DatabaseTableColumn::create('questID'),
            // bis zum ersten Abruf der englische Titel aus dem Questlog des Charakters
            NotNullVarchar191DatabaseTableColumn::create('title')
                ->defaultValue(''),
            // Gebiet, ohne Gebiet die Kategorie (z. B. „Druide“); leer, wenn Blizzard beides nicht nennt
            NotNullVarchar191DatabaseTableColumn::create('areaName')
                ->defaultValue(''),
            // Typ laut Blizzard (81 = Dungeon); 0 = ohne Typ
            NotNullInt10DatabaseTableColumn::create('typeID')
                ->defaultValue(0),
            VarcharDatabaseTableColumn::create('typeName')
                ->length(100)
                ->notNull()
                ->defaultValue(''),
            // Sprache der Texte (CharacterArmory::LOCALES); leer = noch nicht abgerufen
            VarcharDatabaseTableColumn::create('locale')
                ->length(5)
                ->notNull()
                ->defaultValue(''),
            // QuestRefresh::STATUS_* („pending“, „ok“, „notFound“)
            VarcharDatabaseTableColumn::create('status')
                ->length(20)
                ->notNull()
                ->defaultValue('pending'),
            NotNullInt10DatabaseTableColumn::create('lastFetch')
                ->defaultValue(0),
            NotNullInt10DatabaseTableColumn::create('lastAttempt')
                ->defaultValue(0),
            // Fehlversuche in Folge (RefreshBackoff)
            TinyintDatabaseTableColumn::create('failures')
                ->length(3)
                ->notNull()
                ->defaultValue(0),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()
                ->columns(['questID']),
        ]),

    DatabaseTable::create('wcf1_lootandorder_market_item')
        ->columns([
            NotNullInt10DatabaseTableColumn::create('itemID'),
            // Sprache wie die Rezepte; leer = Name noch nicht abgerufen
            NotNullVarchar191DatabaseTableColumn::create('name')
                ->defaultValue(''),
            // ab 0.31.0: ArmoryData::QUALITIES; leer = unbekannt
            VarcharDatabaseTableColumn::create('quality')
                ->length(20)
                ->notNull()
                ->defaultValue(''),
            // Rezepte der Gilde, die den Gegenstand als Material brauchen
            NotNullInt10DatabaseTableColumn::create('recipeCount')
                ->defaultValue(0),
            // günstigster Stückpreis in Kupfer; NULL = kein Angebot. Bis 9.999.999 Gold, das sind fast 10^11 Kupfer
            BigintDatabaseTableColumn::create('price')
                ->length(20),
            NotNullInt10DatabaseTableColumn::create('quantity')
                ->defaultValue(0),
            // ab 0.31.0: dasselbe für Varianten mit zusätzlichen Merkmalen (AuctionReader)
            BigintDatabaseTableColumn::create('variantPrice')
                ->length(20),
            NotNullInt10DatabaseTableColumn::create('variantQuantity')
                ->defaultValue(0),
            // ab 0.31.0: zuletzt angeboten oder gebraucht; Name und Qualität zuletzt gesucht (0 = noch nie)
            NotNullInt10DatabaseTableColumn::create('lastSeen')
                ->defaultValue(0),
            NotNullInt10DatabaseTableColumn::create('lastNameFetch')
                ->defaultValue(0),
            NotNullInt10DatabaseTableColumn::create('lastIconAttempt')
                ->defaultValue(0),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()
                ->columns(['itemID']),
        ]),

    DatabaseTable::create('wcf1_lootandorder_item')
        ->columns([
            NotNullInt10DatabaseTableColumn::create('itemID'),
            // Sprache wie die Rezepte
            NotNullVarchar191DatabaseTableColumn::create('name')
                ->defaultValue(''),
            // ArmoryData::QUALITIES; leer = unbekannt
            VarcharDatabaseTableColumn::create('quality')
                ->length(20)
                ->notNull()
                ->defaultValue(''),
            // ItemDirectory::SOURCE_*
            VarcharDatabaseTableColumn::create('source')
                ->length(10)
                ->notNull()
                ->defaultValue(''),
            // ArmoryData::tooltip() als JSON; NULL = Werte (noch) nicht bekannt
            MediumtextDatabaseTableColumn::create('tooltip'),
            // Herkunft des Tooltips: SOURCE_FOREVER, SOURCE_ARMORY oder leer
            VarcharDatabaseTableColumn::create('tooltipSource')
                ->length(10)
                ->notNull()
                ->defaultValue(''),
            // Stand des Verzeichnisses, in dem der Gegenstand zuletzt vorkam
            NotNullInt10DatabaseTableColumn::create('lastSeen')
                ->defaultValue(0),
            // Werte zuletzt mit Ergebnis (auch „unbekannt“) bzw. überhaupt abgefragt
            NotNullInt10DatabaseTableColumn::create('lastFetch')
                ->defaultValue(0),
            NotNullInt10DatabaseTableColumn::create('lastAttempt')
                ->defaultValue(0),
            NotNullInt10DatabaseTableColumn::create('lastIconAttempt')
                ->defaultValue(0),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()
                ->columns(['itemID']),
        ]),

    DatabaseTable::create('wcf1_lootandorder_quest_directory')
        ->columns([
            NotNullInt10DatabaseTableColumn::create('questID'),
            // Sprache wie die Rezepte
            NotNullVarchar191DatabaseTableColumn::create('name')
                ->defaultValue(''),
            // Gebiet oder Kategorie; leer = Blizzard nennt keines
            NotNullVarchar191DatabaseTableColumn::create('areaName')
                ->defaultValue(''),
            // z. B. „Dungeon“; leer = gewöhnliche Quest
            VarcharDatabaseTableColumn::create('typeName')
                ->length(100)
                ->notNull()
                ->defaultValue(''),
            // QuestDetails::parse() als JSON; NULL = (noch) nicht bekannt
            MediumtextDatabaseTableColumn::create('details'),
            // Stand des Verzeichnisses, in dem die Quest zuletzt vorkam
            NotNullInt10DatabaseTableColumn::create('lastSeen')
                ->defaultValue(0),
            // Angaben zuletzt mit Ergebnis (auch „unbekannt“) bzw. überhaupt abgefragt
            NotNullInt10DatabaseTableColumn::create('lastFetch')
                ->defaultValue(0),
            NotNullInt10DatabaseTableColumn::create('lastAttempt')
                ->defaultValue(0),
            // ab 0.35.0: QuestPlaceData::get() als JSON; NULL = nicht bekannt
            MediumtextDatabaseTableColumn::create('places'),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()
                ->columns(['questID']),
            // gleichnamige Quests (QuestDirectory::getAmbiguous())
            DatabaseTableIndex::create('nameKey')
                ->columns(['name']),
        ]),

    DatabaseTable::create('wcf1_lootandorder_quest_map')
        ->columns([
            // Nummer der Karte im Spiel (QuestPlaces::ZONES)
            NotNullInt10DatabaseTableColumn::create('mapID'),
            VarcharDatabaseTableColumn::create('mimeType')
                ->length(20)
                ->notNull()
                ->defaultValue(''),
            MediumblobDatabaseTableColumn::create('data'),
            // SHA-256 des Bilds
            VarcharDatabaseTableColumn::create('hash')
                ->length(64)
                ->notNull()
                ->defaultValue(''),
            NotNullInt10DatabaseTableColumn::create('width')
                ->defaultValue(0),
            NotNullInt10DatabaseTableColumn::create('height')
                ->defaultValue(0),
            // Byte
            NotNullInt10DatabaseTableColumn::create('size')
                ->defaultValue(0),
            NotNullInt10DatabaseTableColumn::create('time')
                ->defaultValue(0),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()
                ->columns(['mapID']),
        ]),

    DatabaseTable::create('wcf1_lootandorder_recipe_value')
        ->columns([
            NotNullInt10DatabaseTableColumn::create('recipeID'),
            // Beträge in Kupfer; NULL = nicht genug Material bzw. kein Angebot
            BigintDatabaseTableColumn::create('materialCost')
                ->length(20),
            BigintDatabaseTableColumn::create('marketPrice')
                ->length(20),
            BigintDatabaseTableColumn::create('difference')
                ->length(20),
            NotNullInt10DatabaseTableColumn::create('offers')
                ->defaultValue(0),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()
                ->columns(['recipeID']),
        ])
        ->foreignKeys([
            DatabaseTableForeignKey::create()
                ->columns(['recipeID'])
                ->referencedTable('wcf1_lootandorder_recipe')
                ->referencedColumns(['recipeID'])
                ->onDelete('CASCADE'),
        ]),
];
