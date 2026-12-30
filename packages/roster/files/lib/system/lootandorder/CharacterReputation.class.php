<?php

namespace wcf\system\lootandorder;

use wcf\data\lootandorder\character\Character;
use wcf\system\WCF;

/**
 * Ruf eines Charakters bei den Fraktionen des Spiels (ab Roster 0.38.0, docs/roster-0.38.0-plan.md). CharacterActivity speichert ihn nach
 * einem neuen Login, die Armory-Seite zeigt ihn Mitgliedern mit dem Recht der Gildenhalle.
 *
 * Nur für Charaktere der Gilde. Schaltet der Besitzer die Anzeige ab, werden die Werte gelöscht und nicht mehr abgerufen.
 *
 * @license MIT
 */
final class CharacterReputation
{
    /**
     * Gruppen nach Blizzards Überschriften in `/data/wow/reputation-faction/{id}` (geprüft 2026-12-30 an allen 56 Fraktionen):
     * Schlüssel der Sprachvariablen => IDs der Fraktionen. Alles andere steht unter „Weitere Fraktionen“.
     */
    private const GROUPS = [
        'horde' => [68, 76, 81, 530],
        'steamwheedle' => [21, 369, 470, 577, 2827],
        'hordeForces' => [510, 729, 889, 2798],
    ];

    /** Rufstufen wie bei Blizzard: 0 Hasserfüllt bis 7 Ehrfürchtig (`/data/wow/reputation-tiers/0`) */
    public const TIER_NEUTRAL = 3;

    public const TIER_EXALTED = 7;

    private function __construct()
    {
    }

    /**
     * Darf der Betrachter den Ruf dieses Charakters sehen? Gäste sehen die Armory ohne den Ruf (Entscheidung des Inhabers 2026-12-30, E1).
     */
    public static function canView(Character $character): bool
    {
        return $character->isInGuild() && WCF::getSession()->getPermission('user.lootandorder.canViewGuildHall');
    }

    /**
     * Ersetzt den gespeicherten Stand. Innerhalb einer Transaktion aufrufen.
     *
     * @param array<int, array{name: string, tier: int, tierName: string, value: int, max: int}> $reputations ActivityData::reputations()
     * @return bool false, wenn der Besitzer die Anzeige inzwischen abgeschaltet hat (dann ist nichts gespeichert)
     */
    public static function store(int $characterID, array $reputations): bool
    {
        // gesperrt gelesen: Der Schalter kann während des Abrufs umgelegt worden sein (CharacterSelection::setReputationVisibility())
        $sql = "SELECT  hideReputation
                FROM    wcf1_lootandorder_character_to_user
                WHERE   characterID = ?
                FOR UPDATE";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$characterID]);
        if ($statement->fetchSingleColumn()) {
            return false;
        }

        self::delete($characterID);
        $sql = "INSERT INTO wcf1_lootandorder_character_reputation
                            (characterID, factionID, name, tier, tierName, value, valueMax)
                VALUES      (?, ?, ?, ?, ?, ?, ?)";
        $statement = WCF::getDB()->prepare($sql);
        foreach ($reputations as $factionID => $reputation) {
            $statement->execute([
                $characterID,
                $factionID,
                $reputation['name'],
                $reputation['tier'],
                $reputation['tierName'],
                $reputation['value'],
                $reputation['max'],
            ]);
        }

        return true;
    }

    public static function delete(int $characterID): void
    {
        WCF::getDB()->prepare("DELETE FROM wcf1_lootandorder_character_reputation WHERE characterID = ?")->execute([$characterID]);
    }

    /**
     * Gruppen für die Armory-Seite; leer ohne gespeicherten Ruf.
     *
     * @return list<array{key: string, factions: non-empty-list<array{name: string, tier: int, tierName: string, value: int, max: int, percent: float, standing: string}>}>
     */
    public static function getGroups(int $characterID): array
    {
        $sql = "SELECT  factionID, name, tier, tierName, value, valueMax AS max
                FROM    wcf1_lootandorder_character_reputation
                WHERE   characterID = ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([$characterID]);

        return self::group($statement->fetchAll(\PDO::FETCH_ASSOC));
    }

    /**
     * Ordnet die Zeilen: Gruppen in fester Reihenfolge, unter Neutral in „Verfeindet“, je Gruppe der höchste Ruf zuerst.
     *
     * @param list<array{factionID: int|string, name: string, tier: int|string, tierName: string, value: int|string, max: int|string}> $rows
     * @return list<array{key: string, factions: non-empty-list<array{name: string, tier: int, tierName: string, value: int, max: int, percent: float, standing: string}>}>
     */
    public static function group(array $rows): array
    {
        $groups = \array_fill_keys([...\array_keys(self::GROUPS), 'other', 'hostile'], []);
        foreach ($rows as $row) {
            $tier = (int)$row['tier'];
            $value = (int)$row['value'];
            $max = (int)$row['max'];
            $key = $tier < self::TIER_NEUTRAL ? 'hostile' : 'other';
            foreach ($key === 'other' ? self::GROUPS : [] as $group => $factionIDs) {
                if (\in_array((int)$row['factionID'], $factionIDs, true)) {
                    $key = $group;
                }
            }
            $groups[$key][] = [
                'name' => $row['name'],
                'tier' => $tier,
                'tierName' => $row['tierName'],
                'value' => $value,
                'max' => $max,
                // nach Ehrfürchtig kommt keine Stufe mehr: voller Balken
                'percent' => $tier === self::TIER_EXALTED ? 100.0 : ($max > 0 ? \round(\min(1, $value / $max) * 100, 1) : 0.0),
                'standing' => $tier < self::TIER_NEUTRAL ? 'hostile' : ($tier === self::TIER_NEUTRAL ? 'neutral' : 'friendly'),
            ];
        }

        $result = [];
        foreach ($groups as $key => $factions) {
            if ($factions !== []) {
                \usort($factions, static fn (array $a, array $b) => [$b['tier'], $b['value'], $a['name']] <=> [$a['tier'], $a['value'], $b['name']]);
                $result[] = ['key' => $key, 'factions' => $factions];
            }
        }

        return $result;
    }
}
