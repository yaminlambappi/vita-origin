<?php

namespace Database\Factories;

use App\Models\ProductCollection;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ProductCollection>
 */
class ProductCollectionFactory extends Factory
{
    protected $model = ProductCollection::class;

    public function definition(): array
    {
        $name = Str::title($this->faker->unique()->words(2, true));

        return ['name' => $name, 'slug' => Str::slug($name), 'is_published' => true, 'is_featured' => false];
    }
}
