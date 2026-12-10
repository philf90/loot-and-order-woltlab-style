<?php

namespace wcf\system\lootandorder;

use wcf\system\WCF;

/**
 * Rangnamen der Gilde (ab 0.7.0). Die Blizzard-API liefert den Rang nur als Zahl (docs/blizzard-api-forever.md,
 * Prüfung 2); die Namen pflegt der Inhaber in der Option „Rangnamen“, eine Zeile je Rang: „Nummer=Name“.
 * Ränge ohne Namen zeigen wie bis 0.6.1 „Gildenmeister“ (0) bzw. „Rang n“.
 *
 * parse() ist ohne Core aufrufbar (Logiktest tests/roster/guild-rank-names-test.php).
 */
final class GuildRankNames
{
    public const MAX_RANK = 99;

    public const MAX_NAME_LENGTH = 50;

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

        return WCF::getLanguage()->getDynamicVariable('wcf.lootandorder.character.guildRank', ['rank' => $rank]);
    }
}
