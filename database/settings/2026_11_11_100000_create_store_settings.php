<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('general.brand_name', 'Vita-Origin');
        $this->migrator->add('general.tagline', 'Premium digital products, professionally engineered.');
        $this->migrator->add('general.logo_path', null);
        $this->migrator->add('general.contact_email', null);
        $this->migrator->add('general.support_email', null);
        $this->migrator->add('general.notification_email', null);
        $this->migrator->add('general.phone', null);
        $this->migrator->add('general.address', null);
        $this->migrator->add('general.currency', 'USD');
        $this->migrator->add('general.tax_note', 'Prices are in US dollars. Any applicable taxes are calculated at checkout by Gumroad.');
        $this->migrator->add('general.social_links', []);
        $this->migrator->add('general.support_hours', null);
        $this->migrator->add('general.support_response_time', null);
        $this->migrator->add('general.footer_text', 'Vita-Origin is an independent studio building premium digital products for founders, creators and teams.');
        $this->migrator->add('general.announcement_enabled', false);
        $this->migrator->add('general.announcement_text', null);
        $this->migrator->add('general.announcement_url', null);

        $this->migrator->add('homepage.hero_eyebrow', 'Digital products by Vita-Origin');
        $this->migrator->add('homepage.hero_title', 'Professionally engineered products for people who build.');
        $this->migrator->add('homepage.hero_subtitle', 'Templates, starter kits, SaaS boilerplates and business systems — carefully designed, thoroughly documented and ready to put to work.');
        $this->migrator->add('homepage.hero_primary_label', 'Browse products');
        $this->migrator->add('homepage.hero_primary_url', null);
        $this->migrator->add('homepage.hero_secondary_label', 'See bundles');
        $this->migrator->add('homepage.hero_secondary_url', null);
        $this->migrator->add('homepage.value_props', [
            ['title' => 'Built to be customised', 'body' => 'Clean structure and sensible defaults, so you can make every product your own.'],
            ['title' => 'Documented properly', 'body' => 'Every product ships with setup instructions and documentation you can actually follow.'],
            ['title' => 'Delivered instantly', 'body' => 'Checkout is handled by Gumroad and your files are available as soon as payment completes.'],
            ['title' => 'Clear licensing', 'body' => 'Plain-language licence terms on every product page, before you buy.'],
        ]);
        $this->migrator->add('homepage.why_title', 'Why Vita-Origin');
        $this->migrator->add('homepage.why_intro', 'We build a small number of products and take each one seriously — from the first line of code to the last page of documentation.');
        $this->migrator->add('homepage.why_items', [
            ['title' => 'Focused on real workflows', 'body' => 'Each product starts from a specific job to be done, not a feature checklist.'],
            ['title' => 'Considered design', 'body' => 'Consistent spacing, typography and components that hold up as you extend them.'],
            ['title' => 'Maintained over time', 'body' => 'Versioned releases with changelogs, so you always know what changed.'],
        ]);
        $this->migrator->add('homepage.quality_title', 'Quality you can inspect');
        $this->migrator->add('homepage.quality_body', 'Product pages list exactly what is included, the technologies used and the requirements — with live previews where available.');
        $this->migrator->add('homepage.support_title', 'Support when you need it');
        $this->migrator->add('homepage.support_body', 'Questions about setup, licensing or a purchase? Get in touch and a real person will reply.');
        $this->migrator->add('homepage.cta_title', 'Find the right starting point');
        $this->migrator->add('homepage.cta_body', 'Browse the catalogue and preview products before you buy.');
        $this->migrator->add('homepage.cta_label', 'Explore products');
        $this->migrator->add('homepage.cta_url', null);
        $this->migrator->add('homepage.show_testimonials', true);
        $this->migrator->add('homepage.show_newsletter', true);

        $this->migrator->add('seo.default_title', 'Vita-Origin — Premium digital products');
        $this->migrator->add('seo.title_separator', '—');
        $this->migrator->add('seo.default_description', 'Premium templates, starter kits, SaaS boilerplates and business systems from Vita-Origin, an independent digital-product studio.');
        $this->migrator->add('seo.og_image_path', null);
        $this->migrator->add('seo.twitter_handle', null);
        $this->migrator->add('seo.google_site_verification', null);
        $this->migrator->add('seo.bing_site_verification', null);

        $this->migrator->add('integrations.ga4_measurement_id', null);
        $this->migrator->add('integrations.plausible_domain', null);
        $this->migrator->add('integrations.gumroad_store_url', null);
        $this->migrator->add('integrations.newsletter_enabled', true);
        $this->migrator->add('integrations.newsletter_title', 'Product updates, occasionally');
        $this->migrator->add('integrations.newsletter_body', 'New releases and meaningful updates to existing products. No spam, and you can unsubscribe at any time.');
    }
};
