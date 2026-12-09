<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'name' => fake()->unique()->words(3, true),
            'type' => 'Fixed',
            'unit' => 'unidad',
            'standard_price' => '5.00',
            'stock_base' => '10',
            'stock_threshold' => '2',
        ];
    }
}
