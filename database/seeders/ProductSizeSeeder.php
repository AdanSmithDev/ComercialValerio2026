<?php

namespace Database\Seeders;

use App\Models\ProductSize;
use Illuminate\Database\Seeder;

class ProductSizeSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('local', 'testing')) {
            ProductSize::factory()->create();
        }
    }
}
