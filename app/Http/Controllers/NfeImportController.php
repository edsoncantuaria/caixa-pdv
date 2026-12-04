<?php

namespace App\Http\Controllers;

use App\Domain\Audit\AuditService;
use App\Domain\Exceptions\DomainException;
use App\Domain\Nfe\Nfe;
use App\Domain\Nfe\NfeItem;
use App\Domain\Nfe\NfeParser;
use App\Domain\Nfe\NfeParty;
use App\Domain\Nfe\NfeTotals;
use App\Domain\Nfe\NfeValidator;
use App\Domain\Stock\StockService;
use App\Domain\Support\Money;
use App\Models\Category;
use App\Models\NfeImport;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class NfeImportController extends Controller
{
    private const SESSION_KEY = 'nfe_preview';

    public function __construct(
        private readonly NfeParser $parser,
        private readonly NfeValidator $validator,
        private readonly StockService $stock,
        private readonly AuditService $audit,
    ) {}

    public function create(): View
    {
        Gate::authorize('manage-catalog');

        return view('nfe.create');
    }

    public function example(): Response
    {
        Gate::authorize('manage-catalog');

        $path = database_path('fixtures/nfe/nfe-exemplo.xml');
        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="nfe-exemplo.xml"',
        ]);
    }

    public function preview(Request $request): RedirectResponse
    {
        Gate::authorize('manage-catalog');

        $request->validate([
            'xml_file' => ['nullable', 'file', 'max:1024'],
            'xml_text' => ['nullable', 'string', 'max:1048576'],
        ]);

        $xml = $this->extractXml($request);
        if ($xml === null) {
            return back()->withErrors(['xml_file' => 'Envie um arquivo XML ou cole o conteúdo da NF-e.'])->withInput();
        }

        try {
            $nfe = $this->parser->parse($xml);
        } catch (DomainException $e) {
            return back()->withErrors(['xml_file' => $e->getMessage()])->withInput();
        }

        /** @var User $user */
        $user = $request->user();
        $report = $this->validator->validate($nfe, $user->store->document);

        $request->session()->put(self::SESSION_KEY, $this->serializeNfe($nfe));

        return redirect()->route('nfe.show')->with('nfe_report', [
            'errors' => $report->errors,
            'warnings' => $report->warnings,
        ]);
    }

    public function show(Request $request): View|RedirectResponse
    {
        Gate::authorize('manage-catalog');
        /** @var User $user */
        $user = $request->user();

        $payload = $request->session()->get(self::SESSION_KEY);
        if (! is_array($payload)) {
            return redirect()->route('nfe.create')->withErrors(['xml_file' => 'Nenhuma NF-e foi carregada. Envie o XML para ver a prévia.']);
        }

        $nfe = $this->hydrateNfe($payload);
        $report = $this->validator->validate($nfe, $user->store->document);

        $alreadyImported = NfeImport::query()
            ->where('store_id', $user->store_id)
            ->where('access_key', $nfe->accessKey)
            ->first();

        $products = $user->store->products()->with('category')->orderBy('name')->get();
        $categories = $user->store->categories()->orderBy('sort_order')->orderBy('name')->get();

        $items = [];
        foreach ($nfe->items as $index => $item) {
            $items[] = [
                'index' => $index,
                'item' => $item,
                'match' => $this->matchProduct($item, $products),
            ];
        }

        $sessionReport = $request->session()->get('nfe_report');

        return view('nfe.preview', [
            'nfe' => $nfe,
            'report' => $sessionReport ?: ['errors' => $report->errors, 'warnings' => $report->warnings],
            'items' => $items,
            'products' => $products,
            'categories' => $categories,
            'alreadyImported' => $alreadyImported,
        ]);
    }

    public function apply(Request $request): RedirectResponse
    {
        Gate::authorize('manage-catalog');
        /** @var User $user */
        $user = $request->user();

        $payload = $request->session()->get(self::SESSION_KEY);
        if (! is_array($payload)) {
            return redirect()->route('nfe.create')->withErrors(['xml_file' => 'A prévia da NF-e expirou. Envie o XML novamente.']);
        }

        $nfe = $this->hydrateNfe($payload);
        $report = $this->validator->validate($nfe, $user->store->document);
        if (! $report->isValid()) {
            return redirect()->route('nfe.show')->withErrors(['nfe' => 'A NF-e tem erros que impedem a importação. Corrija o arquivo e envie novamente.']);
        }

        $existing = NfeImport::query()
            ->where('store_id', $user->store_id)
            ->where('access_key', $nfe->accessKey)
            ->first();
        if ($existing) {
            return redirect()->route('nfe.show')->withErrors([
                'nfe' => "Esta NF-e (chave {$nfe->accessKeyFormatted()}) já foi importada em {$existing->imported_at->format('d/m/Y H:i')}.",
            ]);
        }

        $lines = $request->input('items', []);
        if (! is_array($lines) || $lines === []) {
            return back()->withErrors(['nfe' => 'Nenhum item foi enviado para importação.'])->withInput();
        }

        $products = $user->store->products()->get()->keyBy('id');
        $created = 0;
        $updated = 0;
        $ignored = 0;

        try {
            DB::transaction(function () use ($nfe, $lines, $user, $products, $request, &$created, &$updated, &$ignored) {
                $lockedExisting = NfeImport::query()
                    ->where('store_id', $user->store_id)
                    ->where('access_key', $nfe->accessKey)
                    ->lockForUpdate()
                    ->first();
                if ($lockedExisting) {
                    throw new DomainException("Esta NF-e (chave {$nfe->accessKeyFormatted()}) já foi importada em {$lockedExisting->imported_at->format('d/m/Y H:i')}.");
                }

                foreach ($nfe->items as $index => $item) {
                    $line = is_array($lines[$index] ?? null) ? $lines[$index] : [];
                    $action = (string) ($line['action'] ?? 'ignore');
                    $qty = max(0, (int) ($line['qty'] ?? $item->quantityAsInt()));

                    if ($action === 'ignore' || $qty === 0) {
                        $ignored++;

                        continue;
                    }

                    $costCents = $this->resolveCostCents($line, $item);
                    $reason = $this->movementReason($nfe);

                    if ($action === 'existing') {
                        $productId = (int) ($line['product_id'] ?? 0);
                        /** @var Product|null $product */
                        $product = $products->get($productId);
                        if (! $product || (int) $product->store_id !== (int) $user->store_id) {
                            throw new DomainException("Selecione um produto válido para o item {$item->line}: {$item->name}.");
                        }

                        $this->stock->adjust($product, $user, 'in', $qty, $reason);
                        $product->refresh();
                        $product->cost_cents = $costCents;
                        $product->save();
                        $updated++;

                        continue;
                    }

                    if ($action === 'create') {
                        $sellPriceRaw = (string) ($line['sell_price'] ?? '');
                        if (trim($sellPriceRaw) === '') {
                            throw new DomainException("Informe o preço de venda do novo produto \"{$item->name}\".");
                        }
                        $sellPriceCents = Money::parseToCents($sellPriceRaw);
                        if ($sellPriceCents <= 0) {
                            throw new DomainException("O preço de venda do novo produto \"{$item->name}\" deve ser maior que zero.");
                        }

                        $categoryId = $this->resolveCategoryId($user, $line);

                        $product = Product::create([
                            'store_id' => $user->store_id,
                            'category_id' => $categoryId,
                            'name' => mb_substr(trim($item->name), 0, 120),
                            'variant' => null,
                            'sku' => $item->code !== '' ? mb_substr($item->code, 0, 40) : null,
                            'barcode' => $item->barcode,
                            'price_cents' => $sellPriceCents,
                            'cost_cents' => $costCents,
                            'unit' => mb_substr($this->normalizeUnit($item->unit), 0, 16),
                            'stock_qty' => 0,
                            'min_stock_qty' => 0,
                            'track_stock' => true,
                            'is_active' => true,
                        ]);

                        $this->stock->adjust($product, $user, 'in', $qty, $reason);
                        $product->refresh();
                        $product->cost_cents = $costCents;
                        $product->save();
                        $products->put($product->id, $product);
                        $created++;

                        continue;
                    }

                    $ignored++;
                }

                if (($created + $updated) === 0) {
                    throw new DomainException('Nenhum item foi selecionado para entrada. Escolha ao menos um item para criar ou somar ao estoque.');
                }

                $import = NfeImport::create([
                    'store_id' => $user->store_id,
                    'user_id' => $user->id,
                    'access_key' => $nfe->accessKey,
                    'number' => $nfe->number,
                    'series' => $nfe->series,
                    'issuer_name' => mb_substr($nfe->issuer->name, 0, 200),
                    'issuer_document' => $nfe->issuer->document(),
                    'total_cents' => $nfe->totals->totalCents,
                    'items_count' => $created + $updated,
                    'imported_at' => now(),
                ]);

                $this->audit->log(
                    $user->store,
                    $user,
                    'nfe.imported',
                    'nfe_import',
                    $import->id,
                    [
                        'access_key' => $nfe->accessKey,
                        'number' => $nfe->number,
                        'series' => $nfe->series,
                        'issuer' => $nfe->issuer->name,
                        'total_cents' => $nfe->totals->totalCents,
                        'items_created' => $created,
                        'items_updated' => $updated,
                        'items_ignored' => $ignored,
                    ],
                    $request->ip(),
                );
            });
        } catch (DomainException $e) {
            return back()->withErrors(['nfe' => $e->getMessage()])->withInput();
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['nfe' => $e->getMessage()])->withInput();
        }

        $request->session()->forget(self::SESSION_KEY);

        $parts = [];
        if ($created > 0) {
            $parts[] = $created.' '.($created === 1 ? 'produto criado' : 'produtos criados');
        }
        if ($updated > 0) {
            $parts[] = $updated.' '.($updated === 1 ? 'produto atualizado' : 'produtos atualizados');
        }
        if ($ignored > 0) {
            $parts[] = $ignored.' '.($ignored === 1 ? 'item ignorado' : 'itens ignorados');
        }

        return redirect()->route('nfe.history')->with('toast', 'Entrada por NF-e concluída: '.implode(', ', $parts).'.');
    }

    public function history(Request $request): View
    {
        Gate::authorize('manage-catalog');
        /** @var User $user */
        $user = $request->user();

        $imports = NfeImport::query()
            ->where('store_id', $user->store_id)
            ->with('user')
            ->latest('imported_at')
            ->paginate(20);

        return view('nfe.history', [
            'imports' => $imports,
        ]);
    }

    private function extractXml(Request $request): ?string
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

    /**
     * @return array<string, mixed>
     */
    private function serializeNfe(Nfe $nfe): array
    {
        return [
            'access_key' => $nfe->accessKey,
            'number' => $nfe->number,
            'series' => $nfe->series,
            'model' => $nfe->model,
            'issued_at' => $nfe->issuedAt,
            'nature' => $nfe->nature,
            'protocol' => $nfe->protocol,
            'issuer' => [
                'cnpj' => $nfe->issuer->cnpj,
                'cpf' => $nfe->issuer->cpf,
                'name' => $nfe->issuer->name,
                'trade_name' => $nfe->issuer->tradeName,
                'state_registration' => $nfe->issuer->stateRegistration,
                'address' => $nfe->issuer->address,
            ],
            'recipient' => $nfe->recipient ? [
                'cnpj' => $nfe->recipient->cnpj,
                'cpf' => $nfe->recipient->cpf,
                'name' => $nfe->recipient->name,
                'trade_name' => $nfe->recipient->tradeName,
                'state_registration' => $nfe->recipient->stateRegistration,
                'address' => $nfe->recipient->address,
            ] : null,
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

    /**
     * @param  array<string, mixed>  $data
     */
    private function hydrateNfe(array $data): Nfe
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
            issuer: new NfeParty(
                cnpj: isset($issuer['cnpj']) ? (string) $issuer['cnpj'] : null,
                cpf: isset($issuer['cpf']) ? (string) $issuer['cpf'] : null,
                name: (string) ($issuer['name'] ?? ''),
                tradeName: isset($issuer['trade_name']) ? (string) $issuer['trade_name'] : null,
                stateRegistration: isset($issuer['state_registration']) ? (string) $issuer['state_registration'] : null,
                address: isset($issuer['address']) ? (string) $issuer['address'] : null,
            ),
            recipient: $recipient ? new NfeParty(
                cnpj: isset($recipient['cnpj']) ? (string) $recipient['cnpj'] : null,
                cpf: isset($recipient['cpf']) ? (string) $recipient['cpf'] : null,
                name: (string) ($recipient['name'] ?? ''),
                tradeName: isset($recipient['trade_name']) ? (string) $recipient['trade_name'] : null,
                stateRegistration: isset($recipient['state_registration']) ? (string) $recipient['state_registration'] : null,
                address: isset($recipient['address']) ? (string) $recipient['address'] : null,
            ) : null,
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
    private function matchProduct(NfeItem $item, $products): array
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

    private function normalizeName(string $name): string
    {
        $name = mb_strtolower(trim($name));
        $name = preg_replace('/\s+/u', ' ', $name) ?? $name;

        return $name;
    }

    private function movementReason(Nfe $nfe): string
    {
        $suffix = substr($nfe->accessKey, -8);
        $series = $nfe->series ? " série {$nfe->series}" : '';

        return "NF-e nº {$nfe->number}{$series} (chave …{$suffix})";
    }

    /**
     * @param  array<string, mixed>  $line
     */
    private function resolveCostCents(array $line, NfeItem $item): int
    {
        $raw = $line['cost_price'] ?? null;
        if (is_string($raw) && trim($raw) !== '') {
            return max(0, Money::parseToCents($raw));
        }

        return $item->netUnitCostCents();
    }

    /**
     * @param  array<string, mixed>  $line
     */
    private function resolveCategoryId(User $user, array $line): ?int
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

    private function normalizeUnit(string $unit): string
    {
        $unit = trim($unit);

        return $unit === '' ? 'un' : mb_strtoupper(mb_substr($unit, 0, 16));
    }
}
