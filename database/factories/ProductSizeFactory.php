<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductSize;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ProductSize> */
class ProductSizeFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory()->state(['type' => 'Clothing', 'stock_base' => 0]),
            'size' => 'M',
            'stock' => 0,
        ];
    }
}
