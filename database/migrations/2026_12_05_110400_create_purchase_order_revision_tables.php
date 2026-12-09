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
        Schema::create('purchase_orders', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('orders', 'transaction_id')->noActionOnDelete();
            $table->foreignId('customer_id')->constrained()->noActionOnDelete();
            $table->unsignedInteger('version');
            $table->string('customer_name');
            $table->string('customer_document', 8);
            $table->string('order_type', 16);
            $table->string('delivery_address')->nullable();
            $table->boolean('uses_gas_voucher')->default(false);
            $table->text('notes')->nullable();
            $table->decimal('gross_amount', 14, 2);
            $table->decimal('discount_amount', 14, 2)->default(0);
            $table->decimal('charge_amount', 14, 2)->default(0);
            $table->decimal('net_amount', 14, 2);
            $table->timestamp('generated_at');
            $table->unique(['order_id', 'version'], 'purchase_orders_version_unique');
            $table->index('customer_id', 'purchase_orders_customer_idx');
        });

        Schema::create('purchase_order_items', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained()->noActionOnDelete();
            $table->unsignedInteger('line_number');
            $table->string('product_name', 120);
            $table->string('variant_label', 120)->nullable();
            $table->string('unit', 32);
            $table->unsignedInteger('quantity');
            $table->decimal('presentation_quantity', 15, 4)->nullable();
            $table->decimal('base_quantity', 15, 4);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('subtotal', 14, 2);
            $table->unique(['purchase_order_id', 'line_number'], 'purchase_order_items_line_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_order_items');
        Schema::dropIfExists('purchase_orders');
    }
};
