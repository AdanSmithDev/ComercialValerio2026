<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payment_methods', static function (Blueprint $table): void {
            $table->id();
            $table->string('code', 16)->unique();
            $table->string('name', 48)->unique();
            $table->string('category', 16);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('transaction_payments', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('transaction_id')->constrained()->noActionOnDelete();
            $table->foreignId('payment_method_id')->constrained()->noActionOnDelete();
            $table->decimal('amount', 14, 2);
            $table->unique(['transaction_id', 'payment_method_id'], 'transaction_payments_method_unique');
            $table->index('payment_method_id', 'transaction_payments_method_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transaction_payments');
        Schema::dropIfExists('payment_methods');
    }
};
