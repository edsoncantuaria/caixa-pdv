<?php

namespace App\Domain\Nfe;

use App\Domain\Audit\AuditService;
use App\Domain\Exceptions\DomainException;
use App\Domain\Stock\StockService;
use App\Domain\Support\Money;
use App\Models\NfeImport;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class NfeImportApplier
{
    public function __construct(
        private readonly StockService $stock,
        private readonly AuditService $audit,
        private readonly NfeImportMapper $mapper,
    ) {}

    /**
     * @param  array<int|string, mixed>  $lines
     */
    public function apply(User $user, Nfe $nfe, array $lines, ?string $ip = null): NfeImportOutcome
    {
        $tally = new NfeImportTally;
        DB::transaction(fn (): NfeImport => $this->applyInTransaction($user, $nfe, $lines, $ip, $tally));

        return $tally->outcome();
    }

    /**
     * @param  array<int|string, mixed>  $lines
     */
    private function applyInTransaction(User $user, Nfe $nfe, array $lines, ?string $ip, NfeImportTally $tally): NfeImport
    {
        $this->guardNotImported($user, $nfe);

        $products = $user->store->products()->get()->keyBy('id');
        foreach ($nfe->items as $index => $item) {
            $line = $this->lineAt($lines, $index);
            $tally->recorded($this->applyLine($user, $nfe, $item, $line, $products));
        }

        if ($tally->importedCount() === 0) {
            throw new DomainException('Nenhum item foi selecionado para entrada. Escolha ao menos um item para criar ou somar ao estoque.');
        }

        $import = $this->recordImport($user, $nfe, $tally);
        $this->auditImport($user, $nfe, $import, $tally, $ip);

        return $import;
    }

    private function guardNotImported(User $user, Nfe $nfe): void
    {
        $existing = NfeImport::query()
            ->where('store_id', $user->store_id)
            ->where('access_key', $nfe->accessKey)
            ->lockForUpdate()
            ->first();

        if ($existing !== null) {
            throw new DomainException("Esta NF-e (chave {$nfe->accessKeyFormatted()}) já foi importada em {$existing->imported_at->format('d/m/Y H:i')}.");
        }
    }

    /**
     * @param  array<int|string, mixed>  $lines
     * @return array<string, mixed>
     */
    private function lineAt(array $lines, int|string $index): array
    {
        $line = $lines[$index] ?? null;

        return is_array($line) ? $line : [];
    }

    /**
     * @param  array<string, mixed>  $line
     * @param  Collection<int, Product>  $products
     */
    private function applyLine(User $user, Nfe $nfe, NfeItem $item, array $line, Collection $products): string
    {
        $action = (string) ($line['action'] ?? 'ignore');
        $qty = max(0, (int) ($line['qty'] ?? $item->quantityAsInt()));

        if ($action === 'ignore' || $qty === 0) {
            return 'ignored';
        }

        $costCents = $this->mapper->resolveCostCents($line, $item);
        $reason = $this->mapper->movementReason($nfe);

        return match ($action) {
            'existing' => $this->applyToExisting($user, $item, $line, $qty, $costCents, $reason, $products),
            'create' => $this->createProduct($user, $item, $line, $qty, $costCents, $reason, $products),
            default => 'ignored',
        };
    }

    /**
     * @param  array<string, mixed>  $line
     * @param  Collection<int, Product>  $products
     */
    private function applyToExisting(
        User $user,
        NfeItem $item,
        array $line,
        int $qty,
        int $costCents,
        string $reason,
        Collection $products,
    ): string {
        $product = $products->get((int) ($line['product_id'] ?? 0));
        if (! $product instanceof Product || (int) $product->store_id !== (int) $user->store_id) {
            throw new DomainException("Selecione um produto válido para o item {$item->line}: {$item->name}.");
        }

        $this->addStock($product, $user, $qty, $costCents, $reason);

        return 'updated';
    }

    /**
     * @param  array<string, mixed>  $line
     * @param  Collection<int, Product>  $products
     */
    private function createProduct(
        User $user,
        NfeItem $item,
        array $line,
        int $qty,
        int $costCents,
        string $reason,
        Collection $products,
    ): string {
        $sellPriceCents = $this->resolveSellPriceCents($line, $item);

        $product = Product::create([
            'store_id' => $user->store_id,
            'category_id' => $this->mapper->resolveCategoryId($user, $line),
            'name' => mb_substr(trim($item->name), 0, 120),
            'variant' => null,
            'sku' => $item->code !== '' ? mb_substr($item->code, 0, 40) : null,
            'barcode' => $item->barcode,
            'price_cents' => $sellPriceCents,
            'cost_cents' => $costCents,
            'unit' => mb_substr($this->mapper->normalizeUnit($item->unit), 0, 16),
            'stock_qty' => 0,
            'min_stock_qty' => 0,
            'track_stock' => true,
            'is_active' => true,
        ]);

        $this->addStock($product, $user, $qty, $costCents, $reason);
        $products->put($product->id, $product);

        return 'created';
    }

    /**
     * @param  array<string, mixed>  $line
     */
    private function resolveSellPriceCents(array $line, NfeItem $item): int
    {
        $raw = (string) ($line['sell_price'] ?? '');
        if (trim($raw) === '') {
            throw new DomainException("Informe o preço de venda do novo produto \"{$item->name}\".");
        }

        $sellPriceCents = Money::parseToCents($raw);
        if ($sellPriceCents <= 0) {
            throw new DomainException("O preço de venda do novo produto \"{$item->name}\" deve ser maior que zero.");
        }

        return $sellPriceCents;
    }

    private function addStock(Product $product, User $user, int $qty, int $costCents, string $reason): void
    {
        $this->stock->adjust($product, $user, 'in', $qty, $reason);
        $product->refresh();
        $product->cost_cents = $costCents;
        $product->save();
    }

    private function recordImport(User $user, Nfe $nfe, NfeImportTally $tally): NfeImport
    {
        return NfeImport::create([
            'store_id' => $user->store_id,
            'user_id' => $user->id,
            'access_key' => $nfe->accessKey,
            'number' => $nfe->number,
            'series' => $nfe->series,
            'issuer_name' => mb_substr($nfe->issuer->name, 0, 200),
            'issuer_document' => $nfe->issuer->document(),
            'total_cents' => $nfe->totals->totalCents,
            'items_count' => $tally->importedCount(),
            'imported_at' => now(),
        ]);
    }

    private function auditImport(User $user, Nfe $nfe, NfeImport $import, NfeImportTally $tally, ?string $ip): void
    {
        $this->audit->log($user->store, $user, 'nfe.imported', 'nfe_import', $import->id, [
            'access_key' => $nfe->accessKey,
            'number' => $nfe->number,
            'series' => $nfe->series,
            'issuer' => $nfe->issuer->name,
            'total_cents' => $nfe->totals->totalCents,
            'items_created' => $tally->created,
            'items_updated' => $tally->updated,
            'items_ignored' => $tally->ignored,
        ], $ip);
    }
}
