<?php

namespace App\Services\Gumroad;

/**
 * Verifies Gumroad's optional ping signature:
 *   X-Gumroad-Signature: t=<unix seconds>,v1=<hex HMAC-SHA256 of "t.<raw body>">
 * See https://gumroad.com/ping ("Verifying a ping").
 */
class PingSignature
{
    public const VALID = 'valid';

    public const INVALID = 'invalid';

    public const STALE = 'stale';

    public const ABSENT = 'absent';

    public const NOT_CONFIGURED = 'not_configured';

    public static function verify(?string $header, string $rawBody, ?string $secret, int $tolerance = 300, ?int $now = null): string
    {
        if (blank($header)) {
            return self::ABSENT;
        }

        if (blank($secret)) {
            return self::NOT_CONFIGURED;
        }

        $parts = [];
        foreach (explode(',', $header) as $pair) {
            [$key, $value] = array_pad(explode('=', trim($pair), 2), 2, '');
            $parts[$key] = $value;
        }

        $timestamp = $parts['t'] ?? '';
        $signature = $parts['v1'] ?? '';

        if (! ctype_digit($timestamp) || $signature === '') {
            return self::INVALID;
        }

        if (abs(($now ?? time()) - (int) $timestamp) > $tolerance) {
            return self::STALE;
        }

        $expected = hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);

        return hash_equals($expected, strtolower($signature)) ? self::VALID : self::INVALID;
    }

    public static function sign(string $rawBody, string $secret, ?int $timestamp = null): string
    {
        $timestamp ??= time();

        return 't=' . $timestamp . ',v1=' . hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);
    }
}
