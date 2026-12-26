<?php

namespace wcf\system\user\notification\object\type;

use wcf\data\user\User;
use wcf\data\user\UserList;
use wcf\system\user\notification\object\LootAndOrderBattleNetAccountUserNotificationObject;

/**
 * @license MIT
 */
class LootAndOrderBattleNetAccountUserNotificationObjectType extends AbstractUserNotificationObjectType
{
    /**
     * @inheritDoc
     */
    protected static $decoratorClassName = LootAndOrderBattleNetAccountUserNotificationObject::class;

    /**
     * @inheritDoc
     */
    protected static $objectClassName = User::class;

    /**
     * @inheritDoc
     */
    protected static $objectListClassName = UserList::class;
}
