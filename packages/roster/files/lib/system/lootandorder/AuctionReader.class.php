<?php

namespace wcf\system\lootandorder;

/**
 * Liest die Angebote eines Auktionshauses aus dem laufenden Abruf (ab Roster 0.30.0, docs/roster-0.30.0-plan.md §4): Die Antwort
 * ist ausgepackt bis zu 18 MB groß und belegte am Stück dekodiert 236 MB Speicher. Deshalb wird jedes Angebot einzeln dekodiert;
 * gemerkt werden alle Preise der gesuchten Gegenstände und ab 0.31.0 von jedem Gegenstand der günstigste und die Stücke.
 *
 * Gezählt werden Angebote mit Sofortkaufpreis, reine Gebote entfallen. Varianten (`bonus_lists`, `modifiers`, `context`) können andere
 * Werte haben: Sie zählen nicht bei den Angeboten der gesuchten Gegenstände und stehen in der Übersicht getrennt.
 *
 * Keine Abhängigkeit vom Core (Logiktest ohne Installation).
 *
 * @license MIT
 */
final class AuctionReader
{
    private const START = '"auctions":[';

    private const SEPARATOR = '},{"id":';

    /** Ein Angebot hat unter 500 Byte; ist so lange keine Grenze zu finden, hat sich der Aufbau geändert */
    private const MAX_BUFFER = 1048576;

    /** Höchstens dieser Anteil der Angebote darf unlesbar sein */
    private const MAX_UNREADABLE = 0.01;

    private string $buffer = '';

    private bool $started = false;

    private bool $isBroken = false;

    private int $count = 0;

    private int $unreadable = 0;

    private ?string $houseName = null;

    /**
     * @var array<int, true>
     */
    private readonly array $itemIDs;

    /**
     * @var array<int, array<int, int>>
     */
    private array $offers = [];

    /**
     * @var array<int, array{price: ?int, quantity: int, variantPrice: ?int, variantQuantity: int}>
     */
    private array $listings = [];

    /**
     * @param list<int> $itemIDs gesuchte Gegenstände
     */
    public function __construct(array $itemIDs)
    {
        $this->itemIDs = \array_fill_keys($itemIDs, true);
    }

    /**
     * Nächster Teil der Antwort; liefert wie StreamInterface::write() die Zahl der verarbeiteten Bytes.
     */
    public function write(string $chunk): int
    {
        $length = \strlen($chunk);
        if ($this->isBroken) {
            return $length;
        }

        $this->buffer .= $chunk;
        if (!$this->started) {
            $position = \strpos($this->buffer, self::START);
            if ($position === false) {
                $this->checkBuffer();

                return $length;
            }
            $this->started = true;
            $this->buffer = \substr($this->buffer, $position + \strlen(self::START));
        }

        $offset = 0;
        while (($end = \strpos($this->buffer, self::SEPARATOR, $offset)) !== false) {
            $this->add(\json_decode(\substr($this->buffer, $offset, $end - $offset + 1), true));
            $offset = $end + 2;
        }
        if ($offset > 0) {
            $this->buffer = \substr($this->buffer, $offset);
        }
        $this->checkBuffer();

        return $length;
    }

    /**
     * Schließt das Lesen ab. Der Rest enthält das letzte Angebot und das Ende der Antwort; nur wenn beides gültiges JSON ergibt,
     * war die Antwort vollständig.
     *
     * @throws \UnexpectedValueException bei einer abgebrochenen oder anders aufgebauten Antwort
     */
    public function finish(): void
    {
        $rest = $this->isBroken ? null : \json_decode(($this->started ? '{' . self::START : '') . $this->buffer, true);
        $this->buffer = '';
        if (!\is_array($rest)) {
            throw new \UnexpectedValueException('incomplete or unknown auction data');
        }
        // ein Haus ohne Angebote hat gar kein Feld `auctions` (geprüft an 112)
        foreach (\is_array($rest['auctions'] ?? null) ? $rest['auctions'] : [] as $auction) {
            $this->add($auction);
        }
        if ($this->unreadable > $this->count * self::MAX_UNREADABLE) {
            throw new \UnexpectedValueException("{$this->unreadable} of {$this->count} auctions unreadable");
        }
        $this->houseName = \is_string($rest['name'] ?? null) ? $rest['name'] : null;
    }

    /**
     * Angebotene Stücke je Preis und Gegenstand: Gegenstands-ID => Stückpreis in Kupfer => Stücke.
     *
     * @return array<int, array<int, int>>
     */
    public function getOffers(): array
    {
        return $this->offers;
    }

    /**
     * Alle angebotenen Gegenstände: günstigster Stückpreis in Kupfer und angebotene Stücke, für den reinen Gegenstand und seine Varianten
     * getrennt; ohne Angebot null und 0. Seit 0.31.0.
     *
     * @return array<int, array{price: ?int, quantity: int, variantPrice: ?int, variantQuantity: int}>
     */
    public function getListings(): array
    {
        return $this->listings;
    }

    /**
     * Zahl aller Angebote der Antwort, auch der nicht gesuchten.
     */
    public function getCount(): int
    {
        return $this->count;
    }

    /**
     * Name des Auktionshauses in der abgefragten Sprache; Blizzard nennt ihn nur in der ersten der beiden Listen.
     */
    public function getHouseName(): ?string
    {
        return $this->houseName;
    }

    private function checkBuffer(): void
    {
        if (\strlen($this->buffer) > self::MAX_BUFFER) {
            $this->isBroken = true;
            $this->buffer = '';
        }
    }

    private function add(mixed $auction): void
    {
        $this->count++;
        $item = $auction['item'] ?? null;
        $itemID = $item['id'] ?? null;
        $quantity = $auction['quantity'] ?? null;
        if (!\is_int($itemID) || !\is_int($quantity) || $quantity < 1) {
            $this->unreadable++;

            return;
        }

        $price = $auction['unit_price'] ?? null;
        if (!\is_int($price)) {
            $buyout = $auction['buyout'] ?? null;
            // Sofortkaufpreis gilt für den ganzen Stapel
            $price = \is_int($buyout) ? (int)\ceil($buyout / $quantity) : 0;
        }
        if ($price <= 0) {
            return;
        }

        $isVariant = \count($item) !== 1;
        [$priceKey, $quantityKey] = $isVariant ? ['variantPrice', 'variantQuantity'] : ['price', 'quantity'];
        $listing = $this->listings[$itemID] ?? ['price' => null, 'quantity' => 0, 'variantPrice' => null, 'variantQuantity' => 0];
        $listing[$priceKey] = \min($listing[$priceKey] ?? $price, $price);
        $listing[$quantityKey] += $quantity;
        $this->listings[$itemID] = $listing;
        if (!$isVariant && isset($this->itemIDs[$itemID])) {
            $this->offers[$itemID][$price] = ($this->offers[$itemID][$price] ?? 0) + $quantity;
        }
    }
}
