<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('document', 32)->nullable();
            $table->string('city', 64)->default('Rio de Janeiro');
            $table->string('pix_key', 140)->nullable();
            $table->string('pix_merchant_name', 60)->nullable();
            $table->string('receipt_footer', 240)->nullable();
            $table->boolean('mei_enabled')->default(true);
            $table->unsignedBigInteger('mei_annual_limit_cents')->default(8100000);
            $table->boolean('blind_close_enabled')->default(false);
            $table->unsignedBigInteger('cashier_withdrawal_limit_cents')->default(30000);
            $table->unsignedInteger('next_receipt_number')->default(1);
            $table->timestamp('onboarding_completed_at')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('store_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->string('role', 20)->default('owner')->after('email');
            $table->string('pin_hash')->nullable()->after('password');
            $table->text('totp_secret')->nullable()->after('pin_hash');
            $table->timestamp('totp_enabled_at')->nullable()->after('totp_secret');
            $table->boolean('is_active')->default(true)->after('totp_enabled_at');
            $table->index(['store_id', 'role']);
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['store_id', 'name']);
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->string('variant', 80)->nullable();
            $table->string('sku', 40)->nullable();
            $table->string('barcode', 64)->nullable();
            $table->unsignedBigInteger('price_cents');
            $table->unsignedBigInteger('cost_cents')->nullable();
            $table->string('unit', 16)->default('un');
            $table->integer('stock_qty')->default(0);
            $table->integer('min_stock_qty')->default(0);
            $table->boolean('track_stock')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['store_id', 'barcode']);
            $table->index(['store_id', 'sku']);
            $table->index(['store_id', 'is_active']);
        });

        Schema::create('cash_registers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('code');
            $table->foreignId('opened_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 16)->default('open');
            $table->unsignedBigInteger('opening_float_cents')->default(0);
            $table->bigInteger('expected_cash_cents')->nullable();
            $table->bigInteger('counted_cash_cents')->nullable();
            $table->json('expected_by_method')->nullable();
            $table->json('counted_by_method')->nullable();
            $table->bigInteger('difference_cents')->nullable();
            $table->text('difference_reason')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('blind_close')->default(false);
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->unique(['store_id', 'code']);
            $table->index(['store_id', 'status']);
        });

        Schema::create('cash_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cash_register_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('type', 20);
            $table->unsignedBigInteger('amount_cents');
            $table->string('reason', 200);
            $table->string('destination_or_origin', 120)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['cash_register_id', 'type']);
        });

        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cash_register_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('receipt_number');
            $table->string('public_token', 64)->unique();
            $table->string('client_uuid', 64)->nullable();
            $table->string('status', 16)->default('completed');
            $table->unsignedBigInteger('subtotal_cents');
            $table->unsignedBigInteger('discount_cents')->default(0);
            $table->unsignedBigInteger('total_cents');
            $table->unsignedBigInteger('paid_cents');
            $table->unsignedBigInteger('change_cents')->default(0);
            $table->string('customer_name', 120)->nullable();
            $table->string('notes', 240)->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancel_reason', 240)->nullable();
            $table->unsignedInteger('reprint_count')->default(0);
            $table->boolean('synced_from_offline')->default(false);
            $table->boolean('stock_conflict')->default(false);
            $table->timestamp('sold_at');
            $table->timestamps();
            $table->unique(['store_id', 'receipt_number']);
            $table->unique(['store_id', 'client_uuid']);
            $table->index(['store_id', 'sold_at']);
            $table->index(['cash_register_id', 'status']);
        });

        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name', 120);
            $table->string('product_variant', 80)->nullable();
            $table->unsignedBigInteger('unit_price_cents');
            $table->unsignedInteger('qty');
            $table->unsignedBigInteger('total_cents');
            $table->timestamps();
        });

        Schema::create('sale_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->string('method', 24);
            $table->unsignedBigInteger('amount_cents');
            $table->string('provider', 32)->default('manual');
            $table->string('provider_ref', 120)->nullable();
            $table->timestamps();
            $table->index(['sale_id', 'method']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sale_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 24);
            $table->integer('qty_delta');
            $table->integer('balance_after');
            $table->string('reason', 200)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['store_id', 'product_id', 'created_at']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 64);
            $table->string('subject_type', 64)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['store_id', 'action', 'created_at']);
        });

        Schema::create('api_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('prefix', 16);
            $table->string('token_hash', 64)->unique();
            $table->json('scopes');
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->index(['store_id', 'revoked_at']);
        });

        Schema::create('webhooks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('url', 500);
            $table->text('secret');
            $table->json('events');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['store_id', 'is_active']);
        });

        Schema::create('webhook_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('webhook_id')->constrained()->cascadeOnDelete();
            $table->uuid('event_id');
            $table->string('event_name', 64);
            $table->json('payload');
            $table->string('status', 20)->default('pending');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->text('response_body')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('next_retry_at')->nullable();
            $table->timestamps();
            $table->unique(['webhook_id', 'event_id']);
            $table->index(['store_id', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_deliveries');
        Schema::dropIfExists('webhooks');
        Schema::dropIfExists('api_tokens');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('sale_payments');
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');
        Schema::dropIfExists('cash_movements');
        Schema::dropIfExists('cash_registers');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['store_id', 'role']);
            $table->dropConstrainedForeignId('store_id');
            $table->dropColumn(['role', 'pin_hash', 'totp_secret', 'totp_enabled_at', 'is_active']);
        });

        Schema::dropIfExists('stores');
    }
};
