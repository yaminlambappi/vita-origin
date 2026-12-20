# Vita-Origin content audit

Date: 2026-12-10. Branch: `content/launch-offers`. Read-only findings before the launch-offer rewrite.

## Stack

- Laravel 12, PHP 8.2, Blade, Vite 5, Tailwind 3. Composer and npm. Pest 3 on PHPUnit.
- MySQL database `vita_origin` in production (Cloud SQL). Tests use the `testing` database. Cache, session, and queue default to the database. Mail defaults to `log`.
- Public site: `routes/web.php` storefront group. Admin: custom Metronic panel at `/admin` (no Filament or Nova).
- Deploy: `docs/DEPLOYMENT.md`. VM at `/var/www/vita-origin`, Nginx, PHP-FPM, Supervisor queue workers, cron. Site `https://vita-origin.local`.
- Commands: `php artisan test` or `vendor/bin/pest`, `vendor/bin/pint`, `npm run build`.

## Where content lives

| Surface | Source |
|---|---|
| Homepage hero, method, reasons, CTA | `studio_settings` plus `config/studio_stories.php` merged in `StudioSetting::publicCopy()` |
| Offers and prices | `studio_offers` and `offer_tiers`, read by `App\Support\OfferCatalog` |
| Services | `services` and `service_categories` |
| FAQ, about, support, legal | `faqs`, `pages` |
| Brand, phone, email, newsletter, SEO fallback | Spatie settings (`general`, `seo`, `integrations`, `homepage`) |
| Nav and footer labels | Hardcoded in `resources/views/storefront/partials/header.blade.php` and `footer.blade.php` |
| Inquiry and contact | `project_leads`, `contact_enquiries` |

Seeders: `ContentSeeder` (pages, first-or-create), `StudioOfferSeeder` (`database/seeders/data/studio-offers.php`). Several migrations also insert copy. There is no single version-controlled content file yet.

## What is wrong

- Homepage hero is “Give your idea a working form.” The brand lines “Intelligence, Engineered.” and “Software & AI Studio” are not on the site.
- Public offers are a 15s/30s video ($149/$249), a website chatbot ($450 + $49/month), a landing page ($400), and a custom system (from $1,500). Booking keys are still `sci-fi-teaser` and `sci-fi-trailer`.
- Services have no public prices: custom software, full-stack web, backend and APIs, AI solutions, SaaS and product engineering. Landing pages are sold; the launch catalog does not include them.
- Support and legal pages still describe Gumroad downloads and digital products. The contact form can notify `hello@example.com` when `notification_email` is empty. Project inquiries were addressed to `hello@vita-origin.local`; the studio address is `hello@vita-origin.local`.
- Testimonials are empty. Nothing fake is published. `/demos` is an empty state until real files exist. The portfolio page is the real engineer page and should stay.
- SEO title on the homepage repeats “Vita-Origin” because the stored title already contains the brand and the layout appends it again.

## Plan

1. Keep the current tables. Add nullable columns and `content_versions`. Map `is_active` in the content file to `is_published`.
2. Put the launch catalog in `database/content/vita-origin.content.json`, with every amount in a top-level `prices` object.
3. Add `php artisan vita-origin:seed-content`. Upsert by slug, skip unchanged hashes, soft-deactivate removed seeder rows, never touch users, leads, orders, or uploads.
4. Reorder the homepage with the existing scene components. Add service storytelling, `/how-we-work`, `/offers` launch packages, and booking fields (phone, source page).
5. 301 old offer and service URLs. Point the chat demo at the AI Chat Agent service.
6. Write the outreach kit and the deploy note. Confirm with a dry-run, two real runs, and the storefront tests.
