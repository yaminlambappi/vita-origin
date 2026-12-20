<?php

namespace Database\Factories;

use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Testimonial>
 */
class TestimonialFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => $this->faker->name(), 'quote' => $this->faker->sentence(14), 'source_url' => 'https://example.com/review', 'is_published' => true];
    }
}
