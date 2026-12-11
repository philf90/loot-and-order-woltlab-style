<?php

namespace wcf\action;

use wcf\form\LootAndOrderApplicationStatusForm;
use wcf\form\RegisterForm;
use wcf\system\exception\IllegalLinkException;
use wcf\system\exception\NamedUserException;
use wcf\system\lootandorder\application\ApplicationService;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;
use wcf\util\HeaderUtil;
use wcf\util\HtmlString;
use wcf\util\StringUtil;

/**
 * Übernahme einer angenommenen Bewerbung ins Benutzerkonto (E13, ab 0.2.0), ausgelöst auf der Statusseite. Nur per
 * POST mit Sicherheitstoken und dem geheimen Link (`key`); die Bewerbung muss angenommen, ohne Konto und noch nicht
 * übernommen sein.
 *
 * - Gast: Bewerbung in der Sitzung merken (SESSION_CLAIM mit dem Hash des Links) und zur Registrierung des Core
 *   weiterleiten; nach erfolgreicher Registrierung übernimmt LootAndOrderApplicationRegisterListener sie und der Core
 *   leitet auf die Statusseite (jetzt über das Konto) weiter. Ohne Registrierung bleibt alles wie vorher.
 * - Angemeldet: nach Bestätigung direkt dem eigenen Konto zuordnen.
 *
 * Unbekannte oder ungültige Links ergeben „Seite nicht gefunden“ wie auf der Statusseite.
 *
 * @license MIT
 */
final class LootAndOrderApplicationClaimAction extends AbstractSecureAction
{
    #[\Override]
    public function execute()
    {
        parent::execute();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            throw new IllegalLinkException();
        }

        $key = isset($_POST['key']) && \is_string($_POST['key']) ? StringUtil::trim($_POST['key']) : '';
        $application = $key !== '' ? ApplicationService::findByToken($key) : null;
        if ($application === null) {
            throw new IllegalLinkException();
        }
        if (!$application->canBeClaimed()) {
            throw new NamedUserException(HtmlString::fromSafeHtml(
                WCF::getLanguage()->getDynamicVariable('wcf.lootandorder.application.claim.error.notPossible')
            ));
        }

        $statusLink = LinkHandler::getInstance()->getControllerLink(LootAndOrderApplicationStatusForm::class);

        if (WCF::getUser()->userID) {
            if (empty($_POST['confirm'])) {
                throw new NamedUserException(HtmlString::fromSafeHtml(
                    WCF::getLanguage()->getDynamicVariable('wcf.lootandorder.application.error.confirm')
                ));
            }
            if (!ApplicationService::claim($application, WCF::getUser()->userID)) {
                throw new NamedUserException(HtmlString::fromSafeHtml(
                    WCF::getLanguage()->getDynamicVariable('wcf.lootandorder.application.claim.error.notPossible')
                ));
            }

            $this->executed();
            HeaderUtil::delayedRedirect(
                $statusLink,
                WCF::getLanguage()->getDynamicVariable('wcf.lootandorder.application.claim.success')
            );

            exit;
        }

        if (\REGISTER_DISABLED) {
            throw new NamedUserException(HtmlString::fromSafeHtml(
                WCF::getLanguage()->getDynamicVariable('wcf.lootandorder.application.claim.error.registerDisabled')
            ));
        }

        WCF::getSession()->register(ApplicationService::SESSION_CLAIM, [
            'applicationID' => $application->applicationID,
            'accessTokenHash' => $application->accessTokenHash,
        ]);

        $this->executed();

        // `url`: Ziel nach der Registrierung (RegisterForm::readParameters() → LoginRedirect)
        HeaderUtil::redirect(LinkHandler::getInstance()->getControllerLink(
            RegisterForm::class,
            [],
            \http_build_query(['url' => $statusLink], '', '&')
        ));

        exit;
    }
}
