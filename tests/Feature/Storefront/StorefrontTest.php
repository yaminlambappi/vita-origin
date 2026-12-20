<?php

use App\Models\Faq;
use App\Models\Page;
use App\Models\Post;
use App\Models\Service;
use App\Models\Testimonial;
use Database\Seeders\VitaOriginCatalogSeeder;

beforeEach(function () {
    seedEmptyStorefront();
});

it('renders the Vita-Origin homepage with beverage catalogue cues', function () {
    seedPublishedStorefront();
    $this->seed(VitaOriginCatalogSeeder::class);

    $this->get('/')->assertOk()
        ->assertSeeText('Vita-Origin')
        ->assertSeeText('Refreshment made with care')
        ->assertDontSeeText('LamLab')
        ->assertDontSeeText('Intelligence, Engineered')
        ->assertDontSeeText('Digital products')
        ->assertSee('application/ld+json', false);
});

it('keeps unsolicited testimonials out of the buying path', function () {
    Testimonial::factory()->create(['quote' => 'Saved us weeks of work.', 'is_published' => true]);
    Testimonial::factory()->create(['quote' => 'Hidden quote', 'is_published' => false]);

    $this->get('/')->assertOk()->assertDontSee('Saved us weeks of work.')->assertDontSee('Hidden quote');
});

it('renders insights, FAQ and published pages', function () {
    config(['storefront_launch.insights_enabled' => true]);
    $post = Post::factory()->create(['title' => 'Launch notes']);
    Faq::factory()->create(['question' => 'Do you offer refunds?']);
    Page::factory()->create(['title' => 'About Vita-Origin', 'slug' => 'about', 'body' => 'We produce beverages.']);
    Page::factory()->create(['title' => 'Privacy Policy', 'slug' => 'privacy-policy', 'is_published' => false]);

    $this->get('/blog')->assertOk()->assertSee('Launch notes');
    $this->get($post->url())->assertOk()->assertSee('Launch notes')->assertSee('"@type":"Article"', false);
    $this->get('/faq')->assertOk()->assertSee('Do you offer refunds?')->assertSee('FAQPage', false);
    $this->get('/about')->assertOk()->assertSee('We produce beverages.');
    $this->get('/privacy-policy')->assertNotFound();
});

it('only shows published legal pages in the footer', function () {
    Page::factory()->create(['title' => 'Terms and Conditions', 'slug' => 'terms', 'footer_group' => 'legal', 'is_published' => true]);
    Page::factory()->create(['title' => 'Refund Policy', 'slug' => 'refund-policy', 'footer_group' => 'legal', 'is_published' => false]);

    $this->get('/')->assertSee('Terms and Conditions')->assertDontSee('Refund Policy');
});

it('builds a sitemap of public product URLs only', function () {
    seedPublishedStorefront();
    $this->seed(VitaOriginCatalogSeeder::class);
    $published = Service::where('is_published', true)->first();
    Service::where('slug', 'fruit-juice')->update(['is_published' => false]);

    $this->get('/sitemap.xml')->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee($published->url(), false)
        ->assertDontSee(url('/products/fruit-juice'), false)
        ->assertSee(url('/about'), false)
        ->assertSee(url('/products'), false)
        ->assertDontSee('/checkout', false);
});

it('serves robots.txt that blocks private areas in production and everything elsewhere', function () {
    $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /');

    app()->detectEnvironment(fn () => 'production');
    $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /admin')->assertSee('Sitemap: ' . route('storefront.sitemap'));
});

it('adds security headers and keeps the admin out of search engines', function () {
    $this->get('/')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    $this->actingAs(superAdmin())->get('/admin/dashboard')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

it('searches published journal entries by title and excerpt', function () {
    config(['storefront_launch.insights_enabled' => true]);
    Post::factory()->create(['title' => 'Signal processing', 'excerpt' => 'Sample article.']);
    Post::factory()->create([
        'title' => 'Hidden draft',
        'excerpt' => 'Not public.',
        'status' => Post::STATUS_DRAFT,
        'published_at' => null,
    ]);

    $this->get('/blog?q=Signal')->assertOk()->assertSee('Signal processing')->assertDontSee('Hidden draft');
});
