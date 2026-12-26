<?php

namespace wcf\system\lootandorder;

/**
 * Wartezeit der Hintergrundabrufe nach Fehlern (ab 0.22.0; Armory, Profile, Rezepte): Sie verdoppelt sich mit jedem
 * Fehlversuch in Folge bis zu einer Obergrenze. Bis 0.21.0 war sie fest; ein dauerhaft fehlerhafter Charakter war bei
 * jedem Lauf zuerst an der Reihe und beendete ihn, die übrigen wurden nicht mehr aufgefrischt.
 *
 * Reine Logik ohne Core und Datenbank (Logiktest tests/roster/refresh-backoff-test.php).
 *
 * @license MIT
 */
final class RefreshBackoff
{
    /**
     * Höchster gespeicherter Zählerstand (Spalten vom Typ TINYINT).
     */
    public const MAX_FAILURES = 100;

    /**
     * So viele Fehler beenden einen Lauf: Ein einzelner fehlerhafter Eintrag hält die übrigen nicht auf, ein Ausfall der
     * API löst trotzdem nur wenige vergebliche Anfragen aus.
     */
    public const MAX_ERRORS_PER_RUN = 3;

    private function __construct()
    {
    }

    /**
     * Wartezeit in Sekunden nach dem `$failures`-ten Fehler in Folge (0 zählt wie 1: Fehler von vor 0.22.0).
     */
    public static function delay(int $failures, int $base, int $max): int
    {
        return (int)\min($max, $base * 2 ** (\max(1, \min($failures, 30)) - 1));
    }

    /**
     * delay() als SQL-Ausdruck; `$column` ist ein fester Spaltenname aus dem Code, keine Eingabe.
     */
    public static function delaySql(string $column, int $base, int $max): string
    {
        return "LEAST({$max}, {$base} * POW(2, GREATEST(1, LEAST({$column}, 30)) - 1))";
    }
}
