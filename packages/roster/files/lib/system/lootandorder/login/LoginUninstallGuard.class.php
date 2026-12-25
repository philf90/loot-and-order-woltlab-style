<?php

namespace wcf\system\lootandorder\login;

use wcf\event\package\PackageUninstallationStarted;
use wcf\system\WCF;

/**
 * Leert bei der Deinstallation des Roster-Pakets `authData` der Konten, die sich mit Battle.net anmelden (ab 0.21.0).
 *
 * „Kennwort vergessen“ leitet Konten mit `authData` zur Anmeldeseite des Anbieters weiter (LostPasswordForm::save()).
 * Diese Seite gibt es ohne das Paket nicht mehr; die Benutzer kämen nicht mehr in ihr Konto. Ohne `authData` schickt der
 * Core wie bei jedem anderen Konto eine E-Mail zum Setzen eines Kennworts.
 *
 * @license MIT
 */
final class LoginUninstallGuard
{
    private function __construct()
    {
    }

    public static function onUninstallationStarted(PackageUninstallationStarted $event): void
    {
        if ($event->package->package === 'de.pf90.lootandorder.roster') {
            self::clearAuthData();
        }
    }

    /**
     * @return int Anzahl der umgestellten Konten
     */
    public static function clearAuthData(): int
    {
        $sql = "UPDATE  wcf1_user
                SET     authData = ''
                WHERE   authData LIKE ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([BattleNetLogin::PROVIDER . ':%']);

        return $statement->getAffectedRows();
    }
}
