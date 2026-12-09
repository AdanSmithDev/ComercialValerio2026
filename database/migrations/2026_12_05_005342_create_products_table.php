<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained()->noActionOnDelete();
            $table->string('name', 120)->unique();
            $table->string('type', 20);
            $table->string('unit', 32);
            $table->text('description')->nullable();
            $table->decimal('standard_price', 12, 2)->nullable();
            $table->decimal('stock_base', 15, 4)->default(0);
            $table->decimal('stock_threshold', 15, 4)->default(0);
            $table->string('status', 24)->default('Active');
            $table->boolean('suspended_by_category')->default(false);
            $table->index(['category_id', 'type', 'status', 'name']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
