<?php

/**
 * Datenbanktabellen des Raid-Pakets (docs/raids-plan.md §5, docs/raids-package.md).
 *
 * - lootandorder_raid: Raid-Vorlage (E3): Name (i18n über TI18nDatabaseObjectAction), Spielerzahl, Soll-Plätze je
 *   Rolle, optionaler Guide-Artikel (E10), Sortierung; ab 0.2.0 Mindeststufe der Charaktere (E19, Vorgabe 60 wie die
 *   Roster-Option „Höchststufe“; bestehende Vorlagen erhalten beim Update den Vorgabewert).
 * - lootandorder_raid_category: Kalender-Kategorie → Vorlage (E2); je Kategorie höchstens eine Vorlage.
 * - lootandorder_raid_signup: Anmeldung je Termin-Datum und Benutzer (Charakter, Spezialisierung, Rolle, Tank-Kennzeichen
 *   Main/Off nach E16, Entscheidung zum Zeitpunkt des Speicherns). Die maßgebliche Entscheidung bleibt die des Kalenders.
 * - lootandorder_raid_date: Raidleiter je Termin-Datum (E14, E15, E17).
 *
 * Keine Fremdschlüssel auf Tabellen des Kalenders: deren Namen sind nicht belegt (docs/raids-plan.md §2, Frage 2).
 * Wird bei Installation und Update ausgeführt (idempotent); die Tabellen entfernt der Core bei der Deinstallation.
 *
 * @license MIT
 */

use wcf\system\database\table\column\DefaultFalseBooleanDatabaseTableColumn;
use wcf\system\database\table\column\IntDatabaseTableColumn;
use wcf\system\database\table\column\NotNullInt10DatabaseTableColumn;
use wcf\system\database\table\column\ObjectIdDatabaseTableColumn;
use wcf\system\database\table\column\SmallintDatabaseTableColumn;
use wcf\system\database\table\column\VarcharDatabaseTableColumn;
use wcf\system\database\table\DatabaseTable;
use wcf\system\database\table\index\DatabaseTableForeignKey;
use wcf\system\database\table\index\DatabaseTableIndex;
use wcf\system\database\table\index\DatabaseTablePrimaryIndex;

return [
    DatabaseTable::create('wcf1_lootandorder_raid')
        ->columns([
            ObjectIdDatabaseTableColumn::create('raidID'),
            VarcharDatabaseTableColumn::create('title')
                ->length(255)
                ->notNull()
                ->defaultValue(''),
            SmallintDatabaseTableColumn::create('raidSize')
                ->length(5)
                ->notNull()
                ->defaultValue(0),
            SmallintDatabaseTableColumn::create('tanks')
                ->length(5)
                ->notNull()
                ->defaultValue(0),
            SmallintDatabaseTableColumn::create('healers')
                ->length(5)
                ->notNull()
                ->defaultValue(0),
            SmallintDatabaseTableColumn::create('damage')
                ->length(5)
                ->notNull()
                ->defaultValue(0),
            IntDatabaseTableColumn::create('articleID')
                ->length(10)
                ->defaultValue(null),
            NotNullInt10DatabaseTableColumn::create('showOrder')
                ->defaultValue(0),
            // ab 0.2.0 (E19): nur Gildencharaktere ab dieser Stufe dürfen sich anmelden
            SmallintDatabaseTableColumn::create('minLevel')
                ->length(5)
                ->notNull()
                ->defaultValue(60),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()
                ->columns(['raidID']),
        ])
        ->foreignKeys([
            DatabaseTableForeignKey::create()
                ->columns(['articleID'])
                ->referencedTable('wcf1_article')
                ->referencedColumns(['articleID'])
                ->onDelete('SET NULL'),
        ]),

    DatabaseTable::create('wcf1_lootandorder_raid_category')
        ->columns([
            NotNullInt10DatabaseTableColumn::create('categoryID'),
            NotNullInt10DatabaseTableColumn::create('raidID'),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()
                ->columns(['categoryID']),
            DatabaseTableIndex::create('raidID')
                ->columns(['raidID']),
        ])
        ->foreignKeys([
            DatabaseTableForeignKey::create()
                ->columns(['categoryID'])
                ->referencedTable('wcf1_category')
                ->referencedColumns(['categoryID'])
                ->onDelete('CASCADE'),
            DatabaseTableForeignKey::create()
                ->columns(['raidID'])
                ->referencedTable('wcf1_lootandorder_raid')
                ->referencedColumns(['raidID'])
                ->onDelete('CASCADE'),
        ]),

    DatabaseTable::create('wcf1_lootandorder_raid_signup')
        ->columns([
            NotNullInt10DatabaseTableColumn::create('eventDateID'),
            NotNullInt10DatabaseTableColumn::create('userID'),
            // Charakter des Roster-Pakets; NULL = ohne Charakter (E5) oder Charakter inzwischen gelöscht
            IntDatabaseTableColumn::create('characterID')
                ->length(10)
                ->defaultValue(null),
            SmallintDatabaseTableColumn::create('specializationID')
                ->length(5)
                ->defaultValue(null),
            VarcharDatabaseTableColumn::create('role')
                ->length(10)
                ->notNull()
                ->defaultValue(''),
            // E16: '' | 'main' | 'off'; nur bei Rolle Tank und Entscheidung „yes“
            VarcharDatabaseTableColumn::create('tankMark')
                ->length(4)
                ->notNull()
                ->defaultValue(''),
            // Entscheidung des Kalenders beim Speichern: 'yes' | 'maybe'; durch die Raidleitung auch 'no'
            VarcharDatabaseTableColumn::create('decision')
                ->length(10)
                ->notNull()
                ->defaultValue(''),
            // ab 0.3.0 (F6): von der Raidleitung eingetragen oder geändert; gilt statt der Entscheidung des Kalenders,
            // bis der Benutzer sich dort neu entscheidet
            DefaultFalseBooleanDatabaseTableColumn::create('isOverride'),
            NotNullInt10DatabaseTableColumn::create('time')
                ->defaultValue(0),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()
                ->columns(['eventDateID', 'userID']),
            DatabaseTableIndex::create('userID')
                ->columns(['userID']),
            DatabaseTableIndex::create('characterID')
                ->columns(['characterID']),
        ])
        ->foreignKeys([
            DatabaseTableForeignKey::create()
                ->columns(['userID'])
                ->referencedTable('wcf1_user')
                ->referencedColumns(['userID'])
                ->onDelete('CASCADE'),
            DatabaseTableForeignKey::create()
                ->columns(['characterID'])
                ->referencedTable('wcf1_lootandorder_character')
                ->referencedColumns(['characterID'])
                ->onDelete('SET NULL'),
        ]),

    DatabaseTable::create('wcf1_lootandorder_raid_date')
        ->columns([
            NotNullInt10DatabaseTableColumn::create('eventDateID'),
            IntDatabaseTableColumn::create('leaderUserID')
                ->length(10)
                ->defaultValue(null),
            IntDatabaseTableColumn::create('setByUserID')
                ->length(10)
                ->defaultValue(null),
            NotNullInt10DatabaseTableColumn::create('time')
                ->defaultValue(0),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()
                ->columns(['eventDateID']),
            DatabaseTableIndex::create('leaderUserID')
                ->columns(['leaderUserID']),
            DatabaseTableIndex::create('setByUserID')
                ->columns(['setByUserID']),
        ])
        ->foreignKeys([
            DatabaseTableForeignKey::create()
                ->columns(['leaderUserID'])
                ->referencedTable('wcf1_user')
                ->referencedColumns(['userID'])
                ->onDelete('SET NULL'),
            DatabaseTableForeignKey::create()
                ->columns(['setByUserID'])
                ->referencedTable('wcf1_user')
                ->referencedColumns(['userID'])
                ->onDelete('SET NULL'),
        ]),
];
