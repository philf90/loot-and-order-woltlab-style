<?php

namespace wcf\form;

use Laminas\Diactoros\Response\RedirectResponse;
use wcf\action\LootAndOrderApplicationClaimAction;
use wcf\action\LootAndOrderBattleNetAuthAction;
use wcf\action\LootAndOrderApplicationWithdrawAction;
use wcf\data\lootandorder\application\Application;
use wcf\data\lootandorder\application\message\ApplicationMessageList;
use wcf\system\exception\IllegalLinkException;
use wcf\system\exception\NamedUserException;
use wcf\system\flood\FloodControl;
use wcf\system\form\builder\field\CaptchaFormField;
use wcf\system\form\builder\field\MultilineTextFormField;
use wcf\system\lootandorder\application\ApplicationArmory;
use wcf\system\lootandorder\application\ApplicationRules;
use wcf\system\lootandorder\application\ApplicationService;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;
use wcf\util\HtmlString;
use wcf\util\StringUtil;

/**
 * Statusseite des Bewerbers (docs/application-concept.md §6.2): eigene Angaben, Status, Armory des Charakters (E17, ab
 * 0.2.0), Nachrichten der Gilde; Antwort (Klartext, Captcha für Gäste, Flood Control) und Zurückziehen. Nach der
 * Annahme die Übernahme ins Benutzerkonto (E13, LootAndOrderApplicationClaimAction). Zugang über den geheimen Link (`key`) oder, für
 * angemeldete Bewerber (E8), über das eigene Konto. Interne Kommentare der Gilde werden hier nie geladen.
 *
 * Unbekannte oder ungültige Links ergeben „Seite nicht gefunden“, damit sich nicht erkennen lässt, ob es einen Link gab.
 *
 * @license MIT
 */
class LootAndOrderApplicationStatusForm extends AbstractFormBuilderForm
{
    /**
     * höchstens so viele Antworten je Stunde (je IP bzw. Benutzer)
     */
    public const FLOOD_LIMIT = 5;

    public Application $application;

    public string $key = '';

    #[\Override]
    public function readParameters()
    {
        parent::readParameters();

        if (isset($_GET['key']) && \is_string($_GET['key'])) {
            $this->key = StringUtil::trim($_GET['key']);
        }

        $application = $this->key !== '' ? ApplicationService::findByToken($this->key) : null;
        if ($application === null && $this->key === '' && WCF::getUser()->userID) {
            $application = ApplicationService::findByUser(WCF::getUser()->userID);
        }
        if ($application === null) {
            throw new IllegalLinkException();
        }

        $this->application = $application;
        if ($this->key !== '') {
            // Bilder der Armory ohne den Link in ihrer Adresse (ApplicationArmory::canViewImages())
            ApplicationArmory::grantAccess($application);
        }
    }

    #[\Override]
    protected function createForm()
    {
        parent::createForm();

        $this->form->appendChild(
            MultilineTextFormField::create('message')
                ->label('wcf.lootandorder.application.reply')
                ->required()
                ->maximumLength(ApplicationRules::MAX_TEXT_LENGTH)
        );

        if (!WCF::getUser()->userID) {
            $this->form->appendChild(CaptchaFormField::create()->objectType(\CAPTCHA_TYPE));
        }
    }

    #[\Override]
    public function validate()
    {
        $requests = FloodControl::getInstance()->countContent(
            ApplicationService::FLOOD_CONTROL_REPLY,
            new \DateInterval('PT1H')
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
        ApplicationService::addMessage($this->application, StringUtil::trim($data['data']['message']), true);
        FloodControl::getInstance()->registerContent(ApplicationService::FLOOD_CONTROL_REPLY);

        AbstractForm::saved();

        return new RedirectResponse($this->getOwnLink() . '#messages');
    }

    #[\Override]
    protected function setFormAction()
    {
        $this->form->action($this->getOwnLink());
    }

    #[\Override]
    public function assignVariables()
    {
        parent::assignVariables();

        $issued = WCF::getSession()->getVar(ApplicationService::SESSION_ISSUED) === $this->application->applicationID;
        if ($issued) {
            WCF::getSession()->unregister(ApplicationService::SESSION_ISSUED);
        }

        $messageList = new ApplicationMessageList($this->application->applicationID);
        $messageList->readObjects();

        WCF::getTPL()->assign([
            'application' => $this->application,
            'messages' => $messageList->getObjects(),
            'issued' => $issued && $this->key !== '',
            'statusLink' => $this->getOwnLink(),
            'key' => $this->key,
            'withdrawAction' => LinkHandler::getInstance()->getControllerLink(LootAndOrderApplicationWithdrawAction::class),
            // Übernahme ins Benutzerkonto (E13): nur über den geheimen Link
            'canClaim' => $this->key !== '' && $this->application->canBeClaimed(),
            'claimAction' => LinkHandler::getInstance()->getControllerLink(LootAndOrderApplicationClaimAction::class),
            'registerDisabled' => (bool)\REGISTER_DISABLED,
            // ab 0.3.0: „Konto mit Battle.net anlegen“ (Roster 0.16.0, Option „Anmeldung mit Battle.net erlauben“)
            'battleNetLogin' => LootAndOrderBattleNetAuthAction::isLoginEnabled(),
        ] + ApplicationArmory::getTemplateVariables($this->application));
    }

    private function getOwnLink(): string
    {
        return LinkHandler::getInstance()->getControllerLink(
            self::class,
            $this->key !== '' ? ['key' => $this->key] : []
        );
    }
}
