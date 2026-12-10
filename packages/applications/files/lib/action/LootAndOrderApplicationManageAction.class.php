<?php

namespace wcf\action;

use wcf\data\lootandorder\application\Application;
use wcf\page\LootAndOrderApplicationListPage;
use wcf\system\exception\IllegalLinkException;
use wcf\system\exception\NamedUserException;
use wcf\system\exception\PermissionDeniedException;
use wcf\system\lootandorder\application\ApplicationRules;
use wcf\system\lootandorder\application\ApplicationService;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;
use wcf\util\HeaderUtil;
use wcf\util\HtmlString;
use wcf\util\StringUtil;

/**
 * Aktionen der Gilde auf der Detailseite (docs/application-concept.md §6.3, E12), nur per POST mit Sicherheitstoken:
 *
 * - `do=message`: Nachricht an den Bewerber (Recht „Kann dem Bewerber schreiben“);
 * - `do=status`, `status=review|accepted|rejected`: Statuswechsel (Recht „Kann Status ändern“); bei angehakter
 *   Nachricht zusätzlich eine Nachricht (vorbereiteter Text aus den ACP-Optionen, im Formular änderbar);
 * - `do=delete` mit Bestätigung: Bewerbung löschen (Recht „Kann Bewerbungen löschen“).
 *
 * @license MIT
 */
final class LootAndOrderApplicationManageAction extends AbstractSecureAction
{
    #[\Override]
    public function execute()
    {
        parent::execute();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            throw new IllegalLinkException();
        }
        if (!Application::canView()) {
            throw new PermissionDeniedException();
        }

        $application = new Application(isset($_POST['id']) ? (int)$_POST['id'] : 0);
        if (!$application->applicationID) {
            throw new IllegalLinkException();
        }

        $do = isset($_POST['do']) && \is_string($_POST['do']) ? $_POST['do'] : '';
        $message = isset($_POST['message']) && \is_string($_POST['message']) ? StringUtil::trim($_POST['message']) : '';
        $redirect = $application->getLink();

        switch ($do) {
            case 'message':
                $this->requirePermission(Application::PERMISSION_MESSAGE);
                $this->validateMessage($message);
                ApplicationService::addMessage($application, $message, false);
                $result = 'messageSent';
                break;

            case 'status':
                $this->requirePermission(Application::PERMISSION_STATUS);
                $status = isset($_POST['status']) && \is_string($_POST['status']) ? $_POST['status'] : '';
                if (!ApplicationRules::canChangeStatus($application->status, $status)) {
                    throw new IllegalLinkException();
                }
                $sendMessage = !empty($_POST['sendMessage']) && $status !== ApplicationRules::STATUS_REVIEW;
                if ($sendMessage) {
                    $this->requirePermission(Application::PERMISSION_MESSAGE);
                    $this->validateMessage($message);
                }
                ApplicationService::changeStatus($application, $status);
                if ($sendMessage) {
                    ApplicationService::addMessage(new Application($application->applicationID), $message, false);
                }
                $result = 'statusChanged';
                break;

            case 'delete':
                $this->requirePermission(Application::PERMISSION_DELETE);
                if (empty($_POST['confirm'])) {
                    $this->fail('wcf.lootandorder.application.error.confirm');
                }
                ApplicationService::delete([$application->applicationID]);
                $redirect = LinkHandler::getInstance()->getControllerLink(LootAndOrderApplicationListPage::class);
                $result = 'deleted';
                break;

            default:
                throw new IllegalLinkException();
        }

        $this->executed();

        HeaderUtil::delayedRedirect(
            $redirect,
            WCF::getLanguage()->getDynamicVariable('wcf.lootandorder.application.manage.' . $result)
        );

        exit;
    }

    private function requirePermission(string $permission): void
    {
        if (!WCF::getSession()->getPermission($permission)) {
            throw new PermissionDeniedException();
        }
    }

    private function validateMessage(string $message): void
    {
        if ($message === '') {
            $this->fail('wcf.lootandorder.application.error.emptyMessage');
        }
        if (\mb_strlen($message) > ApplicationRules::MAX_TEXT_LENGTH) {
            $this->fail('wcf.lootandorder.application.error.messageTooLong');
        }
    }

    private function fail(string $languageItem): never
    {
        throw new NamedUserException(HtmlString::fromSafeHtml(
            WCF::getLanguage()->getDynamicVariable($languageItem, ['maxLength' => ApplicationRules::MAX_TEXT_LENGTH])
        ));
    }
}
