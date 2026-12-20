<?php

use App\Mail\ProjectLeadAcknowledgementMail;
use App\Mail\ProjectLeadReceivedMail;
use App\Models\OfferTier;
use App\Models\Post;
use App\Models\ProjectLead;
use App\Models\Service;
use App\Models\StudioSetting;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

beforeEach(function () {
    seedPublishedStorefront();
});

it('lists launch offers after the problem and services, with public prices', function () {
    $response = $this->get('/')->assertOk()
        ->assertSeeInOrder(['id="studio-title"', 'id="problem-heading"', 'id="services"', 'id="start-here"', 'id="process-heading"', 'id="offers-heading"'], false)
        ->assertSeeText('Customers get an answer, even when you are closed.')
        ->assertSee('Intelligence, Engineered.')
        ->assertSee('Starter Stack')
        ->assertSee('$549')
        ->assertSee('$79')
        ->assertSee('Free')
        ->assertSee('15% off')
        ->assertSee('5 founding spots left')
        ->assertSee(route('storefront.inquiry', ['offer' => 'starter-stack']), false)
        ->assertSee('data-offer-carousel', false)
        ->assertSee('class="offer-object offer-slide is-active"', false)
        ->assertSee('data-service-slider', false)
        ->assertSee('AI Chat Agent for your Website')
        ->assertDontSee('$450')
        ->assertDontSee('sci-fi-teaser');

    preg_match('/<article class="offer-object offer-slide is-active"[^>]*>(.*?)<\/article>/s', $response->getContent(), $activeOffer);
    expect($activeOffer[1] ?? '')->toContain('Starter Stack');
});

it('publishes each offer detail with metadata, five FAQs, payment terms and booking links', function (string $slug, string $title, string $package) {
    $response = $this->get('/offers/' . $slug)->assertOk()
        ->assertSee($title)
        ->assertSee('property="og:title"', false)
        ->assertSee('<meta name="description"', false)
        ->assertSee('"@type":"Service"', false)
        ->assertSee('Two revision rounds')
        ->assertSee('A 50% deposit starts the work.')
        ->assertSee('Payment details are sent with your written scope.')
        ->assertSee(route('storefront.inquiry', ['offer' => $package]), false);

    expect(substr_count($response->getContent(), 'class="disclosure-q"'))->toBe(5);
    $this->get('/sitemap.xml')->assertSee(route('storefront.offers.show', $slug), false);
})->with([
    ['founding-client', 'Founding Client Offer', 'founding-client'],
    ['starter-stack', 'Starter Stack', 'starter-stack'],
    ['fix-it-fast', 'Fix It Fast', 'fix-single'],
    ['discovery-call', 'Free 20-minute discovery call', 'discovery-call'],
]);

it('links to configured payment instructions and rejects unknown offer pages', function () {
    config(['offers.payment_instructions_url' => 'https://example.com/instructions']);
    $this->get('/offers/landing-pages')->assertRedirect('/services/web-applications');
    $this->get('/offers/fix-it-fast')->assertOk()
        ->assertSee('https://example.com/instructions')
        ->assertDontSee('Payment details are sent with your written scope.');
    $this->get('/offers/unknown')->assertNotFound();
});

it('keeps the video gallery hidden until the video and poster are present', function () {
    $basename = 'gallery-test-' . Str::uuid();
    $video = $basename . '.mp4';
    $poster = $basename . '.webp';
    $studio = StudioSetting::current();
    $studio->update(['page_sections' => array_replace($studio->page_sections, ['demos' => [[
        'title' => 'Fixture clip',
        'description' => 'A short video used in the gallery test.',
        'duration' => '15s',
        'category' => 'Bundle',
        'orientation' => 'portrait',
        'video' => '/demos/' . $video,
        'poster' => '/demos/' . $poster,
    ]]])]);

    $this->get('/demos')->assertOk()->assertSee('noindex, nofollow')->assertDontSee('<video', false);
    $this->get('/')->assertDontSee(route('storefront.demos'));
    $this->get('/sitemap.xml')->assertDontSee(route('storefront.demos'));

    try {
        File::put(public_path('demos/' . $video), 'test video');
        $this->get('/demos')->assertDontSee('<video', false);

        File::put(public_path('demos/' . $poster), 'test poster');
        $this->get('/demos')->assertOk()
            ->assertSee('Sample work')
            ->assertSee('Fixture clip')
            ->assertSee('loading="lazy" preload="none" playsinline', false)
            ->assertSee('poster="' . asset('demos/' . $poster) . '"', false);
        $this->get('/demos?category=Chatbot')->assertDontSee('Fixture clip');
        $this->get('/demos?category=Bundle')->assertSee('width="720" height="1280"', false);
        $this->get('/offers/starter-stack')->assertSee('Fixture clip')->assertDontSee('Free 10-second sample');
        $this->get('/offers/discovery-call')->assertDontSee('Fixture clip');
        $this->get('/')->assertSee(route('storefront.demos'))->assertSee('Fixture clip');
        $this->get('/sitemap.xml')->assertSee(route('storefront.demos'));
    } finally {
        File::delete(public_path('demos/' . $video), public_path('demos/' . $poster));
    }
});

it('applies the Insights flag to links, the index, articles and the sitemap', function () {
    $post = Post::factory()->create();
    config(['storefront_launch.insights_enabled' => false]);
    $this->get('/')->assertDontSee('href="' . url('/blog') . '"', false);
    $this->get('/blog')->assertNotFound();
    $this->get($post->url())->assertNotFound();
    $this->get('/sitemap.xml')->assertDontSee('/blog');

    config(['storefront_launch.insights_enabled' => true]);
    app()->forgetScopedInstances();
    $this->get('/')->assertSee('href="' . url('/blog') . '"', false);
    $this->get('/blog')->assertOk();
    $this->get($post->url())->assertOk();
    $this->get('/sitemap.xml')->assertSee($post->url());
});

it('keeps the configured engineer line on the portfolio', function () {
    config(['storefront_launch.engineer_availability_line' => 'New project availability is confirmed by email.']);
    $this->get('/portfolio')->assertSee('New project availability is confirmed by email.')
        ->assertDontSee('only when they are ready to be published');
});

it('links each service to its own brief and respects unpublished pricing', function () {
    $service = Service::where('slug', 'ai-chat-agent')->firstOrFail();
    $service->update(['is_price_public' => false, 'price_note' => 'Private pricing note']);

    $this->get('/services')->assertOk()
        ->assertSee($service->url(), false)
        ->assertSee(route('storefront.inquiry', ['service' => $service->slug]), false)
        ->assertSee('Request a quote')
        ->assertDontSee('Private pricing note');
});

it('keeps the price, delivery and booking key together for each package tier', function () {
    OfferTier::where('booking_key', 'fix-audit')->firstOrFail()->update([
        'price' => 321, 'delivery' => 'Within nine days',
    ]);

    $this->get('/offers')->assertOk()->assertSeeInOrder([
        'id="compare-packages"',
        route('storefront.offers.show', 'fix-it-fast'),
        'Single fix', '$79', route('storefront.inquiry', ['offer' => 'fix-single']),
        'Audit and five fixes', '$321', 'Within nine days', route('storefront.inquiry', ['offer' => 'fix-audit']),
    ], false);
});

it('offers a comparison index and routes old library links to support', function () {
    $this->get('/offers')->assertOk()
        ->assertSee('Launch offers.')
        ->assertSee('$549')
        ->assertSee('$79')
        ->assertDontSee('data-offer-carousel', false);
    $this->get('/account')->assertRedirect('/contact?type=support');
    $this->get('/account/library')->assertRedirect('/contact?type=support');
    $this->get('/offers/fix-it-fast')->assertSee('Free 10-second workflow walkthrough on request');
    $this->get('/start?offer=discovery-call&sample=1')->assertSee('I would like a free 10-second sample.');
    $this->get('/offers/ai-video-trailers')->assertRedirect('/services/ai-promo-video');
    $this->get('/services/ai-powered-solutions')->assertRedirect('/services/ai-chat-agent');
});

it('prefills the offer, saves the booking and queues both emails', function () {
    Mail::fake();
    $chatAgent = Service::query()->where('slug', 'ai-chat-agent')->firstOrFail();
    $this->get('/start?service=ai-chat-agent')->assertOk()
        ->assertSee('value="' . $chatAgent->id . '" selected', false);
    $this->get('/start?offer=discovery-call')->assertOk()
        ->assertSee('<option value="discovery-call" selected>', false);
    $this->get('/start?offer%5B%5D=discovery-call')->assertOk()
        ->assertDontSee('<option value="discovery-call" selected>', false);

    $deadline = today()->addWeek()->toDateString();
    $this->post('/start', bookingInquiry([
        'offer' => 'discovery-call',
        'budget' => '250_499',
        'deadline' => $deadline,
        'reference_url' => 'https://example.com/brief',
    ]))->assertRedirect('/start')->assertSessionHas('status');

    $this->get('/start')->assertSee('Inquiry received');
    $lead = ProjectLead::sole();
    expect($lead->offer_slug)->toBe('discovery-call')
        ->and($lead->offer_name)->toBe('Discovery call')
        ->and($lead->budget)->toBe('250_499')
        ->and($lead->deadline)->toBe($deadline)
        ->and($lead->reference_url)->toBe('https://example.com/brief');

    Mail::assertQueued(ProjectLeadReceivedMail::class, fn ($mail) => $mail->hasTo('hello@vita-origin.local') && $mail->lead->is($lead));
    Mail::assertQueued(ProjectLeadAcknowledgementMail::class, fn ($mail) => $mail->hasTo($lead->email) && $mail->envelope()->replyTo[0]->address === 'hello@vita-origin.local');
    (new ProjectLeadAcknowledgementMail)->assertSeeInText('reply within 24 hours');
});

it('validates booking fields and retains the inquiry spam controls', function () {
    Mail::fake();
    $this->postJson('/start', bookingInquiry([
        'offer' => 'unknown',
        'deadline' => today()->subDay()->toDateString(),
        'reference_url' => 'ftp://example.com/brief',
    ]))->assertUnprocessable()->assertJsonValidationErrors(['offer', 'deadline', 'reference_url']);

    $this->postJson('/start', bookingInquiry(['website' => 'filled by a bot']))
        ->assertUnprocessable()->assertJsonValidationErrors('website');
    $this->post('/start', bookingInquiry(['form_token' => encrypt((string) time())]))
        ->assertRedirect('/start');

    expect(ProjectLead::count())->toBe(0);
    Mail::assertNothingQueued();
});

it('keeps the intake submission rate limit', function () {
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->postJson('/start')->assertUnprocessable();
    }

    $this->postJson('/start')->assertTooManyRequests();
});

function bookingInquiry(array $overrides = []): array
{
    return $overrides + [
        'name' => 'Sample Inquiry',
        'email' => 'inquiry@example.com',
        'description' => 'I need an inquiry form for a website launch.',
        'form_token' => encrypt((string) (time() - 10)),
    ];
}
