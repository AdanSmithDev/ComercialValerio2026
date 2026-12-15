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
        Schema::table('transactions', function (Blueprint $table) {
            $table->uuid('submission_id')->nullable();
            $table->string('submission_hash', 64)->nullable();
            $table->unique(['employee_id', 'submission_id'], 'transactions_employee_submission_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropUnique('transactions_employee_submission_unique');
            $table->dropColumn(['submission_id', 'submission_hash']);
        });
    }
};
