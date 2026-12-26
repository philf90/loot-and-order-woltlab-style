<?php

namespace wcf\system\lootandorder\trophy;

use wcf\data\category\CategoryAction;
use wcf\data\category\CategoryEditor;
use wcf\data\condition\ConditionAction;
use wcf\data\object\type\ObjectTypeCache;
use wcf\data\trophy\Trophy;
use wcf\data\trophy\TrophyAction;
use wcf\data\trophy\TrophyEditor;
use wcf\system\category\CategoryHandler;
use wcf\system\database\util\PreparedStatementConditionBuilder;
use wcf\system\exception\SystemException;
use wcf\system\language\I18nHandler;
use wcf\system\language\LanguageFactory;
use wcf\system\WCF;

/**
 * Legt Kategorien und Trophäen aus TrophyCatalog einmalig an (Skript-PIP bei Installation und Update des
 * Trophäen-Pakets). Alles entsteht so, wie es das ACP-Formular des Core 6.2.9 speichern würde: Titel und Beschreibung
 * als Sprachvariablen des Core (TrophyAddForm, AbstractCategoryAddForm), Bild unter images/trophy/trophyImage-<ID>.png
 * (TrophyAction::updateTrophyImage), Bedingungen als serialisierte Formulardaten (ConditionHandler::createConditions).
 *
 * Regeln (docs/trophies-package.md):
 * - Eine Markierung in wcf1_registry merkt sich jede angelegte Kategorie und Trophäe. Was ein Administrator ändert oder
 *   löscht, bleibt so; gelöschte Einträge entstehen nicht neu. Ein Update legt nur neue Katalogeinträge an.
 * - Die Markierung gehört dem Core-Paket, nicht diesem Paket: Die Trophäen bleiben bei der Deinstallation erhalten, und
 *   eine erneute Installation darf sie nicht ein zweites Mal anlegen (Registry-Zeilen eines Pakets löscht der Core mit
 *   dem Paket). Sie wird sofort per SQL geschrieben, nicht über RegistryHandler::set() (schreibt erst am Ende der
 *   Anfrage): Ein Abbruch mitten im Lauf darf beim nächsten Lauf keine doppelten Trophäen erzeugen.
 * - Bricht ein Lauf mitten in einer Trophäe ab, bleibt sie deaktiviert und ohne Titel und Bild. Der nächste Lauf erkennt
 *   das und stellt sie fertig (ab 0.1.1, incompleteTrophies()); bis 0.1.0 galt sie als erledigt.
 * - Sicherheit: Eine automatische Trophäe ohne Bedingungen bekäme jeder Benutzer (TrophyConditionHandler::getUserIDs).
 *   Deshalb prüft der Installer vorab alle Objekttypen und Bilder und legt jede Trophäe zuerst deaktiviert an; erst
 *   wenn Bild und Bedingungen stehen, wird sie aktiviert.
 *
 * @license MIT
 */
final class TrophyInstaller
{
    /**
     * Feld in wcf1_registry (Paket com.woltlab.wcf).
     */
    public const REGISTRY_FIELD = 'de.pf90.lootandorder.trophies.created';

    private const CONDITION_DEFINITION = 'com.woltlab.wcf.condition.trophy';

    private const CATEGORY_OBJECT_TYPE = 'com.woltlab.wcf.trophy.category';

    /**
     * Pfad der Bilder des Pakets unterhalb von WCF_DIR (files.tar).
     */
    public const IMAGE_DIR = 'images/lootandorder/trophies/';

    /**
     * @var array{categories: array<string, int>, trophies: array<string, int>}
     */
    private array $created = ['categories' => [], 'trophies' => []];

    /**
     * @return array{categories: int, trophies: int, completed: int} Anzahl neu angelegter Kategorien und Trophäen sowie
     *         nach einem Abbruch fertiggestellter Trophäen (ab 0.1.1)
     */
    public function install(): array
    {
        $this->loadRegistry();
        $catalog = TrophyCatalog::trophies();

        $pending = \array_diff_key($catalog, $this->created['trophies']);
        $incomplete = $this->incompleteTrophies($catalog);
        if ($pending === [] && $incomplete === []) {
            return ['categories' => 0, 'trophies' => 0, 'completed' => 0];
        }

        $required = $pending + \array_intersect_key($catalog, $incomplete);
        $conditionTypeIDs = $this->resolveConditionTypes($required);
        $this->checkImages($required);

        $languages = $this->languageMap();
        $newCategories = 0;
        $newTrophies = 0;

        foreach ($incomplete as $key => $trophyID) {
            $this->completeTrophy($trophyID, $key, $catalog[$key], $languages, $conditionTypeIDs);
        }

        foreach ($pending as $key => $trophy) {
            $categoryID = $this->categoryID($trophy['category'], $languages, $newCategories);
            if ($categoryID === 0) {
                // Kategorie wurde von einem Administrator gelöscht: Trophäe nicht anlegen und nicht wieder versuchen
                $this->remember('trophies', $key, 0);
                continue;
            }

            $this->createTrophy($key, $trophy, $categoryID, $languages, $conditionTypeIDs);
            $newTrophies++;
        }

        CategoryHandler::getInstance()->reloadCache();
        TrophyEditor::resetCache();

        return ['categories' => $newCategories, 'trophies' => $newTrophies, 'completed' => \count($incomplete)];
    }

    /**
     * Trophäen, bei denen ein früherer Lauf nach dem Anlegen abgebrochen ist: noch deaktiviert, ohne Titel und ohne Bild.
     * Beides setzt erst der letzte Schritt von completeTrophy(). Eine vom Administrator deaktivierte oder bearbeitete
     * Trophäe hat immer einen Titel (Pflichtfeld im ACP) und bleibt unberührt.
     *
     * @param array<string, array<string, mixed>> $catalog
     * @return array<string, int> Katalogschlüssel => trophyID
     */
    private function incompleteTrophies(array $catalog): array
    {
        $sql = "SELECT  trophyID
                FROM    wcf1_trophy
                WHERE   isDisabled = ?
                    AND title = ?
                    AND (iconFile IS NULL OR iconFile = ?)";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([1, '', '']);
        $trophyIDs = \array_map('intval', $statement->fetchAll(\PDO::FETCH_COLUMN));

        return \array_intersect_key(\array_intersect($this->created['trophies'], $trophyIDs), $catalog);
    }

    private function loadRegistry(): void
    {
        $sql = "SELECT  fieldValue
                FROM    wcf1_registry
                WHERE   packageID = ?
                    AND field = ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$this->corePackageID(), self::REGISTRY_FIELD]);
        $value = $statement->fetchSingleColumn();
        if ($value === false || $value === null) {
            return;
        }

        $data = \json_decode((string)$value, true);
        if (!\is_array($data)) {
            throw new SystemException('Registry field ' . self::REGISTRY_FIELD . ' is not valid JSON.');
        }
        foreach (['categories', 'trophies'] as $section) {
            foreach ((array)($data[$section] ?? []) as $key => $id) {
                $this->created[$section][(string)$key] = (int)$id;
            }
        }
    }

    private function remember(string $section, string $key, int $id): void
    {
        $this->created[$section][$key] = $id;
        $sql = "INSERT INTO             wcf1_registry
                                        (packageID, field, fieldValue)
                VALUES                  (?, ?, ?)
                ON DUPLICATE KEY UPDATE fieldValue = VALUES(fieldValue)";
        WCF::getDB()->prepare($sql)->execute([
            $this->corePackageID(),
            self::REGISTRY_FIELD,
            \json_encode($this->created, \JSON_THROW_ON_ERROR),
        ]);
    }

    /**
     * Prüft vorab, dass jeder benötigte Bedingungs-Objekttyp existiert (Core und Roster ab 0.13.0).
     *
     * @param array<string, array<string, mixed>> $pending
     * @return array<string, int> Objekttyp-Name => objectTypeID
     */
    private function resolveConditionTypes(array $pending): array
    {
        $ids = [];
        foreach ($pending as $key => $trophy) {
            if ($trophy['auto'] && $trophy['conditions'] === []) {
                throw new SystemException("Trophy '{$key}' is awarded automatically but has no conditions.");
            }
            foreach (\array_keys($trophy['conditions']) as $name) {
                if (isset($ids[$name])) {
                    continue;
                }
                $objectType = ObjectTypeCache::getInstance()->getObjectTypeByName(self::CONDITION_DEFINITION, $name);
                if ($objectType === null) {
                    throw new SystemException("Trophy condition '{$name}' is not installed (required by trophy '{$key}').");
                }
                $ids[$name] = (int)$objectType->objectTypeID;
            }
        }

        return $ids;
    }

    /**
     * @param array<string, array<string, mixed>> $pending
     */
    private function checkImages(array $pending): void
    {
        foreach (\array_keys($pending) as $key) {
            $file = \WCF_DIR . self::IMAGE_DIR . $key . '.png';
            if (!\is_file($file) || !\is_readable($file)) {
                throw new SystemException("Trophy image '{$file}' is missing.");
            }
        }

        $target = \WCF_DIR . 'images/trophy/';
        if (!\is_dir($target) || !\is_writable($target)) {
            throw new SystemException("Directory '{$target}' is not writable.");
        }
    }

    /**
     * Sprach-ID => 0 (Deutsch) oder 1 (Englisch, auch für alle weiteren Sprachen).
     *
     * @return array<int, int>
     */
    private function languageMap(): array
    {
        $map = [];
        foreach (LanguageFactory::getInstance()->getLanguages() as $language) {
            $map[(int)$language->languageID] = \str_starts_with((string)$language->languageCode, 'de') ? 0 : 1;
        }
        if ($map === []) {
            throw new SystemException('No languages installed.');
        }

        return $map;
    }

    /**
     * @param array{0: string, 1: string} $texts
     * @param array<int, int> $languages
     * @return array<int, string>
     */
    private function localize(array $texts, array $languages): array
    {
        $values = [];
        foreach ($languages as $languageID => $index) {
            $values[$languageID] = $texts[$index];
        }

        return $values;
    }

    /**
     * @param array<int, int> $languages
     */
    private function categoryID(string $key, array $languages, int &$newCategories): int
    {
        if (isset($this->created['categories'][$key])) {
            $categoryID = $this->created['categories'][$key];
            if ($categoryID === 0) {
                return 0;
            }

            $sql = "SELECT  COUNT(*)
                    FROM    wcf1_category
                    WHERE   categoryID = ?";
            $statement = WCF::getDB()->prepare($sql);
            $statement->execute([$categoryID]);

            return $statement->fetchSingleColumn() ? $categoryID : 0;
        }

        $objectType = ObjectTypeCache::getInstance()->getObjectTypeByName('com.woltlab.wcf.category', self::CATEGORY_OBJECT_TYPE);
        if ($objectType === null) {
            throw new SystemException("Category type '" . self::CATEGORY_OBJECT_TYPE . "' is missing.");
        }

        // ab 0.1.1 in einer Transaktion: Ein Abbruch hinterlässt keine Kategorie ohne Namen
        WCF::getDB()->beginTransaction();
        $action = new CategoryAction([], 'create', [
            'data' => [
                'additionalData' => \serialize([]),
                'description' => '',
                'descriptionUseHtml' => 0,
                'isDisabled' => 0,
                'objectTypeID' => $objectType->objectTypeID,
                'parentCategoryID' => 0,
                'showOrder' => null,
                'title' => '',
            ],
        ]);
        $category = $action->executeAction()['returnValues'];
        $categoryID = (int)$category->categoryID;

        // wie AbstractCategoryAddForm::save(): Präfix wcf.category.category, Kategorie wcf.category
        $title = 'wcf.category.category.title.category' . $categoryID;
        I18nHandler::getInstance()->save(
            $this->localize(TrophyCatalog::CATEGORIES[$key], $languages),
            $title,
            'wcf.category',
            (int)$objectType->packageID
        );
        (new CategoryEditor($category))->update(['title' => $title]);

        $this->remember('categories', $key, $categoryID);
        WCF::getDB()->commitTransaction();
        $newCategories++;

        return $categoryID;
    }

    /**
     * @param array<string, mixed> $trophy
     * @param array<int, int> $languages
     * @param array<string, int> $conditionTypeIDs
     */
    private function createTrophy(string $key, array $trophy, int $categoryID, array $languages, array $conditionTypeIDs): void
    {
        // Anlegen und Merken in einer Transaktion (ab 0.1.1): ein Abbruch darf beim nächsten Lauf keine zweite Trophäe erzeugen
        WCF::getDB()->beginTransaction();
        $action = new TrophyAction([], 'create', [
            'data' => [
                'title' => '',
                'description' => '',
                'categoryID' => $categoryID,
                'type' => Trophy::TYPE_IMAGE,
                'iconFile' => '',
                'isDisabled' => 1,
                'awardAutomatically' => $trophy['auto'] ? 1 : 0,
                'revokeAutomatically' => ($trophy['auto'] && $trophy['revoke']) ? 1 : 0,
                'trophyUseHtml' => 0,
                'showOrder' => 0,
            ],
        ]);
        $created = $action->executeAction()['returnValues'];
        $trophyID = (int)$created->trophyID;
        $this->remember('trophies', $key, $trophyID);
        WCF::getDB()->commitTransaction();

        $this->completeTrophy($trophyID, $key, $trophy, $languages, $conditionTypeIDs);
    }

    /**
     * Texte, Bild und Bedingungen einer angelegten, noch deaktivierten Trophäe; aktiviert sie zuletzt. Mehrfach ausführbar:
     * Texte und Bild werden überschrieben, Bedingungen eines abgebrochenen Laufs ersetzt.
     *
     * @param array<string, mixed> $trophy
     * @param array<int, int> $languages
     * @param array<string, int> $conditionTypeIDs
     */
    private function completeTrophy(int $trophyID, string $key, array $trophy, array $languages, array $conditionTypeIDs): void
    {
        // wie TrophyAddForm (I18nValue wcf.user.trophy.title/description, Kategorie wcf.user.trophy, Paket des Core)
        $packageID = $this->corePackageID();
        $title = 'wcf.user.trophy.title' . $trophyID;
        $description = 'wcf.user.trophy.description' . $trophyID;
        I18nHandler::getInstance()->save($this->localize($trophy['title'], $languages), $title, 'wcf.user.trophy', $packageID);
        I18nHandler::getInstance()->save($this->localize($trophy['description'], $languages), $description, 'wcf.user.trophy', $packageID);

        $iconFile = 'trophyImage-' . $trophyID . '.png';
        if (!\copy(\WCF_DIR . self::IMAGE_DIR . $key . '.png', \WCF_DIR . 'images/trophy/' . $iconFile)) {
            throw new SystemException("Could not copy the image of trophy '{$key}'.");
        }

        $this->deleteConditions($trophyID);
        foreach ($trophy['conditions'] as $name => $data) {
            (new ConditionAction([], 'create', [
                'data' => [
                    'conditionData' => \serialize($data),
                    'objectID' => $trophyID,
                    'objectTypeID' => $conditionTypeIDs[$name],
                ],
            ]))->executeAction();
        }

        // erst jetzt aktivieren: Bild und Bedingungen stehen
        (new TrophyEditor(new Trophy($trophyID)))->update([
            'title' => $title,
            'description' => $description,
            'iconFile' => $iconFile,
            'isDisabled' => 0,
        ]);
    }

    /**
     * Löscht die Bedingungen einer unfertigen Trophäe (nur Objekttypen der Trophäen-Bedingungen).
     */
    private function deleteConditions(int $trophyID): void
    {
        $typeIDs = \array_map(
            static fn ($objectType) => (int)$objectType->objectTypeID,
            ObjectTypeCache::getInstance()->getObjectTypes(self::CONDITION_DEFINITION)
        );
        if ($typeIDs === []) {
            return;
        }
        $conditions = new PreparedStatementConditionBuilder();
        $conditions->add('objectID = ?', [$trophyID]);
        $conditions->add('objectTypeID IN (?)', [\array_values($typeIDs)]);
        $sql = "DELETE FROM wcf1_condition
                {$conditions}";
        WCF::getDB()->prepare($sql)->execute($conditions->getParameters());
    }

    private function corePackageID(): int
    {
        static $packageID = null;
        if ($packageID === null) {
            $sql = "SELECT  packageID
                    FROM    wcf1_package
                    WHERE   package = ?";
            $statement = WCF::getDB()->prepare($sql);
            $statement->execute(['com.woltlab.wcf']);
            $packageID = (int)$statement->fetchSingleColumn();
        }

        return $packageID;
    }
}
