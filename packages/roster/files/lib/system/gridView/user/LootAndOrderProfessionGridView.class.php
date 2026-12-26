<?php

namespace wcf\system\gridView\user;

use wcf\data\DatabaseObject;
use wcf\data\DatabaseObjectList;
use wcf\data\lootandorder\profession\CharacterProfession;
use wcf\data\lootandorder\profession\GuildProfessionList;
use wcf\system\gridView\AbstractGridView;
use wcf\system\gridView\GridViewColumn;
use wcf\system\gridView\TLootAndOrderCardColumns;
use wcf\system\gridView\renderer\DefaultColumnRenderer;
use wcf\system\gridView\renderer\ILinkColumnRenderer;
use wcf\system\gridView\renderer\LootAndOrderCardColumnRenderer;
use wcf\system\gridView\renderer\UserLinkColumnRenderer;
use wcf\system\lootandorder\ArmoryView;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\view\filter\SelectFilter;
use wcf\system\view\filter\TextFilter;
use wcf\system\WCF;
use wcf\util\StringUtil;

/**
 * Berufe-Verzeichnis (ab Roster 0.10.0): je Gildenmitglied und Beruf eine Zeile mit Fertigkeit und – falls verknüpft –
 * dem Benutzer. Filter nach Beruf und Haupt-/Nebenberuf, sortierbar nach Fertigkeit. Daten aus dem Armory-Abruf
 * (CharacterArmory::storeProfessions()), also ohne zusätzliche Abrufe bei Blizzard. Sichtbar wie das Roster mit dem
 * Gruppenrecht `user.lootandorder.canViewRoster`; die Prüfung steht in isAccessible(), weil der Core die Zeilen auch über
 * eine eigene Schnittstelle nachlädt (`core/grid-views/…`).
 *
 * @license MIT
 * @extends AbstractGridView<CharacterProfession, GuildProfessionList>
 */
final class LootAndOrderProfessionGridView extends AbstractGridView
{
    use TLootAndOrderCardColumns;

    public const PERMISSION = LootAndOrderRosterGridView::PERMISSION;

    private const ROWS_PER_PAGE = 50;

    public function __construct()
    {
        $this->addColumns([
            GridViewColumn::for('professionID')
                ->label('wcf.lootandorder.profession')
                ->filter(new SelectFilter($this->getProfessionOptions(), 'professionID', 'wcf.lootandorder.profession', '', false))
                ->renderer(new class extends DefaultColumnRenderer {
                    #[\Override]
                    public function render(mixed $value, DatabaseObject $row): string
                    {
                        \assert($row instanceof CharacterProfession);

                        // ab 0.25.0 mit Symbol
                        return ArmoryView::professionHtml($row->professionID, $row->getProfessionName());
                    }
                }),
            GridViewColumn::for('characterName')
                ->label('wcf.lootandorder.character.name')
                ->titleColumn()
                ->sortable(sortByDatabaseColumn: 'lootandorder_character.name')
                ->filter(new class('characterName', 'wcf.lootandorder.character.name') extends TextFilter {
                    #[\Override]
                    public function applyFilter(DatabaseObjectList $list, string $value): void
                    {
                        $list->getConditionBuilder()->add(
                            "CONCAT(lootandorder_character.name, ' ', lootandorder_character.surname) LIKE ?",
                            ['%' . WCF::getDB()->escapeLikeValue($value) . '%']
                        );
                    }
                })
                // Name verlinkt auf die Armory-Seite wie im Roster
                ->renderer(new class extends DefaultColumnRenderer implements ILinkColumnRenderer {
                    #[\Override]
                    public function render(mixed $value, DatabaseObject $row): string
                    {
                        \assert($row instanceof CharacterProfession);
                        $character = $row->getCharacter();

                        return '<a href="' . StringUtil::encodeHTML($character->getLink()) . '">'
                            . StringUtil::encodeHTML($character->getTitle()) . '</a>'
                            // ab 0.12.0: Rang-Badge GL/Offi
                            . $character->getRankBadgeHtml();
                    }
                }),
            GridViewColumn::for('skill')
                ->label('wcf.lootandorder.profession.skill')
                ->sortable()
                ->renderer(new class extends DefaultColumnRenderer {
                    #[\Override]
                    public function render(mixed $value, DatabaseObject $row): string
                    {
                        \assert($row instanceof CharacterProfession);

                        return ArmoryView::meter(
                            WCF::getLanguage()->getDynamicVariable('wcf.lootandorder.armory.professionSkill', [
                                'skill' => $row->skill,
                                'max' => $row->maxSkill,
                            ]),
                            $row->getSkillPercent()
                        );
                    }
                }),
            GridViewColumn::for('isPrimary')
                ->label('wcf.lootandorder.profession.type')
                ->sortable()
                // Schlüssel als Text statt 1/0 (wie der Spieler-Filter im Roster), damit kein Wert „0“ als leer gilt
                ->filter(new class(
                    [
                        'primary' => 'wcf.lootandorder.profession.type.primary',
                        'secondary' => 'wcf.lootandorder.profession.type.secondary',
                    ],
                    'type',
                    'wcf.lootandorder.profession.type'
                ) extends SelectFilter {
                    #[\Override]
                    public function applyFilter(DatabaseObjectList $list, string $value): void
                    {
                        if (!isset($this->options[$value])) {
                            parent::applyFilter($list, $value);
                        }

                        $list->getConditionBuilder()->add(
                            $list->getDatabaseTableAlias() . '.isPrimary = ?',
                            [$value === 'primary' ? 1 : 0]
                        );
                    }
                })
                ->renderer(new class extends DefaultColumnRenderer {
                    #[\Override]
                    public function render(mixed $value, DatabaseObject $row): string
                    {
                        \assert($row instanceof CharacterProfession);

                        return WCF::getLanguage()->get(
                            'wcf.lootandorder.profession.type.' . ($row->isPrimary ? 'primary' : 'secondary')
                        );
                    }
                }),
            GridViewColumn::for('userID')
                ->label('wcf.lootandorder.character.player')
                ->sortable(sortByDatabaseColumn: 'user_table.username')
                ->renderer(new class extends UserLinkColumnRenderer {
                    public function __construct()
                    {
                        // ohne Besitzer leer statt eines Ersatzwerts
                        parent::__construct(fallbackValue: '');
                    }

                    #[\Override]
                    public function render(mixed $value, DatabaseObject $row): string
                    {
                        \assert($row instanceof CharacterProfession);
                        $html = parent::render($value, $row);
                        if ($html !== '' && $row->isMain) {
                            $html .= ' <span class="badge">'
                                . WCF::getLanguage()->get('wcf.lootandorder.character.main')
                                . '</span>';
                        }

                        return $html;
                    }
                }),
        ]);

        // ab 0.24.0: Kartenansicht auf schmalen Bildschirmen (Stil ab 1.1.0)
        $this->setCardColumns([
            'professionID' => LootAndOrderCardColumnRenderer::ASIDE,
            'skill' => LootAndOrderCardColumnRenderer::FIELD,
            'isPrimary' => LootAndOrderCardColumnRenderer::FIELD,
            'userID' => LootAndOrderCardColumnRenderer::FIELD,
        ]);
        $this->setRowsPerPage(self::ROWS_PER_PAGE);
        $this->setDefaultSortField('skill');
        $this->setDefaultSortOrder('DESC');
    }

    #[\Override]
    public function isAccessible(): bool
    {
        return (bool)WCF::getSession()->getPermission(self::PERMISSION);
    }

    #[\Override]
    protected function createObjectList(): GuildProfessionList
    {
        return new GuildProfessionList(BlizzardApiClient::getRegion());
    }

    /**
     * Auswahlwerte des Filters „Beruf“: die Berufe, die in der Gilde vorkommen, beschriftet wie in der Tabelle und
     * alphabetisch sortiert.
     *
     * @return array<int, string>
     */
    private function getProfessionOptions(): array
    {
        $sql = "SELECT      p.professionID, MIN(p.name) AS name
                FROM        wcf1_lootandorder_character_profession p
                INNER JOIN  wcf1_lootandorder_character c
                ON          c.characterID = p.characterID
                WHERE       c.region = ?
                        AND c.guildRank IS NOT NULL
                GROUP BY    p.professionID";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([BlizzardApiClient::getRegion()]);

        $options = [];
        while ($row = $statement->fetchArray()) {
            $options[(int)$row['professionID']] = ArmoryView::professionName((int)$row['professionID'], (string)$row['name']);
        }
        \asort($options, \SORT_NATURAL | \SORT_FLAG_CASE);

        return $options;
    }
}
