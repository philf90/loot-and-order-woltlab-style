<?php

namespace wcf\system\lootandorder;

/**
 * Fehler beim Abruf eines Orts (QuestPlaceSource, ab Roster 0.35.0). `pausedUntil` ist gesetzt, wenn er die ganze Seite betrifft und nicht
 * nur diese Quest.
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
