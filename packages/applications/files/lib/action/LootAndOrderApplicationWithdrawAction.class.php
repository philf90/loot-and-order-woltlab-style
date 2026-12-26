<?php

namespace wcf\action;

use wcf\page\LootAndOrderApplyPage;
use wcf\system\exception\IllegalLinkException;
use wcf\system\exception\NamedUserException;
use wcf\system\lootandorder\application\ApplicationDeletion;
use wcf\system\lootandorder\application\ApplicationAccess;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;
use wcf\util\HeaderUtil;
use wcf\util\HtmlString;

/**
 * Bewerbung zurückziehen (docs/application-concept.md §6.2, E5): wird sofort gelöscht, samt Nachrichten, Verlauf,
 * internen Kommentaren und Benachrichtigungen. Nur per POST mit Sicherheitstoken, Bestätigung und Zugriff auf die
 * Bewerbung (ApplicationAccess). Nach einer Ablehnung bleibt die Wartezeit (F4, ab 0.4.0; ApplicationDeletion::delete()).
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

        $application = ApplicationAccess::getApplication((int)($_POST['id'] ?? 0));
        if (empty($_POST['confirm'])) {
            throw new NamedUserException(HtmlString::fromSafeHtml(
                WCF::getLanguage()->getDynamicVariable('wcf.lootandorder.application.error.confirm')
            ));
        }

        ApplicationDeletion::delete([$application->applicationID]);

        $this->executed();

        HeaderUtil::delayedRedirect(
            LinkHandler::getInstance()->getControllerLink(LootAndOrderApplyPage::class),
            WCF::getLanguage()->getDynamicVariable('wcf.lootandorder.application.withdrawn')
        );

        exit;
    }
}
