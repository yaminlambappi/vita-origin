<?php

namespace App\Services\Commerce;

use App\Models\Bundle;
use App\Models\Discount;
use App\Models\Product;

/**
 * Server-side discount validation. Prices shown to customers are always computed
 * here; nothing submitted by the browser can change them. Gumroad charges the
 * final amount using the matching offer code.
 */
class DiscountService
{
    /**
     * @return array{discount: ?Discount, error: ?string, price_cents: int, original_cents: int}
     */
    public function evaluate(?string $code, Product|Bundle $item): array
    {
        $original = $item instanceof Product ? $item->effectivePriceCents() : $item->price_cents;
        $result = ['discount' => null, 'error' => null, 'price_cents' => $original, 'original_cents' => $original];

        $code = Discount::normalizeCode($code);
        if ($code === '') {
            return $result;
        }

        $discount = Discount::query()->where('code', $code)->first();

        if (! $discount) {
            return ['error' => 'This discount code is not valid.'] + $result;
        }

        if ($reason = $discount->unavailableReason()) {
            return ['error' => $reason] + $result;
        }

        $applies = $item instanceof Product ? $discount->appliesToProduct($item) : $discount->applies_to_all;
        if (! $applies) {
            return ['error' => 'This code does not apply to this product.'] + $result;
        }

        return [
            'discount' => $discount,
            'error' => null,
            'price_cents' => $discount->discountedCents($original),
            'original_cents' => $original,
        ];
    }
}
