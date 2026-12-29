<?php

namespace wcf\system\lootandorder;

/**
 * Fehler beim Laden der Orte (QuestPlaceSource, QuestPlaceData, ab Roster 0.35.0). `pausedUntil` nennt den nächsten Versuch, wenn er vor
 * dem nächsten Tag sinnvoll ist oder die Seite ihn vorgibt.
 *
 * @license MIT
 */
final class QuestPlaceException extends \RuntimeException
{
    public function __construct(string $message, public readonly ?int $pausedUntil = null, ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
