<?php

namespace Database\Factories;

use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    public function definition(): array
    {
        $title = Str::title($this->faker->unique()->words(3, true));

        return ['title' => $title, 'slug' => Str::slug($title), 'body' => $this->faker->paragraph(), 'is_published' => true];
    }
}
