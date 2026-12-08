<?php

namespace App\Models;

use App\Domain\Sales\InstallmentPlan;
use App\Domain\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalePayment extends Model
{
    public const METHOD_CASH = 'cash';

    public const METHOD_PIX = 'pix';

    public const METHOD_DEBIT = 'debit';

    public const METHOD_CREDIT = 'credit';

    public const METHOD_VOUCHER = 'voucher';

    public const METHOD_OTHER = 'other';

    public const METHODS = [
        self::METHOD_CASH => 'Dinheiro',
        self::METHOD_PIX => 'Pix',
        self::METHOD_DEBIT => 'Débito',
        self::METHOD_CREDIT => 'Crédito',
        self::METHOD_VOUCHER => 'Vale',
        self::METHOD_OTHER => 'Outro',
    ];

    protected $fillable = [
        'sale_id',
        'cash_register_id',
        'sale_installment_id',
        'method',
        'amount_cents',
        'installments',
        'provider',
        'provider_ref',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'installments' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Sale, $this> */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    /** @return BelongsTo<CashRegister, $this> */
    public function cashRegister(): BelongsTo
    {
        return $this->belongsTo(CashRegister::class);
    }

    /** @return BelongsTo<SaleInstallment, $this> */
    public function installment(): BelongsTo
    {
        return $this->belongsTo(SaleInstallment::class, 'sale_installment_id');
    }

    public function methodLabel(): string
    {
        return self::METHODS[$this->method] ?? $this->method;
    }

    public function displayLabel(): string
    {
        if ($this->method === self::METHOD_CREDIT && $this->installments > 1 && $this->amount_cents > 0) {
            $parts = InstallmentPlan::split($this->amount_cents, $this->installments);
            $first = $parts[0];
            $regular = $parts[count($parts) - 1];
            if ($first === $regular) {
                return "Crédito {$this->installments}x de ".Money::format($regular);
            }

            return "Crédito {$this->installments}x de ".Money::format($regular).' (1ª '.Money::format($first).')';
        }

        return $this->methodLabel();
    }
}
