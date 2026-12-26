<?php

/**
 * TEST-STUB: Tabellen des Stub-Kalenders.
 */

use wcf\system\database\table\column\NotNullInt10DatabaseTableColumn;
use wcf\system\database\table\column\ObjectIdDatabaseTableColumn;
use wcf\system\database\table\column\VarcharDatabaseTableColumn;
use wcf\system\database\table\DatabaseTable;
use wcf\system\database\table\index\DatabaseTableIndex;
use wcf\system\database\table\index\DatabaseTablePrimaryIndex;

return [
    DatabaseTable::create('wcf1_stubcal_event')
        ->columns([
            ObjectIdDatabaseTableColumn::create('eventID'),
            VarcharDatabaseTableColumn::create('subject')->length(255)->notNull()->defaultValue(''),
            NotNullInt10DatabaseTableColumn::create('categoryID'),
            NotNullInt10DatabaseTableColumn::create('userID'),
            // 1 = Kategorie für andere als Ersteller und Administratoren verborgen
            NotNullInt10DatabaseTableColumn::create('isHidden')->defaultValue(0),
        ])
        ->indices([DatabaseTablePrimaryIndex::create()->columns(['eventID'])]),
    DatabaseTable::create('wcf1_stubcal_event_date')
        ->columns([
            ObjectIdDatabaseTableColumn::create('eventDateID'),
            NotNullInt10DatabaseTableColumn::create('eventID'),
            NotNullInt10DatabaseTableColumn::create('startTime')->defaultValue(0),
            NotNullInt10DatabaseTableColumn::create('endTime')->defaultValue(0),
            NotNullInt10DatabaseTableColumn::create('participationEndTime')->defaultValue(0),
        ])
        ->indices([DatabaseTablePrimaryIndex::create()->columns(['eventDateID'])]),
    DatabaseTable::create('wcf1_stubcal_participation')
        ->columns([
            ObjectIdDatabaseTableColumn::create('participationID'),
            NotNullInt10DatabaseTableColumn::create('eventDateID'),
            NotNullInt10DatabaseTableColumn::create('userID'),
            VarcharDatabaseTableColumn::create('decision')->length(10)->notNull()->defaultValue(''),
            NotNullInt10DatabaseTableColumn::create('participants')->defaultValue(1),
            NotNullInt10DatabaseTableColumn::create('decisionTime')->defaultValue(0),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()->columns(['participationID']),
            DatabaseTableIndex::create('dateUser')->type(DatabaseTableIndex::UNIQUE_TYPE)->columns(['eventDateID', 'userID']),
        ]),
];
