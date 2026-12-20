<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class SeoSettings extends Settings
{
    public string $default_title;

    public string $title_separator;

    public string $default_description;

    public ?string $og_image_path;

    public ?string $twitter_handle;

    public ?string $google_site_verification;

    public ?string $bing_site_verification;

    public static function group(): string
    {
        return 'seo';
    }
}
