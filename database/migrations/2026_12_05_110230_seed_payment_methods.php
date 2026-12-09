<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach ([
            'Cash' => ['name' => 'Efectivo', 'category' => 'Cash'],
            'Yape' => ['name' => 'Yape', 'category' => 'Digital'],
            'Card' => ['name' => 'Tarjeta', 'category' => 'Digital'],
            'Transfer' => ['name' => 'Transferencia', 'category' => 'Digital'],
        ] as $code => $method) {
            if (! DB::table('payment_methods')->where('code', $code)->exists()) {
                DB::table('payment_methods')->insert($method + [
                    'code' => $code,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Preserve referenced or configured methods on a data-only rollback.
    }
};
