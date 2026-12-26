<?php

namespace wcf\system\lootandorder\application;

use wcf\data\lootandorder\application\Application;
use wcf\data\user\UserProfile;
use wcf\system\WCF;
use wcf\system\cache\runtime\UserProfileRuntimeCache;
use wcf\system\user\notification\UserNotificationHandler;
use wcf\system\user\notification\object\LootAndOrderApplicationUserNotificationObject;

/**
 * Benachrichtigungen der Gilde zu Bewerbungen. Bis 0.6.0 Teil von ApplicationService.
 *
 * @license MIT
 */
final class ApplicationNotifications
{
    public const OBJECT_TYPE = 'de.pf90.lootandorder.application.notification';

    /**
     * Ereignisse aus userNotificationEvent.xml (Abgleich im Build).
     */
    public const EVENTS = ['application', 'reply', 'claimed', 'comment'];

    /**
     * Benachrichtigung an alle mit dem Recht „Kann Bewerbungen sehen“ außer dem Auslöser; Abschaltung je Ereignis in
     * den Benachrichtigungseinstellungen des Core.
     */
    public static function notify(
        string $eventName,
        Application $application,
        array $additionalData = [],
        ?int $authorID = null
    ): void {
        $recipientIDs = self::getRecipientIDs();
        if ($recipientIDs === []) {
            return;
        }

        UserNotificationHandler::getInstance()->fireEvent(
            $eventName,
            self::OBJECT_TYPE,
            new LootAndOrderApplicationUserNotificationObject($application, $authorID),
            $recipientIDs,
            $additionalData,
            $application->applicationID
        );
    }

    /**
     * Bestätigt die Benachrichtigungen des aktuellen Benutzers zu dieser Bewerbung (ab 0.3.1, A3). Der Core legt zu
     * einem Ereignis keine neue an, solange die vorige offen ist; weitere Antworten fielen sonst nicht auf.
     */
    public static function confirm(Application $application): void
    {
        $userID = WCF::getUser()->userID;
        // ohne Empfänger bestätigte der Core die Benachrichtigungen aller Benutzer
        if (!$userID) {
            return;
        }

        foreach (self::EVENTS as $eventName) {
            UserNotificationHandler::getInstance()->markAsConfirmed(
                $eventName,
                self::OBJECT_TYPE,
                [$userID],
                [$application->applicationID]
            );
        }
    }

    /**
     * Benutzer in Gruppen mit gesetztem Recht „Kann Bewerbungen sehen“ (wie CreateRegistrationNotification des Core),
     * danach je Benutzer mit allen Gruppen geprüft (Wert „Nie“ einer anderen Gruppe).
     *
     * @return list<int>
     */
    public static function getRecipientIDs(): array
    {
        $sql = "SELECT  DISTINCT userID
                FROM    wcf1_user_to_group
                WHERE   groupID IN (
                            SELECT  groupID
                            FROM    wcf1_user_group_option_value
                            WHERE   optionID IN (
                                        SELECT  optionID
                                        FROM    wcf1_user_group_option
                                        WHERE   optionName = ?
                                    )
                                AND optionValue = ?
                        )";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([Application::PERMISSION_VIEW, 1]);
        $userIDs = \array_map('intval', $statement->fetchAll(\PDO::FETCH_COLUMN));
        $userIDs = \array_values(\array_diff($userIDs, [(int)WCF::getUser()->userID]));
        if ($userIDs === []) {
            return [];
        }

        return \array_values(\array_map(
            static fn (UserProfile $user): int => $user->userID,
            \array_filter(
                UserProfileRuntimeCache::getInstance()->getObjects($userIDs),
                static fn (?UserProfile $user): bool => $user !== null
                    && $user->getPermission(Application::PERMISSION_VIEW)
            )
        ));
    }
}
