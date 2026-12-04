<?php

namespace App\Http\Controllers;

use App\Domain\Cash\CashRegisterService;
use App\Domain\Exceptions\DomainException;
use App\Domain\Support\Money;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Rules\CpfOrCnpj;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    public function __construct(private readonly CashRegisterService $cash) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $store = $user->store;
        $productsCount = $store->products()->count();
        $activeRegister = $this->cash->activeForStore($store);

        return view('onboarding.index', [
            'store' => $store,
            'productsCount' => $productsCount,
            'activeRegister' => $activeRegister,
        ]);
    }

    public function saveStore(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:64'],
            'document' => ['nullable', 'string', 'max:18', new CpfOrCnpj],
            'pix_key' => ['nullable', 'string', 'max:140'],
            'mei_enabled' => ['nullable', 'boolean'],
        ]);

        $user->store->update([
            'name' => trim($data['name']),
            'city' => trim($data['city']),
            'document' => $data['document'] ? trim($data['document']) : null,
            'pix_key' => $data['pix_key'] ? trim($data['pix_key']) : null,
            'pix_merchant_name' => trim($data['name']),
            'mei_enabled' => $request->boolean('mei_enabled', true),
        ]);

        return back()->with('toast', 'Dados da loja salvos.');
    }

    public function quickProduct(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'price' => ['required', 'string', 'max:24'],
            'stock_qty' => ['required', 'integer', 'min:0', 'max:100000'],
        ]);

        $cat = Category::firstOrCreate(
            ['store_id' => $user->store_id, 'name' => 'Geral'],
            ['sort_order' => 1],
        );

        Product::create([
            'store_id' => $user->store_id,
            'category_id' => $cat->id,
            'name' => trim($data['name']),
            'price_cents' => Money::parseToCents($data['price']),
            'stock_qty' => (int) $data['stock_qty'],
            'min_stock_qty' => 3,
            'track_stock' => true,
            'is_active' => true,
        ]);

        return back()->with('toast', 'Produto adicionado ao catálogo.');
    }

    public function finish(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate([
            'opening_float' => ['nullable', 'string', 'max:24'],
        ]);

        if ($this->cash->activeForStore($user->store) === null && isset($data['opening_float']) && $data['opening_float'] !== '') {
            try {
                $this->cash->open($user->store, $user, Money::parseToCents($data['opening_float']), 'Abertura inicial', $request->ip());
            } catch (DomainException $e) {
                return back()->withErrors(['opening_float' => $e->getMessage()]);
            }
        }

        $user->store->update(['onboarding_completed_at' => now()]);

        return redirect()->route('pos.index')->with('toast', 'Tudo pronto! Boas vendas.');
    }
}
