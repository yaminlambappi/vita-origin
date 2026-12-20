<?php

use App\Mail\EnquiryReplyMail;
use App\Models\ContactEnquiry;
use App\Models\Faq;
use App\Models\NewsletterSubscriber;
use App\Models\Page;
use App\Models\Post;
use App\Models\Testimonial;
use App\Settings\GeneralSettings;
use App\Settings\HomepageSettings;
use App\Settings\IntegrationSettings;
use App\Settings\SeoSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->admin = superAdmin();
});

it('protects content management from unauthorised staff', function () {
    [$user, $role] = staffWithRole('user');

    foreach ([route('pages.index'), route('faqs.index'), route('posts.index'), route('enquiries.index'), route('settings.edit'), route('newsletter-subscribers.index')] as $url) {
        $this->actingAs($user)->withSession(['role' => $role])->get($url)->assertStatus(401);
    }

    $this->actingAs($user)->withSession(['role' => $role])->put(route('settings.update', 'general'), ['brand_name' => 'Hacked'])->assertStatus(401);
    expect(app(GeneralSettings::class)->brand_name)->toBe('Vita-Origin');
});

it('manages pages and blocks reserved slugs', function () {
    $this->actingAs($this->admin)->post(route('pages.store'), ['title' => 'Press', 'body' => '# Press kit', 'is_published' => '1', 'footer_group' => 'company'])->assertRedirect();
    $page = Page::sole();
    expect($page->slug)->toBe('press')->and($page->url())->toEndWith('/pages/press');

    $this->actingAs($this->admin)->post(route('pages.store'), ['title' => 'Products', 'slug' => 'products'])->assertSessionHasErrors('slug');

    $this->actingAs($this->admin)->put(route('pages.update', $page), ['title' => 'Press', 'slug' => 'press', 'body' => 'Updated', 'is_published' => '0'])->assertRedirect();
    expect($page->fresh()->is_published)->toBeFalse();

    $this->actingAs($this->admin)->get(route('pages.index'))->assertOk()->assertDontSee('breadcrumb-separatorless');
    $this->actingAs($this->admin)->delete(route('pages.destroy', $page))->assertRedirect();
    expect(Page::count())->toBe(0);
});

it('manages FAQs', function () {
    $this->actingAs($this->admin)->post(route('faqs.store'), ['question' => 'How do I pay?', 'answer' => 'Via Gumroad.', 'group' => 'purchasing', 'is_published' => '1'])->assertRedirect();
    $faq = Faq::where('question', 'How do I pay?')->sole();
    $this->actingAs($this->admin)->put(route('faqs.update', $faq), ['question' => 'How do I pay?', 'answer' => 'Card or PayPal.', 'group' => 'purchasing', 'sort_order' => 3])->assertRedirect();
    expect($faq->fresh())->answer->toBe('Card or PayPal.')->sort_order->toBe(3)->is_published->toBeFalse();
});

it('manages blog posts with covers and scheduling', function () {
    Storage::fake('public');

    $this->actingAs($this->admin)->post(route('posts.store'), [
        'title' => 'Release notes',
        'body' => 'Details',
        'status' => 'scheduled',
        'published_at' => now()->addDays(2)->format('Y-m-d H:i'),
        'cover' => UploadedFile::fake()->image('cover.jpg', 1200, 700),
    ])->assertRedirect();

    $post = Post::sole();
    expect($post->status)->toBe('scheduled')
        ->and($post->author_id)->toBe($this->admin->id)
        ->and($post->getFirstMedia('cover'))->not->toBeNull()
        ->and($post->isPublished())->toBeFalse();
});

it('requires a source link before publishing a testimonial', function () {
    $this->actingAs($this->admin)->post(route('testimonials.store'), ['name' => 'Sam', 'quote' => 'Great', 'is_published' => '1'])->assertSessionHasErrors('source_url');
    $this->actingAs($this->admin)->post(route('testimonials.store'), ['name' => 'Sam', 'quote' => 'Great', 'is_published' => '1', 'source_url' => 'https://example.com/review/1'])->assertRedirect();

    expect(Testimonial::sole()->is_published)->toBeTrue();
});

it('replies to enquiries by email and records the history', function () {
    Mail::fake();
    $enquiry = ContactEnquiry::factory()->create(['email' => 'client@example.com']);
    ContactEnquiry::factory()->create(['email' => 'client@example.com', 'subject' => 'Earlier question']);

    $this->actingAs($this->admin)->get(route('enquiries.show', $enquiry))->assertOk()->assertSee('Earlier question');
    expect($enquiry->fresh()->status)->toBe('open');

    $this->actingAs($this->admin)->post(route('enquiries.reply', $enquiry), ['body' => 'Thanks — here is the answer.', 'status' => 'resolved'])->assertRedirect();

    expect($enquiry->fresh())->status->toBe('resolved')->responded_at->not->toBeNull()
        ->and($enquiry->replies()->sole()->user_id)->toBe($this->admin->id);
    Mail::assertSent(EnquiryReplyMail::class, fn ($mail) => $mail->hasTo('client@example.com'));

    $this->actingAs($this->admin)->put(route('enquiries.update', $enquiry), ['status' => 'spam'])->assertRedirect();
    expect($enquiry->fresh()->status)->toBe('spam');
});

it('lists, exports and deletes newsletter subscribers', function () {
    NewsletterSubscriber::factory()->create(['email' => 'confirmed@example.com', 'status' => 'subscribed', 'confirmed_at' => now()]);
    $pending = NewsletterSubscriber::factory()->create(['email' => 'pending@example.com']);

    $this->actingAs($this->admin)->get(route('newsletter-subscribers.index'))->assertOk();
    $csv = $this->actingAs($this->admin)->get(route('newsletter-subscribers.export'))->streamedContent();
    expect($csv)->toContain('confirmed@example.com')->not->toContain('pending@example.com');

    $this->actingAs($this->admin)->delete(route('newsletter-subscribers.destroy', $pending))->assertRedirect();
    expect(NewsletterSubscriber::count())->toBe(1);
});

it('updates store settings per group with validation', function () {
    Storage::fake('public');

    $this->actingAs($this->admin)->get(route('settings.edit'))->assertOk();

    $this->actingAs($this->admin)->put(route('settings.update', 'general'), [
        'brand_name' => 'Vita-Origin Studio', 'tagline' => 'Tools for builders', 'currency' => 'USD', 'tax_note' => 'USD prices.',
        'footer_text' => 'Independent studio.', 'support_email' => 'support@vita-origin.local',
        'phone' => null, 'whatsapp_number' => null, 'address' => null,
        'support_hours' => null, 'support_response_time' => null, 'announcement_url' => null,
        'social_links' => ['x' => 'https://x.com/vitaorigin', 'github' => '', 'evil' => 'https://evil.test'],
        'logo' => UploadedFile::fake()->image('logo.png', 200, 200),
    ])->assertRedirect(route('settings.edit', ['tab' => 'general']));

    $general = app(GeneralSettings::class)->refresh();
    expect($general->brand_name)->toBe('Vita-Origin Studio')
        ->and($general->social_links)->toBe(['x' => 'https://x.com/vitaorigin'])
        ->and($general->logo_path)->toStartWith('branding/')
        ->and($general->whatsapp_number)->toBeNull();
    Storage::disk('public')->assertExists($general->logo_path);

    $this->actingAs($this->admin)->put(route('settings.update', 'general'), ['brand_name' => '', 'currency' => 'EUR'])->assertSessionHasErrors(['brand_name', 'currency']);

    $this->actingAs($this->admin)->put(route('settings.update', 'homepage'), array_merge(app(HomepageSettings::class)->toArray(), [
        'hero_title' => 'A new headline',
        'value_props' => [['title' => 'Fast', 'body' => 'Quick'], ['title' => '', 'body' => 'dropped']],
    ]))->assertRedirect();
    expect(app(HomepageSettings::class)->refresh())->hero_title->toBe('A new headline')->value_props->toEqual([['title' => 'Fast', 'body' => 'Quick']]);

    $this->actingAs($this->admin)->put(route('settings.update', 'seo'), ['default_title' => 'Vita-Origin', 'title_separator' => '|', 'default_description' => 'Desc', 'twitter_handle' => '@vitaorigin'])->assertRedirect()->assertSessionHasNoErrors();
    expect(app(SeoSettings::class)->refresh()->twitter_handle)->toBe('vitaorigin');

    $this->actingAs($this->admin)->put(route('settings.update', 'integrations'), ['ga4_measurement_id' => 'not-an-id', 'newsletter_title' => 'x', 'newsletter_body' => 'y'])->assertSessionHasErrors('ga4_measurement_id');
    $this->actingAs($this->admin)->put(route('settings.update', 'integrations'), ['gtm_container_id' => 'bad', 'newsletter_title' => 'x', 'newsletter_body' => 'y'])->assertSessionHasErrors('gtm_container_id');
    $this->actingAs($this->admin)->put(route('settings.update', 'integrations'), [
        'ga4_measurement_id' => 'G-ABC123XYZ',
        'gtm_container_id' => 'GTM-ABC1234',
        'analytics_require_consent' => '1',
        'newsletter_enabled' => '1',
        'newsletter_title' => 'x',
        'newsletter_body' => 'y',
    ])->assertRedirect();
    expect(app(IntegrationSettings::class)->refresh())
        ->ga4_measurement_id->toBe('G-ABC123XYZ')
        ->gtm_container_id->toBe('GTM-ABC1234')
        ->analytics_require_consent->toBeTrue();

    $this->actingAs($this->admin)->put(route('settings.update', 'unknown'), [])->assertForbidden();
});
