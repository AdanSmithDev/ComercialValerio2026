<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** RF-027–029, RF-039 / BR-019–024 and BR-050. */
    public function up(): void
    {
        $utcNow = DB::raw(match (DB::getDriverName()) {
            'pgsql' => "(CURRENT_TIMESTAMP AT TIME ZONE 'UTC')",
            'sqlsrv' => 'SYSUTCDATETIME()',
            default => 'CURRENT_TIMESTAMP',
        });

        Schema::create('inventory_movements', static function (Blueprint $table) use ($utcNow): void {
            $table->id();
            $table->foreignId('product_id');
            $table->string('product_type', 20);
            $table->foreignId('product_size_id')->nullable();
            $table->foreignId('product_presentation_id')->nullable();
            $table->foreignId('user_id')->constrained()->noActionOnDelete();
            $table->foreignId('transaction_id')->nullable()->constrained()->noActionOnDelete();
            $table->enum('type', ['Entry', 'Exit', 'Adjustment', 'Cancellation']);
            $table->unsignedInteger('quantity');
            $table->decimal('base_quantity', 15, 4);
            $table->decimal('presentation_quantity', 15, 4)->nullable();
            $table->string('unit', 32);
            $table->string('variant_label', 60)->nullable();
            $table->string('reason', 500)->nullable();
            $table->timestamp('created_at')->default($utcNow);

            $table->foreign(['product_id', 'product_type'], 'movements_product_type_fk')
                ->references(['id', 'type'])->on('products')->noActionOnDelete();
            $table->foreign(['product_id', 'product_size_id'], 'movements_product_size_fk')
                ->references(['product_id', 'id'])->on('product_sizes')->noActionOnDelete();
            $table->foreign(['product_id', 'product_presentation_id'], 'movements_product_presentation_fk')
                ->references(['product_id', 'id'])->on('product_presentations')->noActionOnDelete();

            $table->index(['created_at', 'id']);
            $table->index(['product_id', 'created_at', 'id'], 'movements_product_date_index');
            $table->index(['user_id', 'created_at', 'id'], 'movements_user_date_index');
            $table->index(['transaction_id', 'id']);
            $table->index(['product_id', 'product_size_id'], 'movements_size_reference_index');
            $table->index(['product_id', 'product_presentation_id'], 'movements_presentation_reference_index');
        });

        Schema::create('stock_alerts', static function (Blueprint $table) use ($utcNow): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->noActionOnDelete();
            $table->decimal('stock_base', 15, 4);
            $table->decimal('stock_threshold', 15, 4);
            $table->timestamp('created_at')->default($utcNow);
            $table->timestamp('processed_at')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->noActionOnDelete();
            $table->index(['product_id', 'created_at', 'id']);
            $table->index(['processed_at', 'created_at', 'id']);
            $table->index('processed_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_alerts');
        Schema::dropIfExists('inventory_movements');
    }
};
