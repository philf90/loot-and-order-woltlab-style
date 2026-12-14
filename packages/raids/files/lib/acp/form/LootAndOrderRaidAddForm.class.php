<?php

namespace wcf\acp\form;

use wcf\data\article\Article;
use wcf\data\IStorableObject;
use wcf\data\lootandorder\raid\Raid;
use wcf\data\lootandorder\raid\RaidAction;
use wcf\form\AbstractFormBuilderForm;
use wcf\system\form\builder\container\FormContainer;
use wcf\system\form\builder\data\processor\CustomFormDataProcessor;
use wcf\system\form\builder\field\IntegerFormField;
use wcf\system\form\builder\field\MultipleSelectFormField;
use wcf\system\form\builder\field\TextFormField;
use wcf\system\form\builder\field\validation\FormFieldValidationError;
use wcf\system\form\builder\field\validation\FormFieldValidator;
use wcf\system\form\builder\IFormDocument;
use wcf\system\lootandorder\GameData;
use wcf\system\lootandorder\raid\CalendarBridge;
use wcf\system\WCF;

/**
 * Raid-Vorlage anlegen (E2, E3, E10, E19): Name, Spielerzahl, Soll-Plätze je Rolle, Mindeststufe, Kalender-Kategorien,
 * Guide-Artikel.
 *
 * @property Raid|null $formObject
 * @license MIT
 */
class LootAndOrderRaidAddForm extends AbstractFormBuilderForm
{
    public $activeMenuItem = 'wcf.acp.menu.link.lootandorder.raid.add';

    public $neededPermissions = [RaidAction::PERMISSION];

    public $objectActionClass = RaidAction::class;

    public $objectEditLinkController = LootAndOrderRaidEditForm::class;

    #[\Override]
    protected function createForm()
    {
        parent::createForm();

        $categories = CalendarBridge::getCategories();

        $this->form->appendChildren([
            FormContainer::create('general')
                ->appendChildren([
                    TextFormField::create('title')
                        ->label('wcf.acp.lootandorder.raid.title')
                        ->i18n()
                        ->languageItemPattern('wcf.lootandorder.raid.title.raid\d+')
                        ->required()
                        ->maximumLength(255),
                    IntegerFormField::create('raidSize')
                        ->label('wcf.acp.lootandorder.raid.raidSize')
                        ->description('wcf.acp.lootandorder.raid.raidSize.description')
                        ->minimum(1)
                        ->maximum(100)
                        ->value(10)
                        ->required(),
                    IntegerFormField::create('tanks')
                        ->label('wcf.acp.lootandorder.raid.tanks')
                        ->minimum(0)
                        ->maximum(100)
                        ->value(0),
                    IntegerFormField::create('healers')
                        ->label('wcf.acp.lootandorder.raid.healers')
                        ->minimum(0)
                        ->maximum(100)
                        ->value(0),
                    IntegerFormField::create('damage')
                        ->label('wcf.acp.lootandorder.raid.damage')
                        ->description('wcf.acp.lootandorder.raid.slots.description')
                        ->minimum(0)
                        ->maximum(100)
                        ->value(0)
                        ->addValidator(new FormFieldValidator('slotSum', function (IntegerFormField $field) {
                            $sum = 0;
                            foreach (['tanks', 'healers', 'damage'] as $id) {
                                $sum += (int)$this->form->getNodeById($id)->getValue();
                            }
                            $size = (int)$this->form->getNodeById('raidSize')->getValue();
                            if ($size > 0 && $sum > $size) {
                                $field->addValidationError(new FormFieldValidationError(
                                    'slotSum',
                                    'wcf.acp.lootandorder.raid.slots.error.slotSum',
                                    ['sum' => $sum, 'size' => $size]
                                ));
                            }
                        })),
                    IntegerFormField::create('minLevel')
                        ->label('wcf.acp.lootandorder.raid.minLevel')
                        ->description('wcf.acp.lootandorder.raid.minLevel.description')
                        ->minimum(1)
                        ->maximum(255)
                        ->value(\defined('LOOTANDORDER_MAX_LEVEL') ? (int)\LOOTANDORDER_MAX_LEVEL : GameData::DEFAULT_MAX_LEVEL)
                        ->required(),
                    IntegerFormField::create('showOrder')
                        ->label('wcf.global.showOrder')
                        ->description('wcf.acp.lootandorder.raid.showOrder.description')
                        ->minimum(0)
                        ->value(0),
                ]),
            FormContainer::create('assignment')
                ->label('wcf.acp.lootandorder.raid.assignment')
                ->appendChildren([
                    MultipleSelectFormField::create('categoryIDs')
                        ->label('wcf.acp.lootandorder.raid.categoryIDs')
                        ->description('wcf.acp.lootandorder.raid.categoryIDs.description')
                        ->options($categories, false, false)
                        ->addValidator(new FormFieldValidator('categoryTaken', function (MultipleSelectFormField $field) {
                            $taken = $this->getCategoriesOfOtherRaids();
                            $conflicts = [];
                            foreach ((array)$field->getValue() as $categoryID) {
                                if (isset($taken[(int)$categoryID])) {
                                    $conflicts[] = $taken[(int)$categoryID];
                                }
                            }
                            if ($conflicts !== []) {
                                $field->addValidationError(new FormFieldValidationError(
                                    'categoryTaken',
                                    'wcf.acp.lootandorder.raid.categoryIDs.error.categoryTaken',
                                    ['raids' => \implode(', ', \array_unique($conflicts))]
                                ));
                            }
                        })),
                    IntegerFormField::create('articleID')
                        ->label('wcf.acp.lootandorder.raid.articleID')
                        ->description('wcf.acp.lootandorder.raid.articleID.description')
                        ->minimum(0)
                        ->nullable()
                        ->addValidator(new FormFieldValidator('articleExists', static function (IntegerFormField $field) {
                            $articleID = (int)$field->getValue();
                            if ($articleID > 0 && !(new Article($articleID))->articleID) {
                                $field->addValidationError(new FormFieldValidationError(
                                    'articleExists',
                                    'wcf.acp.lootandorder.raid.articleID.error.articleExists'
                                ));
                            }
                        })),
                ]),
        ]);

        if (!CalendarBridge::isAvailable()) {
            $this->form->getNodeById('categoryIDs')->description('wcf.acp.lootandorder.raid.calendarUnavailable');
        }
    }

    #[\Override]
    protected function finalizeForm()
    {
        parent::finalizeForm();

        $this->form->getDataHandler()->addProcessor(new CustomFormDataProcessor(
            'raidData',
            static function (IFormDocument $document, array $parameters): array {
                // Kategorien sind keine Spalte: als eigener Parameter an RaidAction (saveCategories)
                $categoryIDs = $parameters['data']['categoryIDs'] ?? $parameters['categoryIDs'] ?? [];
                unset($parameters['data']['categoryIDs']);
                $parameters['categoryIDs'] = \array_map('intval', (array)$categoryIDs);
                if (isset($parameters['data']['articleID']) && !$parameters['data']['articleID']) {
                    $parameters['data']['articleID'] = null;
                }

                return $parameters;
            },
            static function (IFormDocument $document, array $data, IStorableObject $object): array {
                if ($object instanceof Raid) {
                    $data['categoryIDs'] = $object->getCategoryIDs();
                }

                return $data;
            }
        ));
    }

    /**
     * Kategorien anderer Vorlagen (Kategorie-ID => Name der Vorlage).
     *
     * @return array<int, string>
     */
    private function getCategoriesOfOtherRaids(): array
    {
        $sql = "SELECT  raid_category.categoryID, raid.raidID, raid.title
                FROM    wcf1_lootandorder_raid_category raid_category
                JOIN    wcf1_lootandorder_raid raid
                ON      raid.raidID = raid_category.raidID
                WHERE   raid.raidID <> ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$this->formObject?->raidID ?? 0]);
        $taken = [];
        while ($row = $statement->fetchArray()) {
            $taken[(int)$row['categoryID']] = WCF::getLanguage()->get($row['title']);
        }

        return $taken;
    }
}
