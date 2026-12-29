<?php

namespace wcf\system\lootandorder;

use wcf\data\bbcode\BBCodeEditor;
use wcf\data\object\type\ObjectTypeEditor;
use wcf\data\template\listener\TemplateListenerEditor;
use wcf\event\package\PackageUninstallationStarted;
use wcf\system\WCF;

/**
 * Meldet bei der Deinstallation des Roster-Pakets den BBCode `item`, die eingebetteten Gegenstände und die Einbindungen in jede Seite und in
 * den Editor ab, bevor der Core Tabelle, Vorlagen und Klassen löscht (ab 0.32.0). Er räumt in anderer Reihenfolge auf; dazwischen antwortete
 * sonst jede Seite mit einem Fehler.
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
                        AND objectType = ?";
        WCF::getDB()->prepare($sql)->execute([$packageID, ItemDirectory::EMBEDDED_OBJECT_TYPE]);

        self::resetCaches();
        // Baut gerade ein anderer Aufruf einen Cache auf, kann er den alten Stand nach dem Leeren zurückschreiben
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
