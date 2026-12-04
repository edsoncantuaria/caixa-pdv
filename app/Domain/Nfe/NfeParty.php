<?php

namespace App\Domain\Nfe;

final readonly class NfeParty
{
    public function __construct(
        public ?string $cnpj,
        public ?string $cpf,
        public string $name,
        public ?string $tradeName,
        public ?string $stateRegistration,
        public ?string $address,
    ) {}

    public function document(): ?string
    {
        return $this->cnpj ?? $this->cpf;
    }

    public function documentFormatted(): ?string
    {
        $doc = $this->document();
        if ($doc === null) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $doc) ?? '';

        if (strlen($digits) === 14) {
            return sprintf(
                '%s.%s.%s/%s-%s',
                substr($digits, 0, 2),
                substr($digits, 2, 3),
                substr($digits, 5, 3),
                substr($digits, 8, 4),
                substr($digits, 12, 2),
            );
        }

        if (strlen($digits) === 11) {
            return sprintf(
                '%s.%s.%s-%s',
                substr($digits, 0, 3),
                substr($digits, 3, 3),
                substr($digits, 6, 3),
                substr($digits, 9, 2),
            );
        }

        return $doc;
    }
}
