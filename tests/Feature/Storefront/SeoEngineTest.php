<?php

use App\Models\Post;
use App\Models\Service;
use App\Settings\SeoSettings;
use Database\Seeders\VitaOriginCatalogSeeder;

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
        ->assertSee('rel="canonical"', false);
});

it('publishes product pages with unique metadata and structured data', function () {
    seedPublishedStorefront();
    $this->seed(VitaOriginCatalogSeeder::class);
    $service = Service::where('slug', 'drinking-water')->firstOrFail();

    $this->get($service->url())
        ->assertOk()
        ->assertSee('<meta name="twitter:title"', false)
        ->assertSee('"@type":"Product"', false)
        ->assertSee('"@type":"WebPage"', false);

    $this->get(route('storefront.offers.index'))
        ->assertOk()
        ->assertDontSeeText('LamLab');
});

it('keeps blog articles in the public sitemap when insights are enabled', function () {
    config(['storefront_launch.insights_enabled' => true]);
    seedPublishedStorefront();
    $post = Post::factory()->create(['title' => 'Quality notes']);

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertSee($post->url(), false);
});
