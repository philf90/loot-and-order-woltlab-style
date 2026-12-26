<?php

namespace wcf\acp\form;

use wcf\acp\action\LootAndOrderCharacterUnassignAction;
use wcf\data\lootandorder\character\Character;
use wcf\form\AbstractForm;
use wcf\form\AbstractFormBuilderForm;
use wcf\system\form\builder\field\RejectEverythingFormField;
use wcf\system\form\builder\field\SingleSelectionFormField;
use wcf\system\form\builder\field\user\UserFormField;
use wcf\system\form\builder\field\validation\FormFieldValidationError;
use wcf\system\form\builder\field\validation\FormFieldValidator;
use wcf\system\form\builder\TemplateFormNode;
use wcf\system\lootandorder\OfficerAssignment;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\CharacterStore;
use wcf\system\lootandorder\GuildMemberGroupSync;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;

/**
 * ACP-Formular „Charaktere zuordnen (Loot & Order)“: manuelle Zuordnung eines Gildenmitglieds zu einem Benutzer durch
 * Offiziere (Rückfallweg ohne Battle.net-Verknüpfung, docs/guild-plugins-evaluation.md §3 Punkt 4) und Liste der
 * bestehenden Offiziers-Zuordnungen mit „Entfernen“.
 *
 * @license MIT
 *
 * @extends AbstractFormBuilderForm<null>
 */
final class LootAndOrderCharacterAssignForm extends AbstractFormBuilderForm
{
    public const PERMISSION = 'admin.lootandorder.canAssignCharacters';

    /**
     * @inheritDoc
     */
    public $activeMenuItem = 'wcf.acp.menu.link.lootandorder.assign';

    /**
     * @inheritDoc
     */
    public $neededPermissions = [self::PERMISSION];

    /**
     * @inheritDoc
     */
    public $formAction = 'assign';

    /**
     * Zuordenbare Charaktere (characterID => Label als HTML).
     *
     * @var array<int, string>
     */
    private array $options;

    /**
     * Ergebnis von „Entfernen“ (LootAndOrderCharacterUnassignAction), einmalig aus der Sitzung.
     */
    private ?string $unassignResult = null;

    #[\Override]
    public function readParameters()
    {
        parent::readParameters();

        $result = WCF::getSession()->getVar(LootAndOrderCharacterUnassignAction::SESSION_RESULT);
        if (\is_string($result)) {
            $this->unassignResult = $result;
            WCF::getSession()->unregister(LootAndOrderCharacterUnassignAction::SESSION_RESULT);
        }
    }

    #[\Override]
    protected function createForm()
    {
        parent::createForm();

        $options = $this->getOptions();
        if ($options === []) {
            $this->form->addDefaultButton(false);
            $this->form->appendChildren([
                TemplateFormNode::create('noCharacters')
                    ->templateName('__lootAndOrderCharacterAssignEmpty'),
                RejectEverythingFormField::create(),
            ]);

            return;
        }

        $region = BlizzardApiClient::getRegion();
        $this->form->appendChildren([
            SingleSelectionFormField::create('characterID')
                ->label('wcf.acp.lootandorder.assign.character')
                ->description('wcf.acp.lootandorder.assign.character.description')
                ->required()
                ->filterable()
                ->options($options, false, false)
                ->addValidator(new FormFieldValidator('assignable', static function (SingleSelectionFormField $field) use ($region) {
                    if ($field->getValue() === null || $field->getValue() === '') {
                        return;
                    }
                    if (!OfficerAssignment::isAssignable($region, (int)$field->getSaveValue())) {
                        $field->addValidationError(new FormFieldValidationError(
                            'notAssignable',
                            'wcf.acp.lootandorder.assign.error.notAssignable'
                        ));
                    }
                })),
            UserFormField::create('userID')
                ->label('wcf.acp.lootandorder.assign.user')
                ->required(),
        ]);
    }

    #[\Override]
    public function save()
    {
        AbstractForm::save();

        $data = $this->form->getData()['data'];
        $assigned = OfficerAssignment::assign(
            BlizzardApiClient::getRegion(),
            (int)$data['characterID'],
            (int)$data['userID'],
            (int)WCF::getUser()->userID,
            \TIME_NOW
        );
        if (!$assigned) {
            // zwischen Prüfung und Speichern nicht mehr zuordenbar (z. B. gleichzeitiger Battle.net-Nachweis)
            $this->form->getNodeById('characterID')->addValidationError(new FormFieldValidationError(
                'notAssignable',
                'wcf.acp.lootandorder.assign.error.notAssignable'
            ));

            return;
        }
        // ab 0.15.0: Gruppe für Gildenmitglieder abgleichen (Offiziers-Zuordnung zählt, Entscheidung 2026-12-13)
        GuildMemberGroupSync::runSafely();

        $this->saved();

        // Auswahl und Liste neu aufbauen (geänderte Zuordnung)
        unset($this->options);
        $this->form->cleanup();
        $this->buildForm();
        $this->form->showSuccessMessage(true);
    }

    #[\Override]
    public function assignVariables()
    {
        parent::assignVariables();

        WCF::getTPL()->assign([
            'assignments' => $this->getAssignments(),
            'unassignLink' => LinkHandler::getInstance()->getControllerLink(LootAndOrderCharacterUnassignAction::class),
            'unassignResult' => $this->unassignResult,
        ]);
    }

    /**
     * Gildenmitglieder der eingestellten Region ohne Battle.net-Nachweis; Label mit Stufe, Klasse, Rang und ggf.
     * bisherigem Benutzer. Der Form Builder gibt Labels als HTML aus; die Werte kodiert die Sprachvariable.
     *
     * @return array<int, string>
     */
    private function getOptions(): array
    {
        if (isset($this->options)) {
            return $this->options;
        }

        $sql = "SELECT      c.*, u.username
                FROM        wcf1_lootandorder_character c
                LEFT JOIN   wcf1_lootandorder_character_to_user character_to_user
                ON          character_to_user.characterID = c.characterID
                LEFT JOIN   wcf1_user u
                ON          u.userID = character_to_user.userID
                WHERE       c.region = ?
                        AND c.guildRank IS NOT NULL
                        AND (character_to_user.verification IS NULL OR character_to_user.verification = ?)
                ORDER BY    c.name, c.surname";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([BlizzardApiClient::getRegion(), CharacterStore::VERIFICATION_OFFICER]);

        $this->options = [];
        while ($row = $statement->fetchArray()) {
            $character = new Character(null, $row);
            // die Sprachvariable kodiert {$title} usw. selbst; das Ergebnis ist HTML und wird nicht erneut kodiert
            $this->options[$character->characterID] = WCF::getLanguage()->getDynamicVariable(
                'wcf.acp.lootandorder.assign.character.option',
                [
                    'title' => $character->getTitle(),
                    'level' => $character->level,
                    'className' => $character->getClassName(),
                    'rank' => $character->getGuildRankLabel(),
                    'username' => $row['username'] ?? '',
                ]
            );
        }

        return $this->options;
    }

    /**
     * Bestehende Zuordnungen durch Offiziere.
     *
     * @return list<array{character: Character, userID: int, username: string, assignedByUsername: ?string, time: int}>
     */
    private function getAssignments(): array
    {
        $sql = "SELECT      c.*, character_to_user.userID, character_to_user.time AS assignTime,
                            u.username, officer.username AS assignedByUsername
                FROM        wcf1_lootandorder_character_to_user character_to_user
                INNER JOIN  wcf1_lootandorder_character c
                ON          c.characterID = character_to_user.characterID
                INNER JOIN  wcf1_user u
                ON          u.userID = character_to_user.userID
                LEFT JOIN   wcf1_user officer
                ON          officer.userID = character_to_user.assignedBy
                WHERE       character_to_user.verification = ?
                ORDER BY    u.username, c.name";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([CharacterStore::VERIFICATION_OFFICER]);

        $assignments = [];
        while ($row = $statement->fetchArray()) {
            $assignments[] = [
                'character' => new Character(null, $row),
                'userID' => (int)$row['userID'],
                'username' => $row['username'],
                'assignedByUsername' => $row['assignedByUsername'],
                'time' => (int)$row['assignTime'],
            ];
        }

        return $assignments;
    }
}
