<?php

namespace wcf\system\message\embedded\object;

use wcf\data\lootandorder\quest\QuestList;
use wcf\system\html\input\HtmlInputProcessor;

/**
 * Merkt sich die Quests eines Beitrags (BBCode `quest`, ab Roster 0.33.0) und lädt sie für die Anzeige aller Beiträge einer Seite zusammen
 * mit ihren Belohnungen in zwei Abfragen. Aus derselben Zuordnung weiß QuestDetails, welche Quests Angaben brauchen.
 *
 * Auch unbekannte Nummern werden gemerkt: Nimmt das Verzeichnis die Quest später auf, zeigt sie der Beitrag ohne neues Speichern.
 *
 * @license MIT
 */
final class LootAndOrderQuestMessageEmbeddedObjectHandler extends AbstractSimpleMessageEmbeddedObjectHandler
{
    #[\Override]
    public function parse(HtmlInputProcessor $htmlInputProcessor, array $embeddedData)
    {
        $questIDs = [];
        foreach ($embeddedData['quest'] ?? [] as $attributes) {
            if (\preg_match('~^[1-9]\d{0,8}$~', (string)($attributes[0] ?? ''))) {
                $questIDs[] = (int)$attributes[0];
            }
        }

        return \array_unique($questIDs);
    }

    #[\Override]
    public function loadObjects(array $objectIDs)
    {
        $list = new QuestList();
        $list->getConditionBuilder()->add($list->getDatabaseTableAlias() . '.questID IN (?)', [$objectIDs]);
        $list->readObjects();

        return $list->getObjects();
    }

    #[\Override]
    public function validateValues($objectType, $objectID, array $values)
    {
        // Die vereinfachte Schreibweise {{ quest="…" }} gibt es nicht
        return [];
    }

    #[\Override]
    public function replaceSimple($objectType, $objectID, $value, array $attributes)
    {
        return null;
    }
}
