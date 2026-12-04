<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashMovement extends Model
{
    public const TYPE_WITHDRAWAL = 'withdrawal';

    public const TYPE_SUPPLY = 'supply';

    public $timestamps = false;

    protected $fillable = [
        'store_id',
        'cash_register_id',
        'user_id',
        'type',
        'amount_cents',
        'reason',
        'destination_or_origin',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function cashRegister(): BelongsTo
    {
        return $this->belongsTo(CashRegister::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
