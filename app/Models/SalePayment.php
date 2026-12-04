<?php

namespace App\Models;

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
        'method',
        'amount_cents',
        'provider',
        'provider_ref',
    ];

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function methodLabel(): string
    {
        return self::METHODS[$this->method] ?? $this->method;
    }
}
