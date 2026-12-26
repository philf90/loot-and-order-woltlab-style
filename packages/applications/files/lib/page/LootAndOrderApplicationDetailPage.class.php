<?php

namespace wcf\page;

use wcf\action\LootAndOrderApplicationManageAction;
use wcf\data\lootandorder\application\Application;
use wcf\data\lootandorder\application\log\ApplicationLogEntryList;
use wcf\data\lootandorder\application\message\ApplicationMessageList;
use wcf\system\comment\CommentHandler;
use wcf\system\exception\IllegalLinkException;
use wcf\system\cache\runtime\UserProfileRuntimeCache;
use wcf\system\lootandorder\application\ApplicationArmory;
use wcf\system\lootandorder\application\ApplicationNotifications;
use wcf\system\lootandorder\application\ApplicationRules;
use wcf\system\lootandorder\application\ApplicationService;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;

/**
 * Detailseite einer Bewerbung für die Gilde (docs/application-concept.md §6.3): Angaben und Charakterdaten,
 * Armory des Charakters (E17, ab 0.2.0), Benutzerkonto nach der Übernahme (E13), Nachrichten an den Bewerber, Aktionen, Statusverlauf und interne Kommentare (Kommentare des Core, nie für den
 * Bewerber sichtbar). Name mit „Detail“, weil LootAndOrderApplicationPage dieselbe URL wie
 * LootAndOrderApplicationForm hätte.
 *
 * @license MIT
 */
class LootAndOrderApplicationDetailPage extends AbstractPage
{
    /**
     * @inheritDoc
     */
    public $neededPermissions = [Application::PERMISSION_VIEW];

    public int $applicationID = 0;

    public Application $application;

    public int $commentObjectTypeID = 0;

    public $commentManager;

    public $commentList;

    #[\Override]
    public function readParameters()
    {
        parent::readParameters();

        if (isset($_REQUEST['id'])) {
            $this->applicationID = (int)$_REQUEST['id'];
        }
        $this->application = new Application($this->applicationID);
        if (!$this->application->applicationID) {
            throw new IllegalLinkException();
        }

        $this->canonicalURL = $this->application->getLink();
    }

    #[\Override]
    public function readData()
    {
        parent::readData();

        ApplicationNotifications::confirm($this->application);

        $this->commentObjectTypeID = CommentHandler::getInstance()->getObjectTypeID(
            ApplicationService::COMMENT_OBJECT_TYPE
        );
        $this->commentManager = CommentHandler::getInstance()->getObjectType($this->commentObjectTypeID)->getProcessor();
        $this->commentList = CommentHandler::getInstance()->getCommentList(
            $this->commentManager,
            $this->commentObjectTypeID,
            $this->application->applicationID
        );
    }

    #[\Override]
    public function assignVariables()
    {
        parent::assignVariables();

        $messageList = new ApplicationMessageList($this->application->applicationID);
        $messageList->readObjects();
        $logList = new ApplicationLogEntryList($this->application->applicationID);
        $logList->readObjects();

        WCF::getTPL()->assign([
            'application' => $this->application,
            'messages' => $messageList->getObjects(),
            'logEntries' => $logList->getObjects(),
            'manageAction' => LinkHandler::getInstance()->getControllerLink(LootAndOrderApplicationManageAction::class),
            'canMessage' => (bool)WCF::getSession()->getPermission(Application::PERMISSION_MESSAGE),
            'canChangeStatus' => (bool)WCF::getSession()->getPermission(Application::PERMISSION_STATUS),
            'canDelete' => (bool)WCF::getSession()->getPermission(Application::PERMISSION_DELETE),
            // Hinweis beim Löschen einer abgelehnten Bewerbung (F4, ab 0.4.0)
            'reapplyTime' => $this->application->getReapplyTime(),
            'statusTargets' => [ApplicationRules::STATUS_ACCEPTED, ApplicationRules::STATUS_REJECTED],
            // Status-Schnellaktion in der Plakette (ab 0.2.2); Regeln wie bei den Aktionen (ApplicationRules::canChangeStatus)
            'quickStatusTargets' => [
                ApplicationRules::STATUS_REVIEW,
                ApplicationRules::STATUS_ACCEPTED,
                ApplicationRules::STATUS_REJECTED,
            ],
            'acceptText' => \LOOTANDORDER_APPLICATION_ACCEPT_TEXT,
            'rejectText' => \LOOTANDORDER_APPLICATION_REJECT_TEXT,
            'commentCanAdd' => $this->commentManager->canAdd($this->application->applicationID),
            'commentList' => $this->commentList,
            'commentObjectTypeID' => $this->commentObjectTypeID,
            'lastCommentTime' => $this->commentList ? $this->commentList->getMinCommentTime() : 0,
            // Benutzerkonto der Bewerbung (angemeldet eingereicht, E8, oder übernommen, E13)
            'applicant' => $this->application->userID
                ? UserProfileRuntimeCache::getInstance()->getObject($this->application->userID)
                : null,
        ] + ApplicationArmory::getTemplateVariables($this->application));
    }
}
