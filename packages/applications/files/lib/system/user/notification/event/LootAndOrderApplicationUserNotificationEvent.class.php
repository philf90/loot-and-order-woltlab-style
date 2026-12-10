<?php

namespace wcf\system\user\notification\event;

use wcf\data\lootandorder\application\Application;
use wcf\system\user\notification\object\LootAndOrderApplicationUserNotificationObject;

/**
 * Benachrichtigung „Neue Bewerbung“ (Ereignis `application`) und „Neue Antwort eines Bewerbers“ (Ereignis `reply`)
 * an alle mit „Kann Bewerbungen sehen“ (docs/application-concept.md §6.3). Text nach Ereignisname aus den
 * Sprachvariablen wcf.user.notification.de.pf90.lootandorder.application.notification.<ereignis>.title/.message;
 * E-Mail mit demselben Klartext wie in der Liste (Standard des Core).
 *
 * @method LootAndOrderApplicationUserNotificationObject getUserNotificationObject()
 * @license MIT
 */
class LootAndOrderApplicationUserNotificationEvent extends AbstractUserNotificationEvent
{
    private const PREFIX = 'wcf.user.notification.de.pf90.lootandorder.application.notification.';

    #[\Override]
    public function getTitle(): string
    {
        return $this->getLanguage()->get(self::PREFIX . $this->eventName . '.title');
    }

    #[\Override]
    public function getMessage()
    {
        return $this->getLanguage()->getDynamicVariable(self::PREFIX . $this->eventName . '.message', [
            'application' => $this->getUserNotificationObject()->getDecoratedObject(),
            'author' => $this->author,
        ]);
    }

    #[\Override]
    public function getLink(): string
    {
        return $this->getUserNotificationObject()->getURL();
    }

    /**
     * Nur anzeigen, solange der Empfänger Bewerbungen sehen darf.
     */
    #[\Override]
    public function checkAccess()
    {
        return Application::canView();
    }
}
