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
        Schema::create('transaction_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('transaction_id')->unique()->constrained()->noActionOnDelete();
            $table->string('type', 16)->default('Receipt');
            $this->addGenerationColumns($table);
        });

        Schema::create('purchase_order_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('purchase_order_id')->unique()->constrained()->noActionOnDelete();
            $this->addGenerationColumns($table);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_order_documents');
        Schema::dropIfExists('transaction_documents');
    }

    private function addGenerationColumns(Blueprint $table): void
    {
        $table->string('status', 16)->default('Pending');
        $table->string('disk', 32)->nullable();
        $table->string('path')->nullable();
        $table->char('sha256', 64)->nullable();
        $table->unsignedBigInteger('bytes')->nullable();
        $table->timestamp('generated_at')->nullable();
        $table->timestamps();
        $table->index(['status', 'id']);
    }
};
