<?php

namespace wcf\system\option;

use wcf\data\option\Option;
use wcf\system\lootandorder\GuildRankNames;
use wcf\system\WCF;

/**
 * Optionstyp „Rangnamen“ (ab 0.7.1): ein Textfeld je Rang statt eines Freitexts. Die Rangnummer steht fest vor dem
 * Feld; welche Nummern es gibt, kommt aus dem letzten Gildenabgleich (GuildRankNames::formRanks()). Gespeichert wird
 * weiter der Text „Nummer=Name“ je Zeile (GuildRankNames::fromFormInput()), den GuildRankNames::parse() liest.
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
        $ranks = GuildRankNames::formRanks(GuildRankNames::parse($raw)['names'], GuildRankNames::getMemberCounts());
        foreach ($ranks as &$rank) {
            // Platzhalter = Anzeige ohne Namen („Gildenmeister“ bzw. „Rang n“)
            $rank['fallback'] = WCF::getLanguage()->getDynamicVariable(
                'wcf.lootandorder.character.guildRank',
                ['rank' => $rank['rank']]
            );
        }
        unset($rank);

        return WCF::getTPL()->render('wcf', 'lootAndOrderGuildRankNamesOptionType', [
            'option' => $option,
            'ranks' => $ranks,
            'maxLength' => GuildRankNames::MAX_NAME_LENGTH,
        ]);
    }

    #[\Override]
    public function getData(Option $option, $newValue)
    {
        return \is_array($newValue) ? GuildRankNames::fromFormInput($newValue) : '';
    }
}
