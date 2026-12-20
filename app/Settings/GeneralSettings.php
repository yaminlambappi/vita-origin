<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Brand, contact and support settings. Secrets never belong here; they live in .env.
 */
class GeneralSettings extends Settings
{
    public string $brand_name;

    public string $tagline;

    public ?string $logo_path;

    public ?string $contact_email;

    public ?string $support_email;

    /** Receives order, enquiry and other admin notifications. */
    public ?string $notification_email;

    public ?string $phone;

    public ?string $whatsapp_number;

    public ?string $address;

    public string $currency;

    public string $tax_note;

    /** Network key => profile URL, e.g. ['x' => 'https://x.com/vitaorigin']. */
    public array $social_links;

    public ?string $support_hours;

    public ?string $support_response_time;

    public string $footer_text;

    public bool $announcement_enabled;

    public ?string $announcement_text;

    public ?string $announcement_url;

    public static function group(): string
    {
        return 'general';
    }

    public function notificationAddress(): ?string
    {
        return $this->notification_email ?: ($this->contact_email ?: config('mail.from.address'));
    }

    public function logoUrl(): string
    {
        return $this->logo_path
            ? route('storefront.mark', hash('sha256', $this->logo_path))
            : asset('img/logo.svg');
    }

    public static function faviconUrl(): string
    {
        try {
            return app(self::class)->logoUrl();
        } catch (\Throwable) {
            return asset('img/logo.svg');
        }
    }
}
