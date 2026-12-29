<?php

namespace wcf\data\lootandorder\item;

use wcf\data\DatabaseObject;
use wcf\system\lootandorder\ArmoryData;
use wcf\system\lootandorder\ArmoryView;
use wcf\system\WCF;
use wcf\util\JSON;

/**
 * Ein Gegenstand aus dem Verzeichnis (Tabelle wcf1_lootandorder_item, ab Roster 0.32.0, ItemDirectory).
 *
 * @property-read int $itemID
 * @property-read string $name in der Sprache des Forums, nicht HTML-kodiert
 * @property-read string $quality ArmoryData::QUALITIES oder ''
 * @property-read string $source ItemDirectory::SOURCE_*
 * @property-read string|null $tooltip ArmoryData::tooltip() als JSON, null = Werte nicht bekannt
 * @property-read string $tooltipSource ItemDirectory::SOURCE_FOREVER, SOURCE_ARMORY oder ''
 * @property-read int|null $iconTime nur in ItemList: Zeitpunkt des gespeicherten Symbols, null = noch keins
 *
 * @license MIT
 */
class Item extends DatabaseObject
{
    protected static $databaseTableName = 'lootandorder_item';

    protected static $databaseTableIndexName = 'itemID';

    /**
     * Qualität klein geschrieben wie in den CSS-Klassen (`uncommon`) oder ''.
     */
    public function getQuality(): string
    {
        return \in_array($this->quality, ArmoryData::QUALITIES, true) ? \strtolower($this->quality) : '';
    }

    /**
     * Name der Qualität in der Sprache des Betrachters, wie im Spiel; nicht HTML-kodiert, leer ohne Qualität.
     */
    public function getQualityName(): string
    {
        $quality = $this->getQuality();

        return $quality !== '' ? WCF::getLanguage()->get('wcf.lootandorder.item.quality.' . $quality) : '';
    }

    public function getIconUrl(): ?string
    {
        $key = "item-{$this->itemID}";

        return $this->iconTime !== null ? ArmoryView::imageUrl($key, [$key => $this->iconTime]) : null;
    }

    /**
     * Daten für die Tooltip-Vorlage (`__lootAndOrderArmoryTooltip`); ohne bekannte Werte Name und Qualität mit einem Hinweis.
     *
     * @return array{item: array{tooltip: array<string, mixed>}, quality: string, iconUrl: ?string, note?: string}
     */
    public function getTooltipSlot(): array
    {
        $slot = ['quality' => $this->getQuality(), 'iconUrl' => $this->getIconUrl()];
        $tooltip = $this->tooltip !== null ? JSON::decode($this->tooltip) : [];
        if ($tooltip === []) {
            $tooltip = ['name' => $this->name];
            if ($slot['quality'] !== '') {
                $tooltip['qualityName'] = $this->getQualityName();
            }
            $slot['note'] = WCF::getLanguage()->get('wcf.lootandorder.item.unknownValues');
        }

        return ['item' => ['tooltip' => $tooltip]] + $slot;
    }
}
