<?php

namespace App\Services\Commerce;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Decides which products a customer may access: products bought directly or
 * through a bundle, on orders that are paid (or only partially refunded) and
 * whose access has not been revoked.
 */
class EntitlementService
{
    /**
     * @return array<int>
     */
    public function productIdsFor(Customer $customer): array
    {
        if ($customer->isBlocked()) {
            return [];
        }

        $orderIds = Order::query()->where('customer_id', $customer->id)->grantingAccess()->pluck('id');

        if ($orderIds->isEmpty()) {
            return [];
        }

        $items = OrderItem::query()->whereIn('order_id', $orderIds)->get(['product_id', 'bundle_id']);
        $bundleIds = $items->pluck('bundle_id')->filter()->unique();

        $viaBundles = $bundleIds->isEmpty()
            ? collect()
            : DB::table('bundle_product')->whereIn('bundle_id', $bundleIds)->pluck('product_id');

        return $items->pluck('product_id')->filter()->merge($viaBundles)->unique()->map(fn ($id) => (int) $id)->values()->all();
    }

    public function canAccess(Customer $customer, Product|int $product): bool
    {
        $productId = $product instanceof Product ? $product->id : $product;

        return in_array($productId, $this->productIdsFor($customer), true);
    }

    /**
     * Customers currently entitled to the given product.
     */
    public function customersEntitledTo(Product $product): Builder
    {
        $bundleIds = DB::table('bundle_product')->where('product_id', $product->id)->pluck('bundle_id');

        return Customer::query()
            ->where('status', Customer::STATUS_ACTIVE)
            ->whereHas('orders', function (Builder $orders) use ($product, $bundleIds) {
                (Order::grantingAccessConstraint())($orders)->whereHas('items', function (Builder $items) use ($product, $bundleIds) {
                    $items->where('product_id', $product->id)
                        ->when($bundleIds->isNotEmpty(), fn (Builder $q) => $q->orWhereIn('bundle_id', $bundleIds));
                });
            });
    }
}
