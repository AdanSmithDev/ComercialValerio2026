<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** RF-017–024, RF-039 and RF-048 / BR-015–025. */
    public function up(): void
    {
        Schema::table('products', static function (Blueprint $table): void {
            $table->boolean('wholesale_enabled')->default(false);
            $table->unsignedInteger('wholesale_min_quantity')->nullable();
            $table->decimal('wholesale_price', 12, 2)->nullable();
            $table->boolean('for_order')->default(false);
            $table->string('order_type', 20)->nullable();
            $table->boolean('ignore_threshold_until_zero')->default(false);
            $table->unsignedInteger('lock_version')->default(0);
            $table->unique(['id', 'type'], 'products_id_type_unique');
            $table->index(['type', 'status', 'name'], 'products_type_status_name_index');
        });

        Schema::create('product_sizes', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id');
            $table->string('product_type', 20)->default('Clothing');
            $table->string('size', 32);
            $table->unsignedInteger('stock')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('lock_version')->default(0);
            $table->timestamps();

            $table->foreign(['product_id', 'product_type'], 'sizes_product_type_fk')
                ->references(['id', 'type'])->on('products')->noActionOnDelete();
            $table->unique(['product_id', 'size']);
            $table->unique(['product_id', 'id']);
        });

        Schema::create('product_presentations', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id');
            $table->string('product_type', 20)->default('Fractional');
            $table->decimal('base_quantity', 15, 4);
            $table->decimal('price', 12, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign(['product_id', 'product_type'], 'presentations_product_type_fk')
                ->references(['id', 'type'])->on('products')->noActionOnDelete();
            $table->unique(['product_id', 'base_quantity'], 'presentations_product_quantity_unique');
            $table->unique(['product_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_presentations');
        Schema::dropIfExists('product_sizes');

        Schema::table('products', static function (Blueprint $table): void {
            $table->dropIndex('products_type_status_name_index');
            $table->dropUnique('products_id_type_unique');
            $table->dropColumn([
                'wholesale_enabled', 'wholesale_min_quantity', 'wholesale_price', 'for_order',
                'order_type', 'ignore_threshold_until_zero', 'lock_version',
            ]);
        });
    }
};
