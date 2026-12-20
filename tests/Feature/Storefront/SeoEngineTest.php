<?php

use App\Models\PortfolioProject;
use App\Models\Post;
use App\Models\Service;
use App\Models\StudioOffer;
use App\Settings\SeoSettings;
use Illuminate\Support\Str;

beforeEach(function () {
    seedEmptyStorefront();
});

it('emits aligned titles, twitter cards, canonicals and webpage schema on the homepage', function () {
    seedPublishedStorefront();
    $settings = app(SeoSettings::class);
    $settings->twitter_handle = 'vita-origin';
    $settings->google_site_verification = 'google-verify-token';
    $settings->bing_site_verification = 'bing-verify-token';
    $settings->save();

    $this->get('/')
        ->assertOk()
        ->assertSee('<meta name="twitter:title"', false)
        ->assertSee('<meta name="twitter:description"', false)
        ->assertSee('name="twitter:site" content="@vita-origin"', false)
        ->assertSee('name="google-site-verification" content="google-verify-token"', false)
        ->assertSee('name="msvalidate.01" content="bing-verify-token"', false)
        ->assertSee('"@type":"Organization"', false)
        ->assertSee('"@type":"WebSite"', false)
        ->assertSee('"@type":"WebPage"', false)
        ->assertSee('"@type":"BreadcrumbList"', false)
        ->assertSee('rel="canonical"', false);
});

it('publishes service and offer pages with unique metadata and structured data', function () {
    seedPublishedStorefront();
    $service = Service::where('is_published', true)->firstOrFail();

    $this->get($service->url())
        ->assertOk()
        ->assertSee('<meta name="twitter:title"', false)
        ->assertSee('"@type":"Service"', false)
        ->assertSee('"@type":"WebPage"', false)
        ->assertSee('"@type":"BreadcrumbList"', false)
        ->assertSee('data-track-view="view_item"', false)
        ->assertSee('data-track-type="service"', false);

    $this->get(route('storefront.offers.index'))
        ->assertOk()
        ->assertSee('"@type":"CollectionPage"', false)
        ->assertSee('"@type":"BreadcrumbList"', false);

    $this->get(route('storefront.offers.show', 'starter-stack'))
        ->assertOk()
        ->assertSee('"@type":"Service"', false)
        ->assertSee('data-track-view="view_item"', false);

    StudioOffer::query()->where('slug', 'starter-stack')->update(['title' => 'Website Chatbot Starter']);
    $this->get(route('storefront.offers.show', 'starter-stack'))
        ->assertOk()
        ->assertSee('"@type":"SoftwareApplication"', false);
});

it('adds creative work schema and profile open graph type for portfolio surfaces', function () {
    seedPublishedStorefront();
    $project = PortfolioProject::query()->create([
        'title' => 'Signal desk',
        'slug' => 'signal-desk-' . Str::lower(Str::random(6)),
        'summary' => 'A published case study.',
        'is_published' => true,
        'sort_order' => 1,
    ]);

    $this->get(route('storefront.portfolio'))
        ->assertOk()
        ->assertSee('property="og:type" content="profile"', false)
        ->assertSee('"@type":"Person"', false)
        ->assertSee('"@type":"WebPage"', false);

    $this->get($project->url())
        ->assertOk()
        ->assertSee('"@type":"CreativeWork"', false)
        ->assertSee('Signal desk', false);
});

it('serves llms.txt from live studio content and expands robots policy in production', function () {
    seedPublishedStorefront();

    $this->get('/llms.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSee('# Vita-Origin')
        ->assertSee('## Services')
        ->assertSee(route('storefront.services.index'), false);

    $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /');

    app()->detectEnvironment(fn () => 'production');
    $this->get('/robots.txt')
        ->assertOk()
        ->assertSee('Disallow: /assistant/')
        ->assertSee('Disallow: /portfolio/resume')
        ->assertSee('User-agent: GPTBot')
        ->assertSee('User-agent: Bytespider')
        ->assertSee('Sitemap: ' . route('storefront.sitemap'))
        ->assertSee('LLMs-Txt: ' . route('storefront.llms'));
});

it('includes changefreq in the sitemap and keeps private routes out', function () {
    seedPublishedStorefront();

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertSee('<changefreq>weekly</changefreq>', false)
        ->assertSee(url('/about'), false)
        ->assertDontSee('/assistant/', false)
        ->assertDontSee('/admin', false)
        ->assertDontSee('/portfolio/resume', false);
});

it('omits redirecting services from the sitemap and uses ListItem item URLs', function () {
    seedPublishedStorefront();
    $service = Service::where('is_published', true)->firstOrFail();
    $service->update(['redirect_to' => '/services']);

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertDontSee($service->url(), false);

    $this->get(route('storefront.services.index'))
        ->assertOk()
        ->assertSee('"@type":"ListItem"', false)
        ->assertSee('"item":', false);
});

it('keeps journal articles crawlable with article schema and twitter metadata', function () {
    config(['storefront_launch.insights_enabled' => true]);
    $post = Post::factory()->create(['title' => 'Agent workflows', 'excerpt' => 'Building reliable agents.']);

    $this->get($post->url())
        ->assertOk()
        ->assertSee('"@type":"Article"', false)
        ->assertSee('"@type":"WebPage"', false)
        ->assertSee('<meta name="twitter:title"', false)
        ->assertSee('Agent workflows');
});
