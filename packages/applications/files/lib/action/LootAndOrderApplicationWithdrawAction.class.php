<?php

namespace wcf\action;

use wcf\page\LootAndOrderApplyPage;
use wcf\system\exception\IllegalLinkException;
use wcf\system\exception\NamedUserException;
use wcf\system\lootandorder\application\ApplicationService;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;
use wcf\util\HeaderUtil;
use wcf\util\HtmlString;
use wcf\util\StringUtil;

/**
 * Bewerbung zurückziehen (docs/application-concept.md §6.2, E5): wird sofort gelöscht, samt Nachrichten, Verlauf,
 * internen Kommentaren und Benachrichtigungen. Nur per POST mit Sicherheitstoken, Bestätigung und dem geheimen Link
 * bzw. als angemeldeter Besitzer.
 *
 * @license MIT
 */
final class LootAndOrderApplicationWithdrawAction extends AbstractSecureAction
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
        if ($application === null && $key === '' && WCF::getUser()->userID) {
            $application = ApplicationService::findByUser(WCF::getUser()->userID);
        }
        if ($application === null) {
            throw new IllegalLinkException();
        }
        if (empty($_POST['confirm'])) {
            throw new NamedUserException(HtmlString::fromSafeHtml(
                WCF::getLanguage()->getDynamicVariable('wcf.lootandorder.application.error.confirm')
            ));
        }

        ApplicationService::delete([$application->applicationID]);

        $this->executed();

        HeaderUtil::delayedRedirect(
            LinkHandler::getInstance()->getControllerLink(LootAndOrderApplyPage::class),
            WCF::getLanguage()->getDynamicVariable('wcf.lootandorder.application.withdrawn')
        );

        exit;
    }
}
