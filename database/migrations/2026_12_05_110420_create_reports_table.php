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
        Schema::create('reports', static function (Blueprint $table): void {
            $table->id();
            $table->string('type', 16);
            $table->string('status', 16)->default('Pending');
            $table->foreignId('user_id')->constrained()->noActionOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->json('filters');
            $table->string('disk', 32)->nullable();
            $table->string('path')->nullable();
            $table->char('sha256', 64)->nullable();
            $table->unsignedBigInteger('bytes')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'id'], 'reports_status_idx');
            $table->index(['user_id', 'created_at', 'id'], 'reports_user_date_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
