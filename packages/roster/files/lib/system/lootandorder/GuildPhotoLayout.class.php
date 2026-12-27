<?php

namespace wcf\system\lootandorder;

/**
 * Plätze der Figuren auf dem Gildenfoto (ab Roster 0.27.0, docs/roster-0.27.0-plan.md §5.1). Reine Rechnung ohne Core und
 * Datenbank (Logiktest tests/roster/guild-photo-layout-test.php); gleiche Eingabe ergibt gleiche Plätze.
 *
 * Die erste Figur steht vorn in der Mitte, die nächsten abwechselnd links und rechts davon. Ab BACK_ROW_FROM Figuren kommt
 * die zweite Hälfte in eine hintere Reihe, kleiner und höher. Je breiter die Figuren zusammen sind, desto stärker
 * überlappen sie; reicht das nicht (MIN_SPACING), werden sie kleiner. Alle Figuren einer Reihe sind fast gleich hoch: Die
 * gespeicherten Bilder sind auf dieselbe Höchsthöhe zugeschnitten und geben die Größe der Völker nicht zuverlässig wieder.
 *
 * Alle Werte sind Prozent der Bühne (Breite zu Höhe = ASPECT_RATIO, in der SCSS-Datei gleich eingestellt).
 *
 * @license MIT
 */
final class GuildPhotoLayout
{
    /**
     * Breite geteilt durch Höhe der Bühne.
     */
    public const ASPECT_RATIO = 2.4;

    public const BACK_ROW_FROM = 9;

    /**
     * Höhe der mittleren Figur, wenn genug Platz ist, in Prozent der Bühne.
     */
    private const FRONT_HEIGHT = 90.0;

    private const BACK_HEIGHT = 70.0;

    /**
     * Abstand der Füße vom unteren Rand je Reihe.
     */
    private const FRONT_BOTTOM = 3.0;

    private const BACK_BOTTOM = 21.0;

    /**
     * Rand links und rechts je Reihe. Die hintere Reihe bleibt schmaler, damit ihre Füße hinter der vorderen verschwinden.
     */
    private const FRONT_MARGIN = 2.0;

    private const BACK_MARGIN = 9.0;

    /**
     * Abstand benachbarter Mitten im Verhältnis zur halben Summe ihrer Breiten: höchstens, mindestens.
     */
    private const MAX_SPACING = 0.95;

    private const MIN_SPACING = 0.52;

    private function __construct()
    {
    }

    /**
     * @param list<array{width: int, height: int}> $figures Maße der Bilder, wichtigste Figur zuerst
     * @return list<array{left: float, bottom: float, width: float, height: float, layer: int}> je Figur in derselben
     *         Reihenfolge; `left` ist die linke Kante, `layer` die Reihenfolge übereinander (höher = weiter vorn)
     */
    public static function place(array $figures): array
    {
        $count = \count($figures);
        $front = $count >= self::BACK_ROW_FROM ? (int)\ceil($count / 2) : $count;

        return [
            ...self::placeRow(\array_slice($figures, 0, $front), self::FRONT_HEIGHT, self::FRONT_BOTTOM, self::FRONT_MARGIN, 100),
            ...self::placeRow(\array_slice($figures, $front), self::BACK_HEIGHT, self::BACK_BOTTOM, self::BACK_MARGIN, 0),
        ];
    }

    /**
     * @param list<array{width: int, height: int}> $figures
     * @return list<array{left: float, bottom: float, width: float, height: float, layer: int}>
     */
    private static function placeRow(array $figures, float $rowHeight, float $bottom, float $margin, int $layer): array
    {
        if ($figures === []) {
            return [];
        }

        // Reihenfolge von links nach rechts: … 3 1 0 2 4 …
        $order = [];
        foreach (\array_keys($figures) as $index) {
            $index % 2 === 1 ? \array_unshift($order, $index) : $order[] = $index;
        }

        $heights = $widths = [];
        foreach ($figures as $index => $figure) {
            // nach außen etwas kleiner, höchstens um 12 %
            $heights[$index] = $rowHeight * (1 - 0.03 * \min(4, \intdiv($index + 1, 2)));
            $widths[$index] = $heights[$index] * \max(1, $figure['width']) / \max(1, $figure['height']) / self::ASPECT_RATIO;
        }

        // Breite der Reihe = halbe Breiten der äußeren Figuren + Abstände der Mitten
        $available = 100 - 2 * $margin;
        $edges = ($widths[$order[0]] + $widths[$order[\count($order) - 1]]) / 2;
        $steps = 0.0;
        for ($i = 1; $i < \count($order); $i++) {
            $steps += ($widths[$order[$i - 1]] + $widths[$order[$i]]) / 2;
        }
        $spacing = $steps > 0 ? \min(self::MAX_SPACING, ($available - $edges) / $steps) : self::MAX_SPACING;
        $scale = 1.0;
        if ($spacing < self::MIN_SPACING) {
            $spacing = self::MIN_SPACING;
        }
        $total = $edges + $spacing * $steps;
        if ($total > $available) {
            $scale = $available / $total;
        }

        $result = [];
        $center = (100 - $total * $scale) / 2 + $widths[$order[0]] * $scale / 2;
        foreach ($order as $position => $index) {
            if ($position > 0) {
                $center += $spacing * $scale * ($widths[$order[$position - 1]] + $widths[$index]) / 2;
            }
            $width = $widths[$index] * $scale;
            $result[$index] = [
                'left' => $center - $width / 2,
                'bottom' => $bottom,
                'width' => $width,
                'height' => $heights[$index] * $scale,
                'layer' => $layer + \count($figures) - $index,
            ];
        }
        \ksort($result);

        return \array_values($result);
    }
}
