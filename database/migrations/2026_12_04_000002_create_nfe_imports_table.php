<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nfe_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('access_key', 44);
            $table->string('number', 20);
            $table->string('series', 10)->nullable();
            $table->string('issuer_name', 200);
            $table->string('issuer_document', 20)->nullable();
            $table->unsignedBigInteger('total_cents');
            $table->unsignedInteger('items_count');
            $table->timestamp('imported_at');
            $table->timestamps();
            $table->unique(['store_id', 'access_key']);
            $table->index(['store_id', 'imported_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nfe_imports');
    }
};
