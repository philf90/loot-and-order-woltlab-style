<?php

namespace wcf\system\user\notification\object\type;

use wcf\data\lootandorder\application\Application;
use wcf\data\lootandorder\application\ApplicationList;
use wcf\system\user\notification\object\LootAndOrderApplicationUserNotificationObject;

/**
 * @license MIT
 */
class LootAndOrderApplicationUserNotificationObjectType extends AbstractUserNotificationObjectType
{
    /**
     * @inheritDoc
     */
    protected static $decoratorClassName = LootAndOrderApplicationUserNotificationObject::class;

    /**
     * @inheritDoc
     */
    protected static $objectClassName = Application::class;

    /**
     * @inheritDoc
     */
    protected static $objectListClassName = ApplicationList::class;
}
