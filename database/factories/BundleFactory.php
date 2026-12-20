<?php

namespace Database\Factories;

use App\Models\Bundle;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Bundle>
 */
class BundleFactory extends Factory
{
    public function definition(): array
    {
        $name = Str::title($this->faker->unique()->words(2, true)) . ' Bundle';

        return ['name' => $name, 'slug' => Str::slug($name), 'price_cents' => 7900, 'status' => Bundle::STATUS_DRAFT];
    }

    public function published(): static
    {
        return $this->state(fn () => [
            'status' => Bundle::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
            'gumroad_url' => 'https://vita-origin.gumroad.com/l/' . Str::lower(Str::random(8)),
            'gumroad_product_id' => Str::random(12) . '==',
        ]);
    }
}
