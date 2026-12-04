<?php

namespace App\Listeners;

use App\Domain\Webhooks\WebhookDispatcher;
use App\Events\CashRegisterClosed;
use App\Events\LowStockDetected;
use App\Events\SaleCancelled;
use App\Events\SaleCreated;
use App\Mail\CashRegisterClosedMail;
use App\Models\User;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

class DomainEventSubscriber
{
    public function __construct(private readonly WebhookDispatcher $webhooks) {}

    public function onSaleCreated(SaleCreated $event): void
    {
        $sale = $event->sale->loadMissing(['items', 'payments']);
        $this->webhooks->emit($sale->store_id, 'sale.created', [
            'sale_id' => $sale->id,
            'receipt_number' => $sale->receipt_number,
            'code' => $sale->formattedCode(),
            'total_cents' => $sale->total_cents,
            'discount_cents' => $sale->discount_cents,
            'change_cents' => $sale->change_cents,
            'sold_at' => Carbon::parse($sale->sold_at)->toIso8601String(),
            'items_count' => $sale->items->count(),
            'payments' => $sale->payments->map(fn ($p) => [
                'method' => $p->method,
                'amount_cents' => $p->amount_cents,
            ])->all(),
        ]);
    }

    public function onSaleCancelled(SaleCancelled $event): void
    {
        $sale = $event->sale;
        $this->webhooks->emit($sale->store_id, 'sale.cancelled', [
            'sale_id' => $sale->id,
            'receipt_number' => $sale->receipt_number,
            'code' => $sale->formattedCode(),
            'total_cents' => $sale->total_cents,
            'cancel_reason' => $sale->cancel_reason,
            'cancelled_at' => $sale->cancelled_at ? Carbon::parse($sale->cancelled_at)->toIso8601String() : null,
        ]);
    }

    public function onCashClosed(CashRegisterClosed $event): void
    {
        $register = $event->cashRegister;
        $this->webhooks->emit($register->store_id, 'cash.closed', [
            'cash_register_id' => $register->id,
            'code' => $register->code,
            'expected_cash_cents' => $register->expected_cash_cents,
            'counted_cash_cents' => $register->counted_cash_cents,
            'difference_cents' => $register->difference_cents,
            'difference_reason' => $register->difference_reason,
            'closed_at' => $register->closed_at ? Carbon::parse($register->closed_at)->toIso8601String() : null,
        ]);

        $owners = User::query()
            ->where('store_id', $register->store_id)
            ->where('role', User::ROLE_OWNER)
            ->where('is_active', true)
            ->get();

        foreach ($owners as $owner) {
            Mail::to($owner->email)->queue(new CashRegisterClosedMail($register));
        }
    }

    public function onLowStock(LowStockDetected $event): void
    {
        $product = $event->product;
        $this->webhooks->emit($product->store_id, 'stock.low', [
            'product_id' => $product->id,
            'name' => $product->displayName(),
            'sku' => $product->sku,
            'stock_qty' => $product->stock_qty,
            'min_stock_qty' => $product->min_stock_qty,
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function subscribe(Dispatcher $events): array
    {
        return [
            SaleCreated::class => 'onSaleCreated',
            SaleCancelled::class => 'onSaleCancelled',
            CashRegisterClosed::class => 'onCashClosed',
            LowStockDetected::class => 'onLowStock',
        ];
    }
}
