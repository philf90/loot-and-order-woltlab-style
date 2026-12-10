<?php

namespace wcf\system\lootandorder;

use wcf\system\WCF;

/**
 * Rangnamen der Gilde (ab 0.7.0). Die Blizzard-API liefert den Rang nur als Zahl (docs/blizzard-api-forever.md,
 * Prüfung 2); die Namen pflegt der Inhaber in der Option „Rangnamen“. Gespeichert wird eine Zeile je Rang
 * („Nummer=Name“, Nummer wie in der API); ab 0.7.1 erzeugt das ACP dafür ein Feld je Rang
 * (LootAndOrderGuildRankNamesOptionType).
 *
 * Zählung: Die API zählt ab 0 (0 = Gildenmeister), das Spiel ab 1 („Rang 1“ = Gildenmeister). Gespeichert wird die
 * API-Nummer; angezeigt wird ab 0.7.2 die Nummer wie im Spiel (displayNumber()). Ränge ohne Namen zeigen
 * „Gildenmeister“ (API 0) bzw. „Rang n“ mit n wie im Spiel.
 *
 * parse(), formRanks() und fromFormInput() sind ohne Core aufrufbar (Logiktest tests/roster/guild-rank-names-test.php).
 */
final class GuildRankNames
{
    public const MAX_RANK = 99;

    public const MAX_NAME_LENGTH = 50;

    /**
     * Rangplätze im Spiel einschließlich Gildenmeister (ab 0.7.2 immer so viele Felder im ACP). Die API liefert nur
     * besetzte Ränge und keine Gesamtzahl (docs/roster-package.md, „Versionshinweise 0.7.2“).
     */
    public const GAME_RANKS = 10;

    /**
     * @var array<int, string>|null
     */
    private static ?array $configured = null;

    /**
     * Zerlegt den Optionswert. Leere Zeilen und Zeilen mit „#“ am Anfang werden übersprungen; als ungültig zählen
     * Zeilen ohne „Nummer=Name“ bzw. „Nummer: Name“, Nummern über MAX_RANK, leere Namen und doppelte Nummern (es gilt
     * die erste Zeile). Namen werden auf MAX_NAME_LENGTH Zeichen gekürzt.
     *
     * @return array{names: array<int, string>, invalid: int}
     */
    public static function parse(string $raw): array
    {
        $names = [];
        $invalid = 0;
        foreach (\preg_split('/\R/u', $raw) ?: [] as $line) {
            $line = \trim($line);
            if ($line === '' || \str_starts_with($line, '#')) {
                continue;
            }
            if (!\preg_match('/^(\d{1,3})\s*[=:]\s*(.*)$/u', $line, $match)) {
                $invalid++;
                continue;
            }
            $rank = (int)$match[1];
            $name = \trim(\preg_replace('/\s+/u', ' ', $match[2]) ?? '');
            if ($rank > self::MAX_RANK || $name === '' || isset($names[$rank])) {
                $invalid++;
                continue;
            }
            $names[$rank] = \mb_substr($name, 0, self::MAX_NAME_LENGTH);
        }
        \ksort($names);

        return ['names' => $names, 'invalid' => $invalid];
    }

    /**
     * Rangnummer wie im Spiel (ab 1) zur API-Nummer (ab 0).
     */
    public static function displayNumber(int $rank): int
    {
        return $rank + 1;
    }

    /**
     * Ränge für das Eingabeformular der Option: ab 0.7.2 immer GAME_RANKS Felder (API-Nummern 0–9), dazu weitere,
     * falls Roster oder Option eine höhere Nummer enthalten (höchstens MAX_RANK). Die API liefert nur besetzte
     * Ränge; feste Felder machen auch unbesetzte Ränge benennbar.
     *
     * @param array<int, string> $names
     * @param array<int, int> $memberCounts API-Rangnummer => Mitglieder
     * @return list<array{rank: int, number: int, name: string, members: int}>
     */
    public static function formRanks(array $names, array $memberCounts): array
    {
        $max = \max([self::GAME_RANKS - 1, ...\array_keys($names), ...\array_keys($memberCounts)]);
        $ranks = [];
        for ($rank = 0, $max = \min($max, self::MAX_RANK); $rank <= $max; $rank++) {
            $ranks[] = [
                'rank' => $rank,
                'number' => self::displayNumber($rank),
                'name' => $names[$rank] ?? '',
                'members' => $memberCounts[$rank] ?? 0,
            ];
        }

        return $ranks;
    }

    /**
     * Wandelt die Felder des Formulars (Rangnummer => Name) in den gespeicherten Optionswert um („Nummer=Name“ je
     * Zeile, aufsteigend). Leere Felder entfallen (Rang ohne Namen); Zeilenumbrüche und Leerraum werden zu einem
     * Leerzeichen, Namen auf MAX_NAME_LENGTH gekürzt; Nummern außerhalb 0–MAX_RANK und Nicht-Texte werden ignoriert.
     *
     * @param array<mixed> $input
     */
    public static function fromFormInput(array $input): string
    {
        $names = [];
        foreach ($input as $rank => $name) {
            if (!\is_string($name) || !\preg_match('/^\d{1,3}$/', (string)$rank) || (int)$rank > self::MAX_RANK) {
                continue;
            }
            $name = \trim(\preg_replace('/\s+/u', ' ', $name) ?? '');
            if ($name !== '') {
                $names[(int)$rank] = \mb_substr($name, 0, self::MAX_NAME_LENGTH);
            }
        }
        \ksort($names);

        return \implode("\n", \array_map(static fn (int $rank, string $name): string => "{$rank}={$name}", \array_keys($names), $names));
    }

    /**
     * Mitglieder je Rang aus dem letzten Gildenabgleich.
     *
     * @return array<int, int>
     */
    public static function getMemberCounts(): array
    {
        $sql = "SELECT      guildRank, COUNT(*) AS members
                FROM        wcf1_lootandorder_character
                WHERE       guildRank IS NOT NULL
                GROUP BY    guildRank";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute();

        return \array_map('intval', $statement->fetchMap('guildRank', 'members'));
    }

    /**
     * Namen aus der Option LOOTANDORDER_GUILD_RANK_NAMES.
     *
     * @return array<int, string>
     */
    public static function getConfigured(): array
    {
        if (self::$configured === null) {
            $raw = \defined('LOOTANDORDER_GUILD_RANK_NAMES') ? (string)\LOOTANDORDER_GUILD_RANK_NAMES : '';
            self::$configured = self::parse($raw)['names'];
        }

        return self::$configured;
    }

    /**
     * Anzeigename eines Rangs (Text, nicht HTML-kodiert).
     */
    public static function getLabel(int $rank): string
    {
        $names = self::getConfigured();
        if (isset($names[$rank])) {
            return $names[$rank];
        }

        return self::getFallbackLabel($rank);
    }

    /**
     * Anzeige ohne Namen: „Gildenmeister“ (API 0) bzw. „Rang n“ mit n wie im Spiel.
     */
    public static function getFallbackLabel(int $rank): string
    {
        return WCF::getLanguage()->getDynamicVariable(
            'wcf.lootandorder.character.guildRank',
            ['rank' => $rank, 'number' => self::displayNumber($rank)]
        );
    }
}
