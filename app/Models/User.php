<?php

namespace App\Models;

use App\Notifications\ResetPasswordPt;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_OWNER = 'owner';

    public const ROLE_MANAGER = 'manager';

    public const ROLE_CASHIER = 'cashier';

    protected $fillable = [
        'store_id',
        'name',
        'email',
        'role',
        'password',
        'pin_hash',
        'totp_secret',
        'totp_enabled_at',
        'is_active',
    ];

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordPt($token));
    }

    protected $hidden = [
        'password',
        'remember_token',
        'pin_hash',
        'totp_secret',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'totp_secret' => 'encrypted',
            'totp_enabled_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Store, $this> */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function isOwner(): bool
    {
        return $this->role === self::ROLE_OWNER;
    }

    public function isManager(): bool
    {
        return $this->role === self::ROLE_MANAGER;
    }

    public function isManagerOrAbove(): bool
    {
        return in_array($this->role, [self::ROLE_OWNER, self::ROLE_MANAGER], true);
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_OWNER => 'Dono',
            self::ROLE_MANAGER => 'Gerente',
            default => 'Caixa',
        };
    }
}
