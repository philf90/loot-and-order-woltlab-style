<?php

/**
 * Datenbanktabellen des Roster-Pakets (docs/roster-package.md §3).
 *
 * - lootandorder_character: Charakterdaten aus der Blizzard-API. Schlüssel ist die Blizzard-Charakter-ID je Region
 *   (Phase 2: ID in Roster, Profil und /status identisch). Löschregeln: docs/guild-plugins-evaluation.md §2.6.
 * - lootandorder_character_to_user: Zuordnung Charakter → Forenbenutzer (höchstens ein Benutzer je Charakter),
 *   Nachweisart „battlenet“ (Besitznachweis) oder „officer“ (manuell, Rückfallweg). Ab 0.9.0 mit der vom Besitzer
 *   gewählten Spezialisierung (Blizzard-ID, GameData::SPECIALIZATIONS) und Rolle (GameData::ROLES); beides gehört zur
 *   Zuordnung und entfällt mit ihr bzw. beim Wechsel des Benutzers.
 * - lootandorder_battlenet_account: verknüpftes Battle.net-Konto je Benutzer (nur die Konto-ID, keine BattleTag).
 * - lootandorder_character_armory (ab 0.8.0): zwischengespeicherte Armory-Daten je Charakter (aufbereitetes JSON aus
 *   ArmoryData, kein Rohabruf); Löschung mit dem Charakter und spätestens nach 30 Tagen ohne Abruf.
 * - lootandorder_armory_image (ab 0.8.0): lokal zwischengespeicherte Bilder der Armory (Charakterbilder, Item-Symbole),
 *   damit der Browser keine Bilder von Blizzard-Servern lädt; Löschung wie oben.
 * - lootandorder_character_level_up (ab 0.10.0): Aufstiege (alte und neue Stufe, Zeitpunkt des Abrufs, der die neue
 *   Stufe zuerst sah), geschrieben von CharacterStore; Löschung mit dem Charakter und nach 30 Tagen (ProfileRefresh).
 * - lootandorder_character_profession (ab 0.10.0): Berufe je Roster-Charakter aus dem Armory-Abruf (CharacterArmory)
 *   für das Berufe-Verzeichnis; Löschung mit dem Charakter und nach 30 Tagen ohne Abruf (wie die Armory).
 *
 * Wird bei Installation und Update ausgeführt (idempotent, DatabaseTableChangeProcessor); die Tabellen entfernt der
 * Core bei der Deinstallation über das SQL-Log des Pakets.
 *
 * @license MIT
 */

use wcf\system\database\table\column\DefaultFalseBooleanDatabaseTableColumn;
use wcf\system\database\table\column\IntDatabaseTableColumn;
use wcf\system\database\table\column\MediumblobDatabaseTableColumn;
use wcf\system\database\table\column\MediumtextDatabaseTableColumn;
use wcf\system\database\table\column\NotNullInt10DatabaseTableColumn;
use wcf\system\database\table\column\NotNullVarchar191DatabaseTableColumn;
use wcf\system\database\table\column\ObjectIdDatabaseTableColumn;
use wcf\system\database\table\column\SmallintDatabaseTableColumn;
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
            // „character-<characterID>-avatar|main“ oder „item-<mediaID>“ (CharacterArmory::isValidImageKey())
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
];
