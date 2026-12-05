<?php

namespace App\Domain\Nfe;

final class NfeImportOutcome
{
    public function __construct(
        public readonly int $created,
        public readonly int $updated,
        public readonly int $ignored,
    ) {}

    public function importedCount(): int
    {
        return $this->created + $this->updated;
    }

    public function summary(): string
    {
        $parts = [];
        if ($this->created > 0) {
            $parts[] = $this->created.' '.($this->created === 1 ? 'produto criado' : 'produtos criados');
        }
        if ($this->updated > 0) {
            $parts[] = $this->updated.' '.($this->updated === 1 ? 'produto atualizado' : 'produtos atualizados');
        }
        if ($this->ignored > 0) {
            $parts[] = $this->ignored.' '.($this->ignored === 1 ? 'item ignorado' : 'itens ignorados');
        }

        return implode(', ', $parts);
    }
}
