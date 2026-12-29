<?php

namespace wcf\system\bbcode;

use wcf\data\lootandorder\item\Item;
use wcf\system\lootandorder\ItemDirectory;
use wcf\system\message\embedded\object\MessageEmbeddedObjectManager;
use wcf\system\request\RequestHandler;
use wcf\system\WCF;
use wcf\util\StringUtil;

/**
 * BBCode `[item=2840]Kupferbarren[/item]` (ab Roster 0.32.0, docs/roster-0.32.0-plan.md): Name des Gegenstands mit Symbol, Qualitätsfarbe
 * und Tooltip.
 *
 * Den Namen bestimmt das Verzeichnis, nicht der Beitrag; so zeigt ein falscher Text zwischen den Marken trotzdem den richtigen
 * Gegenstand. Kennt das Verzeichnis die Nummer nicht, steht dort der Text aus dem Beitrag. Ohne Tooltip: vereinfachtes HTML (E-Mails,
 * Feeds) und das ACP, das die Vorlagen des Frontends nicht laden kann.
 *
 * @license MIT
 */
final class LootAndOrderItemBBCode extends AbstractBBCode
{
    #[\Override]
    public function getParsedTag(array $openingTag, $content, array $closingTag, BBCodeParser $parser): string
    {
        $item = MessageEmbeddedObjectManager::getInstance()->getObject(
            ItemDirectory::EMBEDDED_OBJECT_TYPE,
            (int)($openingTag['attributes'][0] ?? 0)
        );
        if (!$item instanceof Item) {
            // bereits HTML
            return $content;
        }
        if ($parser->getOutputType() !== 'text/html' || RequestHandler::getInstance()->isACPRequest()) {
            return StringUtil::encodeHTML($item->name);
        }

        // ohne Leerraum am Ende, sonst rückt ein folgender Punkt ab
        return \trim(WCF::getTPL()->render('wcf', '__lootAndOrderItem', ['item' => $item, 'slot' => $item->getTooltipSlot()]));
    }
}
