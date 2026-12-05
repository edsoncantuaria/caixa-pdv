<?php

namespace App\Domain\Nfe;

use App\Domain\Support\Money;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;

class NfeImportMapper
{
    public function extractXml(Request $request): ?string
    {
        $file = $request->file('xml_file');
        if ($file instanceof UploadedFile && $file->isValid()) {
            $content = file_get_contents($file->getRealPath());

            return is_string($content) && trim($content) !== '' ? $content : null;
        }

        $text = $request->input('xml_text');
        if (is_string($text) && trim($text) !== '') {
            return $text;
        }

        return null;
    }

    /** @return array<string, mixed> */
    public function serializeNfe(Nfe $nfe): array
    {
        return [
            'access_key' => $nfe->accessKey,
            'number' => $nfe->number,
            'series' => $nfe->series,
            'model' => $nfe->model,
            'issued_at' => $nfe->issuedAt,
            'nature' => $nfe->nature,
            'protocol' => $nfe->protocol,
            'issuer' => $this->serializeParty($nfe->issuer),
            'recipient' => $nfe->recipient ? $this->serializeParty($nfe->recipient) : null,
            'totals' => [
                'products_cents' => $nfe->totals->productsCents,
                'discount_cents' => $nfe->totals->discountCents,
                'freight_cents' => $nfe->totals->freightCents,
                'icms_cents' => $nfe->totals->icmsCents,
                'st_cents' => $nfe->totals->stCents,
                'ipi_cents' => $nfe->totals->ipiCents,
                'total_cents' => $nfe->totals->totalCents,
            ],
            'items' => array_map(fn (NfeItem $i) => [
                'line' => $i->line,
                'code' => $i->code,
                'barcode' => $i->barcode,
                'name' => $i->name,
                'ncm' => $i->ncm,
                'cfop' => $i->cfop,
                'unit' => $i->unit,
                'quantity' => $i->quantity,
                'unit_price_cents' => $i->unitPriceCents,
                'total_cents' => $i->totalCents,
                'discount_cents' => $i->discountCents,
            ], $nfe->items),
        ];
    }

    /** @param array<string, mixed> $data */
    public function hydrateNfe(array $data): Nfe
    {
        $issuer = is_array($data['issuer'] ?? null) ? $data['issuer'] : [];
        $recipient = is_array($data['recipient'] ?? null) ? $data['recipient'] : null;
        $totals = is_array($data['totals'] ?? null) ? $data['totals'] : [];
        $items = is_array($data['items'] ?? null) ? $data['items'] : [];

        return new Nfe(
            accessKey: (string) ($data['access_key'] ?? ''),
            number: (string) ($data['number'] ?? ''),
            series: isset($data['series']) ? (string) $data['series'] : null,
            model: (string) ($data['model'] ?? ''),
            issuedAt: isset($data['issued_at']) ? (string) $data['issued_at'] : null,
            nature: isset($data['nature']) ? (string) $data['nature'] : null,
            protocol: isset($data['protocol']) ? (string) $data['protocol'] : null,
            issuer: $this->hydrateParty($issuer),
            recipient: $recipient ? $this->hydrateParty($recipient) : null,
            items: array_values(array_map(fn ($i) => new NfeItem(
                line: (int) ($i['line'] ?? 0),
                code: (string) ($i['code'] ?? ''),
                barcode: isset($i['barcode']) ? (string) $i['barcode'] : null,
                name: (string) ($i['name'] ?? ''),
                ncm: isset($i['ncm']) ? (string) $i['ncm'] : null,
                cfop: isset($i['cfop']) ? (string) $i['cfop'] : null,
                unit: (string) ($i['unit'] ?? 'UN'),
                quantity: (float) ($i['quantity'] ?? 0),
                unitPriceCents: (int) ($i['unit_price_cents'] ?? 0),
                totalCents: (int) ($i['total_cents'] ?? 0),
                discountCents: (int) ($i['discount_cents'] ?? 0),
            ), $items)),
            totals: new NfeTotals(
                productsCents: (int) ($totals['products_cents'] ?? 0),
                discountCents: (int) ($totals['discount_cents'] ?? 0),
                freightCents: (int) ($totals['freight_cents'] ?? 0),
                icmsCents: (int) ($totals['icms_cents'] ?? 0),
                stCents: (int) ($totals['st_cents'] ?? 0),
                ipiCents: (int) ($totals['ipi_cents'] ?? 0),
                totalCents: (int) ($totals['total_cents'] ?? 0),
            ),
        );
    }

    /**
     * @param  Collection<int, Product>  $products
     * @return array{type: string, product: Product|null, label: string}
     */
    public function matchProduct(NfeItem $item, $products): array
    {
        if ($item->barcode !== null) {
            $byBarcode = $products->first(fn (Product $p) => $p->barcode !== null && $p->barcode === $item->barcode);
            if ($byBarcode) {
                return ['type' => 'barcode', 'product' => $byBarcode, 'label' => 'Código de barras'];
            }
        }

        $code = trim($item->code);
        if ($code !== '') {
            $bySku = $products->first(fn (Product $p) => $p->sku !== null && mb_strtolower(trim($p->sku)) === mb_strtolower($code));
            if ($bySku) {
                return ['type' => 'sku', 'product' => $bySku, 'label' => 'SKU'];
            }
        }

        $normalized = $this->normalizeName($item->name);
        if ($normalized !== '') {
            $byName = $products->first(fn (Product $p) => $this->normalizeName($p->displayName()) === $normalized || $this->normalizeName($p->name) === $normalized);
            if ($byName) {
                return ['type' => 'name', 'product' => $byName, 'label' => 'Nome'];
            }
        }

        return ['type' => 'new', 'product' => null, 'label' => 'Produto novo'];
    }

    public function movementReason(Nfe $nfe): string
    {
        $suffix = substr($nfe->accessKey, -8);
        $series = $nfe->series ? " série {$nfe->series}" : '';

        return "NF-e nº {$nfe->number}{$series} (chave …{$suffix})";
    }

    /** @param array<string, mixed> $line */
    public function resolveCostCents(array $line, NfeItem $item): int
    {
        $raw = $line['cost_price'] ?? null;
        if (is_string($raw) && trim($raw) !== '') {
            return max(0, Money::parseToCents($raw));
        }

        return $item->netUnitCostCents();
    }

    /** @param array<string, mixed> $line */
    public function resolveCategoryId(User $user, array $line): ?int
    {
        $categoryName = trim((string) ($line['category_name'] ?? ''));
        if ($categoryName === '') {
            return null;
        }

        $category = Category::firstOrCreate(
            ['store_id' => $user->store_id, 'name' => mb_substr($categoryName, 0, 80)],
            ['sort_order' => 10],
        );

        return $category->id;
    }

    public function normalizeUnit(string $unit): string
    {
        $unit = trim($unit);

        return $unit === '' ? 'un' : mb_strtoupper(mb_substr($unit, 0, 16));
    }

    /** @return array<string, mixed> */
    private function serializeParty(NfeParty $party): array
    {
        return [
            'cnpj' => $party->cnpj,
            'cpf' => $party->cpf,
            'name' => $party->name,
            'trade_name' => $party->tradeName,
            'state_registration' => $party->stateRegistration,
            'address' => $party->address,
        ];
    }

    /** @param array<string, mixed> $data */
    private function hydrateParty(array $data): NfeParty
    {
        return new NfeParty(
            cnpj: isset($data['cnpj']) ? (string) $data['cnpj'] : null,
            cpf: isset($data['cpf']) ? (string) $data['cpf'] : null,
            name: (string) ($data['name'] ?? ''),
            tradeName: isset($data['trade_name']) ? (string) $data['trade_name'] : null,
            stateRegistration: isset($data['state_registration']) ? (string) $data['state_registration'] : null,
            address: isset($data['address']) ? (string) $data['address'] : null,
        );
    }

    private function normalizeName(string $name): string
    {
        $name = mb_strtolower(trim($name));
        $name = preg_replace('/\s+/u', ' ', $name) ?? $name;

        return $name;
    }
}
