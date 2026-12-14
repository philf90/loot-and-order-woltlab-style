<?php

namespace wcf\data\lootandorder\raid;

use wcf\data\AbstractDatabaseObjectAction;
use wcf\data\package\PackageCache;
use wcf\data\TI18nDatabaseObjectAction;
use wcf\system\WCF;

/**
 * Anlegen, Ändern und Löschen von Raid-Vorlagen (ACP-Formular, Installationsskript, Lösch-Endpunkt).
 *
 * Parameter neben `data`: `title_i18n` (Sprach-ID => Name, aus dem Formular bzw. dem Installationsskript) und
 * `categoryIDs` (Kalender-Kategorien; eine Kategorie wechselt dabei die Vorlage, E2).
 *
 * @extends AbstractDatabaseObjectAction<Raid, RaidEditor>
 * @license MIT
 */
class RaidAction extends AbstractDatabaseObjectAction
{
    use TI18nDatabaseObjectAction;

    public const PERMISSION = 'admin.lootandorder.canManageRaids';

    protected $className = RaidEditor::class;

    protected $permissionsCreate = [self::PERMISSION];

    protected $permissionsUpdate = [self::PERMISSION];

    protected $permissionsDelete = [self::PERMISSION];

    #[\Override]
    public function getI18nSaveTypes(): array
    {
        return ['title' => 'wcf.lootandorder.raid.title.raid\d+'];
    }

    #[\Override]
    public function getLanguageCategory(): string
    {
        return 'wcf.lootandorder.raid';
    }

    #[\Override]
    public function getPackageID(): int
    {
        // eigene Paket-ID: Sprachvariablen der Namen verschwinden mit der Deinstallation des Pakets. Während der
        // Installation übergibt das Skript die ID (`packageID`), weil der Paket-Cache dort veraltet sein kann.
        $packageID = (int)($this->parameters['packageID'] ?? 0)
            ?: (int)PackageCache::getInstance()->getPackageID('de.pf90.lootandorder.raids');

        return $packageID ?: \PACKAGE_ID;
    }

    #[\Override]
    public function create()
    {
        $this->parameters['data']['title'] ??= '';

        /** @var Raid $raid */
        $raid = parent::create();
        $this->saveI18nValue($raid);
        if (isset($this->parameters['categoryIDs'])) {
            self::saveCategories($raid->raidID, $this->parameters['categoryIDs']);
        }

        return $raid;
    }

    #[\Override]
    public function update()
    {
        parent::update();

        foreach ($this->getObjects() as $editor) {
            $this->saveI18nValue($editor->getDecoratedObject());
            if (isset($this->parameters['categoryIDs'])) {
                self::saveCategories($editor->raidID, $this->parameters['categoryIDs']);
            }
        }
    }

    #[\Override]
    public function delete()
    {
        $returnValue = parent::delete();
        $this->deleteI18nValues();

        return $returnValue;
    }

    /**
     * Ersetzt die Kategorien der Vorlage; Kategorien einer anderen Vorlage wechseln zu dieser.
     *
     * @param list<int|string> $categoryIDs
     */
    private static function saveCategories(int $raidID, array $categoryIDs): void
    {
        $categoryIDs = \array_values(\array_unique(\array_filter(\array_map('intval', $categoryIDs))));

        WCF::getDB()->beginTransaction();
        $sql = "DELETE FROM wcf1_lootandorder_raid_category
                WHERE       raidID = ?";
        WCF::getDB()->prepare($sql)->execute([$raidID]);
        if ($categoryIDs !== []) {
            $sql = "REPLACE INTO wcf1_lootandorder_raid_category
                                 (categoryID, raidID)
                    VALUES       (?, ?)";
            $statement = WCF::getDB()->prepare($sql);
            foreach ($categoryIDs as $categoryID) {
                $statement->execute([$categoryID, $raidID]);
            }
        }
        WCF::getDB()->commitTransaction();
    }
}
