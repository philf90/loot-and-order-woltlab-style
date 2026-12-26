<?php

namespace wcf\system\gridView\user;

use wcf\data\DatabaseObject;
use wcf\data\lootandorder\application\Application;
use wcf\data\lootandorder\application\ApplicationList;
use wcf\page\LootAndOrderApplicationDetailPage;
use wcf\system\gridView\AbstractGridView;
use wcf\system\gridView\GridViewColumn;
use wcf\system\gridView\TLootAndOrderCardColumns;
use wcf\system\gridView\GridViewRowLink;
use wcf\system\gridView\renderer\DefaultColumnRenderer;
use wcf\system\gridView\renderer\LootAndOrderCardColumnRenderer;
use wcf\system\gridView\renderer\NumberColumnRenderer;
use wcf\system\gridView\renderer\TimeColumnRenderer;
use wcf\system\lootandorder\application\ApplicationRules;
use wcf\system\view\filter\SelectFilter;
use wcf\system\WCF;
use wcf\util\StringUtil;

/**
 * Liste der Bewerbungen für die Gilde (docs/application-concept.md §6.3): Datum, Charakter, Klasse, Stufe, Rolle,
 * Status, letzte Aktivität; Filter nach Status und Klasse. Recht „Kann Bewerbungen sehen“ in isAccessible(), weil der
 * Core die Zeilen auch über eine eigene Schnittstelle nachlädt.
 *
 * @license MIT
 * @extends AbstractGridView<Application, ApplicationList>
 */
final class LootAndOrderApplicationGridView extends AbstractGridView
{
    use TLootAndOrderCardColumns;

    private const ROWS_PER_PAGE = 50;

    public function __construct()
    {
        $statusOptions = [];
        foreach (ApplicationRules::STATUSES as $status) {
            $statusOptions[$status] = 'wcf.lootandorder.application.status.' . $status;
        }

        $this->addColumns([
            GridViewColumn::for('time')
                ->label('wcf.lootandorder.application.time')
                ->sortable()
                ->renderer(new TimeColumnRenderer()),
            GridViewColumn::for('characterName')
                ->label('wcf.lootandorder.application.character')
                ->titleColumn()
                ->sortable()
                ->renderer(new class extends DefaultColumnRenderer {
                    #[\Override]
                    public function render(mixed $value, DatabaseObject $row): string
                    {
                        \assert($row instanceof Application);

                        return StringUtil::encodeHTML($row->getTitle());
                    }
                }),
            GridViewColumn::for('classID')
                ->label('wcf.lootandorder.application.class')
                ->filter(new SelectFilter($this->getClassOptions(), 'classID', 'wcf.lootandorder.application.class', '', false))
                ->renderer(new class extends DefaultColumnRenderer {
                    #[\Override]
                    public function render(mixed $value, DatabaseObject $row): string
                    {
                        \assert($row instanceof Application);

                        return StringUtil::encodeHTML($row->getClassName());
                    }
                }),
            GridViewColumn::for('level')
                ->label('wcf.lootandorder.application.level')
                ->sortable()
                ->renderer(new class extends NumberColumnRenderer {
                    #[\Override]
                    public function render(mixed $value, DatabaseObject $row): string
                    {
                        return (int)$value > 0 ? parent::render($value, $row) : '';
                    }
                }),
            GridViewColumn::for('roles')
                ->label('wcf.lootandorder.application.roles')
                ->renderer(new class extends DefaultColumnRenderer {
                    #[\Override]
                    public function render(mixed $value, DatabaseObject $row): string
                    {
                        \assert($row instanceof Application);

                        return StringUtil::encodeHTML($row->getRoleLabels());
                    }
                }),
            GridViewColumn::for('status')
                ->label('wcf.lootandorder.application.status')
                ->sortable()
                ->filter(new SelectFilter($statusOptions, 'status', 'wcf.lootandorder.application.status'))
                ->renderer(new class extends DefaultColumnRenderer {
                    #[\Override]
                    public function render(mixed $value, DatabaseObject $row): string
                    {
                        \assert($row instanceof Application);

                        return $row->getStatusBadge();
                    }
                }),
            GridViewColumn::for('lastActivity')
                ->label('wcf.lootandorder.application.lastActivity')
                ->sortable()
                ->renderer(new TimeColumnRenderer()),
        ]);

        $this->addRowLink(new GridViewRowLink(LootAndOrderApplicationDetailPage::class));
        // ab 0.6.0: Kartenansicht auf schmalen Bildschirmen (Stil ab 1.1.0)
        $this->setCardColumns([
            'status' => LootAndOrderCardColumnRenderer::ASIDE,
            'time' => LootAndOrderCardColumnRenderer::FIELD,
            'classID' => LootAndOrderCardColumnRenderer::FIELD,
            'level' => LootAndOrderCardColumnRenderer::FIELD,
            'roles' => LootAndOrderCardColumnRenderer::FIELD,
            'lastActivity' => LootAndOrderCardColumnRenderer::FIELD,
        ]);
        $this->setRowsPerPage(self::ROWS_PER_PAGE);
        $this->setDefaultSortField('lastActivity');
        $this->setDefaultSortOrder('DESC');
    }

    #[\Override]
    public function isAccessible(): bool
    {
        return Application::canView();
    }

    #[\Override]
    protected function createObjectList(): ApplicationList
    {
        return new ApplicationList();
    }

    /**
     * Klassen, die in Bewerbungen vorkommen, beschriftet wie in der Tabelle.
     *
     * @return array<int, string>
     */
    private function getClassOptions(): array
    {
        $statement = WCF::getDB()->prepare(
            "SELECT DISTINCT classID FROM wcf1_lootandorder_application WHERE classID > 0 ORDER BY classID"
        );
        $statement->execute();

        $options = [];
        foreach ($statement->fetchAll(\PDO::FETCH_COLUMN) as $classID) {
            $options[(int)$classID] = (new Application(null, ['classID' => (int)$classID]))->getClassName();
        }

        return $options;
    }
}
