<?php

namespace wcf\system\lootandorder\winter;

/**
 * Jährlicher Zeitraum aus zwei Tagen ohne Jahr („TT.MM.“), beide einschließlich. Liegt der letzte Tag vor dem ersten,
 * reicht der Zeitraum über den Jahreswechsel. Ohne Abhängigkeiten zum Core (tests/winter/winter-season-test.php).
 *
 * @license MIT
 */
final class WinterSeason
{
    /**
     * Ungültige Angaben ergeben false: lieber kein Effekt als einer zur falschen Zeit.
     */
    public static function contains(\DateTimeInterface $date, string $from, string $to): bool
    {
        $first = self::parse($from);
        $last = self::parse($to);
        if ($first === null || $last === null) {
            return false;
        }

        $day = (int)$date->format('nd');

        return $first <= $last
            ? $day >= $first && $day <= $last
            : $day >= $first || $day <= $last;
    }

    /**
     * „06.01.“ → 106, „01.12.“ → 1201
     */
    private static function parse(string $value): ?int
    {
        if (!\preg_match('~^(0[1-9]|[12][0-9]|3[01])\.(0[1-9]|1[0-2])\.$~D', $value, $matches)) {
            return null;
        }

        return (int)$matches[2] * 100 + (int)$matches[1];
    }
}
