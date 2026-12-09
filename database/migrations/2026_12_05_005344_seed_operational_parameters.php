<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'LOGIN_MAX_ATTEMPTS' => '3',
            'LOGIN_LOCK_MINUTES' => '5',
            'DELIVERY_FEE' => '0.00',
            'GAS_VOUCHER_DISCOUNT' => '0.00',
            'SPECIAL_ORDER_MIN_YARNS' => '1',
        ] as $key => $value) {
            if (! DB::table('system_parameters')->where('key', $key)->exists()) {
                DB::table('system_parameters')->insert([
                    'key' => $key,
                    'value' => $value,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // Preserve runtime values if this data migration is rolled back independently.
    }
};
