<?php

namespace wcf\system\lootandorder;

/**
 * Vorschlag für Volk und Klasse im Profil (Benutzeroptionen `lootAndOrderRace` / `lootAndOrderClass` des
 * Avatar-Pakets) aus den Charakterdaten der Blizzard-API (O6, Roster 0.17.0, docs/avatar-suggestion-plan.md).
 *
 * Reine Logik ohne Core, damit sie ohne Forum prüfbar ist (tests/roster/avatar-suggestion-test.php). Die Regeln:
 *
 * - Charakter (A2): der Main-Charakter, sonst der Gildencharakter der höchsten Stufe (bei gleicher Stufe der
 *   alphabetisch erste Name, wie beim Benutzernamen, BattleNetLogin::suggestUsername()); sonst kein Vorschlag.
 * - Zuordnung (A4): nur die Völker und Klassen, für die das Avatar-Paket Werte hat. Ohne Zuordnung des Volks (z. B. 95)
 *   gibt es keinen Vorschlag (ab 0.17.1, Entscheidung des Inhabers 2026-12-13: „Bei Völkern ohne Zuordnung gar nichts
 *   vorschlagen“; das Avatar-Paket blendet die Klasse ohne Volk aus und verwirft sie). Ohne Zuordnung der Klasse wird
 *   nur das Volk vorgeschlagen.
 * - Erlaubt das Avatar-Paket die Kombination nicht (CharacterRules::isAllowed()), wird nur das Volk vorgeschlagen.
 * - Leerer Wert (`''`) heißt: kein Vorschlag für dieses Feld. Der Wert „keine Angabe“ der Optionen ist `'0'`.
 *
 * @license MIT
 */
final class AvatarSuggestion
{
    public const RACE_OPTION = 'lootAndOrderRace';

    public const CLASS_OPTION = 'lootAndOrderClass';

    /**
     * Wert „keine Angabe“ beider Optionen (defaultvalue im Avatar-Paket).
     */
    public const NONE = '0';

    /**
     * playable-class-ID der API → Wert der Option lootAndOrderClass (IDs wie wcf.lootandorder.class.*).
     */
    public const CLASSES = [
        1 => 'warrior',
        2 => 'paladin',
        3 => 'hunter',
        4 => 'rogue',
        5 => 'priest',
        7 => 'shaman',
        8 => 'mage',
        9 => 'warlock',
        11 => 'druid',
    ];

    /**
     * playable-race-ID der API → Wert der Option lootAndOrderRace. Keine Zuordnung für 1, 3, 4, 7 (Allianz) und
     * 95 („Himmelsgeborener des Hohen Ordens“, laut API Allianz; docs/blizzard-api-forever.md).
     */
    public const RACES = [
        2 => 'orc',
        5 => 'undead',
        6 => 'tauren',
        8 => 'troll',
        96 => 'skyborne',
    ];

    private function __construct()
    {
    }

    /**
     * Vorschlag aus Volk und Klasse eines Charakters.
     *
     * @param callable(string, string): bool|null $isAllowed CharacterRules::isAllowed(), null = jede Kombination
     * @return array{race: string, class: string}
     */
    public static function fromIDs(int $raceID, int $classID, ?callable $isAllowed): array
    {
        $race = self::RACES[$raceID] ?? '';
        if ($race === '') {
            return ['race' => '', 'class' => ''];
        }
        $class = self::CLASSES[$classID] ?? '';
        if ($class !== '' && $isAllowed !== null && !$isAllowed($race, $class)) {
            $class = '';
        }

        return ['race' => $race, 'class' => $class];
    }

    /**
     * Charakter für den Vorschlag (A2).
     *
     * @param list<array{name: string, level: int, isMain: bool, inGuild: bool}> $characters
     * @return int|null Schlüssel in `$characters`, null = kein Vorschlag
     */
    public static function pickCharacter(array $characters): ?int
    {
        foreach ($characters as $key => $character) {
            if ($character['isMain']) {
                return $key;
            }
        }

        $best = null;
        foreach ($characters as $key => $character) {
            if (!$character['inGuild']) {
                continue;
            }
            if (
                $best === null
                || $character['level'] > $characters[$best]['level']
                || (
                    $character['level'] === $characters[$best]['level']
                    && \strcmp(\trim($character['name']), \trim($characters[$best]['name'])) < 0
                )
            ) {
                $best = $key;
            }
        }

        return $best;
    }

    /**
     * Werte, die das Profil nach Übernahme des Vorschlags hätte. Das Feld ohne Vorschlag behält seinen Wert, außer die
     * Kombination wäre damit nicht erlaubt; dann steht es auf „keine Angabe“ (der Hinweis zeigt genau diese Werte).
     *
     * @param array{race: string, class: string} $suggestion
     * @param array{race: string, class: string} $current gespeicherte Werte („0“ = keine Angabe)
     * @param callable(string, string): bool|null $isAllowed
     * @return array{race: string, class: string}|null null = nichts vorzuschlagen oder schon gleich
     */
    public static function target(array $suggestion, array $current, ?callable $isAllowed): ?array
    {
        if ($suggestion['race'] === '' && $suggestion['class'] === '') {
            return null;
        }

        $target = [
            'race' => $suggestion['race'] !== '' ? $suggestion['race'] : self::normalize($current['race']),
            'class' => $suggestion['class'] !== '' ? $suggestion['class'] : self::normalize($current['class']),
        ];
        if ($isAllowed !== null && !$isAllowed($target['race'], $target['class'])) {
            if ($suggestion['class'] === '') {
                $target['class'] = self::NONE;
            } else {
                $target['race'] = self::NONE;
            }
        }

        if (
            $target['race'] === self::normalize($current['race'])
            && $target['class'] === self::normalize($current['class'])
        ) {
            return null;
        }

        return $target;
    }

    /**
     * Vorbelegung bei der Registrierung (A3): nur Felder ohne Angabe; ein Vorschlag, der mit einem schon belegten
     * Feld nicht erlaubt wäre, entfällt.
     *
     * @param array{race: string, class: string} $suggestion
     * @param array{race: string, class: string} $current
     * @param callable(string, string): bool|null $isAllowed
     * @return array{race: string, class: string}
     */
    public static function prefill(array $suggestion, array $current, ?callable $isAllowed): array
    {
        $result = ['race' => self::normalize($current['race']), 'class' => self::normalize($current['class'])];
        if ($result['race'] === self::NONE && $suggestion['race'] !== '') {
            $result['race'] = $suggestion['race'];
        }
        if ($result['class'] === self::NONE && $suggestion['class'] !== '') {
            $result['class'] = $suggestion['class'];
        }
        if ($isAllowed !== null && !$isAllowed($result['race'], $result['class'])) {
            if ($result['class'] !== self::normalize($current['class'])) {
                $result['class'] = self::normalize($current['class']);
            }
            if (!$isAllowed($result['race'], $result['class'])) {
                $result['race'] = self::normalize($current['race']);
            }
        }

        return $result;
    }

    private static function normalize(mixed $value): string
    {
        $value = \is_scalar($value) ? (string)$value : '';

        return $value === '' ? self::NONE : $value;
    }
}
