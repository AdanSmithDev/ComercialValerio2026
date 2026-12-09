<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** RF-005: support chronological pagination and employee and result filters. */
    public function up(): void
    {
        Schema::table('access_logs', static function (Blueprint $table): void {
            $table->index(['created_at', 'id']);
            $table->index(['user_id', 'created_at', 'id']);
            $table->index(['result', 'created_at', 'id']);
            $table->dropIndex(['created_at', 'attempted_username', 'result']);
        });
    }

    public function down(): void
    {
        Schema::table('access_logs', static function (Blueprint $table): void {
            $table->index(['created_at', 'attempted_username', 'result']);
            $table->dropIndex(['result', 'created_at', 'id']);
            $table->dropIndex(['user_id', 'created_at', 'id']);
            $table->dropIndex(['created_at', 'id']);
        });
    }
};
