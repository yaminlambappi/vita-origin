<?php

use App\Mail\ContactEnquiryAcknowledgementMail;
use App\Mail\ContactEnquiryReceivedMail;
use App\Mail\NewsletterConfirmationMail;
use App\Models\ContactEnquiry;
use App\Models\Customer;
use App\Models\NewsletterSubscriber;
use App\Settings\IntegrationSettings;
use Illuminate\Support\Facades\Mail;

beforeEach(fn () => Mail::fake());

function contactPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Grace Hopper',
        'email' => 'Grace@Example.com',
        'type' => 'support',
        'subject' => 'Installation question',
        'order_reference' => 'LL-261111-ABCDEF',
        'message' => 'How do I configure the queue worker?',
        'website' => '',
        'form_token' => encrypt((string) (time() - 30)),
    ], $overrides);
}

beforeEach(function () {
    $this->seed();
});

it('renders the contact page', function () {
    $this->get('/contact')->assertOk()->assertSee('Send message');
});

it('stores enquiries, links customers and sends notifications', function () {
    $customer = Customer::factory()->create(['email' => 'grace@example.com']);

    $this->post('/contact', contactPayload())->assertRedirect('/contact')->assertSessionHas('status');

    $enquiry = ContactEnquiry::sole();
    expect($enquiry->email)->toBe('grace@example.com')
        ->and($enquiry->customer_id)->toBe($customer->id)
        ->and($enquiry->status)->toBe('new');

    Mail::assertQueued(ContactEnquiryReceivedMail::class);
    Mail::assertSent(ContactEnquiryAcknowledgementMail::class, fn ($mail) => $mail->hasTo('grace@example.com'));
});

it('validates contact submissions', function () {
    $this->post('/contact', contactPayload(['email' => 'nope', 'message' => 'short', 'type' => 'hacking']))
        ->assertSessionHasErrors(['email', 'message', 'type']);

    expect(ContactEnquiry::count())->toBe(0);
});

it('silently drops bot submissions', function () {
    $this->post('/contact', contactPayload(['website' => 'http://spam.test']))->assertSessionHasErrors('website');
    $this->post('/contact', contactPayload(['form_token' => encrypt((string) time())]))->assertRedirect('/contact');
    $this->post('/contact', contactPayload(['form_token' => 'tampered']))->assertRedirect('/contact');

    expect(ContactEnquiry::count())->toBe(0);
    Mail::assertNothingSent();
    Mail::assertNothingQueued();
});

it('flags link-heavy messages as spam without notifying anyone', function () {
    $this->post('/contact', contactPayload(['message' => 'Buy now http://a.test http://b.test http://c.test http://d.test']))->assertRedirect('/contact');

    expect(ContactEnquiry::sole()->status)->toBe('spam');
    Mail::assertNothingQueued();
});

it('rate limits the contact form', function () {
    foreach (range(1, 5) as $i) {
        $this->post('/contact', contactPayload(['subject' => "Question {$i}"]))->assertRedirect();
    }

    $this->post('/contact', contactPayload())->assertStatus(429);
});

it('runs the double opt-in newsletter flow', function () {
    $this->from('/')->post('/newsletter', ['email' => 'Reader@Example.com', 'source' => 'footer'])->assertRedirectContains('#newsletter')->assertSessionHas('newsletter_status');

    $subscriber = NewsletterSubscriber::sole();
    expect($subscriber->email)->toBe('reader@example.com')->and($subscriber->status)->toBe('pending');
    Mail::assertSent(NewsletterConfirmationMail::class, fn ($mail) => $mail->hasTo('reader@example.com'));

    $this->get(route('storefront.newsletter.confirm', $subscriber->token))->assertOk()->assertSee('You\'re subscribed');
    expect($subscriber->fresh()->status)->toBe('subscribed');

    // Re-subscribing a confirmed address changes nothing and reveals nothing.
    $this->from('/')->post('/newsletter', ['email' => 'reader@example.com'])->assertSessionHas('newsletter_status');
    expect(NewsletterSubscriber::count())->toBe(1);
    Mail::assertSentCount(1);

    $this->get(route('storefront.newsletter.unsubscribe', $subscriber->token))->assertOk()->assertSee('Unsubscribe');
    expect($subscriber->fresh()->status)->toBe('subscribed');
    $this->post(route('storefront.newsletter.unsubscribe.confirm', $subscriber->token))->assertOk();
    expect($subscriber->fresh()->status)->toBe('unsubscribed');
});

it('rejects unknown newsletter tokens and disabled sign-ups', function () {
    $this->get(route('storefront.newsletter.confirm', 'not-a-token'))->assertNotFound();

    $settings = app(IntegrationSettings::class);
    $settings->newsletter_enabled = false;
    $settings->save();

    $this->post('/newsletter', ['email' => 'reader@example.com'])->assertNotFound();
});
