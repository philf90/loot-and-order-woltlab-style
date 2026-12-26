<?php

namespace calendar\data\event;

use wcf\data\category\Category;
use wcf\data\DatabaseObject;
use wcf\system\category\CategoryHandler;
use wcf\system\WCF;

/**
 * TEST-STUB: Termin mit Kategorie und Bearbeitungsrecht (Ersteller oder ACP-Zugang).
 */
class Event extends DatabaseObject
{
    protected static $databaseTableName = 'stubcal_event';

    protected static $databaseTableIndexName = 'eventID';

    public static function getDatabaseTableName()
    {
        return 'wcf1_stubcal_event';
    }

    public function getCategory(): ?Category
    {
        return CategoryHandler::getInstance()->getCategory((int)$this->categoryID);
    }

    public function canRead(): bool
    {
        return !$this->isHidden || $this->canEdit();
    }

    public function canEdit(): bool
    {
        return WCF::getUser()->userID && ((int)WCF::getUser()->userID === (int)$this->userID
            || WCF::getSession()->getPermission('admin.general.canUseAcp'));
    }
}
