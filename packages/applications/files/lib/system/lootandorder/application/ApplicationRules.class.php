<?php

namespace wcf\system\lootandorder\application;

/**
 * Regeln des Bewerbungsmoduls ohne Abhängigkeit zum Core, damit tests/applications/application-rules-test.php sie
 * direkt prüfen kann (docs/application-concept.md §6, Entscheidungen E5, E10, E11).
 *
 * - Zugangslink: 160 Bit Zufall (Konzept: mindestens 128), gespeichert nur als SHA-256 (§6.2).
 * - Battle.net-Konto-ID: nur als HMAC-SHA-256 mit dem geheimen Schlüssel der Installation (E11).
 * - Löschfristen (E5): abgelehnt 30 Tage nach der Entscheidung; angenommen höchstens 30 Tage nach der Entscheidung
 *   (bis zur Registrierung, Stufe 2); ohne Entscheidung 90 Tage nach der letzten Aktivität. Zurückgezogene
 *   Bewerbungen löscht die Rückzugsaktion sofort; sie kommen hier nicht vor.
 * - 30-Tage-Regel (E10): Charakterdaten offener Bewerbungen alle 7 Tage auffrischen, nach einem Fehlschlag frühestens
 *   nach einem Tag erneut; nach 30 Tagen ohne erfolgreiche Auffrischung entfernen (Name und Freitext bleiben).
 *
 * @license MIT
 */
final class ApplicationRules
{
    public const STATUS_NEW = 'new';

    public const STATUS_REVIEW = 'review';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_REJECTED = 'rejected';

    public const STATUSES = [self::STATUS_NEW, self::STATUS_REVIEW, self::STATUS_ACCEPTED, self::STATUS_REJECTED];

    public const ROLES = ['tank', 'healer', 'damage'];

    public const DAYS = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];

    public const DAY = 86400;

    public const DELETE_REJECTED_AFTER = 30 * self::DAY;

    public const DELETE_ACCEPTED_AFTER = 30 * self::DAY;

    public const DELETE_INACTIVE_AFTER = 90 * self::DAY;

    public const REFRESH_AGE = 7 * self::DAY;

    public const RETRY_AFTER = self::DAY;

    public const EXPIRE_AGE = 30 * self::DAY;

    public const TOKEN_BYTES = 20;

    /**
     * Gültigkeit der Charakterauswahl nach der Battle.net-Anmeldung (Sitzung).
     */
    public const SELECTION_LIFETIME = 3600;

    public const MAX_TEXT_LENGTH = 5000;

    public const MAX_ONLINE_TIME_LENGTH = 100;

    public static function generateToken(): string
    {
        return \bin2hex(\random_bytes(self::TOKEN_BYTES));
    }

    public static function isTokenFormat(string $token): bool
    {
        return \strlen($token) === 2 * self::TOKEN_BYTES && \ctype_xdigit($token) && \strtolower($token) === $token;
    }

    public static function hashToken(string $token): string
    {
        return \hash('sha256', $token);
    }

    public static function hashAccount(string $region, string $accountID, string $secret): string
    {
        if ($secret === '') {
            throw new \InvalidArgumentException('empty secret');
        }

        return \hash_hmac('sha256', 'lootandorder.application.account|' . $region . '|' . $accountID, $secret);
    }

    public static function fullName(string $name, string $surname): string
    {
        $surname = \trim($surname);

        return $surname === '' ? $name : $name . ' ' . $surname;
    }

    public static function isOpen(string $status): bool
    {
        return $status === self::STATUS_NEW || $status === self::STATUS_REVIEW;
    }

    /**
     * Statuswechsel durch die Gilde: in Prüfung, annehmen, ablehnen; jeweils nur in einen anderen Status.
     */
    public static function canChangeStatus(string $from, string $to): bool
    {
        return \in_array($from, self::STATUSES, true)
            && \in_array($to, [self::STATUS_REVIEW, self::STATUS_ACCEPTED, self::STATUS_REJECTED], true)
            && $from !== $to;
    }

    /**
     * Charaktere der Fraktion der Gilde (Feld `faction` aus CharacterData, z. B. HORDE); ohne bekannte Fraktion keiner.
     *
     * @param list<array> $characters
     * @return list<array>
     */
    public static function filterByFaction(array $characters, string $faction): array
    {
        if ($faction === '') {
            return [];
        }

        return \array_values(\array_filter(
            $characters,
            static fn (array $character): bool => ($character['faction'] ?? '') === $faction
        ));
    }

    /**
     * @param array{status: string, lastActivity: int, decisionTime: int} $application
     */
    public static function isDue(array $application, int $now): bool
    {
        return match ($application['status']) {
            self::STATUS_REJECTED => $application['decisionTime'] < $now - self::DELETE_REJECTED_AFTER,
            self::STATUS_ACCEPTED => $application['decisionTime'] < $now - self::DELETE_ACCEPTED_AFTER,
            default => $application['lastActivity'] < $now - self::DELETE_INACTIVE_AFTER,
        };
    }

    /**
     * @param array{status: string, characterExpired: int|bool, characterSlug: string, characterUpdated: int,
     *        characterAttempt: int} $application
     */
    public static function needsRefresh(array $application, int $now): bool
    {
        return self::isOpen($application['status'])
            && !$application['characterExpired']
            && $application['characterSlug'] !== ''
            && $application['characterUpdated'] < $now - self::REFRESH_AGE
            && $application['characterAttempt'] < $now - self::RETRY_AFTER;
    }

    /**
     * @param array{status: string, characterExpired: int|bool, characterUpdated: int} $application
     */
    public static function isCharacterDataExpired(array $application, int $now): bool
    {
        return self::isOpen($application['status'])
            && !$application['characterExpired']
            && $application['characterUpdated'] < $now - self::EXPIRE_AGE;
    }

    /**
     * Kommagetrennte Liste aus erlaubten Schlüsseln in fester Reihenfolge; Unbekanntes fällt weg.
     *
     * @param list<string> $values
     * @param list<string> $allowed
     */
    public static function joinKeys(array $values, array $allowed): string
    {
        return \implode(',', \array_values(\array_intersect($allowed, $values)));
    }

    /**
     * @param list<string> $allowed
     * @return list<string>
     */
    public static function splitKeys(string $value, array $allowed): array
    {
        return \array_values(\array_intersect($allowed, \explode(',', $value)));
    }
}
