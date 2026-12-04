<?php

namespace App\Domain\Nfe;

final readonly class Nfe
{
    /**
     * @param  list<NfeItem>  $items
     */
    public function __construct(
        public string $accessKey,
        public string $number,
        public ?string $series,
        public string $model,
        public ?string $issuedAt,
        public ?string $nature,
        public ?string $protocol,
        public NfeParty $issuer,
        public ?NfeParty $recipient,
        public array $items,
        public NfeTotals $totals,
    ) {}

    public function isNfce(): bool
    {
        return $this->model === '65';
    }

    public function modelLabel(): string
    {
        return $this->isNfce() ? 'NFC-e' : 'NF-e';
    }

    public function accessKeyFormatted(): string
    {
        $digits = preg_replace('/\D/', '', $this->accessKey) ?? $this->accessKey;

        return trim(chunk_split($digits, 4, ' '));
    }
}
