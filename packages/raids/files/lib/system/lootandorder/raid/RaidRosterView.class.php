<?php

namespace wcf\system\lootandorder\raid;

use wcf\action\LootAndOrderRaidSignupEditAction;
use wcf\data\article\Article;
use wcf\data\lootandorder\raid\Raid;
use wcf\system\request\LinkHandler;

/**
 * Alles, was die Templates __lootAndOrderRaidRoster und __lootAndOrderRaidSummary für ein Termin-Datum brauchen.
 * Ab 0.2.0 mit Mindeststufe (E19), Gruppe „nicht berechtigt“ (E20) sowie Buffs und Werkzeugen (E21–E25).
 *
 * @license MIT
 */
final class RaidRosterView
{
    /**
     * @param list<RaidRosterGroup> $groups
     * @param list<RaidRosterEntry> $ineligible Zusagen ohne berechtigten Charakter (E20)
     * @param list<RaidRosterEntry> $maybe
     * @param list<object> $offTanks Benutzerprofile
     * @param list<object{key: string, role: string, count: int}> $warnings
     * @param list<object{key: string, kind: string, source: string, state: string, count: int, unclear: int}> $effects
     *        Buffs und Werkzeuge (RaidBuffs::evaluate(), E21–E25)
     */
    public function __construct(
        public readonly Raid $raid,
        public readonly int $eventDateID,
        public readonly array $groups,
        public readonly array $ineligible,
        public readonly array $maybe,
        public readonly int $confirmed,
        public readonly int $occupied,
        public readonly int $size,
        public readonly ?object $leader,
        public readonly bool $leaderConfirmed,
        public readonly ?object $mainTank,
        public readonly array $offTanks,
        public readonly array $warnings,
        public readonly bool $canManage,
        public readonly bool $canSetTankMarks,
        public readonly ?Article $article,
        public readonly array $effects,
        public readonly int $closingTime,
        public readonly bool $canEditSignups,
        /** ob es ein Mitglied mit berechtigtem Charakter gibt; nur für die Raidleitung ermittelt, sonst false */
        public readonly bool $hasCandidates,
    ) {
    }

    /**
     * Ob die Anmeldung für Mitglieder geschlossen ist (F6).
     */
    public function isClosed(): bool
    {
        return RaidRoster::isClosed($this->closingTime, \TIME_NOW);
    }

    /**
     * Adresse des Dialogs der Raidleitung (LootAndOrderRaidSignupEditAction); ohne Benutzer zum Eintragen eines Mitglieds.
     */
    public function getEditLink(?RaidRosterEntry $entry = null): string
    {
        return LinkHandler::getInstance()->getControllerLink(LootAndOrderRaidSignupEditAction::class, [
            'id' => $this->eventDateID,
            'userID' => $entry !== null ? $entry->userID : 0,
            'decision' => $entry !== null ? $entry->decision : 'yes',
        ]);
    }

    /**
     * Arten der Effekte in Anzeigereihenfolge (Buffs, dann Werkzeuge, E25).
     *
     * @return list<string>
     */
    public function getEffectKinds(): array
    {
        return [RaidBuffs::KIND_BUFF, RaidBuffs::KIND_TOOL];
    }

    /**
     * Effekte einer Art (RaidBuffs::KIND_BUFF oder RaidBuffs::KIND_TOOL) in der Reihenfolge der Tabelle.
     *
     * @return list<object{key: string, kind: string, source: string, state: string, count: int, unclear: int}>
     */
    public function getEffects(string $kind): array
    {
        return \array_values(\array_filter($this->effects, static fn (object $effect): bool => $effect->kind === $kind));
    }

    /**
     * Ob mindestens ein angezeigter Effekt nur über Drittquellen belegt ist (Hinweis unter den Chips).
     */
    public function hasCommunityEffects(): bool
    {
        foreach ($this->effects as $effect) {
            if ($effect->source === RaidBuffs::SOURCE_COMMUNITY) {
                return true;
            }
        }

        return false;
    }

    public function getGroup(string $role): ?RaidRosterGroup
    {
        foreach ($this->groups as $group) {
            if ($group->role === $role) {
                return $group;
            }
        }

        return null;
    }

    /**
     * Ob am Eintrag Schaltflächen für Kennzeichen erscheinen (nur Zusagen „ja“ mit gespeicherter Rolle; der Endpunkt
     * prüft dasselbe noch einmal, RaidRoster::checkMark()).
     */
    public function hasMarkActions(RaidRosterEntry $entry): bool
    {
        if ($entry->decision !== 'yes') {
            return false;
        }
        if (!$entry->eligible) {
            // E20: nicht berechtigte Zusagen bekommen keine Kennzeichen; ein schon gesetzter Raidleiter bleibt entfernbar
            return $this->canManage && $entry->isLeader;
        }

        return $this->canManage || ($this->canSetTankMarks && $entry->role === 'tank');
    }
}
