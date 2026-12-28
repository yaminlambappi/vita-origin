<?php

namespace App\View\Composers;

use App\Models\Faq;
use App\Models\Page;
use App\Models\PortfolioProfile;
use App\Models\Post;
use App\Models\ServiceCategory;
use App\Models\StudioOffer;
use App\Models\StudioSetting;
use App\Models\StudioStudy;
use App\Services\Content\HomeHeroImages;
use App\Settings\GeneralSettings;
use App\Settings\IntegrationSettings;
use App\Settings\SeoSettings;
use App\Support\DemoGallery;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Shared data for every storefront view (brand, navigation, footer).
 */
class StorefrontComposer
{
    private ?array $shared = null;

    public function compose(View $view): void
    {
        $base = $this->shared ??= $this->build();
        $rawCart = session('vita_cart', []);
        $cartItemCount = collect($rawCart)->sum(fn ($row) => (int) ($row['pack_qty'] ?? $row['quantity'] ?? 0));
        $cartSubtotal = collect($rawCart)->sum(fn ($row) => (float) ($row['line_total'] ?? 0));
        $activePartner = auth()->check() && \Illuminate\Support\Facades\Schema::hasTable('partners')
            ? \App\Models\Partner::query()->where('user_id', auth()->id())->where('is_active', true)->first()
            : null;

        $view->with(array_merge($base, [
            'cartItemCount' => $cartItemCount,
            'cartSubtotal' => round($cartSubtotal, 2),
            'rawCartItems' => $rawCart,
            'activePartner' => $activePartner,
        ]));
        if ($view->getName() === 'storefront.partials.studio-essay') {
            $view->with('studioStudies', StudioStudy::published()->ordered()->get());
        }
    }

    private function build(): array
    {
        $store = app(GeneralSettings::class);
        $studio = StudioSetting::publicSettings();
        $copy = $studio->resolvedCopy($store->brand_name);
        $sections = $studio->page_sections ?? [];
        $initials = collect(explode(' ', Str::headline($store->brand_name)))->take(3)
            ->map(fn (string $word) => Str::substr($word, 0, 1))->implode('');

        $nav = Cache::remember('storefront:nav', now()->addHour(), fn () => [
            'has_posts' => Post::published()->exists(),
        ]);

        $pages = Cache::remember('storefront:footer', now()->addHour(), function () {
            $published = Page::published()->orderBy('sort_order')->get(['title', 'slug', 'footer_group']);

            return [
                'slugs' => $published->pluck('slug')->all(),
                'groups' => $published->whereNotNull('footer_group')
                    ->groupBy('footer_group')
                    ->map(fn ($group) => $group->map(fn ($page) => ['title' => $page->title, 'url' => $page->url()])->values()->all())
                    ->all(),
            ];
        });

        $hasDemos = DemoGallery::clips() !== [];
        $hasInsights = config('storefront_launch.insights_enabled');
        $publishedFamilySlugs = ServiceCategory::published()
            ->whereHas('services', fn ($services) => $services->published())
            ->pluck('slug')
            ->all();
        $hasServices = $publishedFamilySlugs !== [];
        $hasOffers = StudioOffer::query()->where('is_published', true)->has('tiers')->exists();
        $hasPortfolio = PortfolioProfile::query()->where('is_published', true)->exists();
        $hasFaqs = Faq::published()->exists();
        $hiddenPaths = array_map(fn (string $slug) => '/' . $slug, array_diff(Page::ROOT_SLUGS, $pages['slugs']));
        foreach (['/demos' => $hasDemos, '/blog' => $hasInsights && $nav['has_posts'], '/services' => $hasServices, '/offers' => $hasOffers, '/portfolio' => $hasPortfolio, '/faq' => $hasFaqs] as $path => $available) {
            if (! $available) {
                $hiddenPaths[] = $path;
            }
        }

        $rawCart = session('vita_cart', []);
        $cartItemCount = collect($rawCart)->sum(fn ($row) => (int) ($row['pack_qty'] ?? $row['quantity'] ?? 0));
        $cartSubtotal = collect($rawCart)->sum(fn ($row) => (float) ($row['line_total'] ?? 0));
        $activePartner = auth()->check() && \Illuminate\Support\Facades\Schema::hasTable('partners')
            ? \App\Models\Partner::query()->where('user_id', auth()->id())->where('is_active', true)->first()
            : null;

        return [
            'store' => $store,
            'studio' => $studio,
            'bottleUrl' => HomeHeroImages::url(...),
            'cartItemCount' => $cartItemCount,
            'cartSubtotal' => round($cartSubtotal, 2),
            'rawCartItems' => $rawCart,
            'activePartner' => $activePartner,
            'seoDefaults' => app(SeoSettings::class),
            'integrations' => app(IntegrationSettings::class),
            'studioCopy' => $copy,
            'studioSections' => $sections,
            'studioImage' => fn (string $image) => url($image === '@studio-film' ? $copy['studio_film_poster'] : $image),
            'studioInitials' => Str::upper($initials),
            'primaryLinks' => $this->links($sections['primary_links'] ?? [], $hiddenPaths),
            'secondaryLinks' => $this->links($sections['secondary_links'] ?? [], $hiddenPaths),
            'footerLinks' => $this->links($sections['footer_links'] ?? [], $hiddenPaths),
            'hasPublishedServices' => $hasServices,
            'publishedFamilySlugs' => $publishedFamilySlugs,
            'hasPublishedOffers' => $hasOffers,
            'hasPublishedFaqs' => $hasFaqs,
            'hasAssistantContent' => $hasServices || $hasOffers || $hasFaqs || filled($studio->intro) || filled($studio->assistant_knowledge),
            'navCategories' => [],
            'navHasPosts' => $hasInsights && $nav['has_posts'],
            'footerPages' => $pages['groups'],
            'publishedPages' => $pages['slugs'],
            'logoUrl' => $store->logoUrl(),
            'transitionLogoUrl' => $store->logo_path
                ? Storage::disk('public')->url($store->logo_path)
                : asset('img/logo.svg'),
        ];
    }

    private function links(array $links, array $hiddenPaths): array
    {
        return collect($links)->reject(function (array $link) use ($hiddenPaths): bool {
            $destination = $link['url'];
            if (! str_starts_with($destination, '/')) {
                return false;
            }

            $path = rtrim(parse_url($destination, PHP_URL_PATH), '/');

            return in_array($path, $hiddenPaths, true)
                || (str_starts_with($path, '/pages/') && in_array(substr($path, 6), $hiddenPaths, true));
        })->map(function (array $link): array {
            $path = ltrim(parse_url($link['url'], PHP_URL_PATH) ?? '', '/');
            $active = false;
            if (str_starts_with($link['url'], '/')) {
                $active = request()->is($path ?: '/', 'pages/' . $path)
                    || (in_array($path, ['offers', 'blog', 'portfolio', 'services'], true) && request()->is($path . '/*'));
            }

            return ['label' => $link['title'], 'url' => url($link['url']), 'active' => $active, 'path' => $path];
        })->values()->all();
    }
}
