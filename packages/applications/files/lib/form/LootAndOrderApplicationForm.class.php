<?php

namespace wcf\form;

use Laminas\Diactoros\Response\RedirectResponse;
use wcf\data\lootandorder\application\Application;
use wcf\page\LootAndOrderApplyPage;
use wcf\system\exception\NamedUserException;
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
use wcf\system\lootandorder\application\ApplicationArmory;
use wcf\system\lootandorder\application\ApplicationRules;
use wcf\system\lootandorder\application\ApplicationService;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;
use wcf\util\HtmlString;
use wcf\util\StringUtil;

/**
 * Bewerbungsformular (docs/application-concept.md §6.1, Schritte 3–6). Nur nach der Battle.net-Anmeldung
 * (LootAndOrderApplicationAuthAction): Die Charakterauswahl kommt aus der Sitzung, Name, Volk, Klasse und Stufe aus der
 * API und sind nicht änderbar. Übrige Felder wie das bisherige Themenformular (docs/guild-forum-structure.md).
 * Captcha für Gäste, Flood Control (höchstens FLOOD_LIMIT Bewerbungen in 24 Stunden je IP bzw. Benutzer).
 *
 * @license MIT
 */
class LootAndOrderApplicationForm extends AbstractFormBuilderForm
{
    public const FLOOD_LIMIT = 3;

    /**
     * @inheritDoc
     */
    public $neededPermissions = [Application::PERMISSION_APPLY];

    /**
     * @var array{accountHash: string, characters: list<array>, time: int}
     */
    public array $selection;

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

        $this->selection = $selection;
    }

    #[\Override]
    protected function createForm()
    {
        parent::createForm();

        $characterOptions = [];
        foreach ($this->selection['characters'] as $character) {
            $characterOptions[$character['blizzardCharacterID']] = WCF::getLanguage()->getDynamicVariable(
                'wcf.lootandorder.application.characterOption',
                [
                    'name' => ApplicationRules::fullName($character['name'], $character['surname'] ?? ''),
                    'level' => $character['level'],
                    'className' => WCF::getLanguage()->get('wcf.lootandorder.class.' . $character['classID'], true),
                    'raceName' => WCF::getLanguage()->get('wcf.lootandorder.race.' . $character['raceID'], true),
                ]
            );
        }

        $roleOptions = [];
        foreach (ApplicationRules::ROLES as $role) {
            $roleOptions[$role] = 'wcf.lootandorder.application.role.' . $role;
        }
        $dayOptions = [];
        foreach (ApplicationRules::DAYS as $day) {
            $dayOptions[$day] = 'wcf.lootandorder.application.day.' . $day;
        }

        $this->form->appendChildren([
            FormContainer::create('characterSection')
                ->label('wcf.lootandorder.application.section.character')
                ->description('wcf.lootandorder.application.section.character.description')
                ->appendChild(
                    RadioButtonFormField::create('character')
                        ->label('wcf.lootandorder.application.character')
                        ->required()
                        ->options($characterOptions, false, false)
                        ->value(\array_key_first($characterOptions))
                ),
            FormContainer::create('detailSection')
                ->label('wcf.lootandorder.application.section.details')
                ->appendChildren([
                    MultipleSelectionFormField::create('roles')
                        ->label('wcf.lootandorder.application.roles')
                        ->required()
                        ->options($roleOptions),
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
                        ->label('wcf.lootandorder.application.rules')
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
        $requests = FloodControl::getInstance()->countContent(
            ApplicationService::FLOOD_CONTROL_APPLICATION,
            new \DateInterval('P1D')
        );
        if ($requests['count'] >= self::FLOOD_LIMIT) {
            throw new NamedUserException(HtmlString::fromSafeHtml(
                WCF::getLanguage()->getDynamicVariable('wcf.page.error.flood')
            ));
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

        [$application, $token] = ApplicationService::create($this->selection['accountHash'], $character, [
            'roles' => $data['roles'] ?? [],
            'playDays' => $data['playDays'] ?? [],
            'onlineTime' => StringUtil::trim($data['data']['onlineTime'] ?? ''),
            'experience' => StringUtil::trim($data['data']['experience'] ?? ''),
            'motivation' => StringUtil::trim($data['data']['motivation'] ?? ''),
        ]);
        FloodControl::getInstance()->registerContent(ApplicationService::FLOOD_CONTROL_APPLICATION);

        // Armory des gewählten Charakters (E17, ab 0.2.0): einmal beim Absenden, danach mit der Auffrischung (E10).
        // Ein Fehler dabei verhindert die Bewerbung nicht; die Seiten zeigen dann einen Hinweis.
        try {
            (new ApplicationArmory())->refresh($application, \TIME_NOW);
        } catch (\Throwable $e) {
            \wcf\functions\exception\logThrowable($e);
        }

        WCF::getSession()->unregister(ApplicationService::SESSION_SELECTION);
        WCF::getSession()->register(ApplicationService::SESSION_ISSUED, $application->applicationID);

        $this->saved();

        return new RedirectResponse(LinkHandler::getInstance()->getControllerLink(
            LootAndOrderApplicationStatusForm::class,
            ['key' => $token]
        ));
    }

    #[\Override]
    public function saved()
    {
        AbstractForm::saved();
    }
}
