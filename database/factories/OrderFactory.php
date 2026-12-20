<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reference' => 'LL-' . now()->format('ymd') . '-' . Str::upper(Str::random(6)),
            'customer_id' => Customer::factory(),
            'source' => 'gumroad',
            'gumroad_sale_id' => Str::random(16) . '==',
            'product_name' => 'Test product',
            'currency' => 'USD',
            'amount_cents' => 4900,
            'gumroad_fee_cents' => 490,
            'refunded_amount_cents' => 0,
            'status' => Order::STATUS_PAID,
            'is_test' => false,
            'verification' => 'api',
            'purchased_at' => now(),
        ];
    }
}
