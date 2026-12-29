<?php

namespace wcf\data\lootandorder\quest;

use wcf\data\DatabaseObjectList;
use wcf\data\lootandorder\item\ItemList;

/**
 * Quests aus dem Verzeichnis mit den Gegenständen ihrer Belohnung (ab Roster 0.33.0), beides mit je einer Abfrage.
 *
 * @extends DatabaseObjectList<Quest>
 * @license MIT
 */
class QuestList extends DatabaseObjectList
{
    public $className = Quest::class;

    #[\Override]
    public function readObjects()
    {
        parent::readObjects();

        $itemIDs = \array_values(\array_unique(\array_merge(...\array_map(
            static fn (Quest $quest) => $quest->getItemIDs(),
            \array_values($this->objects)
        ))));
        if ($itemIDs === []) {
            return;
        }
        $items = new ItemList();
        $items->setObjectIDs($itemIDs);
        $items->readObjects();
        foreach ($this->objects as $quest) {
            $quest->setItems($items->getObjects());
        }
    }
}
