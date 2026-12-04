<?php

namespace App\Http\Controllers;

use App\Domain\Exceptions\DomainException;
use App\Domain\Stock\StockService;
use App\Domain\Support\Money;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductController extends Controller
{
    public function __construct(private readonly StockService $stock) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $store = $user->store;
        $search = trim((string) $request->query('q', ''));
        $onlyLow = $request->boolean('baixo');

        $query = $store->products()->with('category')->orderBy('name');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('variant', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        if ($onlyLow) {
            $query->where('track_stock', true)->whereColumn('stock_qty', '<=', 'min_stock_qty');
        }

        $lowCount = $store->products()
            ->where('track_stock', true)
            ->where('is_active', true)
            ->whereColumn('stock_qty', '<=', 'min_stock_qty')
            ->count();

        return view('products.index', [
            'products' => $query->paginate(24)->withQueryString(),
            'categories' => $store->categories()->orderBy('sort_order')->orderBy('name')->get(),
            'search' => $search,
            'onlyLow' => $onlyLow,
            'lowCount' => $lowCount,
            'canManage' => Gate::allows('manage-catalog'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-catalog');
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'variant' => ['nullable', 'string', 'max:80'],
            'category_name' => ['nullable', 'string', 'max:80'],
            'sku' => ['nullable', 'string', 'max:40'],
            'barcode' => ['nullable', 'string', 'max:64'],
            'price' => ['required', 'string', 'max:24'],
            'cost' => ['nullable', 'string', 'max:24'],
            'unit' => ['nullable', 'string', 'max:16'],
            'stock_qty' => ['required', 'integer', 'min:0', 'max:1000000'],
            'min_stock_qty' => ['required', 'integer', 'min:0', 'max:1000000'],
            'track_stock' => ['nullable', 'boolean'],
        ]);

        $categoryId = null;
        if (! empty($data['category_name'])) {
            $cat = Category::firstOrCreate(
                ['store_id' => $user->store_id, 'name' => trim($data['category_name'])],
                ['sort_order' => 10],
            );
            $categoryId = $cat->id;
        }

        Product::create([
            'store_id' => $user->store_id,
            'category_id' => $categoryId,
            'name' => trim($data['name']),
            'variant' => $data['variant'] ? trim($data['variant']) : null,
            'sku' => $data['sku'] ? trim($data['sku']) : null,
            'barcode' => $data['barcode'] ? trim($data['barcode']) : null,
            'price_cents' => Money::parseToCents($data['price']),
            'cost_cents' => ! empty($data['cost']) ? Money::parseToCents($data['cost']) : null,
            'unit' => $data['unit'] ? trim($data['unit']) : 'un',
            'stock_qty' => (int) $data['stock_qty'],
            'min_stock_qty' => (int) $data['min_stock_qty'],
            'track_stock' => $request->boolean('track_stock', true),
            'is_active' => true,
        ]);

        return back()->with('toast', 'Produto cadastrado com sucesso.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        Gate::authorize('manage-catalog');
        /** @var User $user */
        $user = $request->user();
        abort_unless($product->store_id === $user->store_id, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'variant' => ['nullable', 'string', 'max:80'],
            'sku' => ['nullable', 'string', 'max:40'],
            'barcode' => ['nullable', 'string', 'max:64'],
            'price' => ['required', 'string', 'max:24'],
            'min_stock_qty' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $product->update([
            'name' => trim($data['name']),
            'variant' => $data['variant'] ? trim($data['variant']) : null,
            'sku' => $data['sku'] ? trim($data['sku']) : null,
            'barcode' => $data['barcode'] ? trim($data['barcode']) : null,
            'price_cents' => Money::parseToCents($data['price']),
            'min_stock_qty' => (int) $data['min_stock_qty'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('toast', 'Produto atualizado.');
    }

    public function adjustStock(Request $request, Product $product): RedirectResponse
    {
        Gate::authorize('manage-catalog');
        /** @var User $user */
        $user = $request->user();
        abort_unless($product->store_id === $user->store_id, 404);

        $data = $request->validate([
            'type' => ['required', 'in:in,out,inventory'],
            'qty' => ['required', 'integer', 'min:0', 'max:1000000'],
            'reason' => ['nullable', 'string', 'max:200'],
        ]);

        try {
            $this->stock->adjust(
                $product,
                $user,
                $data['type'],
                (int) $data['qty'],
                $data['reason'] ?: 'Movimentação manual',
            );

            return back()->with('toast', "Estoque de {$product->displayName()} atualizado.");
        } catch (DomainException $e) {
            return back()->withErrors(['stock' => $e->getMessage()]);
        }
    }

    public function importCsv(Request $request): RedirectResponse
    {
        Gate::authorize('manage-catalog');
        /** @var User $user */
        $user = $request->user();

        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $file = $request->file('csv_file');
        $handle = fopen($file->getRealPath(), 'r');
        if ($handle === false) {
            return back()->withErrors(['csv_file' => 'Não foi possível ler o arquivo CSV.']);
        }

        $imported = 0;
        $header = fgetcsv($handle, 0, ';');
        if ($header !== false && count($header) === 1 && str_contains((string) $header[0], ',')) {
            rewind($handle);
            $delimiter = ',';
            fgetcsv($handle, 0, $delimiter);
        } else {
            $delimiter = ';';
        }

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            if (count($row) < 2 || trim((string) $row[0]) === '') {
                continue;
            }
            $name = trim((string) $row[0]);
            $price = Money::parseToCents((string) ($row[1] ?? '0'));
            $qty = (int) ($row[2] ?? 0);
            $min = (int) ($row[3] ?? 2);
            $barcode = isset($row[4]) && trim((string) $row[4]) !== '' ? trim((string) $row[4]) : null;
            $catName = isset($row[5]) && trim((string) $row[5]) !== '' ? trim((string) $row[5]) : 'Importados';

            $cat = Category::firstOrCreate(['store_id' => $user->store_id, 'name' => $catName], ['sort_order' => 20]);

            Product::create([
                'store_id' => $user->store_id,
                'category_id' => $cat->id,
                'name' => mb_substr($name, 0, 120),
                'barcode' => $barcode,
                'price_cents' => max(0, $price),
                'stock_qty' => max(0, $qty),
                'min_stock_qty' => max(0, $min),
                'track_stock' => true,
                'is_active' => true,
            ]);
            $imported++;
        }

        fclose($handle);

        return back()->with('toast', "{$imported} produto(s) importado(s) do CSV.");
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        $products = $user->store->products()->with('category')->orderBy('name')->get();

        return response()->streamDownload(function () use ($products) {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Nome', 'Variacao', 'Categoria', 'SKU', 'CodigoBarras', 'Preco', 'Estoque', 'Minimo'], ';');
            foreach ($products as $p) {
                fputcsv($out, [
                    $p->name,
                    $p->variant ?? '',
                    $p->category->name ?? '',
                    $p->sku ?? '',
                    $p->barcode ?? '',
                    number_format($p->price_cents / 100, 2, ',', ''),
                    $p->stock_qty,
                    $p->min_stock_qty,
                ], ';');
            }
            fclose($out);
        }, 'produtos-estoque.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
