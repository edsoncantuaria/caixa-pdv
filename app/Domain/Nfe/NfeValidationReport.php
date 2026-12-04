<?php

namespace App\Domain\Nfe;

final class NfeValidationReport
{
    /** @param list<string> $errors @param list<string> $warnings */
    public function __construct(
        public array $errors = [],
        public array $warnings = [],
    ) {}

    public function addError(string $message): void
    {
        $this->errors[] = $message;
    }

    public function addWarning(string $message): void
    {
        $this->warnings[] = $message;
    }

    public function isValid(): bool
    {
        return $this->errors === [];
    }

    public function hasWarnings(): bool
    {
        return $this->warnings !== [];
    }
}
