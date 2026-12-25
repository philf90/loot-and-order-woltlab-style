<?php

/**
 * Datenbanktabellen des Bewerbungspakets (docs/application-concept.md §6, docs/applications-package.md).
 *
 * - lootandorder_application: eine Bewerbung. Kein Klartext-Zugangslink und keine Battle.net-Konto-ID: gespeichert
 *   sind nur der SHA-256 des Links (accessTokenHash) und ein HMAC der Konto-ID (accountHash, Schlüssel der
 *   Installation). Keine E-Mail- und keine IP-Adresse (E3, §6.6). Charakterdaten aus der API; classID/raceID/level 0
 *   und characterExpired 1, wenn sie nach 30 Tagen ohne erfolgreiche Auffrischung entfernt wurden (E10).
 * - lootandorder_application_message: Nachrichten zwischen Gilde und Bewerber (sichtbar auf der Statusseite).
 * - lootandorder_application_log: Statusverlauf (wer hat wann was getan).
 * - lootandorder_application_armory (ab 0.2.0, E17): Armory des gewählten Charakters (ArmoryData des Roster-Pakets
 *   als JSON), je Bewerbung höchstens ein Stand; keine Zeile in der Charaktertabelle des Rosters.
 * - lootandorder_application_image (ab 0.2.0): Avatar und Ganzkörperbild dieser Armory; Zugriff nur wie auf die
 *   Bewerbung (LootAndOrderApplicationArmoryImageAction). Item-Symbole liegen ohne Personenbezug im Roster-Paket.
 * Beide verschwinden mit der Bewerbung (Fremdschlüssel), bei der Übernahme ins Benutzerkonto (E16) und nach 30 Tagen
 * ohne erfolgreichen Abruf (E10).
 *
 * - lootandorder_application_block (ab 0.4.0, F4): Konto-Hash und Zeitpunkt der Ablehnung, höchstens 30 Tage.
 * - lootandorder_application_deletion (ab 0.4.0, K11): wer wann eine Bewerbung gelöscht hat, 90 Tage.
 *
 * Interne Kommentare liegen in den Kommentartabellen des Core (Objekttyp de.pf90.lootandorder.application.comment).
 * Wird bei Installation und Update ausgeführt (idempotent); die Tabellen entfernt der Core bei der Deinstallation.
 *
 * @license MIT
 */

use wcf\system\database\table\column\DefaultFalseBooleanDatabaseTableColumn;
use wcf\system\database\table\column\IntDatabaseTableColumn;
use wcf\system\database\table\column\MediumblobDatabaseTableColumn;
use wcf\system\database\table\column\MediumtextDatabaseTableColumn;
use wcf\system\database\table\column\NotNullInt10DatabaseTableColumn;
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
    DatabaseTable::create('wcf1_lootandorder_application')
        ->columns([
            ObjectIdDatabaseTableColumn::create('applicationID'),
            // new, review, accepted, rejected (Application::STATUS_*)
            VarcharDatabaseTableColumn::create('status')
                ->length(20)
                ->notNull()
                ->defaultValue('new'),
            VarcharDatabaseTableColumn::create('accessTokenHash')
                ->length(64)
                ->notNull(),
            VarcharDatabaseTableColumn::create('accountHash')
                ->length(64)
                ->notNull(),
            // angemeldeter Bewerber (E8); NULL bei Gästen
            IntDatabaseTableColumn::create('userID')
                ->length(10)
                ->defaultValue(null),
            VarcharDatabaseTableColumn::create('region')
                ->length(2)
                ->notNull(),
            IntDatabaseTableColumn::create('blizzardCharacterID')
                ->length(10)
                ->defaultValue(null),
            VarcharDatabaseTableColumn::create('characterSlug')
                ->length(191)
                ->notNull()
                ->defaultValue(''),
            VarcharDatabaseTableColumn::create('characterName')
                ->length(100)
                ->notNull(),
            // Nachname aus der API (WoW Forever: eigenes Feld `surname`), seit 0.1.1
            VarcharDatabaseTableColumn::create('characterSurname')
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
            // letzte erfolgreiche Übernahme der Charakterdaten aus der API, letzter Versuch der Auffrischung
            NotNullInt10DatabaseTableColumn::create('characterUpdated')
                ->defaultValue(0),
            NotNullInt10DatabaseTableColumn::create('characterAttempt')
                ->defaultValue(0),
            DefaultFalseBooleanDatabaseTableColumn::create('characterExpired'),
            // kommagetrennte Schlüssel (tank,healer,damage bzw. mon…sun)
            VarcharDatabaseTableColumn::create('roles')
                ->length(50)
                ->notNull()
                ->defaultValue(''),
            VarcharDatabaseTableColumn::create('playDays')
                ->length(50)
                ->notNull()
                ->defaultValue(''),
            VarcharDatabaseTableColumn::create('onlineTime')
                ->length(100)
                ->notNull()
                ->defaultValue(''),
            TextDatabaseTableColumn::create('experience'),
            TextDatabaseTableColumn::create('motivation'),
            NotNullInt10DatabaseTableColumn::create('time')
                ->defaultValue(0),
            NotNullInt10DatabaseTableColumn::create('lastActivity')
                ->defaultValue(0),
            NotNullInt10DatabaseTableColumn::create('decisionTime')
                ->defaultValue(0),
            // Übernahme ins Benutzerkonto (E13, ab 0.2.0); 0 = nicht übernommen
            NotNullInt10DatabaseTableColumn::create('claimTime')
                ->defaultValue(0),
            NotNullInt10DatabaseTableColumn::create('comments')
                ->defaultValue(0),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()
                ->columns(['applicationID']),
            DatabaseTableIndex::create('accessTokenHash')
                ->type(DatabaseTableIndex::UNIQUE_TYPE)
                ->columns(['accessTokenHash']),
            // eine Bewerbung je Battle.net-Konto (E11)
            DatabaseTableIndex::create('accountHash')
                ->type(DatabaseTableIndex::UNIQUE_TYPE)
                ->columns(['accountHash']),
            DatabaseTableIndex::create('userID')
                ->columns(['userID']),
            DatabaseTableIndex::create('status')
                ->columns(['status']),
        ])
        ->foreignKeys([
            DatabaseTableForeignKey::create()
                ->columns(['userID'])
                ->referencedTable('wcf1_user')
                ->referencedColumns(['userID'])
                ->onDelete('SET NULL'),
        ]),

    DatabaseTable::create('wcf1_lootandorder_application_message')
        ->columns([
            ObjectIdDatabaseTableColumn::create('messageID'),
            NotNullInt10DatabaseTableColumn::create('applicationID'),
            DefaultFalseBooleanDatabaseTableColumn::create('fromApplicant'),
            IntDatabaseTableColumn::create('userID')
                ->length(10)
                ->defaultValue(null),
            VarcharDatabaseTableColumn::create('username')
                ->length(255)
                ->notNull()
                ->defaultValue(''),
            MediumtextDatabaseTableColumn::create('message'),
            NotNullInt10DatabaseTableColumn::create('time')
                ->defaultValue(0),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()
                ->columns(['messageID']),
            DatabaseTableIndex::create('applicationID')
                ->columns(['applicationID', 'time']),
        ])
        ->foreignKeys([
            DatabaseTableForeignKey::create()
                ->columns(['applicationID'])
                ->referencedTable('wcf1_lootandorder_application')
                ->referencedColumns(['applicationID'])
                ->onDelete('CASCADE'),
            DatabaseTableForeignKey::create()
                ->columns(['userID'])
                ->referencedTable('wcf1_user')
                ->referencedColumns(['userID'])
                ->onDelete('SET NULL'),
        ]),

    DatabaseTable::create('wcf1_lootandorder_application_log')
        ->columns([
            ObjectIdDatabaseTableColumn::create('logID'),
            NotNullInt10DatabaseTableColumn::create('applicationID'),
            // ApplicationLog::ACTION_*
            VarcharDatabaseTableColumn::create('action')
                ->length(30)
                ->notNull(),
            IntDatabaseTableColumn::create('userID')
                ->length(10)
                ->defaultValue(null),
            VarcharDatabaseTableColumn::create('username')
                ->length(255)
                ->notNull()
                ->defaultValue(''),
            NotNullInt10DatabaseTableColumn::create('time')
                ->defaultValue(0),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()
                ->columns(['logID']),
            DatabaseTableIndex::create('applicationID')
                ->columns(['applicationID', 'time']),
        ])
        ->foreignKeys([
            DatabaseTableForeignKey::create()
                ->columns(['applicationID'])
                ->referencedTable('wcf1_lootandorder_application')
                ->referencedColumns(['applicationID'])
                ->onDelete('CASCADE'),
            DatabaseTableForeignKey::create()
                ->columns(['userID'])
                ->referencedTable('wcf1_user')
                ->referencedColumns(['userID'])
                ->onDelete('SET NULL'),
        ]),
    DatabaseTable::create('wcf1_lootandorder_application_armory')
        ->columns([
            NotNullInt10DatabaseTableColumn::create('applicationID'),
            // ArmoryData::fromResponses() des Roster-Pakets als JSON; leer, solange noch kein Abruf gelungen ist
            MediumtextDatabaseTableColumn::create('data'),
            NotNullInt10DatabaseTableColumn::create('lastFetch')
                ->defaultValue(0),
            NotNullInt10DatabaseTableColumn::create('lastAttempt')
                ->defaultValue(0),
            // ApplicationArmory::STATUS_*
            VarcharDatabaseTableColumn::create('status')
                ->length(20)
                ->notNull()
                ->defaultValue(''),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()
                ->columns(['applicationID']),
        ])
        ->foreignKeys([
            DatabaseTableForeignKey::create()
                ->columns(['applicationID'])
                ->referencedTable('wcf1_lootandorder_application')
                ->referencedColumns(['applicationID'])
                ->onDelete('CASCADE'),
        ]),

    DatabaseTable::create('wcf1_lootandorder_application_image')
        ->columns([
            NotNullInt10DatabaseTableColumn::create('applicationID'),
            // avatar oder main (ApplicationArmory::IMAGE_TYPES)
            VarcharDatabaseTableColumn::create('imageType')
                ->length(10)
                ->notNull(),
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
                ->columns(['applicationID', 'imageType']),
        ])
        ->foreignKeys([
            DatabaseTableForeignKey::create()
                ->columns(['applicationID'])
                ->referencedTable('wcf1_lootandorder_application')
                ->referencedColumns(['applicationID'])
                ->onDelete('CASCADE'),
        ]),

    // ab 0.4.0 (F4): Wartezeit nach einer Ablehnung, wenn die Bewerbung selbst schon gelöscht ist
    DatabaseTable::create('wcf1_lootandorder_application_block')
        ->columns([
            VarcharDatabaseTableColumn::create('accountHash')
                ->length(64)
                ->notNull(),
            NotNullInt10DatabaseTableColumn::create('rejectedTime'),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()
                ->columns(['accountHash']),
        ]),

    // ab 0.4.0 (K11): Löschungen durch die Gilde, ohne Inhalte und ohne Angaben zum Bewerber
    DatabaseTable::create('wcf1_lootandorder_application_deletion')
        ->columns([
            ObjectIdDatabaseTableColumn::create('deletionID'),
            NotNullInt10DatabaseTableColumn::create('applicationID'),
            VarcharDatabaseTableColumn::create('status')
                ->length(20)
                ->notNull()
                ->defaultValue(''),
            IntDatabaseTableColumn::create('userID')
                ->length(10)
                ->defaultValue(null),
            VarcharDatabaseTableColumn::create('username')
                ->length(255)
                ->notNull()
                ->defaultValue(''),
            NotNullInt10DatabaseTableColumn::create('time'),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()
                ->columns(['deletionID']),
        ])
        ->foreignKeys([
            DatabaseTableForeignKey::create()
                ->columns(['userID'])
                ->referencedTable('wcf1_user')
                ->referencedColumns(['userID'])
                ->onDelete('SET NULL'),
        ]),
];
