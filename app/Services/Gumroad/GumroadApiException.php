<?php

namespace App\Services\Gumroad;

use RuntimeException;

/**
 * Transient Gumroad API failure (network error, 5xx, rate limit). Safe to retry.
 */
class GumroadApiException extends RuntimeException {}
