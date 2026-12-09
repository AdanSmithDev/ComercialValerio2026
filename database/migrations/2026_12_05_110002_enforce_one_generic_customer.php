<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** BR-030: the generic customer is unique among customers. */
    public function up(): void
    {
        $connection = Schema::getConnection();
        $indexDefinition = match ($connection->getDriverName()) {
            'pgsql' => '(is_generic) WHERE is_generic',
            'sqlsrv' => '(is_generic) WHERE is_generic = 1',
            'sqlite' => '((1)) WHERE is_generic <> 0',
            default => null,
        };

        if ($indexDefinition !== null) {
            $customers = $connection->getQueryGrammar()->wrapTable('customers');
            $connection->statement("CREATE UNIQUE INDEX customers_one_generic_unique ON {$customers} {$indexDefinition}");
        }
    }

    public function down(): void
    {
        if (in_array(Schema::getConnection()->getDriverName(), ['pgsql', 'sqlsrv', 'sqlite'], true)) {
            Schema::table('customers', static function (Blueprint $table): void {
                $table->dropIndex('customers_one_generic_unique');
            });
        }
    }
};
