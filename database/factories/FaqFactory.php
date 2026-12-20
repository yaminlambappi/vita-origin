<?php

namespace Database\Factories;

use App\Models\Faq;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Faq>
 */
class FaqFactory extends Factory
{
    public function definition(): array
    {
        return ['question' => rtrim($this->faker->sentence(), '.') . '?', 'answer' => $this->faker->paragraph(), 'group' => 'general', 'is_published' => true];
    }
}
