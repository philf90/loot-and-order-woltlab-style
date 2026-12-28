<?php

namespace wcf\system\box;

use wcf\page\LootAndOrderRosterPage;
use wcf\system\gridView\user\LootAndOrderRosterGridView;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\GuildPhoto;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;

/**
 * Box „Gildenfoto“ (ab Roster 0.27.0, docs/roster-0.27.0-plan.md §5): die Figuren der Gildenmitglieder gemeinsam auf einem
 * Bild (GuildPhoto). Sichtbar wie das Roster mit dem Gruppenrecht `user.lootandorder.canViewRoster`; ohne Recht oder mit
 * weniger als GuildPhoto::MIN_FIGURES Figuren hat die Box keinen Inhalt und erscheint nicht. Nur Positionen über die volle
 * Breite, in einer Seitenleiste wären die Figuren zu klein.
 *
 * @license MIT
 */
class LootAndOrderGuildPhotoBoxController extends AbstractBoxController
{
    /**
     * @inheritDoc
     */
    protected static $supportedPositions = ['contentTop', 'contentBottom', 'top', 'bottom'];

    #[\Override]
    public function getLink(): string
    {
        return WCF::getSession()->getPermission(LootAndOrderRosterGridView::PERMISSION)
            ? LinkHandler::getInstance()->getControllerLink(LootAndOrderRosterPage::class)
            : '';
    }

    #[\Override]
    public function hasLink()
    {
        return $this->getLink() !== '';
    }

    #[\Override]
    protected function loadContent()
    {
        if (!WCF::getSession()->getPermission(LootAndOrderRosterGridView::PERMISSION)) {
            return;
        }

        $photo = GuildPhoto::get(BlizzardApiClient::getRegion());
        if (\count($photo['figures']) < GuildPhoto::MIN_FIGURES) {
            return;
        }

        $this->content = WCF::getTPL()->render('wcf', 'boxLootAndOrderGuildPhoto', [
            'box' => $this->box,
            'guildPhoto' => $photo,
            'guildPhotoRosterLink' => $this->getLink(),
        ]);
    }
}
