<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /** RF-017 / RF-023. */
    public function up(): void
    {
        Schema::table('products', static function (Blueprint $table): void {
            $table->string('name_key', 450)->nullable();
        });

        DB::table('products')->select('id', 'name')->eachById(static function (stdClass $product): void {
            $name = Str::squish($product->name);
            $key = mb_substr(Str::lower(Str::transliterate($name, '') ?: $name), 0, 450);
            DB::table('products')->where('id', $product->id)->update(['name_key' => $key]);
        });

        if (DB::getDriverName() === 'sqlsrv') {
            DB::statement('CREATE UNIQUE INDEX products_name_key_unique ON products (name_key) WHERE name_key IS NOT NULL');
        } else {
            Schema::table('products', static fn (Blueprint $table) => $table->unique('name_key'));
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlsrv') {
            DB::statement('DROP INDEX products_name_key_unique ON products');
        } else {
            Schema::table('products', static fn (Blueprint $table) => $table->dropUnique('products_name_key_unique'));
        }
        Schema::table('products', static function (Blueprint $table): void {
            $table->dropColumn('name_key');
        });
    }
};
