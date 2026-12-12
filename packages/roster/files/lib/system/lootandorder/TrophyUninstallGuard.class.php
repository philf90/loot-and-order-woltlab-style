<?php

namespace wcf\system\lootandorder;

use wcf\data\trophy\TrophyEditor;
use wcf\event\package\PackageUninstallationStarted;
use wcf\system\WCF;

/**
 * Schutz bei der Deinstallation des Roster-Pakets (ab 0.13.0).
 *
 * Mit dem Paket löscht der Core dessen Objekttypen und per Fremdschlüssel alle Bedingungen dieser Typen. Eine
 * automatisch vergebene Trophäe, der dabei alle Bedingungen verloren gehen, bekäme beim nächsten Lauf von
 * AssignTrophiesCronjob jeder Benutzer (TrophyConditionHandler::getUserIDs() ohne Bedingungen, 6.2.9; auf der lokalen
 * Testinstanz nachgewiesen). Bei einer Trophäe mit zusätzlichen Core-Bedingungen würden die verbleibenden Bedingungen
 * allein gelten.
 *
 * Deshalb stellt dieser Listener vor dem ersten Schritt der Deinstallation (PackageUninstallationStarted, „no data has
 * been removed so far“) jede automatische Trophäe mit einer Roster-Bedingung auf manuelle Vergabe um. Trophäen und ihre
 * Inhaber bleiben erhalten; der Cronjob vergibt und entzieht sie nicht mehr.
 *
 * @license MIT
 */
final class TrophyUninstallGuard
{
    public const PACKAGE = 'de.pf90.lootandorder.roster';

    private function __construct()
    {
    }

    public static function onUninstallationStarted(PackageUninstallationStarted $event): void
    {
        if ($event->package->package !== self::PACKAGE) {
            return;
        }

        self::disableAutomaticTrophies((int)$event->package->packageID);
    }

    /**
     * @return list<int> umgestellte Trophäen
     */
    public static function disableAutomaticTrophies(int $packageID): array
    {
        $sql = "SELECT      DISTINCT trophy.trophyID
                FROM        wcf1_trophy trophy
                INNER JOIN  wcf1_condition condition_table
                ON          condition_table.objectID = trophy.trophyID
                INNER JOIN  wcf1_object_type object_type
                ON          object_type.objectTypeID = condition_table.objectTypeID
                INNER JOIN  wcf1_object_type_definition definition
                ON          definition.definitionID = object_type.definitionID
                WHERE       definition.definitionName = ?
                        AND object_type.packageID = ?
                        AND trophy.awardAutomatically = ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute(['com.woltlab.wcf.condition.trophy', $packageID, 1]);
        $trophyIDs = \array_map('intval', $statement->fetchAll(\PDO::FETCH_COLUMN));
        if ($trophyIDs === []) {
            return [];
        }

        $sql = "UPDATE  wcf1_trophy
                SET     awardAutomatically = 0,
                        revokeAutomatically = 0
                WHERE   trophyID IN (" . \implode(',', \array_fill(0, \count($trophyIDs), '?')) . ")";
        WCF::getDB()->prepare($sql)->execute($trophyIDs);
        TrophyEditor::resetCache();

        return $trophyIDs;
    }
}
