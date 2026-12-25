<?php

namespace wcf\system\user\notification\event;

use wcf\data\lootandorder\application\Application;
use wcf\system\user\notification\object\LootAndOrderApplicationUserNotificationObject;

/**
 * Benachrichtigung „Neue Bewerbung“ (Ereignis `application`), „Neue Antwort eines Bewerbers“ (Ereignis `reply`) und
 * „Bewerbung übernommen“ (Ereignis `claimed`, E15, ab 0.2.0; Autor ist das neue Konto, der Link führt zu ihm) und „Interner
 * Kommentar zu einer Bewerbung“ (Ereignis `comment`, K11, ab 0.4.0) an alle
 * mit „Kann Bewerbungen sehen“ (docs/application-concept.md §6.3). Text nach Ereignisname aus den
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
            // nur `claimed`: über die Registrierung (true) oder einem bestehenden Konto zugeordnet (false)
            'registered' => (bool)($this->additionalData['registered'] ?? true),
        ]);
    }

    #[\Override]
    public function getLink(): string
    {
        // E15: „mit Link zum Benutzer“; die Detailseite der Bewerbung nennt das Konto ebenfalls
        if ($this->eventName === 'claimed' && $this->author->userID) {
            return $this->author->getLink();
        }

        $url = $this->getUserNotificationObject()->getURL();

        return $this->eventName === 'comment' ? $url . '#comments' : $url;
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
