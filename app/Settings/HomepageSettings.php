<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class HomepageSettings extends Settings
{
    public string $hero_eyebrow;

    public string $hero_title;

    public string $hero_subtitle;

    public string $hero_primary_label;

    public ?string $hero_primary_url;

    public string $hero_secondary_label;

    public ?string $hero_secondary_url;

    /** Items shaped as [title, body]. */
    public array $value_props;

    public string $why_title;

    public string $why_intro;

    /** Items shaped as [title, body]. */
    public array $why_items;

    public string $quality_title;

    public string $quality_body;

    public string $support_title;

    public string $support_body;

    public string $cta_title;

    public string $cta_body;

    public string $cta_label;

    public ?string $cta_url;

    public bool $show_testimonials;

    public bool $show_newsletter;

    public static function group(): string
    {
        return 'homepage';
    }
}
