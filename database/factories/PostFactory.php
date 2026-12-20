<?php

namespace Database\Factories;

use App\Models\Post;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    public function definition(): array
    {
        $title = Str::title($this->faker->unique()->words(4, true));

        return ['title' => $title, 'slug' => Str::slug($title), 'body' => $this->faker->paragraphs(3, true), 'status' => Post::STATUS_PUBLISHED, 'published_at' => now()->subHour()];
    }
}
