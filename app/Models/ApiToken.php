<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property array<int, string> $scopes
 */
class ApiToken extends Model
{
    public const AVAILABLE_SCOPES = [
        'sales:read',
        'sales:write',
        'catalog:read',
        'catalog:write',
        'cash:read',
        'cash:write',
        'webhooks:manage',
    ];

    protected $fillable = [
        'store_id',
        'user_id',
        'name',
        'prefix',
        'token_hash',
        'scopes',
        'last_used_at',
        'expires_at',
        'revoked_at',
    ];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'scopes' => 'array',
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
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

    public function hasScope(string $scope): bool
    {
        $scopes = $this->scopes;

        return in_array('*', $scopes, true) || in_array($scope, $scopes, true);
    }

    public function isActive(): bool
    {
        if ($this->revoked_at !== null) {
            return false;
        }

        return $this->expires_at === null || Carbon::parse($this->expires_at)->isFuture();
    }
}
