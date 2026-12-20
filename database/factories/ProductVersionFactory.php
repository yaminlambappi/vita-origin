<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVersion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductVersion>
 */
class ProductVersionFactory extends Factory
{
    public function definition(): array
    {
        return ['product_id' => Product::factory(), 'version' => $this->faker->unique()->numerify('1.#.#'), 'release_notes' => 'Improvements.', 'released_at' => now()];
    }
}
