<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Public integration identifiers only. API tokens and secrets are read from .env.
 */
class IntegrationSettings extends Settings
{
    public ?string $ga4_measurement_id;

    public ?string $gtm_container_id;

    public ?string $plausible_domain;

    /** When true, analytics storage stays denied until a CMP grants consent. */
    public bool $analytics_require_consent;

    public bool $newsletter_enabled;

    public string $newsletter_title;

    public string $newsletter_body;

    public static function group(): string
    {
        return 'integrations';
    }
}
