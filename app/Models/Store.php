<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Store extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'document',
        'city',
        'pix_key',
        'pix_merchant_name',
        'receipt_footer',
        'mei_enabled',
        'mei_annual_limit_cents',
        'blind_close_enabled',
        'cashier_withdrawal_limit_cents',
        'next_receipt_number',
        'onboarding_completed_at',
    ];

    protected function casts(): array
    {
        return [
            'mei_enabled' => 'boolean',
            'blind_close_enabled' => 'boolean',
            'mei_annual_limit_cents' => 'integer',
            'cashier_withdrawal_limit_cents' => 'integer',
            'next_receipt_number' => 'integer',
            'onboarding_completed_at' => 'datetime',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function cashRegisters(): HasMany
    {
        return $this->hasMany(CashRegister::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function apiTokens(): HasMany
    {
        return $this->hasMany(ApiToken::class);
    }

    public function webhooks(): HasMany
    {
        return $this->hasMany(Webhook::class);
    }
}
