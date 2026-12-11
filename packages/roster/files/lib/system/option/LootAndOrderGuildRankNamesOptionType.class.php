<?php

namespace wcf\system\option;

use wcf\data\option\Option;
use wcf\system\lootandorder\GuildRankNames;
use wcf\system\WCF;

/**
 * Optionstyp „Rangnamen“ (ab 0.7.1): ein Textfeld je Rang statt eines Freitexts. Die Rangnummer (wie im Spiel, ab
 * 0.7.2) steht fest vor dem Feld; ab 0.7.2 immer 10 Felder, Mitgliederzahlen aus dem letzten Gildenabgleich
 * (GuildRankNames::formRanks()). Feldnamen und Speicherung nutzen die API-Nummer (ab 0). Gespeichert wird
 * weiter der Text „Nummer=Name“ je Zeile (GuildRankNames::fromFormInput()), den GuildRankNames::parse() liest. Ab 0.12.0
 * je Rang eine Auswahl „Badge“ (keins, Gildenleitung, Offizier), gespeichert als „badge:Nummer=…“ im selben Wert.
 *
 * Der Core findet die Klasse über den Optionstyp `lootAndOrderGuildRankNames` (OptionHandler::getClassName(),
 * WoltLab Suite 6.2.9).
 *
 * @license MIT
 */
final class LootAndOrderGuildRankNamesOptionType extends AbstractOptionType
{
    #[\Override]
    public function getFormElement(Option $option, $value)
    {
        $raw = \is_array($value) ? GuildRankNames::fromFormInput($value) : (string)($value ?? '');
        $memberCounts = GuildRankNames::getMemberCounts();
        $ranks = GuildRankNames::formRanks(
            GuildRankNames::parse($raw)['names'],
            $memberCounts,
            GuildRankNames::parseBadges($raw)
        );
        foreach ($ranks as &$rank) {
            // Platzhalter = Anzeige ohne Namen („Gildenmeister“ bzw. „Rang n“ wie im Spiel)
            $rank['fallback'] = GuildRankNames::getFallbackLabel($rank['rank']);
        }
        unset($rank);

        return WCF::getTPL()->render('wcf', 'lootAndOrderGuildRankNamesOptionType', [
            'option' => $option,
            'ranks' => $ranks,
            'maxLength' => GuildRankNames::MAX_NAME_LENGTH,
            'synced' => $memberCounts !== [],
            'badges' => GuildRankNames::BADGES,
        ]);
    }

    #[\Override]
    public function getData(Option $option, $newValue)
    {
        return \is_array($newValue) ? GuildRankNames::fromFormInput($newValue) : '';
    }
}
