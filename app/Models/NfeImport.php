<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $store_id
 * @property int $user_id
 * @property string $access_key
 * @property string $number
 * @property string|null $series
 * @property string $issuer_name
 * @property string|null $issuer_document
 * @property int $total_cents
 * @property int $items_count
 * @property Carbon $imported_at
 */
class NfeImport extends Model
{
    protected $fillable = [
        'store_id',
        'user_id',
        'access_key',
        'number',
        'series',
        'issuer_name',
        'issuer_document',
        'total_cents',
        'items_count',
        'imported_at',
    ];

    protected function casts(): array
    {
        return [
            'total_cents' => 'integer',
            'items_count' => 'integer',
            'imported_at' => 'datetime',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
