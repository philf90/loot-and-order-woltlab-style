<?php

namespace wcf\system\gridView\user;

use wcf\data\DatabaseObject;
use wcf\data\DatabaseObjectList;
use wcf\data\lootandorder\recipe\GuildRecipeList;
use wcf\data\lootandorder\recipe\Recipe;
use wcf\system\cache\runtime\UserProfileRuntimeCache;
use wcf\system\gridView\AbstractGridView;
use wcf\system\gridView\GridViewColumn;
use wcf\system\gridView\renderer\DefaultColumnRenderer;
use wcf\system\gridView\renderer\NumberColumnRenderer;
use wcf\system\lootandorder\ArmoryView;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\view\filter\SelectFilter;
use wcf\system\view\filter\TextFilter;
use wcf\system\WCF;
use wcf\util\StringUtil;

/**
 * Rezept-Verzeichnis (ab Roster 0.11.0, docs/roster-0.11.0-plan.md §4.4): je Rezept, das ein Gildenmitglied kennt, eine
 * Zeile mit hergestelltem Gegenstand (Symbol vom eigenen Server, Menge, Reagenzien), Beruf und den Charakteren, die es
 * kennen. Die Suche trifft Rezept- und Gegenstandsnamen („Goldbarren“ findet „Gold verhütten“). Daten aus dem
 * Armory-Abruf und RecipeRefresh, also ohne Abrufe bei Blizzard beim Seitenaufruf. Sichtbar wie Roster und Berufe mit
 * `user.lootandorder.canViewRoster`; die Prüfung steht in isAccessible(), weil der Core die Zeilen auch über eine
 * eigene Schnittstelle nachlädt (`core/grid-views/…`).
 *
 * @license MIT
 * @extends AbstractGridView<Recipe, GuildRecipeList>
 */
final class LootAndOrderRecipeGridView extends AbstractGridView
{
    public const PERMISSION = LootAndOrderRosterGridView::PERMISSION;

    private const ROWS_PER_PAGE = 50;

    public function __construct()
    {
        $professions = $this->getProfessionOptions();

        $this->addColumns([
            GridViewColumn::for('name')
                ->label('wcf.lootandorder.recipe')
                ->titleColumn()
                ->sortable()
                ->filter(new class('search', 'wcf.lootandorder.recipe.search') extends TextFilter {
                    #[\Override]
                    public function applyFilter(DatabaseObjectList $list, string $value): void
                    {
                        $alias = $list->getDatabaseTableAlias();
                        $like = '%' . WCF::getDB()->escapeLikeValue($value) . '%';
                        $list->getConditionBuilder()->add(
                            "({$alias}.name LIKE ? OR {$alias}.craftedItemName LIKE ?)",
                            [$like, $like]
                        );
                    }
                }),
            GridViewColumn::for('craftedItemName')
                ->label('wcf.lootandorder.recipe.item')
                ->renderer(new class extends DefaultColumnRenderer {
                    #[\Override]
                    public function render(mixed $value, DatabaseObject $row): string
                    {
                        \assert($row instanceof Recipe);

                        return WCF::getTPL()->render('wcf', '__lootAndOrderRecipeItem', ['recipe' => $row]);
                    }
                }),
            GridViewColumn::for('professionID')
                ->label('wcf.lootandorder.profession')
                ->filter(new SelectFilter($professions, 'professionID', 'wcf.lootandorder.profession', '', false))
                // alphabetisch nach dem angezeigten Namen statt nach der Blizzard-ID
                ->sortable(sortByDatabaseColumn: $professions !== []
                    ? 'FIELD(lootandorder_recipe.professionID, ' . \implode(',', \array_map('intval', \array_keys($professions))) . ')'
                    : '')
                ->renderer(new class extends DefaultColumnRenderer {
                    #[\Override]
                    public function render(mixed $value, DatabaseObject $row): string
                    {
                        \assert($row instanceof Recipe);

                        return StringUtil::encodeHTML($row->getProfessionName());
                    }
                }),
            GridViewColumn::for('knownBy')
                ->label('wcf.lootandorder.recipe.knownBy')
                ->renderer(new class extends DefaultColumnRenderer {
                    #[\Override]
                    public function render(mixed $value, DatabaseObject $row): string
                    {
                        \assert($row instanceof Recipe);
                        $entries = [];
                        foreach ($row->getKnownBy() as $entry) {
                            $html = '<a href="' . StringUtil::encodeHTML($entry['character']->getLink()) . '">'
                                . StringUtil::encodeHTML($entry['character']->getTitle()) . '</a>';
                            $user = $entry['userID'] !== null
                                ? UserProfileRuntimeCache::getInstance()->getObject($entry['userID'])
                                : null;
                            if ($user !== null) {
                                $html .= ' (' . $user->getAnchorTag()
                                    . ($entry['isMain'] ? ' <span class="badge">' . WCF::getLanguage()->get('wcf.lootandorder.character.main') . '</span>' : '')
                                    . ')';
                            }
                            $entries[] = '<li>' . $html . '</li>';
                        }

                        return '<ul class="lootAndOrderRecipe__knownBy">' . \implode('', $entries) . '</ul>';
                    }
                }),
            GridViewColumn::for('knownCount')
                ->label('wcf.lootandorder.recipe.knownCount')
                ->sortable(sortByDatabaseColumn: 'known.knownCount')
                ->renderer(new NumberColumnRenderer()),
        ]);

        $this->setRowsPerPage(self::ROWS_PER_PAGE);
        $this->setDefaultSortField('name');
        $this->setDefaultSortOrder('ASC');
    }

    #[\Override]
    public function isAccessible(): bool
    {
        return (bool)WCF::getSession()->getPermission(self::PERMISSION);
    }

    #[\Override]
    protected function createObjectList(): GuildRecipeList
    {
        return new GuildRecipeList(BlizzardApiClient::getRegion());
    }

    /**
     * Auswahlwerte des Filters „Beruf“: die Berufe der Rezepte in der Liste, beschriftet wie in der Tabelle und
     * alphabetisch sortiert.
     *
     * @return array<int, string>
     */
    private function getProfessionOptions(): array
    {
        $list = new GuildRecipeList(BlizzardApiClient::getRegion());
        $sql = "SELECT      lootandorder_recipe.professionID, (
                                SELECT  MIN(p.name)
                                FROM    wcf1_lootandorder_character_profession p
                                WHERE   p.professionID = lootandorder_recipe.professionID
                            ) AS name
                FROM        wcf1_lootandorder_recipe lootandorder_recipe
                " . $list->sqlConditionJoins . "
                " . $list->getConditionBuilder() . "
                GROUP BY    lootandorder_recipe.professionID";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute($list->getConditionBuilder()->getParameters());

        $options = [];
        while ($row = $statement->fetchArray()) {
            $options[(int)$row['professionID']] = ArmoryView::professionName((int)$row['professionID'], (string)$row['name']);
        }
        \asort($options, \SORT_NATURAL | \SORT_FLAG_CASE);

        return $options;
    }
}
