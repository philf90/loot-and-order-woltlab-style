<?php

namespace wcf\system\message\embedded\object;

use wcf\data\lootandorder\item\ItemList;
use wcf\system\html\input\HtmlInputProcessor;

/**
 * Merkt sich die Gegenstände eines Beitrags (BBCode `item`, ab Roster 0.32.0) und lädt sie für die Anzeige aller Beiträge einer Seite mit
 * einer Abfrage. Aus derselben Zuordnung weiß ItemDetails, welche Gegenstände Werte und Symbol brauchen.
 *
 * Auch unbekannte Nummern werden gemerkt: Nimmt das Verzeichnis den Gegenstand später auf, zeigt ihn der Beitrag ohne neues Speichern.
 *
 * @license MIT
 */
final class LootAndOrderItemMessageEmbeddedObjectHandler extends AbstractSimpleMessageEmbeddedObjectHandler
{
    #[\Override]
    public function parse(HtmlInputProcessor $htmlInputProcessor, array $embeddedData)
    {
        $itemIDs = [];
        foreach ($embeddedData['item'] ?? [] as $attributes) {
            if (\preg_match('~^[1-9]\d{0,8}$~', (string)($attributes[0] ?? ''))) {
                $itemIDs[] = (int)$attributes[0];
            }
        }

        return \array_unique($itemIDs);
    }

    #[\Override]
    public function loadObjects(array $objectIDs)
    {
        $list = new ItemList();
        $list->getConditionBuilder()->add($list->getDatabaseTableAlias() . '.itemID IN (?)', [$objectIDs]);
        $list->readObjects();

        return $list->getObjects();
    }

    #[\Override]
    public function validateValues($objectType, $objectID, array $values)
    {
        // Die vereinfachte Schreibweise {{ item="…" }} gibt es nicht
        return [];
    }

    #[\Override]
    public function replaceSimple($objectType, $objectID, $value, array $attributes)
    {
        return null;
    }
}
