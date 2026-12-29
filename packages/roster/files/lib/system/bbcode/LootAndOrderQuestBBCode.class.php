<?php

namespace wcf\system\bbcode;

use wcf\data\lootandorder\quest\Quest;
use wcf\system\lootandorder\QuestDirectory;
use wcf\system\message\embedded\object\MessageEmbeddedObjectManager;
use wcf\system\request\RequestHandler;
use wcf\system\WCF;
use wcf\util\StringUtil;

/**
 * BBCode `[quest=96266]Das Geheimnis der Tiefengrabhügel[/quest]` (ab Roster 0.33.0, docs/roster-0.33.0-plan.md): Name der Quest mit
 * Schriftrolle und Tooltip. Regeln wie bei LootAndOrderItemBBCode: Den Namen bestimmt das Verzeichnis; kennt es die Nummer nicht, bleibt
 * der Text aus dem Beitrag; E-Mails, Feeds und das ACP zeigen nur den Namen.
 *
 * @license MIT
 */
final class LootAndOrderQuestBBCode extends AbstractBBCode
{
    #[\Override]
    public function getParsedTag(array $openingTag, $content, array $closingTag, BBCodeParser $parser): string
    {
        $quest = MessageEmbeddedObjectManager::getInstance()->getObject(
            QuestDirectory::EMBEDDED_OBJECT_TYPE,
            (int)($openingTag['attributes'][0] ?? 0)
        );
        if (!$quest instanceof Quest) {
            // bereits HTML
            return $content;
        }
        if ($parser->getOutputType() !== 'text/html' || RequestHandler::getInstance()->isACPRequest()) {
            return StringUtil::encodeHTML($quest->name);
        }

        // ohne Leerraum am Ende, sonst rückt ein folgender Punkt ab
        return \trim(WCF::getTPL()->render('wcf', '__lootAndOrderQuest', ['linkedQuest' => $quest]));
    }
}
