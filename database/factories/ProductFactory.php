<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = Str::title($this->faker->unique()->words(3, true));

        return [
            'name' => $name,
            'slug' => Str::slug($name) . '-' . Str::lower(Str::random(4)),
            'tagline' => $this->faker->sentence(8),
            'short_description' => $this->faker->sentence(16),
            'description' => "## Overview\n\n" . $this->faker->paragraph(),
            'status' => Product::STATUS_DRAFT,
            'price_cents' => 4900,
            'features' => ['First feature', 'Second feature'],
            'deliverables' => ['Source files'],
            'faqs' => [],
        ];
    }

    public function published(): static
    {
        return $this->state(fn () => [
            'status' => Product::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
            'gumroad_url' => 'https://vita-origin.gumroad.com/l/' . Str::lower(Str::random(8)),
            'gumroad_product_id' => Str::random(12) . '==',
        ]);
    }
}
