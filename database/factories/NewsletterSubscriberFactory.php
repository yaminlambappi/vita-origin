<?php

namespace Database\Factories;

use App\Models\NewsletterSubscriber;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NewsletterSubscriber>
 */
class NewsletterSubscriberFactory extends Factory
{
    public function definition(): array
    {
        return ['email' => $this->faker->unique()->safeEmail(), 'status' => NewsletterSubscriber::STATUS_PENDING, 'token' => NewsletterSubscriber::newToken()];
    }
}
