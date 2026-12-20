<?php

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Services\Content\StorefrontContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class)->in('Feature');
uses(TestCase::class)->in('Unit');

function seedPublishedStorefront(bool $replace = true): void
{
    $path = database_path('content/vita-origin.content.json');
    if (! is_file($path)) {
        $path = database_path('content/vita-origin.content.json');
    }
    app(StorefrontContent::class)->run(['force' => $replace, 'path' => $path]);
}

function seedEmptyStorefront(): void
{
    app(StorefrontContent::class)->run(['path' => base_path('tests/Fixtures/empty-storefront.json')]);
}

/**
 * A superuser (bypasses role permissions), loaded fresh so every column is present.
 */
function superAdmin(): User
{
    return User::factory()->superuser()->create()->fresh();
}

/**
 * A staff user with the given role and no extra permissions, plus that role for the session.
 *
 * @return array{0: User, 1: Role}
 */
function staffWithRole(string $slug = 'user'): array
{
    $role = Role::firstOrCreate(['slug' => $slug], ['title' => ucfirst($slug), 'is_active' => 1]);
    $user = User::factory()->create(['primary_role_id' => $role->id]);
    $user->roles()->attach($role->id, ['is_primary' => 1]);

    return [$user->fresh(), $role];
}

/**
 * A customer who owns the product through a paid order.
 */
function customerOwning(Product $product, array $orderAttributes = []): Customer
{
    $customer = Customer::factory()->create();
    $order = Order::factory()->create(['customer_id' => $customer->id, 'product_name' => $product->name] + $orderAttributes);
    $order->items()->create(['product_id' => $product->id, 'name' => $product->name, 'unit_price_cents' => $product->price_cents]);

    return $customer->fresh();
}

/**
 * Form-encoded Gumroad ping payload.
 */
function gumroadPayload(array $overrides = []): array
{
    return array_merge([
        'sale_id' => 'sale_' . \Illuminate\Support\Str::random(10),
        'sale_timestamp' => now()->toIso8601String(),
        'order_number' => '123456',
        'seller_id' => 'seller123',
        'product_id' => 'gr_product_1==',
        'product_permalink' => 'solo-ops',
        'product_name' => 'Solopreneur Operations Template',
        'email' => 'buyer@example.com',
        'full_name' => 'Ada Buyer',
        'price' => '4900',
        'gumroad_fee' => '490',
        'currency' => 'usd',
        'quantity' => '1',
        'refunded' => 'false',
        'test' => 'false',
        'resource_name' => 'sale',
    ], $overrides);
}
