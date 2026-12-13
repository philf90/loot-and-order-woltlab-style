<?php

namespace wcf\acp\action;

use wcf\acp\form\LootAndOrderCharacterAssignForm;
use wcf\action\AbstractSecureAction;
use wcf\system\exception\IllegalLinkException;
use wcf\system\lootandorder\CharacterStore;
use wcf\system\lootandorder\GuildMemberGroupSync;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;
use wcf\util\HeaderUtil;

/**
 * Knopf „Entfernen“ im ACP-Formular „Charaktere zuordnen“: entfernt eine Zuordnung durch Offiziere (`characterID`).
 * Per Battle.net nachgewiesene Zuordnungen lassen sich hier nicht entfernen (404). Nur POST mit CSRF-Token.
 *
 * @license MIT
 */
final class LootAndOrderCharacterUnassignAction extends AbstractSecureAction
{
    public const SESSION_RESULT = 'de.pf90.lootandorder.roster.unassignResult';

    public $neededPermissions = [LootAndOrderCharacterAssignForm::PERMISSION];

    private int $characterID = 0;

    #[\Override]
    public function readParameters()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            throw new IllegalLinkException();
        }

        parent::readParameters();

        if (isset($_POST['characterID']) && \is_string($_POST['characterID'])) {
            $this->characterID = \intval($_POST['characterID']);
        }
        if ($this->characterID <= 0) {
            throw new IllegalLinkException();
        }
    }

    #[\Override]
    public function execute()
    {
        parent::execute();

        if (!CharacterStore::removeOfficerAssignment($this->characterID)) {
            throw new IllegalLinkException();
        }
        // ab 0.15.0: Gruppe für Gildenmitglieder abgleichen
        GuildMemberGroupSync::runSafely();
        WCF::getSession()->register(self::SESSION_RESULT, 'removed');

        $this->executed();

        HeaderUtil::redirect(LinkHandler::getInstance()->getControllerLink(LootAndOrderCharacterAssignForm::class));

        exit;
    }
}
