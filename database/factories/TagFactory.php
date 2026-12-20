<?php

namespace Database\Factories;

use App\Models\Tag;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Tag>
 */
class TagFactory extends Factory
{
    public function definition(): array
    {
        $name = $this->faker->unique()->word() . '-' . Str::lower(Str::random(3));

        return ['name' => $name, 'slug' => Str::slug($name)];
    }
}
