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

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** @return HasMany<Category, $this> */
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    /** @return HasMany<Product, $this> */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** @return HasMany<CashRegister, $this> */
    public function cashRegisters(): HasMany
    {
        return $this->hasMany(CashRegister::class);
    }

    /** @return HasMany<Sale, $this> */
    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    /** @return HasMany<AuditLog, $this> */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    /** @return HasMany<ApiToken, $this> */
    public function apiTokens(): HasMany
    {
        return $this->hasMany(ApiToken::class);
    }

    /** @return HasMany<Webhook, $this> */
    public function webhooks(): HasMany
    {
        return $this->hasMany(Webhook::class);
    }

    /** @return HasMany<NfeImport, $this> */
    public function nfeImports(): HasMany
    {
        return $this->hasMany(NfeImport::class);
    }
}
