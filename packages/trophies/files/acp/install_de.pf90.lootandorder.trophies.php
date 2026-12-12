<?php

/**
 * Legt Kategorien und Trophäen des Trophäen-Pakets an (Installation und Update). Jede Trophäe entsteht nur einmal:
 * Änderungen und Löschungen im ACP bleiben bei Updates erhalten (TrophyInstaller).
 *
 * @license MIT
 */

use wcf\system\lootandorder\trophy\TrophyInstaller;

(new TrophyInstaller())->install();
