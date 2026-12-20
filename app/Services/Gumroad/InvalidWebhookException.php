<?php

namespace App\Services\Gumroad;

use RuntimeException;

/**
 * The webhook can never be processed successfully (bad payload, unknown sale,
 * wrong seller). Not retried.
 */
class InvalidWebhookException extends RuntimeException {}
