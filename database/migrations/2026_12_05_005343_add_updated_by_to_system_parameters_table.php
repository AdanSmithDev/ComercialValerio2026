<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('system_parameters', static function (Blueprint $table): void {
            $table->foreignId('updated_by')->nullable()->constrained('users')->noActionOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('system_parameters', static function (Blueprint $table): void {
            $table->dropConstrainedForeignId('updated_by');
        });
    }
};
