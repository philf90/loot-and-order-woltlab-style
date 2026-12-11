<?php

namespace wcf\page;

use wcf\system\gridView\user\LootAndOrderRecipeGridView;
use wcf\system\lootandorder\CharacterArmory;
use wcf\system\lootandorder\RecipeRefresh;
use wcf\system\WCF;

/**
 * Rezept-Verzeichnis (Grid View, ab Roster 0.11.0): Rezepte, die Gildenmitglieder kennen, mit hergestelltem Gegenstand
 * und Suche (docs/roster-0.11.0-plan.md, B2). Im Kopf der Fortschritt der Namen in der Forensprache.
 *
 * @license MIT
 * @extends AbstractGridViewPage<LootAndOrderRecipeGridView>
 */
class LootAndOrderRecipeListPage extends AbstractGridViewPage
{
    /**
     * @inheritDoc
     */
    public $neededPermissions = [LootAndOrderRecipeGridView::PERMISSION];

    #[\Override]
    protected function createGridView(): LootAndOrderRecipeGridView
    {
        return new LootAndOrderRecipeGridView();
    }

    #[\Override]
    public function assignVariables()
    {
        parent::assignVariables();

        WCF::getTPL()->assign([
            'recipeProgress' => RecipeRefresh::getProgress(CharacterArmory::getLocale(), \TIME_NOW),
        ]);
    }
}
