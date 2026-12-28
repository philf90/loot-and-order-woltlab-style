<?php

namespace wcf\system\gridView\user;

use wcf\data\DatabaseObject;
use wcf\data\DatabaseObjectList;
use wcf\data\lootandorder\character\Character;
use wcf\data\lootandorder\recipe\CharacterRecipeList;
use wcf\data\lootandorder\recipe\GuildRecipeList;
use wcf\data\lootandorder\recipe\Recipe;
use wcf\system\gridView\AbstractGridView;
use wcf\system\gridView\GridViewColumn;
use wcf\system\gridView\TLootAndOrderCardColumns;
use wcf\system\gridView\renderer\DefaultColumnRenderer;
use wcf\system\gridView\renderer\LootAndOrderCardColumnRenderer;
use wcf\system\gridView\renderer\NumberColumnRenderer;
use wcf\system\lootandorder\ArmoryView;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\CharacterArmory;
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
 * Ab 0.19.0 auch für einen einzelnen Charakter (Seite „Rezepte von <Charakter>“, verlinkt aus der Armory): Mit
 * `$characterID` zeigt sie nur dessen Rezepte (CharacterRecipeList), ohne die Spalten „Bekannt bei“ und „Anzahl“. Die
 * ID ist kein Filter, den man in der Oberfläche entfernen kann: Sie geht über getParameters() an die Schnittstellen,
 * mit denen der Core die Zeilen nachlädt; diese rufen den Konstruktor mit diesen Werten als benannte Argumente auf
 * (`GetRows`/`GetRow`/`GridViewFilterAction` in 6.2.9, Werte dort als Zeichenkette). Sichtbar wie die Armory
 * (CharacterArmory::canViewCurrentUser()), also auch eigene Charaktere außerhalb der Gilde ohne Roster-Recht.
 *
 * @license MIT
 * @extends AbstractGridView<Recipe, GuildRecipeList|CharacterRecipeList>
 */
final class LootAndOrderRecipeGridView extends AbstractGridView
{
    use TLootAndOrderCardColumns;

    public const PERMISSION = LootAndOrderRosterGridView::PERMISSION;

    private const ROWS_PER_PAGE = 50;

    // „Bekannt bei“: höchstens so viele Namen sichtbar, der Rest hinter „und N weitere“ (ab 0.11.2, Wunsch des Inhabers
    // 2026-12-11, damit Rezepte vieler Charaktere die Zeile nicht sprengen)
    public const KNOWN_BY_VISIBLE = 3;

    private readonly ?int $characterID;

    private Character|false|null $character = false;

    /**
     * @param int|string|null $characterID ab 0.19.0: nur die Rezepte dieses Charakters; als Zeichenkette, wenn der Core
     *                                     die Zeilen nachlädt
     */
    public function __construct(int|string|null $characterID = null)
    {
        $this->characterID = $characterID !== null && $characterID !== '' ? (int)$characterID : null;
        $professions = self::getProfessionOptions($this->createObjectList());

        $this->addColumns([
            GridViewColumn::for('name')
                ->label('wcf.lootandorder.recipe')
                ->titleColumn()
                ->sortable()
                ->filter(self::getSearchFilter()),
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

                        // ab 0.25.0 mit Symbol
                        return ArmoryView::professionHtml($row->professionID, $row->getProfessionName());
                    }
                }),
        ]);
        if ($this->characterID === null) {
            $this->addColumns($this->getGuildColumns());
        }

        // ab 0.24.0: Kartenansicht auf schmalen Bildschirmen (Stil ab 1.1.0)
        $this->setCardColumns([
            'professionID' => LootAndOrderCardColumnRenderer::ASIDE,
            'craftedItemName' => LootAndOrderCardColumnRenderer::BLOCK,
            'knownBy' => LootAndOrderCardColumnRenderer::FIELD,
            'knownCount' => LootAndOrderCardColumnRenderer::HIDDEN,
        ]);
        $this->setRowsPerPage(self::ROWS_PER_PAGE);
        $this->setDefaultSortField('name');
        $this->setDefaultSortOrder('ASC');
    }

    /**
     * Spalten nur im Verzeichnis der Gilde: wer das Rezept kennt und wie viele.
     *
     * @return list<GridViewColumn>
     */
    private function getGuildColumns(): array
    {
        return [
            GridViewColumn::for('knownBy')
                ->label('wcf.lootandorder.recipe.knownBy')
                ->renderer(new class extends DefaultColumnRenderer {
                    #[\Override]
                    public function render(mixed $value, DatabaseObject $row): string
                    {
                        \assert($row instanceof Recipe);

                        return LootAndOrderRecipeGridView::renderKnownBy($row);
                    }
                }),
            GridViewColumn::for('knownCount')
                ->label('wcf.lootandorder.recipe.knownCount')
                ->sortable(sortByDatabaseColumn: 'known.knownCount')
                ->renderer(new NumberColumnRenderer()),
        ];
    }

    /**
     * Suche in Rezept- und Gegenstandsnamen, seit 0.30.0 auch für die Werkbank.
     */
    public static function getSearchFilter(): TextFilter
    {
        return new class('search', 'wcf.lootandorder.recipe.search') extends TextFilter {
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
        };
    }

    /**
     * Charaktere, die das Rezept kennen, seit 0.30.0 auch für die Werkbank: nur der Name mit Verweis auf die Armory (ab 0.11.1, Wunsch des
     * Inhabers 2026-12-11: Spieler und Main-Kennzeichen daneben wirkten unruhig) und das Rang-Badge (ab 0.12.0).
     *
     * @param bool $withIcons mit Klassensymbol
     */
    public static function renderKnownBy(Recipe $recipe, bool $withIcons = false): string
    {
        return self::renderCharacters($recipe->getKnownBy(), $withIcons);
    }

    /**
     * Seit 0.31.0 eigene Methode, auch für die Gegenstände des Auktionshauses (MarketView::guildUse()).
     *
     * @param list<Character> $characters
     */
    public static function renderCharacters(array $characters, bool $withIcons = false): string
    {
        $entries = [];
        foreach ($characters as $character) {
            $entries[] = '<li>'
                . ($withIcons ? WCF::getTPL()->render('wcf', '__lootAndOrderGameIcons', [
                    'gameIconUrl' => ArmoryView::classIconUrl($character->classID),
                    'gameIconTitle' => $character->getClassName(),
                ]) : '')
                . '<a href="' . StringUtil::encodeHTML($character->getLink()) . '">'
                . StringUtil::encodeHTML($character->getTitle()) . '</a>'
                . $character->getRankBadgeHtml() . '</li>';
        }
        // ab 0.11.2: höchstens KNOWN_BY_VISIBLE Namen, der Rest in einem aufklappbaren <details> (ohne JavaScript, funktioniert
        // auch nach dem Nachladen der Zeilen durch den Core)
        $more = \array_splice($entries, self::KNOWN_BY_VISIBLE);
        if ($more !== []) {
            $entries[] = '<li><details class="lootAndOrderRecipe__knownByMore"><summary>'
                . WCF::getLanguage()->getDynamicVariable('wcf.lootandorder.recipe.knownBy.more', ['count' => \count($more)])
                . '</summary><ul class="lootAndOrderRecipe__knownBy">' . \implode('', $more) . '</ul></details></li>';
        }

        return '<ul class="lootAndOrderRecipe__knownBy">' . \implode('', $entries) . '</ul>';
    }

    #[\Override]
    public function isAccessible(): bool
    {
        if ($this->characterID === null) {
            return (bool)WCF::getSession()->getPermission(self::PERMISSION);
        }

        $character = $this->getCharacter();

        return $character !== null
            && CharacterArmory::canViewCurrentUser($character, CharacterArmory::getOwnerUserID($character->characterID));
    }

    #[\Override]
    public function getParameters(): array
    {
        return $this->characterID !== null ? ['characterID' => (string)$this->characterID] : [];
    }

    /**
     * Charakter der Ansicht (ab 0.19.0); null ohne Charakter-ID, bei unbekannter ID oder einem Charakter einer anderen
     * Region (wie LootAndOrderCharacterPage).
     */
    public function getCharacter(): ?Character
    {
        if ($this->character === false) {
            $this->character = null;
            if ($this->characterID !== null) {
                $character = new Character($this->characterID);
                if ($character->characterID && $character->region === BlizzardApiClient::getRegion()) {
                    $this->character = $character;
                }
            }
        }

        return $this->character;
    }

    #[\Override]
    protected function createObjectList(): GuildRecipeList|CharacterRecipeList
    {
        return $this->characterID !== null
            ? new CharacterRecipeList($this->characterID)
            : new GuildRecipeList(BlizzardApiClient::getRegion());
    }

    /**
     * Auswahlwerte des Filters „Beruf“: die Berufe der Rezepte in der Liste (ab 0.19.0 ggf. nur die des Charakters, ab 0.30.0 auch
     * für die Werkbank), beschriftet wie in der Tabelle und alphabetisch sortiert.
     *
     * @return array<int, string>
     */
    public static function getProfessionOptions(GuildRecipeList|CharacterRecipeList $list): array
    {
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
