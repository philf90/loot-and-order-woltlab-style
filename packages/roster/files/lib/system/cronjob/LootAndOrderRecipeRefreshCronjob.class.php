<?php

namespace wcf\system\cronjob;

use wcf\data\cronjob\Cronjob;
use wcf\system\lootandorder\RecipeRefresh;

/**
 * Lädt Rezept-Daten in der Forensprache und Symbole der hergestellten Gegenstände nach, alle 15 Minuten (ab 0.11.0,
 * RecipeRefresh): höchstens RecipeRefresh::BATCH_SIZE Rezepte und RecipeRefresh::ICON_BATCH_SIZE Symbole je Lauf.
 * Fehler der API landen im Status (ACP-Übersicht), nicht im Fehlerprotokoll.
 *
 * @license MIT
 */
final class LootAndOrderRecipeRefreshCronjob extends AbstractCronjob
{
    #[\Override]
    public function execute(Cronjob $cronjob)
    {
        parent::execute($cronjob);

        RecipeRefresh::run();
    }
}
