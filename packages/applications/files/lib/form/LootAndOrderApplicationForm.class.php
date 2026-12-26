<?php

namespace wcf\form;

use Laminas\Diactoros\Response\RedirectResponse;
use wcf\data\lootandorder\application\Application;
use wcf\page\LootAndOrderApplyPage;
use wcf\system\background\BackgroundQueueHandler;
use wcf\system\background\job\LootAndOrderApplicationArmoryBackgroundJob;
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
use wcf\system\lootandorder\application\ApplicationRules;
use wcf\system\lootandorder\application\ApplicationService;
use wcf\system\lootandorder\ArmoryView;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\CharacterArmory;
use wcf\system\lootandorder\CharacterStore;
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

    /**
     * Namen der Charaktere, die schon in der Gilde sind und deshalb nicht zur Auswahl stehen (ab 0.4.1).
     *
     * @var list<string>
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

        $this->selection = $selection;
    }

    #[\Override]
    protected function createForm()
    {
        parent::createForm();

        // Klassen- und Volks-Symbole (ab 0.2.1): Labels mit HTML, die Texte darin sind maskiert
        $iconTimes = self::loadGameIcons(
            \array_column($this->selection['characters'], 'classID'),
            \array_column($this->selection['characters'], 'raceID')
        );
        $characterOptions = [];
        foreach ($this->selection['characters'] as $character) {
            $className = WCF::getLanguage()->get('wcf.lootandorder.class.' . $character['classID'], true);
            $raceName = WCF::getLanguage()->get('wcf.lootandorder.race.' . $character['raceID'], true);
            $icons = [];
            foreach (["class-{$character['classID']}" => $className, "race-{$character['raceID']}" => $raceName] as $key => $title) {
                if (isset($iconTimes[$key])) {
                    $icons[] = ['url' => ArmoryView::imageUrl($key, $iconTimes), 'title' => $title];
                }
            }
            $characterOptions[$character['blizzardCharacterID']] = WCF::getTPL()->render('wcf', '__lootAndOrderApplicationOption', [
                'optionLabel' => WCF::getLanguage()->getDynamicVariable(
                    'wcf.lootandorder.application.characterOption',
                    [
                        'name' => ApplicationRules::fullName($character['name'], $character['surname'] ?? ''),
                        'level' => $character['level'],
                        'className' => $className,
                        'raceName' => $raceName,
                    ]
                ),
                'optionImages' => $icons,
                'optionRole' => null,
                // unter Stufe 10 gibt es laut Inhaber noch kein Armory-Profil (ab 0.2.3, nicht selbst geprüft)
                'optionHint' => (int)$character['level'] < ApplicationRules::ARMORY_MIN_LEVEL
                    ? WCF::getLanguage()->getDynamicVariable(
                        'wcf.lootandorder.application.characterOption.armoryMinLevel',
                        ['level' => ApplicationRules::ARMORY_MIN_LEVEL]
                    )
                    : null,
            ]);
        }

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
                        ->variables(['guildMembers' => $this->guildMembers])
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

        $reapplyTime = ApplicationService::getReapplyTime($this->selection['accountHash']);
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

    /**
     * Gespeicherte Klassen- und Volks-Symbole; fehlende holt das Roster-Paket über die API (ab 0.2.1, Roster 0.8.4).
     * Ein Fehler beim Abruf wird protokolliert, das Formular erscheint dann ohne die fehlenden Symbole.
     *
     * @param list<mixed> $classIDs
     * @param list<mixed> $raceIDs
     * @return array<string, int>
     */
    private static function loadGameIcons(array $classIDs, array $raceIDs): array
    {
        $classIDs = \array_map('intval', $classIDs);
        $raceIDs = \array_map('intval', $raceIDs);
        // ab 0.4.0 (K10): beim Absenden keine Anfrage an Blizzard, sonst wartet der Bewerber auf eine langsame API
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' && BlizzardApiClient::isConfigured()) {
            try {
                $client = new BlizzardApiClient();

                return (new CharacterArmory($client))->storeGameIcons($client, $classIDs, $raceIDs, \TIME_NOW);
            } catch (\Throwable $e) {
                \wcf\functions\exception\logThrowable($e);
            }
        }

        return CharacterArmory::getImageTimes(CharacterArmory::gameIconKeys($classIDs, $raceIDs));
    }
}
