<?php

namespace App\Domain\Nfe;

final class NfeImportTally
{
    public int $created = 0;

    public int $updated = 0;

    public int $ignored = 0;

    public function recorded(string $action): void
    {
        match ($action) {
            'created' => $this->created++,
            'updated' => $this->updated++,
            default => $this->ignored++,
        };
    }

    public function importedCount(): int
    {
        return $this->created + $this->updated;
    }

    public function outcome(): NfeImportOutcome
    {
        return new NfeImportOutcome($this->created, $this->updated, $this->ignored);
    }
}
