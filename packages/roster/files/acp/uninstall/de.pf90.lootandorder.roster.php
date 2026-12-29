<?php

/**
 * Letzter Schritt vor dem Löschen der Dateien (ab Roster 0.33.0): Der Core führt acp/uninstall/<paket>.php unmittelbar davor aus
 * (PackageUninstallationDispatcher, 6.2.9). Leert die Caches, in denen noch Klassen dieses Pakets stehen könnten.
 *
 * @license MIT
 */

use wcf\system\lootandorder\ItemUninstallGuard;

ItemUninstallGuard::onBeforeFilesDeleted();
