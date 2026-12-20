<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSettingsRequest extends FormRequest
{
    public const GROUPS = ['general', 'homepage', 'seo', 'integrations'];

    public const SOCIAL_NETWORKS = ['x' => 'X (Twitter)', 'github' => 'GitHub', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube', 'instagram' => 'Instagram', 'dribbble' => 'Dribbble'];

    public function authorize(): bool
    {
        return in_array($this->route('group'), self::GROUPS, true);
    }

    protected function prepareForValidation(): void
    {
        $booleans = [
            'general' => ['announcement_enabled'],
            'homepage' => ['show_testimonials', 'show_newsletter'],
            'integrations' => ['newsletter_enabled', 'analytics_require_consent'],
        ][$this->route('group')] ?? [];

        foreach ($booleans as $field) {
            $this->merge([$field => $this->boolean($field)]);
        }

        foreach (['value_props', 'why_items'] as $field) {
            if ($this->has($field)) {
                $this->merge([$field => collect($this->input($field))
                    ->filter(fn ($item) => is_array($item) && filled($item['title'] ?? null))
                    ->map(fn ($item) => ['title' => trim($item['title']), 'body' => trim((string) ($item['body'] ?? ''))])
                    ->values()->all()]);
            }
        }
    }

    public function rules(): array
    {
        $image = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];

        return match ($this->route('group')) {
            'general' => [
                'brand_name' => ['required', 'string', 'max:80'],
                'tagline' => ['required', 'string', 'max:160'],
                'logo' => [...$image, 'dimensions:max_width=2000,max_height=2000'],
                'remove_logo' => ['nullable', 'boolean'],
                'contact_email' => ['nullable', 'email', 'max:190'],
                'support_email' => ['nullable', 'email', 'max:190'],
                'notification_email' => ['nullable', 'email', 'max:190'],
                'phone' => ['nullable', 'string', 'max:40'],
                'whatsapp_number' => ['nullable', 'string', 'max:40'],
                'address' => ['nullable', 'string', 'max:300'],
                'currency' => ['required', Rule::in(['USD'])],
                'tax_note' => ['required', 'string', 'max:300'],
                'social_links' => ['array'],
                'social_links.*' => ['nullable', 'url:https', 'max:300'],
                'support_hours' => ['nullable', 'string', 'max:120'],
                'support_response_time' => ['nullable', 'string', 'max:120'],
                'footer_text' => ['required', 'string', 'max:300'],
                'announcement_enabled' => ['boolean'],
                'announcement_text' => ['nullable', 'string', 'max:200', 'required_if:announcement_enabled,true'],
                'announcement_url' => ['nullable', 'url:https,http', 'max:300'],
            ],
            'homepage' => [
                'hero_eyebrow' => ['required', 'string', 'max:80'],
                'hero_title' => ['required', 'string', 'max:160'],
                'hero_subtitle' => ['required', 'string', 'max:400'],
                'hero_primary_label' => ['required', 'string', 'max:40'],
                'hero_primary_url' => ['nullable', 'string', 'max:300'],
                'hero_secondary_label' => ['required', 'string', 'max:40'],
                'hero_secondary_url' => ['nullable', 'string', 'max:300'],
                'value_props' => ['array', 'max:6'],
                'value_props.*.title' => ['required', 'string', 'max:80'],
                'value_props.*.body' => ['nullable', 'string', 'max:300'],
                'why_title' => ['required', 'string', 'max:80'],
                'why_intro' => ['required', 'string', 'max:400'],
                'why_items' => ['array', 'max:6'],
                'why_items.*.title' => ['required', 'string', 'max:80'],
                'why_items.*.body' => ['nullable', 'string', 'max:300'],
                'quality_title' => ['required', 'string', 'max:80'],
                'quality_body' => ['required', 'string', 'max:400'],
                'support_title' => ['required', 'string', 'max:80'],
                'support_body' => ['required', 'string', 'max:400'],
                'cta_title' => ['required', 'string', 'max:120'],
                'cta_body' => ['required', 'string', 'max:300'],
                'cta_label' => ['required', 'string', 'max:40'],
                'cta_url' => ['nullable', 'string', 'max:300'],
                'show_testimonials' => ['boolean'],
                'show_newsletter' => ['boolean'],
            ],
            'seo' => [
                'default_title' => ['required', 'string', 'max:120'],
                'title_separator' => ['required', 'string', 'max:5'],
                'default_description' => ['required', 'string', 'max:320'],
                'og_image' => [...$image, 'dimensions:min_width=600,min_height=315'],
                'remove_og_image' => ['nullable', 'boolean'],
                'twitter_handle' => ['nullable', 'string', 'max:40', 'regex:/^@?[A-Za-z0-9_]{1,15}$/'],
                'google_site_verification' => ['nullable', 'string', 'max:120', 'regex:/^[A-Za-z0-9_\-]+$/'],
                'bing_site_verification' => ['nullable', 'string', 'max:120', 'regex:/^[A-Za-z0-9_\-]+$/'],
            ],
            'integrations' => [
                'ga4_measurement_id' => ['nullable', 'string', 'max:20', 'regex:/^G-[A-Z0-9]{4,12}$/'],
                'gtm_container_id' => ['nullable', 'string', 'max:20', 'regex:/^GTM-[A-Z0-9]+$/'],
                'plausible_domain' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9.\-]+$/i'],
                'analytics_require_consent' => ['boolean'],
                'newsletter_enabled' => ['boolean'],
                'newsletter_title' => ['required', 'string', 'max:120'],
                'newsletter_body' => ['required', 'string', 'max:300'],
            ],
            default => [],
        };
    }
}
