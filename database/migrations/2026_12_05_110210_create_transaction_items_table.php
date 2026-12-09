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
        Schema::create('transaction_items', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('transaction_id')->constrained()->noActionOnDelete();
            $table->unsignedInteger('line_number');
            $table->foreignId('product_id');
            $table->foreignId('product_size_id')->nullable();
            $table->foreignId('product_presentation_id')->nullable();
            $table->string('product_name', 120);
            $table->string('product_type', 20);
            $table->string('category_name');
            $table->string('variant_label', 120)->nullable();
            $table->string('unit', 32);
            $table->unsignedInteger('quantity');
            $table->decimal('presentation_quantity', 15, 4)->nullable();
            $table->decimal('base_quantity', 15, 4);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('subtotal', 14, 2);

            $table->unique(['transaction_id', 'line_number'], 'transaction_items_line_unique');
            $table->index(['product_id', 'transaction_id'], 'transaction_items_product_tx_idx');
            $table->index(['category_name', 'transaction_id'], 'transaction_items_category_tx_idx');
            $table->index(['product_id', 'product_size_id'], 'transaction_items_size_idx');
            $table->index(['product_id', 'product_presentation_id'], 'transaction_items_presentation_idx');
            $table->foreign(['product_id', 'product_type'], 'transaction_items_product_type_fk')
                ->references(['id', 'type'])->on('products')->noActionOnDelete();
            $table->foreign(['product_id', 'product_size_id'], 'transaction_items_size_fk')
                ->references(['product_id', 'id'])->on('product_sizes')->noActionOnDelete();
            $table->foreign(['product_id', 'product_presentation_id'], 'transaction_items_presentation_fk')
                ->references(['product_id', 'id'])->on('product_presentations')->noActionOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transaction_items');
    }
};
