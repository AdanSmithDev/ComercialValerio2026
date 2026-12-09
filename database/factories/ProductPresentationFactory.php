<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductPresentation;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ProductPresentation> */
class ProductPresentationFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory()->state(['type' => 'Fractional', 'standard_price' => null]),
            'base_quantity' => '0.5000',
            'price' => '3.50',
        ];
    }
}
