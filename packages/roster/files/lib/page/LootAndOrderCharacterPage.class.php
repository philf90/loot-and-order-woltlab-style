<?php

namespace wcf\page;

use wcf\action\LootAndOrderArmoryImageAction;
use wcf\data\lootandorder\character\Character;
use wcf\data\user\UserProfile;
use wcf\system\cache\runtime\UserProfileRuntimeCache;
use wcf\system\exception\IllegalLinkException;
use wcf\system\exception\PermissionDeniedException;
use wcf\system\lootandorder\ArmoryData;
use wcf\system\lootandorder\BlizzardApiClient;
use wcf\system\lootandorder\CharacterArmory;
use wcf\system\lootandorder\GuildRosterSync;
use wcf\system\request\LinkHandler;
use wcf\system\WCF;

/**
 * Armory eines Charakters (ab 0.8.0): Kopf mit Avatar und Kennzahlen, Ausrüstung um das Ganzkörperbild mit
 * Item-Tooltips, Werte, Talente und Berufe. Aufbau nach der Karte „WoW Arsenal“ der Home-Assistant-Integration
 * „WoW Charakter“ (HA-WOW 0.35.0), angepasst an WoW Forever und an das Forum.
 *
 * Sichtbarkeit wie CharacterArmory::canView(): Gildenmitglieder mit dem Roster-Recht, Charaktere außerhalb der
 * Gilde nur für den verknüpften Benutzer. Unbekannte und fremde Charaktere außerhalb der Gilde ergeben 404, damit die
 * Seite nicht verrät, welche Charaktere ein Benutzer verknüpft hat.
 *
 * @license MIT
 */
class LootAndOrderCharacterPage extends AbstractPage
{
    public int $characterID = 0;

    public Character $character;

    public ?int $ownerUserID = null;

    public ?UserProfile $owner = null;

    /**
     * @var array{data: ?array, lastFetch: int, status: string, refreshed: bool}
     */
    public array $armory;

    #[\Override]
    public function readParameters()
    {
        parent::readParameters();

        if (isset($_REQUEST['id'])) {
            $this->characterID = (int)$_REQUEST['id'];
        }
    }

    #[\Override]
    public function readData()
    {
        parent::readData();

        $this->character = new Character($this->characterID);
        if (!$this->character->characterID || $this->character->region !== BlizzardApiClient::getRegion()) {
            throw new IllegalLinkException();
        }

        $this->ownerUserID = CharacterArmory::getOwnerUserID($this->character->characterID);
        if (!CharacterArmory::canViewCurrentUser($this->character, $this->ownerUserID)) {
            if ($this->character->isInGuild()) {
                throw new PermissionDeniedException();
            }

            throw new IllegalLinkException();
        }

        $this->armory = (new CharacterArmory())->get($this->character);
        if ($this->armory['refreshed']) {
            // der Abruf kann Stufe, Name usw. aktualisiert haben
            $this->character = new Character($this->characterID);
        }
        // {user object=…} im Template verlangt ein UserProfile
        $this->owner = $this->ownerUserID !== null
            ? UserProfileRuntimeCache::getInstance()->getObject($this->ownerUserID)
            : null;
        $this->canonicalURL = $this->character->getLink();
    }

    #[\Override]
    public function assignVariables()
    {
        parent::assignVariables();

        $data = $this->armory['data'];
        $id = $this->character->characterID;
        $items = $data['items'] ?? [];
        $imageKeys = ["character-{$id}-avatar", "character-{$id}-main"];
        foreach ($items as $item) {
            if (!empty($item['hasIcon'])) {
                $imageKeys[] = 'item-' . $item['mediaID'];
            }
        }
        $imageTimes = CharacterArmory::getImageTimes($imageKeys);

        $slots = [];
        foreach (ArmoryData::layout($items) as $position => $slotTypes) {
            foreach ($slotTypes as $slotType) {
                $slots[$position][] = $this->getSlotView($slotType, $items[$slotType] ?? null, $imageTimes);
            }
        }

        WCF::getTPL()->assign([
            'character' => $this->character,
            'owner' => $this->owner,
            'isOwnCharacter' => $this->ownerUserID !== null && $this->ownerUserID === (int)WCF::getUser()->userID,
            'guildSynced' => GuildRosterSync::hasSucceeded(),
            'armory' => $data,
            'armoryStatus' => $this->armory['status'],
            'armoryLastFetch' => $this->armory['lastFetch'],
            'slots' => $slots,
            'avatarUrl' => $this->getImageUrl("character-{$id}-avatar", $imageTimes),
            'figureUrl' => $this->getImageUrl("character-{$id}-main", $imageTimes),
            'statGroups' => $this->getStatGroups($data['stats'] ?? []),
            'talentPoints' => \array_sum(\array_column($data['talents'] ?? [], 'points')),
            'professions' => \array_map(
                static fn (array $p) => $p + ['percent' => $p['max'] > 0 ? \min(100, (int)\round(100 * $p['skill'] / $p['max'])) : 0],
                $data['professions'] ?? []
            ),
        ]);
    }

    /**
     * Anzeige eines Ausrüstungsplatzes: Beschriftung (Name der API, sonst Sprachvariable), Item, Symbol, Qualität.
     *
     * @param array<string, int> $imageTimes
     * @return array{type: string, id: string, label: string, item: ?array, iconUrl: ?string, quality: string}
     */
    private function getSlotView(string $slotType, ?array $item, array $imageTimes): array
    {
        $phrase = 'wcf.lootandorder.armory.slot.' . \strtolower(\str_replace('_', '', $slotType));
        $label = $item['slotName'] ?? WCF::getLanguage()->get($phrase, true);
        if ($label === '' || $label === $phrase) {
            $label = $slotType;
        }

        return [
            'type' => $slotType,
            // für die IDs der Tooltip-Vorlagen
            'id' => \strtolower(\preg_replace('~[^A-Za-z0-9]~', '', $slotType)),
            'label' => $label,
            'item' => $item,
            'iconUrl' => isset($item['mediaID']) && !empty($item['hasIcon'])
                ? $this->getImageUrl('item-' . $item['mediaID'], $imageTimes)
                : null,
            'quality' => \strtolower($item['quality'] ?? ''),
        ];
    }

    /**
     * Adresse eines lokal gespeicherten Bildes (mit Zeitstempel gegen veraltete Browser-Caches) oder null.
     *
     * @param array<string, int> $imageTimes
     */
    private function getImageUrl(string $key, array $imageTimes): ?string
    {
        if (!isset($imageTimes[$key])) {
            return null;
        }

        return LinkHandler::getInstance()->getControllerLink(
            LootAndOrderArmoryImageAction::class,
            [],
            \http_build_query(['key' => $key, 't' => $imageTimes[$key]], '', '&')
        );
    }

    /**
     * Charakterwerte formatiert in der Sprache des Betrachters; Beschriftung aus der Sprachvariable, bei der Energie
     * der Text der API (Mana, Wut, Energie).
     *
     * @param array<string, list<array>> $groups
     * @return array<string, list<array{label: string, value: string, base: ?string}>>
     */
    private function getStatGroups(array $groups): array
    {
        $locale = WCF::getLanguage()->getLocale();
        $integer = new \NumberFormatter($locale, \NumberFormatter::DECIMAL);
        $integer->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, 0);
        $decimal = new \NumberFormatter($locale, \NumberFormatter::DECIMAL);
        $decimal->setAttribute(\NumberFormatter::MIN_FRACTION_DIGITS, 1);
        $decimal->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, 1);
        $percent = new \NumberFormatter($locale, \NumberFormatter::PERCENT);
        $percent->setAttribute(\NumberFormatter::MIN_FRACTION_DIGITS, 2);
        $percent->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, 2);

        $result = [];
        foreach ($groups as $group => $rows) {
            foreach ($rows as $row) {
                $format = static fn (float $v): string => match ($row['format']) {
                    'percent' => (string)$percent->format($v / 100),
                    'decimal' => (string)$decimal->format($v),
                    default => (string)$integer->format(\round($v)),
                };
                $result[$group][] = [
                    'label' => $row['label'] ?? WCF::getLanguage()->get('wcf.lootandorder.armory.stat.' . $row['key']),
                    'value' => $format($row['value']),
                    'base' => isset($row['base']) && \round($row['base']) !== \round($row['value']) ? $format($row['base']) : null,
                ];
            }
        }

        return $result;
    }
}
