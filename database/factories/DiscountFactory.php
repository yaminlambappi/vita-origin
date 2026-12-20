<?php

namespace Database\Factories;

use App\Models\Discount;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Discount>
 */
class DiscountFactory extends Factory
{
    public function definition(): array
    {
        return ['code' => Str::upper(Str::random(8)), 'type' => Discount::TYPE_PERCENT, 'value' => 20, 'applies_to_all' => true, 'is_active' => true];
    }
}
