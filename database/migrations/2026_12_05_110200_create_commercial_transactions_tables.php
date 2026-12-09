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
        Schema::create('transactions', static function (Blueprint $table): void {
            $table->id();
            $table->string('type', 12);
            $table->string('status', 16);
            $table->foreignId('customer_id')->constrained()->noActionOnDelete();
            $table->foreignId('employee_id')->constrained('users')->noActionOnDelete();
            $table->string('customer_name');
            $table->string('customer_document', 8);
            $table->timestamp('occurred_at');
            $table->timestamp('finalized_at')->nullable();
            $table->decimal('gross_amount', 14, 2);
            $table->decimal('discount_amount', 14, 2)->default(0);
            $table->decimal('charge_amount', 14, 2)->default(0);
            $table->decimal('tax_amount', 14, 2)->default(0);
            $table->decimal('net_amount', 14, 2);
            $table->text('notes')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->noActionOnDelete();
            $table->text('cancellation_reason')->nullable();
            $table->unsignedInteger('lock_version')->default(0);
            $table->timestamps();

            $table->unique(['id', 'type'], 'transactions_id_type_unique');
            $table->index(['type', 'occurred_at', 'id'], 'transactions_type_date_idx');
            $table->index(['status', 'finalized_at', 'id'], 'transactions_status_finalized_idx');
            $table->index(['customer_id', 'occurred_at', 'id'], 'transactions_customer_date_idx');
            $table->index(['employee_id', 'occurred_at', 'id'], 'transactions_employee_date_idx');
            $table->index('cancelled_by', 'transactions_cancelled_by_idx');
        });

        Schema::create('sales', static function (Blueprint $table): void {
            $table->foreignId('transaction_id')->primary();
            $table->string('transaction_type', 12)->default('Sale');
            $table->foreign(['transaction_id', 'transaction_type'], 'sales_transaction_type_fk')
                ->references(['id', 'type'])->on('transactions')->noActionOnDelete();
        });

        Schema::create('orders', static function (Blueprint $table): void {
            $table->foreignId('transaction_id')->primary();
            $table->string('transaction_type', 12)->default('Order');
            $table->string('type', 16);
            $table->string('delivery_address')->nullable();
            $table->boolean('uses_gas_voucher')->default(false);
            $table->foreignId('delivered_by')->nullable()->constrained('users')->noActionOnDelete();
            $table->index(['type', 'transaction_id'], 'orders_type_transaction_idx');
            $table->index('delivered_by', 'orders_delivered_by_idx');
            $table->foreign(['transaction_id', 'transaction_type'], 'orders_transaction_type_fk')
                ->references(['id', 'type'])->on('transactions')->noActionOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
        Schema::dropIfExists('sales');
        Schema::dropIfExists('transactions');
    }
};
