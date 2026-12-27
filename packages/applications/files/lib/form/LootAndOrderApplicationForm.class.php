<?php

namespace wcf\form;

use Laminas\Diactoros\Response\RedirectResponse;
use wcf\data\lootandorder\application\Application;
use wcf\page\LootAndOrderApplyPage;
use wcf\system\background\BackgroundQueueHandler;
use wcf\system\background\job\LootAndOrderApplicationArmoryBackgroundJob;
use wcf\system\exception\NamedUserException;
use wcf\system\exception\UserInputException;
use wcf\system\flood\FloodControl;
use wcf\system\form\builder\container\FormContainer;
use wcf\system\form\builder\field\CaptchaFormField;
use wcf\system\form\builder\field\CheckboxFormField;
use wcf\system\form\builder\field\MultilineTextFormField;
use wcf\system\form\builder\field\MultipleSelectionFormField;
use wcf\system\form\builder\field\RadioButtonFormField;
use wcf\system\form\builder\field\TextFormField;
use wcf\system\form\builder\TemplateFormNode;
use wcf\data\page\PageCache;
use wcf\system\lootandorder\application\ApplicationCharacterOptions;
use wcf\system\lootandorder\application\ApplicationDeletion;
use wcf\system\lootandorder\application\ApplicationRules;
use wcf\system\lootandorder\application\ApplicationService;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\CharacterStore;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;
use wcf\util\HtmlString;
use wcf\util\StringUtil;

/**
 * Bewerbungsformular (docs/application-concept.md §6.1, Schritte 3–6). Nur nach der Battle.net-Anmeldung
 * (LootAndOrderApplicationAuthAction): Die Charakterauswahl kommt aus der Sitzung, Name, Volk, Klasse und Stufe aus der
 * API und sind nicht änderbar. Übrige Felder wie das bisherige Themenformular (docs/guild-forum-structure.md).
 * Captcha für Gäste, Flood Control (ApplicationService::FLOOD_LIMIT Bewerbungen in 24 Stunden je IP bzw. Benutzer): Ist die
 * Grenze erreicht, führt der Aufruf vor dem Ausfüllen zurück zur Seite „Bewerbung“, die den Zeitpunkt nennt (ab 0.8.1).
 *
 * @license MIT
 */
class LootAndOrderApplicationForm extends AbstractFormBuilderForm
{
    /**
     * @inheritDoc
     */
    public $neededPermissions = [Application::PERMISSION_APPLY];

    /**
     * @var array{accountHash: string, characters: list<array>, time: int}
     */
    public array $selection;

    /**
     * Charaktere, die schon in der Gilde sind und deshalb nicht zur Auswahl stehen (ab 0.4.1).
     *
     * @var list<array>
     */
    public array $guildMembers = [];

    #[\Override]
    public function readParameters()
    {
        parent::readParameters();

        $selection = WCF::getSession()->getVar(ApplicationService::SESSION_SELECTION);
        if (
            !\is_array($selection)
            || !isset($selection['accountHash'], $selection['characters'], $selection['time'])
            || $selection['time'] < \TIME_NOW - ApplicationRules::SELECTION_LIFETIME
        ) {
            WCF::getSession()->unregister(ApplicationService::SESSION_SELECTION);

            return new RedirectResponse(LinkHandler::getInstance()->getControllerLink(LootAndOrderApplyPage::class));
        }

        if ($selection['characters'] === []) {
            WCF::getSession()->unregister(ApplicationService::SESSION_SELECTION);
            WCF::getSession()->register(LootAndOrderApplyPage::SESSION_NO_CHARACTERS, 1);

            return new RedirectResponse(LinkHandler::getInstance()->getControllerLink(LootAndOrderApplyPage::class));
        }

        // Stand des letzten Gildenabgleichs, auch beim Absenden neu geprüft
        [$selection['characters'], $this->guildMembers] = ApplicationRules::splitGuildMembers(
            $selection['characters'],
            CharacterStore::getGuildCharacterIDs(
                BlizzardApiClient::getRegion(),
                \array_map('intval', \array_column($selection['characters'], 'blizzardCharacterID'))
            )
        );
        if ($selection['characters'] === []) {
            WCF::getSession()->unregister(ApplicationService::SESSION_SELECTION);
            WCF::getSession()->register(LootAndOrderApplyPage::SESSION_GUILD_MEMBERS, $this->guildMembers);

            return new RedirectResponse(LinkHandler::getInstance()->getControllerLink(LootAndOrderApplyPage::class));
        }

        // erst nach dem Absenden erreicht: validate(), damit die Texte erhalten bleiben
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' && ApplicationService::getNextApplicationTime() !== 0) {
            return new RedirectResponse(LinkHandler::getInstance()->getControllerLink(LootAndOrderApplyPage::class));
        }

        $this->selection = $selection;
    }

    #[\Override]
    protected function createForm()
    {
        parent::createForm();

        $characterOptions = ApplicationCharacterOptions::render($this->selection['characters']);

        $roleOptions = [];
        foreach (ApplicationRules::ROLES as $role) {
            $roleOptions[$role] = WCF::getTPL()->render('wcf', '__lootAndOrderApplicationOption', [
                'optionLabel' => StringUtil::encodeHTML(WCF::getLanguage()->get('wcf.lootandorder.application.role.' . $role)),
                'optionImages' => [],
                'optionRole' => $role,
                'optionHint' => null,
            ]);
        }
        $dayOptions = [];
        foreach (ApplicationRules::DAYS as $day) {
            $dayOptions[$day] = 'wcf.lootandorder.application.day.' . $day;
        }

        $this->form->appendChildren([
            FormContainer::create('characterSection')
                ->label('wcf.lootandorder.application.section.character')
                ->description('wcf.lootandorder.application.section.character.description')
                ->appendChildren([
                    TemplateFormNode::create('guildMembers')
                        ->templateName('__lootAndOrderApplicationGuildMembers')
                        ->variables([
                            'guildMemberOptions' => ApplicationCharacterOptions::render($this->guildMembers, false),
                            'guildMembersOnly' => false,
                        ])
                        ->available($this->guildMembers !== []),
                    RadioButtonFormField::create('character')
                        ->label('wcf.lootandorder.application.character')
                        ->required()
                        ->options($characterOptions, false, false)
                        ->value(\array_key_first($characterOptions)),
                ]),
            FormContainer::create('detailSection')
                ->label('wcf.lootandorder.application.section.details')
                ->appendChildren([
                    MultipleSelectionFormField::create('roles')
                        ->label('wcf.lootandorder.application.roles')
                        ->required()
                        ->options($roleOptions, false, false),
                    MultipleSelectionFormField::create('playDays')
                        ->label('wcf.lootandorder.application.playDays')
                        ->options($dayOptions),
                    TextFormField::create('onlineTime')
                        ->label('wcf.lootandorder.application.onlineTime')
                        ->maximumLength(ApplicationRules::MAX_ONLINE_TIME_LENGTH),
                    MultilineTextFormField::create('experience')
                        ->label('wcf.lootandorder.application.experience')
                        ->maximumLength(ApplicationRules::MAX_TEXT_LENGTH),
                    MultilineTextFormField::create('motivation')
                        ->label('wcf.lootandorder.application.motivation')
                        ->required()
                        ->maximumLength(ApplicationRules::MAX_TEXT_LENGTH),
                ]),
            FormContainer::create('confirmSection')
                ->label('wcf.lootandorder.application.section.confirm')
                ->appendChildren([
                    TemplateFormNode::create('applicationNotice')
                        ->templateName('__lootAndOrderApplicationNotice')
                        ->variables(['applicationNotice' => \LOOTANDORDER_APPLICATION_NOTICE]),
                    CheckboxFormField::create('rules')
                        ->label('wcf.lootandorder.application.rules', [
                            'rulesLink' => \LOOTANDORDER_APPLICATION_RULES_URL,
                        ])
                        ->required(),
                    CheckboxFormField::create('privacy')
                        ->label('wcf.lootandorder.application.privacy', [
                            'privacyPolicyLink' => PageCache::getInstance()
                                ->getPageByIdentifier('com.woltlab.wcf.PrivacyPolicy')
                                ?->getLink() ?? '',
                        ])
                        ->required(),
                ]),
        ]);

        if (!WCF::getUser()->userID) {
            $this->form->appendChild(CaptchaFormField::create()->objectType(\CAPTCHA_TYPE));
        }
    }

    #[\Override]
    public function validate()
    {
        $nextApplicationTime = ApplicationService::getNextApplicationTime();
        if ($nextApplicationTime !== 0) {
            $this->form->errorMessage('wcf.lootandorder.application.error.limit.form', [
                'limitText' => WCF::getLanguage()->getDynamicVariable('wcf.lootandorder.application.error.limit', [
                    'limit' => ApplicationService::FLOOD_LIMIT,
                    'nextApplicationTime' => $nextApplicationTime,
                ]),
            ]);
            $this->form->invalid();

            throw new UserInputException($this->form->getPrefixedId());
        }

        parent::validate();
    }

    #[\Override]
    public function save()
    {
        AbstractForm::save();

        $data = $this->form->getData();
        $character = null;
        foreach ($this->selection['characters'] as $candidate) {
            if ((string)$candidate['blizzardCharacterID'] === (string)$data['data']['character']) {
                $character = $candidate;
                break;
            }
        }
        if ($character === null) {
            throw new NamedUserException(HtmlString::fromSafeHtml(
                WCF::getLanguage()->getDynamicVariable('wcf.lootandorder.application.error.selectionExpired')
            ));
        }

        // zweiter Tab oder erneutes Absenden: höchstens eine Bewerbung je Battle.net-Konto (E11)
        if (ApplicationService::findByAccountHash($this->selection['accountHash']) !== null) {
            WCF::getSession()->unregister(ApplicationService::SESSION_SELECTION);
            throw new NamedUserException(HtmlString::fromSafeHtml(
                WCF::getLanguage()->getDynamicVariable('wcf.lootandorder.application.error.exists')
            ));
        }

        $reapplyTime = ApplicationDeletion::getReapplyTime($this->selection['accountHash']);
        if ($reapplyTime !== 0) {
            WCF::getSession()->unregister(ApplicationService::SESSION_SELECTION);
            throw new NamedUserException(HtmlString::fromSafeHtml(WCF::getLanguage()->getDynamicVariable(
                'wcf.lootandorder.application.error.reapply',
                ['reapplyTime' => $reapplyTime]
            )));
        }

        [$application, $token] = ApplicationService::create($this->selection['accountHash'], $character, [
            'roles' => $data['roles'] ?? [],
            'playDays' => $data['playDays'] ?? [],
            'onlineTime' => StringUtil::trim($data['data']['onlineTime'] ?? ''),
            'experience' => StringUtil::trim($data['data']['experience'] ?? ''),
            'motivation' => StringUtil::trim($data['data']['motivation'] ?? ''),
        ]);
        FloodControl::getInstance()->registerContent(ApplicationService::FLOOD_CONTROL_APPLICATION);

        WCF::getSession()->unregister(ApplicationService::SESSION_SELECTION);
        ApplicationService::issueAccess($application->applicationID, $token);

        // Armory des gewählten Charakters (E17): ab 0.4.0 im Hintergrund, angestoßen von der Statusseite (K10)
        BackgroundQueueHandler::getInstance()->enqueueIn(
            new LootAndOrderApplicationArmoryBackgroundJob($application->applicationID)
        );
        BackgroundQueueHandler::getInstance()->forceCheck();

        $this->saved();

        return new RedirectResponse(LinkHandler::getInstance()->getControllerLink(
            LootAndOrderApplicationStatusForm::class,
            ['id' => $application->applicationID]
        ));
    }

    #[\Override]
    public function saved()
    {
        AbstractForm::saved();
    }
}
