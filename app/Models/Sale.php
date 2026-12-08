<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    use HasFactory;

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_PARTIAL = 'partial';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_WRITTEN_OFF = 'written_off';

    /** Status que contam como venda realizada (histórico, caixa e relatórios). */
    public const SOLD_STATUSES = [self::STATUS_COMPLETED, self::STATUS_PARTIAL, self::STATUS_WRITTEN_OFF];

    protected $fillable = [
        'store_id',
        'cash_register_id',
        'user_id',
        'receipt_number',
        'public_token',
        'client_uuid',
        'status',
        'subtotal_cents',
        'discount_cents',
        'total_cents',
        'paid_cents',
        'balance_cents',
        'written_off_cents',
        'written_off_at',
        'written_off_by',
        'write_off_reason',
        'change_cents',
        'customer_name',
        'notes',
        'cancelled_at',
        'cancelled_by',
        'cancel_reason',
        'reprint_count',
        'synced_from_offline',
        'stock_conflict',
        'sold_at',
    ];

    protected function casts(): array
    {
        return [
            'receipt_number' => 'integer',
            'subtotal_cents' => 'integer',
            'discount_cents' => 'integer',
            'total_cents' => 'integer',
            'paid_cents' => 'integer',
            'balance_cents' => 'integer',
            'written_off_cents' => 'integer',
            'written_off_at' => 'datetime',
            'change_cents' => 'integer',
            'reprint_count' => 'integer',
            'synced_from_offline' => 'boolean',
            'stock_conflict' => 'boolean',
            'cancelled_at' => 'datetime',
            'sold_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Store, $this> */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /** @return BelongsTo<CashRegister, $this> */
    public function cashRegister(): BelongsTo
    {
        return $this->belongsTo(CashRegister::class);
    }

    /** @return BelongsTo<User, $this> */
    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /** @return HasMany<SaleItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    /** @return HasMany<SalePayment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(SalePayment::class);
    }

    /** @return HasMany<SaleInstallment, $this> */
    public function installments(): HasMany
    {
        return $this->hasMany(SaleInstallment::class)->orderBy('number');
    }

    /** @return HasMany<SaleInstallment, $this> */
    public function receivables(): HasMany
    {
        return $this->hasMany(SaleInstallment::class)
            ->where('kind', SaleInstallment::KIND_RECEIVABLE)
            ->orderBy('number');
    }

    public function formattedCode(): string
    {
        return 'R-'.str_pad((string) $this->receipt_number, 6, '0', STR_PAD_LEFT);
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function isPartial(): bool
    {
        return $this->status === self::STATUS_PARTIAL;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isWrittenOff(): bool
    {
        return $this->status === self::STATUS_WRITTEN_OFF;
    }

    /** Perda é a saída para saldo de venda que já não pode ser cancelada. */
    public function canBeWrittenOff(): bool
    {
        return $this->isPartial()
            && $this->receivables->contains('status', SaleInstallment::STATUS_PENDING)
            && ($this->receivables->contains('status', SaleInstallment::STATUS_PAID) || ! $this->cashRegister->isOpen());
    }

    /** @return BelongsTo<User, $this> */
    public function writtenOffBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'written_off_by');
    }

    public function netPaidCents(): int
    {
        return max(0, $this->paid_cents - $this->change_cents);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_CANCELLED => 'Cancelada',
            self::STATUS_PARTIAL => 'Parcial',
            self::STATUS_WRITTEN_OFF => 'Encerrada por perda',
            default => 'Quitada',
        };
    }
}
