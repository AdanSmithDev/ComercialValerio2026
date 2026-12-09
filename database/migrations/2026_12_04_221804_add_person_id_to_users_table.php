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
            $personId = $table->foreignId('person_id')->nullable();
            if (! $isSqlServer) {
                $personId->unique();
            }

            $personId->constrained()->noActionOnDelete();
        });

        if ($isSqlServer) {
            // Legacy accounts and the bootstrap administrator may not yet have a person.
            $users = $connection->getQueryGrammar()->wrapTable('users');
            $connection->statement("CREATE UNIQUE INDEX users_person_id_unique ON {$users} (person_id) WHERE person_id IS NOT NULL");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['person_id']);
            $table->dropConstrainedForeignId('person_id');
        });
    }
};
