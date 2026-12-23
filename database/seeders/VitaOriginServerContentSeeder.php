<?php

namespace Database\Seeders;

use App\Models\ContentVersion;
use App\Models\Faq;
use App\Models\Page;
use App\Models\StudioSetting;
use App\Settings\GeneralSettings;
use App\Settings\HomepageSettings;
use App\Settings\IntegrationSettings;
use App\Settings\SeoSettings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\LaravelSettings\Settings;

/**
 * Complete, idempotent server content seeder capturing all local Vita-Origin
 * settings, homepage/studio copy, navigation sections, beverage categories,
 * full 9-product catalogue, FAQs, legal/company pages, and operational master data.
 *
 * Usage on server:
 *   php artisan db:seed --class=Database\\Seeders\\VitaOriginServerContentSeeder --force
 */
class VitaOriginServerContentSeeder extends Seeder
{
    public const VERSION = 'vita-origin-local-v2';

    public const MANAGED = 'seeder';

    public function run(): void
    {
        DB::transaction(function (): void {
            $this->seedSettings();
            $this->seedStudioSettings();
            $this->seedFaqs();
            $this->seedPages();
        });

        // Seed full 9-SKU beverage catalog across Water, Electrolyte, and Fruit Juice families.
        $this->call(VitaOriginCatalogSeeder::class);

        // Seed operational roles and master data fixtures.
        $this->call(OperationsDemoSeeder::class);
        $this->call(OperationsRolesSeeder::class);

        $this->syncContentVersion();
        $this->flushStorefrontCaches();

        $this->command?->info('VitaOriginServerContentSeeder: all local content, settings, catalog, pages, FAQs, and roles synced.');
    }

    private function seedSettings(): void
    {
        $general = app(GeneralSettings::class);
        $existingLogo = $general->logo_path;
        $localLogo = 'branding/EgthxmHBAFN1vMYtaMdK4in7.png';
        $resolvedLogo = null;

        if (is_string($existingLogo) && $existingLogo !== '' && Storage::disk('public')->exists($existingLogo)) {
            $resolvedLogo = $existingLogo;
        } elseif (Storage::disk('public')->exists($localLogo)) {
            $resolvedLogo = $localLogo;
        }

        $this->applySettings($general, [
            'brand_name' => 'Vita-Origin',
            'tagline' => 'Beverages, carefully made.',
            'logo_path' => $resolvedLogo,
            'contact_email' => 'hello@vita-origin.local',
            'support_email' => 'hello@vita-origin.local',
            'notification_email' => 'hello@vita-origin.local',
            'phone' => $general->phone ?? null,
            'whatsapp_number' => $general->whatsapp_number ?? null,
            'address' => $general->address ?? null,
            'currency' => 'USD',
            'tax_note' => 'Tax treatment is configured after client confirmation.',
            'social_links' => is_array($general->social_links ?? null) ? $general->social_links : [],
            'support_hours' => $general->support_hours ?? null,
            'support_response_time' => $general->support_response_time ?? null,
            'footer_text' => 'Vita-Origin',
            'announcement_enabled' => false,
            'announcement_text' => null,
            'announcement_url' => null,
        ]);

        $this->applySettings(app(HomepageSettings::class), [
            'hero_eyebrow' => 'Beverage company',
            'hero_title' => 'Refreshment made with care.',
            'hero_subtitle' => 'Drinking water, electrolyte drinks and fruit juice. Pack sizes and pricing are confirmed with partners in writing.',
            'hero_primary_label' => 'View products',
            'hero_primary_url' => '/products',
            'hero_secondary_label' => 'Contact us',
            'hero_secondary_url' => '/contact',
            'value_props' => [],
            'why_title' => 'What we make',
            'why_intro' => 'Product families for water, electrolytes and juice. Public claims stay CMS-approved.',
            'why_items' => [],
            'quality_title' => 'Quality first',
            'quality_body' => 'Finished goods remain in quarantine until authorized QA release.',
            'support_title' => 'Partners',
            'support_body' => 'Distributor and customer enquiries are handled by the team.',
            'cta_title' => 'Talk to Vita-Origin',
            'cta_body' => 'Ask about distribution or product information.',
            'cta_label' => 'Contact us',
            'cta_url' => '/contact',
            'show_testimonials' => true,
            'show_newsletter' => true,
        ]);

        $this->applySettings(app(SeoSettings::class), [
            'default_title' => 'Vita-Origin',
            'title_separator' => '—',
            'default_description' => 'Vita-Origin manufactures drinking water, electrolyte drinks and fruit juice.',
            'og_image_path' => null,
            'twitter_handle' => null,
            'google_site_verification' => null,
            'bing_site_verification' => null,
        ]);

        $this->applySettings(app(IntegrationSettings::class), [
            'ga4_measurement_id' => null,
            'plausible_domain' => null,
            'gtm_container_id' => null,
            'analytics_require_consent' => false,
            'newsletter_enabled' => true,
            'newsletter_title' => 'Product updates, occasionally',
            'newsletter_body' => 'New releases and meaningful updates to existing products. No spam, and you can unsubscribe at any time.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function applySettings(Settings $settings, array $values): void
    {
        foreach ($values as $key => $value) {
            $settings->{$key} = $value;
        }
        $settings->save();
    }

    private function seedStudioSettings(): void
    {
        $document = json_decode((string) file_get_contents(database_path('content/vita-origin.content.json')), true);
        $source = $document['studio'] ?? [];
        $studio = StudioSetting::query()->first();

        $payload = [
            'hero_eyebrow' => $source['hero_eyebrow'] ?? 'Beverage company',
            'hero_title' => $source['hero_title'] ?? 'Refreshment made with care.',
            'hero_body' => $source['hero_body'] ?? 'Vita-Origin produces drinking water, electrolyte drinks and fruit juice. Drinking water, electrolyte drinks and fruit juice for wholesale and retail partners.',
            'intro' => $source['intro'] ?? 'Vita-Origin is a beverage manufacturer. This website shares approved product information and ways to enquire. Operational formulas and unpublished claims are never shown publicly.',
            'why_items' => $source['why_items'] ?? [],
            'process_steps' => $source['process_steps'] ?? [],
            'cta_title' => $source['cta_title'] ?? 'Talk to Vita-Origin',
            'cta_body' => $source['cta_body'] ?? 'Ask about distribution, product availability or partnership. We reply by email.',
            'cta_label' => $source['cta_label'] ?? 'Contact us',
            'show_services' => true,
            'show_projects' => true,
            'show_skills' => true,
            'show_founder' => true,
            'show_insights' => true,
            'show_products' => true,
            'show_testimonials' => true,
            'seo_title' => $source['seo_title'] ?? 'Vita-Origin — beverages',
            'seo_description' => $source['seo_description'] ?? 'Vita-Origin manufactures drinking water, electrolyte drinks and fruit juice. Contact us for distribution and product information.',
            'page_copy' => $source['page_copy'] ?? [],
            'page_sections' => $source['page_sections'] ?? [],
            'founding_spots_remaining' => 0,
            'content_version' => self::VERSION,
            'managed_by' => self::MANAGED,
        ];
        $payload['content_hash'] = $this->hash($payload);

        if ($studio) {
            $studio->fill($payload)->save();
        } else {
            StudioSetting::query()->create($payload);
        }
    }

    private function seedFaqs(): void
    {
        $faqs = [
            [
                'slug' => 'faq-1',
                'question' => 'What does Vita-Origin produce?',
                'answer' => 'Drinking water, electrolyte drinks and fruit juice. Specific SKUs and pack sizes are listed when published in the catalogue.',
                'group' => 'general',
                'sort_order' => 1,
                'is_published' => true,
            ],
            [
                'slug' => 'faq-2',
                'question' => 'How do I become a distributor?',
                'answer' => 'Use the contact or enquiry form. Commercial terms are confirmed in writing.',
                'group' => 'general',
                'sort_order' => 2,
                'is_published' => true,
            ],
            [
                'slug' => 'faq-3',
                'question' => 'Where can I find nutrition information?',
                'answer' => 'Approved nutrition and ingredient statements are published on product pages by the content team. Unpublished claims are not shown.',
                'group' => 'general',
                'sort_order' => 3,
                'is_published' => true,
            ],
        ];

        foreach ($faqs as $faq) {
            $payload = $faq + ['managed_by' => self::MANAGED];
            $payload['content_hash'] = $this->hash($payload);
            Faq::query()->updateOrCreate(['slug' => $faq['slug']], $payload);
        }
    }

    private function seedPages(): void
    {
        $pages = [
            [
                'slug' => 'about',
                'title' => 'About Vita-Origin',
                'summary' => null,
                'body' => 'Vita-Origin manufactures beverages including drinking water, electrolyte drinks and fruit juice. Company history, certifications and capacity figures will be published here once approved by the client.',
                'meta_title' => 'About Vita-Origin',
                'meta_description' => null,
                'is_published' => true,
                'footer_group' => 'legal',
                'sort_order' => 0,
            ],
            [
                'slug' => 'privacy',
                'title' => 'Privacy',
                'summary' => null,
                'body' => 'We use contact details only to respond to enquiries. A full privacy policy will replace this placeholder after legal review.',
                'meta_title' => 'Privacy',
                'meta_description' => null,
                'is_published' => true,
                'footer_group' => 'legal',
                'sort_order' => 0,
            ],
            [
                'slug' => 'terms',
                'title' => 'Terms',
                'summary' => null,
                'body' => 'Commercial terms for orders and distribution are confirmed in writing. This page is a placeholder pending legal review.',
                'meta_title' => 'Terms',
                'meta_description' => null,
                'is_published' => true,
                'footer_group' => 'legal',
                'sort_order' => 0,
            ],
        ];

        foreach ($pages as $page) {
            $payload = $page + ['managed_by' => self::MANAGED];
            $payload['content_hash'] = $this->hash($payload);
            Page::query()->updateOrCreate(['slug' => $page['slug']], $payload);
        }
    }

    private function syncContentVersion(): void
    {
        ContentVersion::query()->updateOrCreate(
            ['key' => 'vita-origin'],
            [
                'version' => self::VERSION,
                'content_hash' => hash('sha256', self::VERSION),
                'seeded_at' => now(),
            ]
        );
    }

    private function flushStorefrontCaches(): void
    {
        foreach (['storefront:nav', 'storefront:footer', 'storefront:sitemap-pages'] as $key) {
            Cache::forget($key);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function hash(array $payload): string
    {
        unset($payload['content_hash']);
        ksort($payload);

        return hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
