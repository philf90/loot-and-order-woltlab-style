<?php

namespace wcf\system\user\notification\object;

use wcf\data\DatabaseObjectDecorator;
use wcf\data\user\User;
use wcf\page\LootAndOrderCharacterListPage;
use wcf\system\request\LinkHandler;

/**
 * Benutzerkonto, das mit einem Battle.net-Konto verknüpft wurde (ab Roster 0.22.0). Objekt ist das Benutzerkonto, nicht
 * die Verknüpfung: Sonst verschwände die Benachrichtigung, wenn jemand nach dem Verknüpfen gleich wieder trennt.
 *
 * @mixin User
 * @extends DatabaseObjectDecorator<User>
 * @license MIT
 */
class LootAndOrderBattleNetAccountUserNotificationObject extends DatabaseObjectDecorator implements IUserNotificationObject
{
    /**
     * @inheritDoc
     */
    protected static $baseClass = User::class;

    #[\Override]
    public function getTitle(): string
    {
        return $this->getDecoratedObject()->getTitle();
    }

    #[\Override]
    public function getURL()
    {
        return LinkHandler::getInstance()->getControllerLink(LootAndOrderCharacterListPage::class);
    }

    /**
     * Kein Autor: Der Core benachrichtigt niemanden über eigene Handlungen, und wer verknüpft hat, ist gerade die Frage.
     */
    #[\Override]
    public function getAuthorID()
    {
        return null;
    }
}
