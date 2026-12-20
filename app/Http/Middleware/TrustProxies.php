<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;

/**
 * Trusts the proxies listed in TRUSTED_PROXIES (e.g. "*" behind GCP load balancer + Cloudflare).
 */
class TrustProxies extends Middleware
{
    protected function proxies()
    {
        $proxies = config('app.trusted_proxies');

        if (! $proxies) {
            return parent::proxies();
        }

        return $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies));
    }
}
