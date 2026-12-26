<?php

namespace wcf\system\gridView\renderer;

use wcf\data\DatabaseObject;
use wcf\util\StringUtil;

/**
 * Zusatz-Renderer für die Kartenansicht der Tabellen auf schmalen Bildschirmen (ab Roster 0.24.0). Wird als letzter
 * Renderer an eine Spalte gehängt: Der Core verkettet die Renderer einer Spalte und sammelt ihre CSS-Klassen
 * (GridViewColumn::render()/getClasses()), auch beim Nachladen der Zeilen.
 *
 * Ausgabe: CSS-Klasse mit der Lage auf der Karte und vor dem Wert eine leere Markierung mit der Beschriftung als
 * Attribut. Ohne das CSS des Stils (ab 1.1.0, `_cards.scss`) bleibt beides unsichtbar, die Tabelle sieht aus wie zuvor.
 * Leere Werte bekommen keine Markierung, daran erkennt der Stil Felder, die auf der Karte entfallen.
 *
 * @license MIT
 */
final class LootAndOrderCardColumnRenderer extends AbstractColumnRenderer
{
    /** eigene Zeile mit Beschriftung */
    public const FIELD = 'field';

    /** rechts neben dem Titel, ohne Beschriftung */
    public const ASIDE = 'aside';

    /** nebeneinander in einer Zeile, ohne Beschriftung */
    public const INLINE = 'inline';

    /** ganze Breite, ohne Beschriftung */
    public const BLOCK = 'block';

    /** entfällt auf der Karte */
    public const HIDDEN = 'hidden';

    public function __construct(
        private readonly string $position,
        private readonly string $label
    ) {
    }

    #[\Override]
    public function render(mixed $value, DatabaseObject $row): string
    {
        $value = (string)$value;
        if (\trim($value) === '') {
            return $value;
        }

        return '<span class="lootAndOrderCard__label" data-label="' . StringUtil::encodeHTML($this->label) . '"></span>' . $value;
    }

    #[\Override]
    public function getClasses(): string
    {
        return 'lootAndOrderCard__column lootAndOrderCard__column--' . $this->position;
    }
}
