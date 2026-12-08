<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->unsignedBigInteger('balance_cents')->default(0)->after('paid_cents');
            $table->index(['store_id', 'status']);
        });

        Schema::table('sale_payments', function (Blueprint $table) {
            $table->foreignId('cash_register_id')
                ->nullable()
                ->after('sale_id')
                ->constrained('cash_registers')
                ->nullOnDelete();
            $table->unsignedBigInteger('sale_installment_id')->nullable()->after('cash_register_id');
            $table->unsignedTinyInteger('installments')->default(1)->after('amount_cents');
            $table->timestamp('paid_at')->nullable()->after('provider_ref');
            $table->index(['cash_register_id', 'method']);
            $table->index('sale_installment_id');
        });

        Schema::create('sale_installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sale_payment_id')->nullable()->constrained('sale_payments')->nullOnDelete();
            $table->string('kind', 20); // credit_card | receivable
            $table->unsignedTinyInteger('number');
            $table->unsignedTinyInteger('total_installments');
            $table->unsignedBigInteger('amount_cents');
            $table->date('due_date');
            $table->string('status', 20)->default('pending'); // pending | paid | scheduled | cancelled
            $table->timestamp('paid_at')->nullable();
            $table->string('paid_method', 24)->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('paid_cash_register_id')->nullable()->constrained('cash_registers')->nullOnDelete();
            $table->string('notes', 240)->nullable();
            $table->timestamps();

            $table->index(['store_id', 'kind', 'status', 'due_date']);
            $table->index(['sale_id', 'kind', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_installments');

        Schema::table('sale_payments', function (Blueprint $table) {
            $table->dropIndex(['cash_register_id', 'method']);
            $table->dropIndex(['sale_installment_id']);
            $table->dropConstrainedForeignId('cash_register_id');
            $table->dropColumn(['sale_installment_id', 'installments', 'paid_at']);
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->dropIndex(['store_id', 'status']);
            $table->dropColumn('balance_cents');
        });
    }
};
