<?php

namespace wcf\system\user\notification\object;

use wcf\data\DatabaseObject;
use wcf\data\DatabaseObjectDecorator;
use wcf\data\lootandorder\application\Application;

/**
 * Bewerbung als Objekt einer Benachrichtigung. Autor ist der Bewerber, falls angemeldet (E8); bei Gästen keiner
 * (der Core zeigt dann einen Gast). Bei internen Kommentaren (ab 0.4.0) ist es die Person, die ihn schreibt.
 *
 * @mixin Application
 * @extends DatabaseObjectDecorator<Application>
 * @license MIT
 */
class LootAndOrderApplicationUserNotificationObject extends DatabaseObjectDecorator implements IUserNotificationObject
{
    /**
     * @inheritDoc
     */
    protected static $baseClass = Application::class;

    public function __construct(DatabaseObject $object, private readonly ?int $authorID = null)
    {
        parent::__construct($object);
    }

    #[\Override]
    public function getTitle(): string
    {
        return $this->getDecoratedObject()->getTitle();
    }

    #[\Override]
    public function getURL()
    {
        return $this->getDecoratedObject()->getLink();
    }

    #[\Override]
    public function getAuthorID()
    {
        return $this->authorID ?? $this->getDecoratedObject()->userID;
    }
}
