<?php

namespace App\Http\Controllers;

use App\Domain\Cash\CashRegisterService;
use App\Domain\Exceptions\DomainException;
use App\Domain\Support\Money;
use App\Models\CashRegister;
use App\Models\SalePayment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CashRegisterController extends Controller
{
    public function __construct(private readonly CashRegisterService $cash) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $store = $user->store;
        $active = $this->cash->activeForStore($store);
        $summary = $active ? $this->cash->summarize($active) : null;
        $movements = $active ? $active->movements()->with('user')->latest('created_at')->get() : collect();

        $history = $store->cashRegisters()
            ->where('status', CashRegister::STATUS_CLOSED)
            ->with(['openedBy', 'closedBy'])
            ->latest('closed_at')
            ->paginate(12);

        return view('cash.index', [
            'store' => $store,
            'active' => $active,
            'summary' => $summary,
            'movements' => $movements,
            'history' => $history,
            'paymentMethods' => SalePayment::METHODS,
        ]);
    }

    public function open(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate([
            'opening_float' => ['required', 'string', 'max:24'],
            'notes' => ['nullable', 'string', 'max:240'],
        ]);

        try {
            $cents = Money::parseToCents($data['opening_float']);
            $register = $this->cash->open($user->store, $user, $cents, $data['notes'] ?? null, $request->ip());

            return redirect()->route('cash.index')->with('toast', "Caixa #{$register->code} aberto com fundo de ".Money::format($cents).'.');
        } catch (DomainException|\InvalidArgumentException $e) {
            return back()->withErrors(['opening_float' => $e->getMessage()])->withInput();
        }
    }

    public function movement(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $active = $this->cash->activeForStore($user->store);
        if ($active === null) {
            return back()->withErrors(['movement' => 'Não há caixa aberto no momento.']);
        }

        $data = $request->validate([
            'type' => ['required', 'in:withdrawal,supply'],
            'amount' => ['required', 'string', 'max:24'],
            'reason' => ['required', 'string', 'max:200'],
            'destination_or_origin' => ['nullable', 'string', 'max:120'],
        ]);

        try {
            $cents = Money::parseToCents($data['amount']);
            $this->cash->recordMovement(
                $active,
                $user,
                $data['type'],
                $cents,
                $data['reason'],
                $data['destination_or_origin'] ?? null,
                $request->ip(),
            );

            $label = $data['type'] === 'withdrawal' ? 'Sangria' : 'Suprimento';

            return back()->with('toast', "{$label} de ".Money::format($cents).' registrada no caixa.');
        } catch (DomainException|\InvalidArgumentException $e) {
            return back()->withErrors(['movement' => $e->getMessage()])->withInput();
        }
    }

    public function close(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $active = $this->cash->activeForStore($user->store);
        if ($active === null) {
            return back()->withErrors(['close' => 'Não há caixa aberto para fechar.']);
        }

        $data = $request->validate([
            'counted' => ['required', 'array'],
            'counted.*' => ['nullable', 'string', 'max:24'],
            'difference_reason' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $countedCents = [];
            foreach (array_keys(SalePayment::METHODS) as $method) {
                $raw = $data['counted'][$method] ?? '0';
                $countedCents[$method] = Money::parseToCents($raw);
            }

            $closed = $this->cash->close(
                $active,
                $user,
                $countedCents,
                $data['difference_reason'] ?? null,
                $data['notes'] ?? null,
                $request->ip(),
            );

            return redirect()->route('cash.index')
                ->with('toast', "Caixa #{$closed->code} fechado com sucesso. Diferença: ".Money::format((int) $closed->difference_cents).'.');
        } catch (DomainException|\InvalidArgumentException $e) {
            return back()->withErrors(['close' => $e->getMessage()])->withInput();
        }
    }
}
