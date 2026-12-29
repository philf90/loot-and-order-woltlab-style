<?php

namespace wcf\system\lootandorder;

use wcf\data\bbcode\BBCodeEditor;
use wcf\data\object\type\ObjectTypeEditor;
use wcf\data\template\listener\TemplateListenerEditor;
use wcf\event\package\PackageUninstallationStarted;
use wcf\system\WCF;

/**
 * Meldet bei der Deinstallation des Roster-Pakets die BBCodes `item` und `quest` (ab 0.33.0), ihre eingebetteten Objekte und die Einbindungen
 * in jede Seite und in den Editor ab, bevor der Core Tabelle, Vorlagen und Klassen löscht (ab 0.32.0). Er räumt in anderer Reihenfolge auf;
 * dazwischen antwortete sonst jede Seite mit einem Fehler.
 *
 * In Beiträgen steht danach das Kürzel mit dem Namen.
 *
 * @license MIT
 */
final class ItemUninstallGuard
{
    /** Anfang der Namen in templateListener.xml */
    private const LISTENER_PREFIX = 'lootAndOrderItem';

    /** Sekunden, in denen laufende Aufrufe fertig werden */
    private const SETTLE_TIME = 2;

    private function __construct()
    {
    }

    public static function onUninstallationStarted(PackageUninstallationStarted $event): void
    {
        if ($event->package->package === TrophyUninstallGuard::PACKAGE) {
            self::unregister((int)$event->package->packageID);
        }
    }

    private static function unregister(int $packageID): void
    {
        $sql = "DELETE FROM wcf1_template_listener
                WHERE       packageID = ?
                        AND name LIKE ?";
        WCF::getDB()->prepare($sql)->execute([$packageID, self::LISTENER_PREFIX . '%']);

        WCF::getDB()->prepare("DELETE FROM wcf1_bbcode WHERE packageID = ?")->execute([$packageID]);

        // löscht über den Fremdschlüssel auch die Zuordnung zu den Beiträgen
        $sql = "DELETE FROM wcf1_object_type
                WHERE       packageID = ?
                        AND objectType IN (?, ?)";
        WCF::getDB()->prepare($sql)->execute([
            $packageID,
            ItemDirectory::EMBEDDED_OBJECT_TYPE,
            QuestDirectory::EMBEDDED_OBJECT_TYPE,
        ]);

        self::settleCaches();
    }

    /**
     * Unmittelbar bevor der Core die Klassen löscht (acp/uninstall/de.pf90.lootandorder.roster.php, ab 0.33.0). Ein Aufruf, der beim
     * Abmelden schon länger als SETTLE_TIME lief, kann einen Cache mit dem alten Stand hinterlassen haben; mit ihm antwortete jede Seite
     * mit einem Fehler, sobald die Klassen fehlen (CI-Lauf 2026-12-29, docs/guild-plugins-open-items.md O17).
     */
    public static function onBeforeFilesDeleted(): void
    {
        self::settleCaches();
    }

    /**
     * Ein gleichzeitiger Aufruf kann den alten Stand nach dem Leeren zurückschreiben oder noch im Speicher haben; deshalb warten, dann noch einmal leeren.
     */
    private static function settleCaches(): void
    {
        self::resetCaches();
        \sleep(self::SETTLE_TIME);
        self::resetCaches();
    }

    private static function resetCaches(): void
    {
        TemplateListenerEditor::resetCache();
        BBCodeEditor::resetCache();
        ObjectTypeEditor::resetCache();
    }
}
