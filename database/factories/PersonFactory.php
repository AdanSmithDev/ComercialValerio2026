<?php

namespace Database\Factories;

use App\Models\Person;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Person>
 */
class PersonFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'first_names' => fake()->firstName(),
            'last_names' => fake()->lastName(),
            'dni' => fake()->unique()->numerify('########'),
            'phone' => fake()->numerify('3#########'),
        ];
    }
}
