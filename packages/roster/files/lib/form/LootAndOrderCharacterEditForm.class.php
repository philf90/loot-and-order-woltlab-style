<?php

namespace wcf\form;

use wcf\data\lootandorder\character\Character;
use wcf\data\lootandorder\character\UserCharacterList;
use wcf\page\LootAndOrderCharacterListPage;
use wcf\system\exception\IllegalLinkException;
use wcf\system\form\builder\container\FormContainer;
use wcf\system\form\builder\field\BooleanFormField;
use wcf\system\form\builder\field\RadioButtonFormField;
use wcf\system\form\builder\field\SelectFormField;
use wcf\system\form\builder\field\validation\FormFieldValidationError;
use wcf\system\form\builder\field\validation\FormFieldValidator;
use wcf\system\language\LanguageFactory;
use wcf\system\lootandorder\CharacterSelection;
use wcf\system\lootandorder\ArmoryImages;
use wcf\system\lootandorder\ArmoryView;
use wcf\system\lootandorder\CharacterArmory;
use wcf\system\lootandorder\GameData;
use wcf\system\menu\user\UserMenu;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;
use wcf\util\HeaderUtil;
use wcf\util\JSON;
use wcf\util\StringUtil;

/**
 * Spezialisierung und Rolle eines eigenen Charakters festlegen (ab Roster 0.9.0), aufgerufen von „Meine Charaktere“; ab
 * 0.28.0 auch, ob die Gildenhalle seine offenen Quests zeigt.
 *
 * Nur für Charaktere, die dem angemeldeten Benutzer zugeordnet sind (Entscheidung des Inhabers 2026-12-11: „nur
 * Besitzer“); fremde oder unbekannte Charaktere: 404. Zur Auswahl stehen nur die Spezialisierungen der Klasse und die
 * Rollen der Klasse; die Kombination prüft GameData::normalize() (auch ohne JavaScript). Ohne gespeicherte
 * Spezialisierung ist die Spezialisierung mit den meisten Talentpunkten aus der Armory vorausgewählt; übernommen wird
 * sie erst mit dem Speichern.
 *
 * @license MIT
 */
class LootAndOrderCharacterEditForm extends AbstractFormBuilderForm
{
    public const SESSION_RESULT = 'lootAndOrderCharacterEditResult';

    public $loginRequired = true;

    /**
     * Ausdrücklich gesetzt: AbstractPage leitet aus „…EditForm“ den Namen „…Add“ ab (Core 6.2.9, lokal mit HTTP 500
     * gefunden).
     */
    public $templateName = 'lootAndOrderCharacterEdit';

    public int $characterID = 0;

    public Character $character;

    public ?int $suggestion = null;

    #[\Override]
    public function readParameters()
    {
        parent::readParameters();

        if (isset($_REQUEST['id'])) {
            $this->characterID = (int)$_REQUEST['id'];
        }
    }

    /**
     * Charakter erst hier laden: show() prüft vorher die Anmeldung (Gäste werden zur Anmeldung geleitet, statt 404).
     * Muss vor parent::checkPermissions() stehen, das das Formular aufbaut.
     */
    #[\Override]
    public function checkPermissions()
    {
        $list = new UserCharacterList((int)WCF::getUser()->userID);
        $list->getConditionBuilder()->add($list->getDatabaseTableAlias() . '.characterID = ?', [$this->characterID]);
        $list->readObjects();
        $character = $list->getSingleObject();
        if ($character === null) {
            throw new IllegalLinkException();
        }
        $this->character = $character;

        if ($this->character->getSpecializationID() === null) {
            $this->suggestion = GameData::suggestSpecialization(
                $this->character->classID,
                CharacterArmory::getCachedTalents($this->character->characterID),
                self::specializationNames($this->character->classID)
            );
        }

        parent::checkPermissions();
    }

    #[\Override]
    protected function createForm()
    {
        parent::createForm();

        $classID = $this->character->classID;
        $specOptions = [];
        foreach (GameData::specializationIDs($classID) as $specID) {
            $specOptions[$specID] = StringUtil::encodeHTML(
                WCF::getLanguage()->get('wcf.lootandorder.specialization.' . $specID)
            );
        }
        $roleOptions = [];
        foreach (GameData::roles($classID) as $role) {
            $roleOptions[$role] = WCF::getTPL()->render('wcf', '__lootAndOrderRoleOption', [
                'role' => $role,
            ]);
        }

        $specValue = $this->character->getSpecializationID() ?? $this->suggestion;
        $specField = SelectFormField::create('specializationID')
            ->label('wcf.lootandorder.character.specialization')
            ->options($specOptions, false, false);
        if ($this->suggestion !== null) {
            $specField->description('wcf.lootandorder.character.edit.suggestion', [
                'specialization' => WCF::getLanguage()->get('wcf.lootandorder.specialization.' . $this->suggestion),
            ]);
        }
        if ($specValue !== null) {
            $specField->value((string)$specValue);
        }

        $roleField = RadioButtonFormField::create('role')
            ->label('wcf.lootandorder.character.role')
            ->description('wcf.lootandorder.character.edit.role.description')
            ->options($roleOptions, false, false)
            ->addValidator(new FormFieldValidator('combination', function (RadioButtonFormField $field) use ($classID) {
                $spec = $field->getDocument()->getNodeById('specializationID')->getValue();
                $role = $field->getValue();
                $normalized = GameData::normalize(
                    $classID,
                    $spec !== null && $spec !== '' ? (int)$spec : null,
                    $role !== null && $role !== '' ? (string)$role : null
                );
                if ($normalized === null) {
                    $field->addValidationError(new FormFieldValidationError(
                        'combination',
                        'wcf.lootandorder.character.edit.role.error.combination'
                    ));
                }
            }));
        if ($this->character->getRole() !== null) {
            $roleField->value($this->character->getRole());
        }

        $this->form->appendChild(
            FormContainer::create('roleSection')
                ->label('wcf.lootandorder.character.edit.section')
                ->appendChildren([$specField, $roleField])
        );
        // ab 0.28.0 (Entscheidung des Inhabers 2026-12-27, E7): Vorgabe sichtbar
        $this->form->appendChild(
            FormContainer::create('guildHallSection')
                ->label('wcf.lootandorder.character.edit.guildHall')
                ->appendChildren([
                    BooleanFormField::create('showQuests')
                        ->label('wcf.lootandorder.character.showQuests')
                        ->description('wcf.lootandorder.character.showQuests.description')
                        ->value(!$this->character->hideQuests),
                    // ab 0.29.0 (Entscheidung des Inhabers 2026-12-28, E8)
                    BooleanFormField::create('showStatistics')
                        ->label('wcf.lootandorder.character.showStatistics')
                        ->description('wcf.lootandorder.character.showStatistics.description')
                        ->value(!$this->character->hideStatistics),
                ])
        );
        // ab 0.38.0 (Entscheidung des Inhabers 2026-12-30, E5): Vorgabe sichtbar
        $this->form->appendChild(
            FormContainer::create('armorySection')
                ->label('wcf.lootandorder.armory')
                ->appendChildren([
                    BooleanFormField::create('showReputation')
                        ->label('wcf.lootandorder.character.showReputation')
                        ->description('wcf.lootandorder.character.showReputation.description')
                        ->value(!$this->character->hideReputation),
                ])
        );
    }

    /**
     * Ohne formObject setzt der Core die Aktion ohne ID (AbstractFormBuilderForm::setFormAction(), 6.2.9); das Absenden
     * landete dann bei 404 (lokal gefunden).
     */
    #[\Override]
    protected function setFormAction()
    {
        $this->form->action(LinkHandler::getInstance()->getControllerLink(static::class, [
            'id' => $this->character->characterID,
        ]));
    }

    #[\Override]
    public function save()
    {
        AbstractForm::save();

        $data = $this->form->getData()['data'] ?? [];
        $spec = $data['specializationID'] ?? null;
        $role = $data['role'] ?? null;
        $saved = CharacterSelection::setCharacterRole(
            (int)WCF::getUser()->userID,
            $this->character->characterID,
            $spec !== null && $spec !== '' ? (int)$spec : null,
            $role !== null && $role !== '' ? (string)$role : null
        );
        if ($saved === null) {
            // Zuordnung inzwischen entfernt (die Kombination ist oben bereits geprüft)
            throw new IllegalLinkException();
        }
        CharacterSelection::setQuestVisibility(
            (int)WCF::getUser()->userID,
            $this->character->characterID,
            (bool)($data['showQuests'] ?? true)
        );
        CharacterSelection::setStatisticVisibility(
            (int)WCF::getUser()->userID,
            $this->character->characterID,
            (bool)($data['showStatistics'] ?? true)
        );
        CharacterSelection::setReputationVisibility(
            (int)WCF::getUser()->userID,
            $this->character->characterID,
            (bool)($data['showReputation'] ?? true)
        );

        $this->saved();

        WCF::getSession()->register(self::SESSION_RESULT, $this->character->characterID);
        HeaderUtil::redirect(LinkHandler::getInstance()->getControllerLink(LootAndOrderCharacterListPage::class));

        exit;
    }

    #[\Override]
    public function saved()
    {
        AbstractForm::saved();
    }

    #[\Override]
    public function assignVariables()
    {
        parent::assignVariables();

        $classID = $this->character->classID;
        $roleMap = [];
        foreach (GameData::specializationIDs($classID) as $specID) {
            $roleMap[$specID] = GameData::roles($classID, $specID);
        }

        $iconTimes = ArmoryImages::getTimes(
            ArmoryImages::gameIconKeys([$classID], [$this->character->raceID])
        );

        WCF::getTPL()->assign([
            'character' => $this->character,
            'roleMapJson' => JSON::encode((object)$roleMap),
            'classRolesJson' => JSON::encode(GameData::roles($classID)),
            'classIconUrl' => ArmoryView::imageUrl('class-' . $classID, $iconTimes),
            'raceIconUrl' => ArmoryView::imageUrl('race-' . $this->character->raceID, $iconTimes),
        ]);
    }

    #[\Override]
    public function show()
    {
        UserMenu::getInstance()->setActiveMenuItem('wcf.user.menu.profile.lootAndOrderCharacters');

        parent::show();
    }

    /**
     * Namen der Spezialisierungen einer Klasse in allen installierten Sprachen, für Armory-Stände vor 0.9.0 ohne
     * Spezialisierungs-ID (GameData::suggestSpecialization()). Der Stand ist in der Sprache gespeichert, die
     * CharacterArmory::getLocale() beim Abruf gewählt hat, nicht unbedingt in der des Benutzers.
     *
     * @return array<int, list<string>>
     */
    private static function specializationNames(int $classID): array
    {
        $names = [];
        foreach (LanguageFactory::getInstance()->getLanguages() as $language) {
            foreach (GameData::specializationIDs($classID) as $specID) {
                $item = 'wcf.lootandorder.specialization.' . $specID;
                $name = $language->get($item);
                if ($name !== $item) {
                    $names[$specID][] = $name;
                }
            }
        }

        return \array_map(static fn (array $list) => \array_values(\array_unique($list)), $names);
    }
}
