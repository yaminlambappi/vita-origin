<?php

use App\Models\Faq;
use App\Models\Page;
use App\Models\Post;
use App\Models\Service;
use App\Models\Testimonial;

beforeEach(function () {
    seedEmptyStorefront();
});

it('renders the agency homepage without a product catalogue', function () {
    seedPublishedStorefront();

    $this->get('/')->assertOk()
        ->assertSeeText('Customers get an answer, even when you are closed.')
        ->assertSee('Intelligence, Engineered.')
        ->assertSee('Starter Stack')
        ->assertDontSee('Digital products')
        ->assertDontSee('What customers say')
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
    Page::factory()->create(['title' => 'About Vita-Origin', 'slug' => 'about', 'body' => 'We build software.']);
    Page::factory()->create(['title' => 'Privacy Policy', 'slug' => 'privacy-policy', 'is_published' => false]);

    $this->get('/blog')->assertOk()->assertSee('Launch notes');
    $this->get($post->url())->assertOk()->assertSee('Launch notes')->assertSee('"@type":"Article"', false)->assertDontSee('aria-label="Breadcrumb"', false);
    $this->get('/faq')->assertOk()->assertSee('Do you offer refunds?')->assertSee('FAQPage', false)->assertDontSee('aria-label="Breadcrumb"', false);
    $this->get('/about')->assertOk()->assertSee('We build software.')->assertDontSee('aria-label="Breadcrumb"', false);
    $this->get('/privacy-policy')->assertNotFound();
});

it('only shows published legal pages in the footer', function () {
    Page::factory()->create(['title' => 'Terms and Conditions', 'slug' => 'terms', 'footer_group' => 'legal', 'is_published' => true]);
    Page::factory()->create(['title' => 'Refund Policy', 'slug' => 'refund-policy', 'footer_group' => 'legal', 'is_published' => false]);

    $this->get('/')->assertSee('Terms and Conditions')->assertDontSee('Refund Policy');
});

it('builds a sitemap of public studio URLs only', function () {
    seedPublishedStorefront();
    $published = Service::where('is_published', true)->first();
    Service::where('slug', 'ai-powered-solutions')->update(['is_published' => false]);

    $this->get('/sitemap.xml')->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee($published->url(), false)
        ->assertDontSee(url('/services/ai-powered-solutions'), false)
        ->assertSee(url('/about'), false)
        ->assertDontSee('/products', false);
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
    Post::factory()->create(['title' => 'Laboratory notes', 'excerpt' => 'A signal experiment.']);
    Post::factory()->create(['title' => 'An unrelated article', 'excerpt' => 'Release notes.']);
    Post::factory()->create(['title' => 'Unpublished signal', 'status' => Post::STATUS_DRAFT]);

    $this->get('/blog?q=signal')->assertOk()
        ->assertSee('Signal processing')->assertSee('Laboratory notes')
        ->assertDontSee('An unrelated article')->assertDontSee('Unpublished signal');

    $this->get('/blog?q=no-matching-article')->assertOk()->assertSee('No articles matched');
});

it('serves a small version of an uploaded studio mark and keeps its original', function () {
    $disk = \Illuminate\Support\Facades\Storage::fake('public');
    $upload = \Illuminate\Http\UploadedFile::fake()->image('mark.png', 600, 400);
    $path = $upload->store('branding', 'public');
    $settings = app(\App\Settings\GeneralSettings::class);
    $settings->logo_path = $path;
    $settings->save();

    $url = route('storefront.mark', hash('sha256', $path));
    $originalUrl = $disk->url($path);
    $this->get('/')->assertOk()
        ->assertSee("--storefront-transition-logo: url('{$originalUrl}')", false)
        ->assertSee($url, false);
    $image = $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
    expect(getimagesizefromstring($image->getContent())[0])->toBe(112);
    $disk->assertExists($path);
    $this->get($url, ['If-None-Match' => $image->headers->get('ETag')])->assertStatus(304);
    $this->get(route('storefront.mark', str_repeat('0', 64)))->assertNotFound();
});
