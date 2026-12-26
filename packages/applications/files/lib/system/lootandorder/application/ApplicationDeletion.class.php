<?php

namespace wcf\system\lootandorder\application;

use wcf\data\lootandorder\application\Application;
use wcf\data\lootandorder\application\ApplicationEditor;
use wcf\system\WCF;
use wcf\system\comment\CommentHandler;
use wcf\system\database\util\PreparedStatementConditionBuilder;
use wcf\system\user\notification\UserNotificationHandler;

/**
 * Löschen von Bewerbungen, Löschvermerke der Gilde und Wartezeit nach einer Ablehnung (F4). Bis 0.6.0 Teil von
 * ApplicationService.
 *
 * @license MIT
 */
final class ApplicationDeletion
{
    /**
     * Löscht Bewerbungen samt Nachrichten und Verlauf (Fremdschlüssel), internen Kommentaren und Benachrichtigungen. Von
     * abgelehnten bleiben bis zum Ende der Wartezeit Konto-Hash und Zeitpunkt der Ablehnung (F4, ab 0.4.0).
     *
     * @param list<int> $applicationIDs
     */
    public static function delete(array $applicationIDs, int $time = \TIME_NOW): int
    {
        if ($applicationIDs === []) {
            return 0;
        }

        // vor dem Löschen und in einem Schritt aus der Datenbank: Der Status kann sich seit dem Laden geändert haben
        $conditions = new PreparedStatementConditionBuilder();
        $conditions->add('applicationID IN (?)', [$applicationIDs]);
        $conditions->add('status = ?', [ApplicationRules::STATUS_REJECTED]);
        $conditions->add('decisionTime > ?', [$time - ApplicationRules::REAPPLY_AFTER]);
        $sql = "INSERT INTO wcf1_lootandorder_application_block
                            (accountHash, rejectedTime)
                SELECT      accountHash, decisionTime
                FROM        wcf1_lootandorder_application
                {$conditions}
                ON DUPLICATE KEY UPDATE rejectedTime = VALUES(rejectedTime)";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute($conditions->getParameters());

        CommentHandler::getInstance()->deleteObjects(ApplicationService::COMMENT_OBJECT_TYPE, $applicationIDs);
        UserNotificationHandler::getInstance()->removeNotifications(ApplicationNotifications::OBJECT_TYPE, $applicationIDs);

        return ApplicationEditor::deleteAll($applicationIDs);
    }

    /**
     * Hält fest, wer eine Bewerbung gelöscht hat (K11, ab 0.4.0): Nummer, letzter Status, Person und Zeit, keine Inhalte.
     */
    public static function log(Application $application): void
    {
        $sql = "INSERT INTO wcf1_lootandorder_application_deletion
                            (applicationID, status, userID, username, time)
                VALUES      (?, ?, ?, ?, ?)";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([
            $application->applicationID,
            $application->status,
            WCF::getUser()->userID ?: null,
            WCF::getUser()->username,
            \TIME_NOW,
        ]);
    }

    /**
     * Löschungen durch die Gilde, neueste zuerst.
     *
     * @return list<array{applicationID: int, status: string, userID: ?int, username: string, time: int}>
     */
    public static function getLog(): array
    {
        $sql = "SELECT      applicationID, status, userID, username, time
                FROM        wcf1_lootandorder_application_deletion
                ORDER BY    deletionID DESC";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute();

        return $statement->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Zeitpunkt, ab dem sich dieses Battle.net-Konto wieder bewerben kann; 0 ohne Wartezeit (F4, ab 0.4.0).
     */
    public static function getReapplyTime(string $accountHash): int
    {
        $sql = "SELECT  rejectedTime
                FROM    wcf1_lootandorder_application_block
                WHERE   accountHash = ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$accountHash]);

        return ApplicationRules::reapplyTime((int)$statement->fetchSingleColumn(), \TIME_NOW);
    }

    public static function deleteExpiredRecords(int $time): void
    {
        $sql = "DELETE FROM wcf1_lootandorder_application_block
                WHERE       rejectedTime <= ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$time - ApplicationRules::REAPPLY_AFTER]);

        $sql = "DELETE FROM wcf1_lootandorder_application_deletion
                WHERE       time < ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$time - ApplicationRules::KEEP_DELETIONS]);
    }
}
