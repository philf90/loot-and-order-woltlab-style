<?php

namespace wcf\system\lootandorder;

use wcf\system\registry\RegistryHandler;
use wcf\system\WCF;
use wcf\util\JSON;

/**
 * Gleicht die Gildenzugehörigkeit mit dem Gilden-Roster der Blizzard-API ab (Cronjob, nach jeder
 * Battle.net-Verknüpfung, Knopf in der ACP-Übersicht).
 *
 * Regeln (docs/guild-plugins-evaluation.md §2.6, Entscheidung 2026-12-09 „zu 2: ja“):
 * - Schlüssel ist die Blizzard-Charakter-ID.
 * - Ein Charakter verliert die Gildenzugehörigkeit erst, wenn er in zwei Abrufen mit mindestens sechs Stunden Abstand
 *   (CharacterStore::LEAVE_AFTER) fehlt und dazwischen in keinem vorkam. Ohne Zuordnung zu einem Benutzer wird er dann
 *   gelöscht (CharacterStore::deleteOrphans()).
 * - Fehlt mehr als die Hälfte der Gilde, wird niemand entfernt (RESULT_SHRUNK, Entscheidung F3 vom 2026-12-25). Hat
 *   wirklich so viele die Gilde verlassen, bestätigt es ein Administrator in der ACP-Übersicht.
 * - Ein fehlgeschlagener, leerer oder unlesbarer Abruf ändert nichts (zählt nicht als „fehlt“).
 *
 * Der Status des letzten Abrufs liegt in der Registry (keine Charakterdaten, nur Zeit, Ergebnis und Anzahl).
 *
 * Seit 0.9.0 holt ein erfolgreicher Abruf fehlende oder veraltete Klassen- und Volks-Symbole der Gildenmitglieder
 * (CharacterArmory::storeGameIcons(), für das Gilden-Roster), ab 0.20.0 auch die Spezialisierungs-Symbole, ab 0.25.0
 * die Berufs-Symbole; ein Fehler dabei wird protokolliert und ändert den Status nicht.
 *
 * @license MIT
 */
final class GuildRosterSync
{
    public const RESULT_OK = 'ok';

    /** ab 0.21.0: Mehr als die Hälfte fehlt; vorhandene Mitglieder aktualisiert, niemand entfernt. */
    public const RESULT_SHRUNK = 'shrunk';

    public const RESULT_ERROR = 'error';

    public const RESULT_NOT_FOUND = 'notFound';

    public const RESULT_INVALID = 'invalidResponse';

    public const RESULT_DISABLED = 'disabled';

    public const RESULT_NOT_CONFIGURED = 'notConfigured';

    private const REGISTRY_PACKAGE = 'de.pf90.lootandorder.roster';

    private const REGISTRY_STATUS = 'guildSync';

    /**
     * Zuletzt gelesener bzw. geschriebener Status dieser Anfrage. Nötig, weil RegistryHandler::set() den eigenen
     * Cache nicht aktualisiert, solange für das Paket noch kein Registry-Eintrag geladen war (Core 6.2.9), und erst
     * beim Beenden der Anfrage schreibt.
     */
    private static ?array $status = null;

    /**
     * Ruft das Roster ab und wendet es an. Fehler der API werden als Status gespeichert, nicht geworfen.
     *
     * @param bool $confirmShrink Administrator bestätigt, dass mehr als die Hälfte der Gilde ausgetreten ist
     * @return array{time: int, result: string, members: int, removed: int, missing: int, pending: int, guild: string,
     *         lastSuccess: int, message: string}
     */
    public static function run(?BlizzardApiClient $client = null, bool $confirmShrink = false): array
    {
        $slug = BlizzardApiClient::getGuildSlug();
        if ($slug === '') {
            return self::saveStatus(self::RESULT_DISABLED);
        }
        if (!BlizzardApiClient::isConfigured()) {
            return self::saveStatus(self::RESULT_NOT_CONFIGURED);
        }

        $client ??= new BlizzardApiClient();
        try {
            $roster = $client->getGuildRoster($slug);
        } catch (BlizzardApiException $e) {
            return self::saveStatus(self::RESULT_ERROR, message: $e->getMessage());
        }
        if ($roster === null) {
            return self::saveStatus(self::RESULT_NOT_FOUND);
        }

        $status = self::applyResponse($roster, BlizzardApiClient::getRegion(), \TIME_NOW, $slug, $confirmShrink);
        if ($status['result'] === self::RESULT_OK) {
            self::storeGameIcons($client, BlizzardApiClient::getRegion(), \TIME_NOW);
        }

        return $status;
    }

    /**
     * Klassen- und Volks-Symbole der Gildenmitglieder speichern, soweit sie fehlen oder veraltet sind (ab 0.9.0), ab
     * 0.20.0 auch die Symbole aller 27 Spezialisierungen (nicht nur der Klassen in der Gilde: „Meine Charaktere“ und
     * das Raid-Paket zeigen auch Charaktere außerhalb der Gilde) und ab 0.25.0 aller 12 Berufe. Sind alle aktuell, gibt es keine Anfrage an die API.
     */
    private static function storeGameIcons(BlizzardApiClient $client, string $region, int $time): void
    {
        try {
            $sql = "SELECT  DISTINCT classID, raceID
                    FROM    wcf1_lootandorder_character
                    WHERE   region = ?
                        AND guildRank IS NOT NULL";
            $statement = WCF::getDB()->prepare($sql);
            $statement->execute([$region]);
            $classIDs = $raceIDs = [];
            while ($row = $statement->fetchArray()) {
                $classIDs[] = (int)$row['classID'];
                $raceIDs[] = (int)$row['raceID'];
            }
            if ($classIDs !== []) {
                (new CharacterArmory($client))->storeGameIcons(
                    $client,
                    $classIDs,
                    $raceIDs,
                    $time,
                    GameData::allSpecializationIDs(),
                    GameData::PROFESSIONS
                );
            }
        } catch (\Throwable $e) {
            \wcf\functions\exception\logThrowable($e);
        }
    }

    /**
     * Wendet eine Roster-Antwort an (getrennt vom Abruf, damit sie mit Fixtures testbar ist).
     *
     * @param ?string $guildSlug eingestellte Gilde; weicht sie von der des letzten erfolgreichen Abgleichs ab, hat ein
     *        Administrator die Gilde gewechselt, und die bisherigen Mitglieder zählen nicht als Schwund
     */
    public static function applyResponse(
        array $roster,
        string $region,
        int $time,
        ?string $guildSlug = null,
        bool $confirmShrink = false
    ): array {
        $raw = $roster['members'] ?? null;
        $members = \is_array($raw) ? CharacterData::fromRoster($roster) : [];
        // leer oder kein Eintrag lesbar: nichts ändern, sonst würde ein kaputter Abruf Mitglieder als „fehlt“ zählen
        if (!\is_array($raw) || $raw === [] || $members === []) {
            return self::saveStatus(self::RESULT_INVALID, $time);
        }

        $previousGuild = self::getStatus()['guild'] ?? '';
        $result = CharacterStore::applyGuildRoster(
            $region,
            $members,
            $time,
            $confirmShrink,
            $guildSlug !== null && $previousGuild !== '' && $previousGuild !== $guildSlug
        );

        return self::saveStatus(
            $result['blocked'] ? self::RESULT_SHRUNK : self::RESULT_OK,
            $time,
            \count($members),
            $result['removed'],
            missing: $result['missing'],
            pending: $result['pending'],
            guild: $guildSlug
        );
    }

    /**
     * `missing`, `pending` und `guild` gibt es ab 0.21.0; ein älterer gespeicherter Status hat sie nicht.
     *
     * @return array{time: int, result: string, members: int, removed: int, missing?: int, pending?: int,
     *         guild?: string, lastSuccess: int, message: string}|null
     */
    public static function getStatus(): ?array
    {
        if (self::$status !== null) {
            return self::$status;
        }

        $value = RegistryHandler::getInstance()->get(self::REGISTRY_PACKAGE, self::REGISTRY_STATUS);
        if ($value === null) {
            return null;
        }
        $data = JSON::decode($value, true);
        self::$status = \is_array($data) ? $data : null;

        return self::$status;
    }

    /**
     * Ob die Gildenzugehörigkeit schon einmal erfolgreich abgeglichen wurde (sonst ist „nicht in der Gilde“ unbekannt).
     */
    public static function hasSucceeded(): bool
    {
        return (self::getStatus()['lastSuccess'] ?? 0) > 0;
    }

    private static function saveStatus(
        string $result,
        ?int $time = null,
        int $members = 0,
        int $removed = 0,
        string $message = '',
        int $missing = 0,
        int $pending = 0,
        ?string $guild = null
    ): array {
        $time ??= \TIME_NOW;
        $previous = self::getStatus();
        $status = [
            'time' => $time,
            'result' => $result,
            'members' => $result === self::RESULT_OK ? $members : (int)($previous['members'] ?? 0),
            'removed' => $removed,
            'missing' => $missing,
            'pending' => $pending,
            'guild' => $result === self::RESULT_OK && $guild !== null ? $guild : (string)($previous['guild'] ?? ''),
            'lastSuccess' => $result === self::RESULT_OK ? $time : (int)($previous['lastSuccess'] ?? 0),
            // Ausnahmetext enthält nur Methode, URL ohne Query und HTTP-Status (BlizzardApiClient::request())
            'message' => \mb_substr($message, 0, 300),
        ];
        RegistryHandler::getInstance()->set(self::REGISTRY_PACKAGE, self::REGISTRY_STATUS, JSON::encode($status));
        self::$status = $status;

        return $status;
    }
}
