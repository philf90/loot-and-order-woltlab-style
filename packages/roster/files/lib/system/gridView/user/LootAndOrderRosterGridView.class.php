<?php

namespace wcf\system\gridView\user;

use wcf\data\DatabaseObject;
use wcf\data\DatabaseObjectList;
use wcf\data\lootandorder\character\Character;
use wcf\data\lootandorder\character\RosterCharacterList;
use wcf\system\gridView\AbstractGridView;
use wcf\system\gridView\GridViewColumn;
use wcf\system\gridView\TLootAndOrderCardColumns;
use wcf\system\gridView\renderer\DefaultColumnRenderer;
use wcf\system\gridView\renderer\ILinkColumnRenderer;
use wcf\system\gridView\renderer\LootAndOrderCardColumnRenderer;
use wcf\system\gridView\renderer\TimeColumnRenderer;
use wcf\system\gridView\renderer\UserLinkColumnRenderer;
use wcf\system\lootandorder\ArmoryImages;
use wcf\system\lootandorder\ArmoryView;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\GameData;
use wcf\system\view\filter\IntegerFilter;
use wcf\system\view\filter\SelectFilter;
use wcf\system\view\filter\TextFilter;
use wcf\system\WCF;
use wcf\util\StringUtil;

/**
 * Gilden-Roster: alle Mitglieder laut letztem Gildenabgleich mit Stufe, Klasse, Volk, Rang und – falls verknüpft – dem
 * Benutzer sowie (ab 0.9.0) der vom Besitzer gewählten Rolle und Spezialisierung, ab 0.10.0 die Stufe mit Balken zur
 * Höchststufe. Klasse und Volk mit Symbol (ab 0.9.0,
 * gespeichert vom Gildenabgleich, ArmoryImages::storeGameIcons()). Sortier- und filterbar (Grid View des Core, ab 6.2). Sichtbar mit dem Gruppenrecht
 * `user.lootandorder.canViewRoster`; die Prüfung steht in isAccessible(), weil der Core die Zeilen auch über eine
 * eigene Schnittstelle nachlädt (`core/grid-views/…`).
 *
 * Ab 0.14.0 die Spalte „Zuletzt online“ (`lastLogin`, aus dem Charakterprofil), nur mit dem Gruppenrecht
 * LAST_LOGIN_PERMISSION. Ohne das Recht wird die Spalte gar nicht angelegt (nicht nur verborgen): Der Core sortiert
 * auch nach verborgenen Spalten (AbstractGridView::getSortableColumns()), die Reihenfolge würde den Wert sonst verraten.
 * Der Konstruktor läuft bei jedem Abruf, auch beim Nachladen über `core/grid-views/…`, mit der Sitzung des Besuchers.
 *
 * @license MIT
 * @extends AbstractGridView<Character, RosterCharacterList>
 */
final class LootAndOrderRosterGridView extends AbstractGridView
{
    use TLootAndOrderCardColumns;

    public const PERMISSION = 'user.lootandorder.canViewRoster';

    public const LAST_LOGIN_PERMISSION = 'user.lootandorder.canViewLastLogin';

    // 25 Einträge je Seite, ab dem 26. wird umgeblättert (Wunsch des Inhabers 2026-12-11, für das Wachstum der Gilde)
    private const ROWS_PER_PAGE = 25;

    /**
     * Zeitpunkte der gespeicherten Klassen- und Volks-Symbole, beim ersten Symbol einer Seite geladen (gameIcon()).
     *
     * @var array<string, int>|null
     */
    private ?array $gameIconTimes = null;

    public function __construct()
    {
        $gameIcon = $this->gameIcon(...);
        $this->addColumns([
            GridViewColumn::for('name')
                ->label('wcf.lootandorder.character.name')
                ->titleColumn()
                ->sortable(sortByDatabaseColumn: 'lootandorder_character.name')
                ->filter(new class('name', 'wcf.lootandorder.character.name') extends TextFilter {
                    #[\Override]
                    public function applyFilter(DatabaseObjectList $list, string $value): void
                    {
                        $list->getConditionBuilder()->add(
                            "CONCAT(lootandorder_character.name, ' ', lootandorder_character.surname) LIKE ?",
                            ['%' . WCF::getDB()->escapeLikeValue($value) . '%']
                        );
                    }
                })
                // Name verlinkt auf die Armory-Seite (ab 0.8.0); Gildenmitglieder sieht jeder mit dem Roster-Recht
                ->renderer(new class extends DefaultColumnRenderer implements ILinkColumnRenderer {
                    #[\Override]
                    public function render(mixed $value, DatabaseObject $row): string
                    {
                        \assert($row instanceof Character);

                        return '<a href="' . StringUtil::encodeHTML($row->getLink()) . '">'
                            . StringUtil::encodeHTML($row->getTitle()) . '</a>'
                            // ab 0.12.0: Rang-Badge GL/Offi
                            . $row->getRankBadgeHtml();
                    }
                }),
            // Stufe mit Balken im Verhältnis zur Höchststufe (ab 0.10.0, ACP-Option lootandorder_max_level)
            GridViewColumn::for('level')
                ->label('wcf.lootandorder.character.level')
                ->sortable()
                ->filter(new IntegerFilter('level', 'wcf.lootandorder.character.level', '', 0, 255))
                ->renderer(new class extends DefaultColumnRenderer {
                    #[\Override]
                    public function render(mixed $value, DatabaseObject $row): string
                    {
                        \assert($row instanceof Character);

                        return ArmoryView::meter(
                            (string)$row->level,
                            GameData::levelPercent($row->level, GameData::maxLevel()),
                            // ab 0.25.0: Höchststufe hervorgehoben
                            $row->isMaxLevel()
                        );
                    }
                }),
            GridViewColumn::for('classID')
                ->label('wcf.lootandorder.character.class')
                ->filter(new SelectFilter($this->getOptions('classID', 'class'), 'classID', 'wcf.lootandorder.character.class', '', false))
                ->renderer(new class($gameIcon) extends DefaultColumnRenderer {
                    public function __construct(private readonly \Closure $gameIcon)
                    {
                    }

                    #[\Override]
                    public function render(mixed $value, DatabaseObject $row): string
                    {
                        \assert($row instanceof Character);

                        return ($this->gameIcon)('class-' . $row->classID, $row->getClassName());
                    }
                }),
            GridViewColumn::for('raceID')
                ->label('wcf.lootandorder.character.race')
                ->filter(new SelectFilter($this->getOptions('raceID', 'race'), 'raceID', 'wcf.lootandorder.character.race', '', false))
                ->renderer(new class($gameIcon) extends DefaultColumnRenderer {
                    public function __construct(private readonly \Closure $gameIcon)
                    {
                    }

                    #[\Override]
                    public function render(mixed $value, DatabaseObject $row): string
                    {
                        \assert($row instanceof Character);

                        return ($this->gameIcon)('race-' . $row->raceID, $row->getRaceName());
                    }
                }),
            // Rolle und Spezialisierung, vom Besitzer auf „Meine Charaktere“ gewählt (ab 0.9.0); ohne Besitzer leer
            GridViewColumn::for('role')
                ->label('wcf.lootandorder.character.role')
                ->filter(new SelectFilter(
                    \array_combine(
                        GameData::ROLES,
                        \array_map(static fn (string $role) => 'wcf.lootandorder.role.' . $role, GameData::ROLES)
                    ),
                    'role',
                    'wcf.lootandorder.character.role',
                    'character_to_user.role'
                ))
                ->renderer(new class extends DefaultColumnRenderer {
                    #[\Override]
                    public function render(mixed $value, DatabaseObject $row): string
                    {
                        \assert($row instanceof Character);
                        $role = $row->getRole();
                        $specialization = $row->getSpecializationName();
                        if ($role === null && $specialization === '') {
                            return '';
                        }

                        return WCF::getTPL()->render('wcf', '__lootAndOrderRoleText', [
                            'role' => $role,
                            'roleLabel' => $row->getRoleLabel(),
                            'specialization' => $specialization,
                            // ab 0.20.0: offizielles Symbol der Spezialisierung
                            'specializationIconUrl' => $row->getSpecializationIconUrl(),
                        ]);
                    }
                }),
            GridViewColumn::for('guildRank')
                ->label('wcf.lootandorder.character.rank')
                ->sortable()
                ->filter(new SelectFilter($this->getOptions('guildRank', 'rank'), 'guildRank', 'wcf.lootandorder.character.rank', '', false))
                ->renderer(new class extends DefaultColumnRenderer {
                    #[\Override]
                    public function render(mixed $value, DatabaseObject $row): string
                    {
                        \assert($row instanceof Character);

                        return StringUtil::encodeHTML($row->getGuildRankLabel());
                    }
                }),
            GridViewColumn::for('userID')
                ->label('wcf.lootandorder.character.player')
                ->sortable(sortByDatabaseColumn: 'user_table.username')
                ->filter(new class(
                    [
                        'linked' => 'wcf.lootandorder.roster.player.linked',
                        'notLinked' => 'wcf.lootandorder.roster.player.notLinked',
                    ],
                    'player',
                    'wcf.lootandorder.character.player'
                ) extends SelectFilter {
                    #[\Override]
                    public function applyFilter(DatabaseObjectList $list, string $value): void
                    {
                        if (!isset($this->options[$value])) {
                            parent::applyFilter($list, $value);
                        }

                        $list->getConditionBuilder()->add(
                            'character_to_user.userID ' . ($value === 'linked' ? 'IS NOT NULL' : 'IS NULL')
                        );
                    }
                })
                ->renderer(new class extends UserLinkColumnRenderer {
                    public function __construct()
                    {
                        // ohne Besitzer leer statt eines Ersatzwerts
                        parent::__construct(fallbackValue: '');
                    }

                    #[\Override]
                    public function render(mixed $value, DatabaseObject $row): string
                    {
                        \assert($row instanceof Character);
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

        // ab 0.14.0: „Zuletzt online“ nur mit eigenem Gruppenrecht (Wunsch des Inhabers 2026-12-12); leer ohne Profilabruf
        if (WCF::getSession()->getPermission(self::LAST_LOGIN_PERMISSION)) {
            $this->addColumn(
                GridViewColumn::for('lastLogin')
                    ->label('wcf.lootandorder.character.lastLogin')
                    ->sortable()
                    ->renderer(new TimeColumnRenderer())
            );
        }

        // ab 0.24.0: Kartenansicht auf schmalen Bildschirmen (Stil ab 1.1.0)
        $this->setCardColumns([
            'level' => LootAndOrderCardColumnRenderer::ASIDE,
            'classID' => LootAndOrderCardColumnRenderer::INLINE,
            'raceID' => LootAndOrderCardColumnRenderer::INLINE,
            'role' => LootAndOrderCardColumnRenderer::INLINE,
            'guildRank' => LootAndOrderCardColumnRenderer::FIELD,
            'userID' => LootAndOrderCardColumnRenderer::FIELD,
            'lastLogin' => LootAndOrderCardColumnRenderer::FIELD,
        ]);
        $this->setRowsPerPage(self::ROWS_PER_PAGE);
        $this->setDefaultSortField('guildRank');
        $this->setDefaultSortOrder('ASC');
    }

    /**
     * Klassen- bzw. Volks-Symbol mit Namen (Template __lootAndOrderGameIcons); ohne gespeichertes Symbol ein Platzhalter.
     */
    private function gameIcon(string $key, string $title): string
    {
        $this->gameIconTimes ??= ArmoryImages::getTimes(ArmoryImages::gameIconKeys(
            \array_keys(GameData::SPECIALIZATIONS),
            \array_keys(ArmoryImages::RACE_ICONS)
        ));

        return '<span class="lootAndOrderGameIconText">'
            . WCF::getTPL()->render('wcf', '__lootAndOrderGameIcons', [
                'gameIconUrl' => ArmoryView::imageUrl($key, $this->gameIconTimes),
                'gameIconTitle' => $title,
            ])
            . StringUtil::encodeHTML($title) . '</span>';
    }

    #[\Override]
    public function isAccessible(): bool
    {
        return (bool)WCF::getSession()->getPermission(self::PERMISSION);
    }

    #[\Override]
    protected function createObjectList(): RosterCharacterList
    {
        return new RosterCharacterList(BlizzardApiClient::getRegion());
    }

    /**
     * Auswahlwerte eines Filters aus den Werten, die im Roster vorkommen (Klassen, Völker, Ränge), beschriftet wie in
     * der Tabelle.
     *
     * @param 'class'|'race'|'rank' $type
     * @return array<int, string>
     */
    private function getOptions(string $column, string $type): array
    {
        $sql = "SELECT  DISTINCT {$column}
                FROM    wcf1_lootandorder_character
                WHERE   region = ?
                    AND guildRank IS NOT NULL
                ORDER BY {$column}";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([BlizzardApiClient::getRegion()]);

        $options = [];
        foreach ($statement->fetchAll(\PDO::FETCH_COLUMN) as $value) {
            $value = (int)$value;
            $character = new Character(null, [
                'classID' => $type === 'class' ? $value : 0,
                'raceID' => $type === 'race' ? $value : 0,
                'guildRank' => $type === 'rank' ? $value : null,
            ]);
            $options[$value] = match ($type) {
                'class' => $character->getClassName(),
                'race' => $character->getRaceName(),
                'rank' => $character->getGuildRankLabel(),
            };
        }

        return $options;
    }
}
