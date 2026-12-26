<?php

namespace wcf\system\user\notification\event;

use wcf\system\user\notification\object\LootAndOrderBattleNetAccountUserNotificationObject;

/**
 * Benachrichtigung an das Mitglied, dass mit seinem Benutzerkonto ein Battle.net-Konto verknüpft wurde (ab Roster
 * 0.22.0; Entscheidung F5 des Inhabers 2026-12-25). Bei eingeschalteter Option erlaubt eine Verknüpfung auch die
 * Anmeldung mit diesem Battle.net-Konto.
 *
 * @method LootAndOrderBattleNetAccountUserNotificationObject getUserNotificationObject()
 * @license MIT
 */
class LootAndOrderBattleNetLinkedUserNotificationEvent extends AbstractUserNotificationEvent
{
    private const PREFIX = 'wcf.user.notification.de.pf90.lootandorder.roster.battleNetAccount.linked.';

    #[\Override]
    public function getTitle(): string
    {
        return $this->getLanguage()->get(self::PREFIX . 'title');
    }

    #[\Override]
    public function getMessage()
    {
        return $this->getLanguage()->getDynamicVariable(self::PREFIX . 'message');
    }

    #[\Override]
    public function getLink(): string
    {
        return $this->getUserNotificationObject()->getURL();
    }

    /**
     * Jede Verknüpfung einzeln melden: Mit dem Wert des Core entfiele die Meldung, solange eine frühere ungelesen ist.
     */
    #[\Override]
    public function getEventHash()
    {
        return \sha1(parent::getEventHash() . '-' . ($this->additionalData['time'] ?? 0));
    }
}
