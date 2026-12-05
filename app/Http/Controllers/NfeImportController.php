<?php

namespace App\Http\Controllers;

use App\Domain\Audit\AuditService;
use App\Domain\Exceptions\DomainException;
use App\Domain\Nfe\NfeImportMapper;
use App\Domain\Nfe\NfeParser;
use App\Domain\Nfe\NfeValidator;
use App\Domain\Stock\StockService;
use App\Domain\Support\Money;
use App\Http\Requests\PreviewNfeRequest;
use App\Models\NfeImport;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        private readonly NfeImportMapper $mapper,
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

    public function preview(PreviewNfeRequest $request): RedirectResponse
    {
        $xml = $this->mapper->extractXml($request);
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
        $request->session()->put(self::SESSION_KEY, $this->mapper->serializeNfe($nfe));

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

        $nfe = $this->mapper->hydrateNfe($payload);
        $report = $this->validator->validate($nfe, $user->store->document);
        $alreadyImported = NfeImport::query()->where('store_id', $user->store_id)->where('access_key', $nfe->accessKey)->first();
        $products = $user->store->products()->with('category')->orderBy('name')->get();
        $categories = $user->store->categories()->orderBy('sort_order')->orderBy('name')->get();

        $items = [];
        foreach ($nfe->items as $index => $item) {
            $items[] = ['index' => $index, 'item' => $item, 'match' => $this->mapper->matchProduct($item, $products)];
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

        $nfe = $this->mapper->hydrateNfe($payload);
        $report = $this->validator->validate($nfe, $user->store->document);
        if (! $report->isValid()) {
            return redirect()->route('nfe.show')->withErrors(['nfe' => 'A NF-e tem erros que impedem a importação. Corrija o arquivo e envie novamente.']);
        }

        $existing = NfeImport::query()->where('store_id', $user->store_id)->where('access_key', $nfe->accessKey)->first();
        if ($existing) {
            return redirect()->route('nfe.show')->withErrors(['nfe' => "Esta NF-e (chave {$nfe->accessKeyFormatted()}) já foi importada em {$existing->imported_at->format('d/m/Y H:i')}."]);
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
                $lockedExisting = NfeImport::query()->where('store_id', $user->store_id)->where('access_key', $nfe->accessKey)->lockForUpdate()->first();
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

                    $costCents = $this->mapper->resolveCostCents($line, $item);
                    $reason = $this->mapper->movementReason($nfe);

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

                $this->audit->log($user->store, $user, 'nfe.imported', 'nfe_import', $import->id, [
                    'access_key' => $nfe->accessKey,
                    'number' => $nfe->number,
                    'series' => $nfe->series,
                    'issuer' => $nfe->issuer->name,
                    'total_cents' => $nfe->totals->totalCents,
                    'items_created' => $created,
                    'items_updated' => $updated,
                    'items_ignored' => $ignored,
                ], $request->ip());
            });
        } catch (DomainException|\InvalidArgumentException $e) {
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

        return view('nfe.history', [
            'imports' => NfeImport::query()->where('store_id', $user->store_id)->with('user')->latest('imported_at')->paginate(20),
        ]);
    }
}
