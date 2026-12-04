<?php

namespace App\Domain\Nfe;

final readonly class NfeItem
{
    public function __construct(
        public int $line,
        public string $code,
        public ?string $barcode,
        public string $name,
        public ?string $ncm,
        public ?string $cfop,
        public string $unit,
        public float $quantity,
        public int $unitPriceCents,
        public int $totalCents,
        public int $discountCents,
    ) {}

    public function quantityIsFractional(): bool
    {
        return abs($this->quantity - round($this->quantity)) > 0.0001;
    }

    public function quantityAsInt(): int
    {
        return max(1, (int) round($this->quantity));
    }

    public function netUnitCostCents(): int
    {
        $qty = $this->quantity > 0 ? $this->quantity : 1.0;
        $net = $this->totalCents - $this->discountCents;

        return max(0, (int) round($net / $qty));
    }
}
