<?php

namespace wcf\system\gridView;

use wcf\system\gridView\renderer\DefaultColumnRenderer;
use wcf\system\gridView\renderer\LootAndOrderCardColumnRenderer;

/**
 * Hängt LootAndOrderCardColumnRenderer an die Spalten einer Tabelle (ab Roster 0.24.0). Aufruf im Konstruktor nach dem
 * letzten addColumn(). Die Titelspalte braucht keine Angabe, der Core kennzeichnet sie selbst.
 *
 * @license MIT
 */
trait TLootAndOrderCardColumns
{
    /**
     * @param array<string, string> $positions Spalten-ID => Lage (Konstanten von LootAndOrderCardColumnRenderer);
     *                                         Spalten, die es in dieser Ansicht nicht gibt, werden übergangen
     */
    private function setCardColumns(array $positions): void
    {
        foreach ($this->getColumns() as $column) {
            if (!isset($positions[$column->getID()])) {
                continue;
            }

            // ohne eigenen Renderer greift im Core der Standard; der Zusatz würde ihn sonst ersetzen
            if ($column->getRenderers() === []) {
                $column->renderer(new DefaultColumnRenderer());
            }
            $column->renderer(new LootAndOrderCardColumnRenderer($positions[$column->getID()], $column->getLabel()));
        }
    }
}
