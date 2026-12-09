<?php

namespace Database\Seeders;

use App\Models\ProductPresentation;
use Illuminate\Database\Seeder;

class ProductPresentationSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('local', 'testing')) {
            ProductPresentation::factory()->create();
        }
    }
}
