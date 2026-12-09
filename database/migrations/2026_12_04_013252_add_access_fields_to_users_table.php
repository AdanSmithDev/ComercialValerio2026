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
        $connection = Schema::getConnection();
        $isSqlServer = $connection->getDriverName() === 'sqlsrv';

        Schema::table('users', function (Blueprint $table) use ($isSqlServer) {
            $username = $table->string('username')->nullable();
            if (! $isSqlServer) {
                $username->unique();
            }

            $table->string('role')->default('Employee');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('failed_attempts')->default(0);
            $table->timestamp('locked_until')->nullable();
            $table->timestamp('last_login_at')->nullable();
        });

        if ($isSqlServer) {
            // Legacy accounts can have a missing username. SQL Server normally indexes NULL as one value.
            $users = $connection->getQueryGrammar()->wrapTable('users');
            $connection->statement("CREATE UNIQUE INDEX users_username_unique ON {$users} (username) WHERE username IS NOT NULL");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn(['username', 'role', 'is_active', 'failed_attempts', 'locked_until', 'last_login_at']);
        });
    }
};
