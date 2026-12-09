<?php

namespace wcf\system\lootandorder;

use wcf\system\registry\RegistryHandler;
use wcf\util\JSON;

/**
 * Gleicht die Gildenzugehörigkeit mit dem Gilden-Roster der Blizzard-API ab (Cronjob, nach jeder
 * Battle.net-Verknüpfung, Knopf in der ACP-Übersicht).
 *
 * Regeln (docs/guild-plugins-evaluation.md §2.6, Entscheidung 2026-12-09 „zu 2: ja“):
 * - Schlüssel ist die Blizzard-Charakter-ID.
 * - Ein Charakter verliert die Gildenzugehörigkeit erst, wenn er in zwei aufeinanderfolgenden erfolgreichen
 *   Roster-Abrufen fehlt. Ohne Zuordnung zu einem Benutzer wird er dann gelöscht (CharacterStore::deleteOrphans()).
 * - Ein fehlgeschlagener, leerer oder unlesbarer Abruf ändert nichts (zählt nicht als „fehlt“).
 *
 * Der Status des letzten Abrufs liegt in der Registry (keine Charakterdaten, nur Zeit, Ergebnis und Anzahl).
 *
 * @license MIT
 */
final class GuildRosterSync
{
    public const RESULT_OK = 'ok';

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
     * @return array{time: int, result: string, members: int, removed: int, lastSuccess: int, message: string}
     */
    public static function run(?BlizzardApiClient $client = null): array
    {
        $slug = BlizzardApiClient::getGuildSlug();
        if ($slug === '') {
            return self::saveStatus(self::RESULT_DISABLED);
        }
        if (!BlizzardApiClient::isConfigured()) {
            return self::saveStatus(self::RESULT_NOT_CONFIGURED);
        }

        try {
            $roster = ($client ?? new BlizzardApiClient())->getGuildRoster($slug);
        } catch (BlizzardApiException $e) {
            return self::saveStatus(self::RESULT_ERROR, message: $e->getMessage());
        }
        if ($roster === null) {
            return self::saveStatus(self::RESULT_NOT_FOUND);
        }

        return self::applyResponse($roster, BlizzardApiClient::getRegion(), \TIME_NOW);
    }

    /**
     * Wendet eine Roster-Antwort an (getrennt vom Abruf, damit sie mit Fixtures testbar ist).
     */
    public static function applyResponse(array $roster, string $region, int $time): array
    {
        $raw = $roster['members'] ?? null;
        $members = \is_array($raw) ? CharacterData::fromRoster($roster) : [];
        // leer oder kein Eintrag lesbar: nichts ändern, sonst würde ein kaputter Abruf Mitglieder als „fehlt“ zählen
        if (!\is_array($raw) || $raw === [] || $members === []) {
            return self::saveStatus(self::RESULT_INVALID, $time);
        }

        $removed = CharacterStore::applyGuildRoster($region, $members, $time);

        return self::saveStatus(self::RESULT_OK, $time, \count($members), $removed);
    }

    /**
     * @return array{time: int, result: string, members: int, removed: int, lastSuccess: int, message: string}|null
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
        string $message = ''
    ): array {
        $time ??= \TIME_NOW;
        $previous = self::getStatus();
        $status = [
            'time' => $time,
            'result' => $result,
            'members' => $result === self::RESULT_OK ? $members : (int)($previous['members'] ?? 0),
            'removed' => $removed,
            'lastSuccess' => $result === self::RESULT_OK ? $time : (int)($previous['lastSuccess'] ?? 0),
            // Ausnahmetext enthält nur Methode, URL ohne Query und HTTP-Status (BlizzardApiClient::request())
            'message' => \mb_substr($message, 0, 300),
        ];
        RegistryHandler::getInstance()->set(self::REGISTRY_PACKAGE, self::REGISTRY_STATUS, JSON::encode($status));
        self::$status = $status;

        return $status;
    }
}
