<?php

/**
 * Legt bei der Installation die drei Raid-Vorlagen an (E3; Quellen: docs/raids-plan.md §3), nur wenn noch keine
 * Vorlage existiert. Größe und Bossanzahl laut Blizzard; die Soll-Plätze 2/2/6, 2/5/13 und 3/10/27 sind
 * Community-Werte (Skycoach) und im ACP änderbar. Kategorien ordnet der Administrator im ACP zu (E2).
 *
 * @license MIT
 */

use wcf\data\lootandorder\raid\RaidAction;
use wcf\system\language\LanguageFactory;
use wcf\system\WCF;

$sql = "SELECT  COUNT(*)
        FROM    wcf1_lootandorder_raid";
$statement = WCF::getDB()->prepare($sql);
$statement->execute();
if ((int)$statement->fetchSingleColumn() > 0) {
    return;
}

$presets = [
    ['de' => 'Tiefengrabhügel', 'en' => 'The Barrow Deeps', 'raidSize' => 10, 'tanks' => 2, 'healers' => 2, 'damage' => 6],
    ['de' => 'Hyjalgipfel', 'en' => 'Hyjal Summit', 'raidSize' => 20, 'tanks' => 2, 'healers' => 5, 'damage' => 13],
    ['de' => 'Onyxias Hort', 'en' => "Onyxia's Lair", 'raidSize' => 40, 'tanks' => 3, 'healers' => 10, 'damage' => 27],
];

$languages = LanguageFactory::getInstance()->getLanguages();
foreach ($presets as $showOrder => $preset) {
    $titles = [];
    foreach ($languages as $language) {
        $titles[$language->languageID] = \str_starts_with($language->languageCode, 'de') ? $preset['de'] : $preset['en'];
    }

    (new RaidAction([], 'create', [
        'data' => [
            'title' => '',
            'raidSize' => $preset['raidSize'],
            'tanks' => $preset['tanks'],
            'healers' => $preset['healers'],
            'damage' => $preset['damage'],
            'showOrder' => $showOrder + 1,
            // E19: Mindeststufe wie die Roster-Option „Höchststufe“ (Vorgabe 60)
            'minLevel' => \defined('LOOTANDORDER_MAX_LEVEL') ? \max(1, (int)\LOOTANDORDER_MAX_LEVEL) : 60,
        ],
        'title_i18n' => $titles,
        // $this ist das Script-PIP (ScriptPackageInstallationPlugin::run(), include im Objektkontext)
        'packageID' => $this->installation->getPackageID(),
    ]))->executeAction();
}
