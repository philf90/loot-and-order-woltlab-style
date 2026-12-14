<?php

namespace wcf\acp\form;

use CuyZ\Valinor\Mapper\MappingError;
use wcf\acp\page\LootAndOrderRaidListPage;
use wcf\data\lootandorder\raid\Raid;
use wcf\http\Helper;
use wcf\system\exception\IllegalLinkException;
use wcf\system\interaction\admin\LootAndOrderRaidInteractions;
use wcf\system\interaction\StandaloneInteractionContextMenuComponent;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;

/**
 * Raid-Vorlage bearbeiten.
 *
 * @license MIT
 */
class LootAndOrderRaidEditForm extends LootAndOrderRaidAddForm
{
    public $activeMenuItem = 'wcf.acp.menu.link.lootandorder.raid.list';

    public $formAction = 'edit';

    #[\Override]
    public function readParameters()
    {
        parent::readParameters();

        try {
            $queryParameters = Helper::mapQueryParameters(
                $_GET,
                <<<'EOT'
                    array {
                        id: positive-int
                    }
                    EOT
            );
        } catch (MappingError) {
            throw new IllegalLinkException();
        }

        $this->formObject = new Raid($queryParameters['id']);
        if (!$this->formObject->getObjectID()) {
            throw new IllegalLinkException();
        }
    }

    #[\Override]
    public function assignVariables()
    {
        parent::assignVariables();

        WCF::getTPL()->assign([
            'interactionContextMenu' => StandaloneInteractionContextMenuComponent::forContentHeaderButton(
                new LootAndOrderRaidInteractions(),
                $this->formObject,
                LinkHandler::getInstance()->getControllerLink(LootAndOrderRaidListPage::class)
            ),
        ]);
    }
}
