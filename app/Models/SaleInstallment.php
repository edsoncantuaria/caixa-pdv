<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class SaleInstallment extends Model
{
    public const KIND_CREDIT_CARD = 'credit_card';

    public const KIND_RECEIVABLE = 'receivable';

    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_WRITTEN_OFF = 'written_off';

    protected $fillable = [
        'store_id',
        'sale_id',
        'sale_payment_id',
        'kind',
        'number',
        'total_installments',
        'amount_cents',
        'due_date',
        'status',
        'paid_at',
        'paid_method',
        'paid_by',
        'paid_cash_register_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'total_installments' => 'integer',
            'amount_cents' => 'integer',
            'due_date' => 'date',
            'paid_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Store, $this> */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /** @return BelongsTo<Sale, $this> */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    /** @return BelongsTo<SalePayment, $this> */
    public function salePayment(): BelongsTo
    {
        return $this->belongsTo(SalePayment::class);
    }

    /** @return BelongsTo<User, $this> */
    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    /** @return BelongsTo<CashRegister, $this> */
    public function paidCashRegister(): BelongsTo
    {
        return $this->belongsTo(CashRegister::class, 'paid_cash_register_id');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function isWrittenOff(): bool
    {
        return $this->status === self::STATUS_WRITTEN_OFF;
    }

    public function isOverdue(?Carbon $today = null): bool
    {
        if (! $this->isPending()) {
            return false;
        }

        $reference = ($today ?? now((string) config('pos.timezone')))->startOfDay();

        return Carbon::parse($this->due_date)->startOfDay()->lt($reference);
    }

    public function label(): string
    {
        return "{$this->number}/{$this->total_installments}";
    }

    public function statusLabel(): string
    {
        if ($this->isCancelled()) {
            return 'Cancelada';
        }
        if ($this->isPaid()) {
            return 'Paga';
        }
        if ($this->isWrittenOff()) {
            return 'Perda';
        }
        if ($this->status === self::STATUS_SCHEDULED) {
            return 'Cartão';
        }

        return $this->isOverdue() ? 'Vencida' : 'A vencer';
    }

    public function paidMethodLabel(): ?string
    {
        if ($this->paid_method === null) {
            return null;
        }

        return SalePayment::METHODS[$this->paid_method] ?? $this->paid_method;
    }
}
