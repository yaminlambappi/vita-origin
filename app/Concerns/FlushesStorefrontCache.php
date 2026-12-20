<?php

namespace App\Concerns;

use Illuminate\Support\Facades\Cache;

trait FlushesStorefrontCache
{
    public const STOREFRONT_CACHE_KEYS = ['storefront:sitemap-pages', 'storefront:nav', 'storefront:footer'];

    protected static function bootFlushesStorefrontCache(): void
    {
        $flush = fn () => array_map(fn (string $key) => Cache::forget($key), self::STOREFRONT_CACHE_KEYS);

        static::saved($flush);
        static::deleted($flush);
    }
}
