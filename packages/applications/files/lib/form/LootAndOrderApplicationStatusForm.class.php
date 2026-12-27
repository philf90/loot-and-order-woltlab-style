<?php

namespace wcf\form;

use Laminas\Diactoros\Response\RedirectResponse;
use wcf\action\LootAndOrderApplicationClaimAction;
use wcf\action\LootAndOrderBattleNetAuthAction;
use wcf\action\LootAndOrderApplicationWithdrawAction;
use wcf\data\lootandorder\application\Application;
use wcf\data\lootandorder\application\message\ApplicationMessageList;
use wcf\system\exception\IllegalLinkException;
use wcf\system\exception\UserInputException;
use wcf\system\flood\FloodControl;
use wcf\system\form\builder\field\CaptchaFormField;
use wcf\system\form\builder\field\MultilineTextFormField;
use wcf\system\lootandorder\application\ApplicationAccess;
use wcf\system\lootandorder\application\ApplicationArmory;
use wcf\system\lootandorder\application\ApplicationRules;
use wcf\system\lootandorder\application\ApplicationService;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;
use wcf\util\StringUtil;

/**
 * Statusseite des Bewerbers (docs/application-concept.md §6.2): eigene Angaben, Status, Armory des Charakters (E17, ab
 * 0.2.0), Nachrichten der Gilde; Antwort (Klartext, Captcha für Gäste, höchstens
 * ApplicationService::FLOOD_LIMIT_REPLY je Stunde) und Zurückziehen. Nach der
 * Annahme die Übernahme ins Benutzerkonto (E13, LootAndOrderApplicationClaimAction). Interne Kommentare der Gilde werden
 * hier nie geladen.
 *
 * Zugang (ab 0.4.0, A1): Der geheime Link (`key`) wird geprüft, der Zugriff in der Sitzung gemerkt und auf die Adresse
 * mit der Nummer der Bewerbung weitergeleitet; sonst über das eigene Konto (E8). Siehe ApplicationAccess.
 *
 * Unbekannte oder ungültige Links ergeben „Seite nicht gefunden“, damit sich nicht erkennen lässt, ob es einen Link gab.
 *
 * @license MIT
 */
class LootAndOrderApplicationStatusForm extends AbstractFormBuilderForm
{
    public Application $application;

    #[\Override]
    public function readParameters()
    {
        parent::readParameters();

        if (isset($_GET['key'])) {
            $key = \is_string($_GET['key']) ? StringUtil::trim($_GET['key']) : '';
            ApplicationAccess::removeKeyFromRequest();
            $application = ApplicationService::findByToken($key);
            if ($application === null) {
                throw new IllegalLinkException();
            }
            ApplicationAccess::grant($application);

            return new RedirectResponse(
                $this->getStatusLink($application),
                headers: ['referrer-policy' => 'no-referrer']
            );
        }

        $this->application = ApplicationAccess::getApplication((int)($_REQUEST['id'] ?? 0));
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
        // Meldung im Formular statt Fehlerseite, damit der Text erhalten bleibt (ab 0.8.3)
        $nextReplyTime = ApplicationService::getNextReplyTime();
        if ($nextReplyTime !== 0) {
            $this->form->errorMessage('wcf.lootandorder.application.error.replyLimit.form', [
                'limitText' => WCF::getLanguage()->getDynamicVariable('wcf.lootandorder.application.error.replyLimit', [
                    'limit' => ApplicationService::FLOOD_LIMIT_REPLY,
                    'nextReplyTime' => $nextReplyTime,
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
        ApplicationService::addMessage($this->application, StringUtil::trim($data['data']['message']), true);
        FloodControl::getInstance()->registerContent(ApplicationService::FLOOD_CONTROL_REPLY);

        AbstractForm::saved();

        return new RedirectResponse($this->getStatusLink($this->application) . '#messages');
    }

    #[\Override]
    protected function setFormAction()
    {
        // Die Seite ist lang: Fehler stehen beim Antwortfeld, nicht am Seitenanfang
        $this->form->action($this->getStatusLink($this->application) . '#reply');
    }

    #[\Override]
    public function assignVariables()
    {
        parent::assignVariables();

        // gerade ausgestellter Link: nur dieses eine Mal
        $issued = WCF::getSession()->getVar(ApplicationService::SESSION_ISSUED);
        $issuedLink = '';
        if (\is_array($issued) && $issued['applicationID'] === $this->application->applicationID) {
            WCF::getSession()->unregister(ApplicationService::SESSION_ISSUED);
            $issuedLink = LinkHandler::getInstance()->getControllerLink(self::class, ['key' => $issued['token']]);
        }

        $messageList = new ApplicationMessageList($this->application->applicationID);
        $messageList->readObjects();

        WCF::getTPL()->assign([
            'application' => $this->application,
            'messages' => $messageList->getObjects(),
            'issuedLink' => $issuedLink,
            // Grenze erreicht: Hinweis statt Antwortfeld; nach dem Absenden bleibt das Feld mit dem Text stehen (ab 0.8.3)
            'nextReplyTime' => $_SERVER['REQUEST_METHOD'] === 'POST' ? 0 : ApplicationService::getNextReplyTime(),
            'limit' => ApplicationService::FLOOD_LIMIT_REPLY,
            // Wartezeit nach dem Zurückziehen einer abgelehnten Bewerbung (F4, ab 0.4.0)
            'reapplyTime' => $this->application->getReapplyTime(),
            'withdrawAction' => LinkHandler::getInstance()->getControllerLink(LootAndOrderApplicationWithdrawAction::class),
            // Übernahme ins Benutzerkonto (E13): nur ohne Konto, also nur über den geheimen Link erreichbar
            'canClaim' => $this->application->canBeClaimed(),
            'claimAction' => LinkHandler::getInstance()->getControllerLink(LootAndOrderApplicationClaimAction::class),
            'registerDisabled' => (bool)\REGISTER_DISABLED,
            // ab 0.3.0: „Konto mit Battle.net anlegen“ (Roster 0.16.0, Option „Anmeldung mit Battle.net erlauben“)
            'battleNetLogin' => LootAndOrderBattleNetAuthAction::isLoginEnabled(),
        ] + ApplicationArmory::getTemplateVariables($this->application));
    }

    private function getStatusLink(Application $application): string
    {
        return LinkHandler::getInstance()->getControllerLink(self::class, ['id' => $application->applicationID]);
    }
}
