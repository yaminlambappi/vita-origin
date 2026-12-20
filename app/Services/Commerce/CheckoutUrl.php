<?php

namespace App\Services\Commerce;

use App\Models\Bundle;
use App\Models\Discount;
use App\Models\Product;

/**
 * Builds Gumroad checkout links. Per Gumroad's documentation, a discount code
 * is appended as a path segment (/l/{permalink}/{CODE}) and ?wanted=true sends
 * the buyer straight to checkout.
 */
class CheckoutUrl
{
    public static function for(Product|Bundle $item, ?Discount $discount = null): ?string
    {
        if (blank($item->gumroad_url)) {
            return null;
        }

        $parts = parse_url(trim($item->gumroad_url));
        if (! $parts || empty($parts['host']) || ($parts['scheme'] ?? '') !== 'https') {
            return null;
        }

        $path = rtrim($parts['path'] ?? '', '/');
        if ($discount) {
            $path .= '/' . rawurlencode($discount->code);
        }

        parse_str($parts['query'] ?? '', $query);
        $query['wanted'] = 'true';

        return "https://{$parts['host']}{$path}?" . http_build_query($query);
    }

    /**
     * Gumroad permalink (last path segment of the product URL), used to match pings.
     */
    public static function permalink(?string $gumroadUrl): ?string
    {
        $path = trim((string) parse_url((string) $gumroadUrl, PHP_URL_PATH), '/');

        if ($path === '') {
            return null;
        }

        $segments = explode('/', $path);

        return ($segments[0] === 'l' && isset($segments[1])) ? $segments[1] : end($segments);
    }
}
