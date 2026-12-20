<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\NewsletterRequest;
use App\Mail\NewsletterConfirmationMail;
use App\Models\NewsletterSubscriber;
use App\Services\CustomerMailer;
use App\Settings\IntegrationSettings;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;

/**
 * Double opt-in newsletter sign-up. Every response looks the same so the form
 * cannot be used to discover who is subscribed.
 */
class NewsletterController extends Controller
{
    public function store(NewsletterRequest $request, CustomerMailer $mailer, IntegrationSettings $settings): RedirectResponse
    {
        abort_unless($settings->newsletter_enabled, 404);

        $data = $request->validated();

        $message = 'Almost done — check your inbox to confirm your subscription.';
        $email = strtolower(trim($data['email']));

        $subscriber = NewsletterSubscriber::firstOrNew(['email' => $email]);

        if ($subscriber->status !== NewsletterSubscriber::STATUS_SUBSCRIBED) {
            $subscriber->fill([
                'status' => NewsletterSubscriber::STATUS_PENDING,
                'token' => NewsletterSubscriber::newToken(),
                'source' => $subscriber->source ?? mb_substr((string) $request->input('source', 'website'), 0, 60),
                'ip_address' => $request->ip(),
                'unsubscribed_at' => null,
            ])->save();

            $mailer->send($email, new NewsletterConfirmationMail($subscriber), 'newsletter_confirmation', related: $subscriber);
        }

        return redirect()->to(url()->previous() . '#newsletter')->with('newsletter_status', $message);
    }

    public function confirm(string $token)
    {
        $subscriber = NewsletterSubscriber::where('token', $token)->firstOrFail();

        if ($subscriber->status !== NewsletterSubscriber::STATUS_SUBSCRIBED) {
            $subscriber->update(['status' => NewsletterSubscriber::STATUS_SUBSCRIBED, 'confirmed_at' => now(), 'unsubscribed_at' => null]);
        }

        return view('storefront.newsletter.result', [
            'heading' => 'You\'re subscribed',
            'body' => 'Thanks for confirming. Studio notes will only cover new work and meaningful updates.',
            'subscriber' => $subscriber,
            'seo' => Seo::make('Subscription confirmed')->noindex(),
        ]);
    }

    public function unsubscribe(string $token)
    {
        $subscriber = NewsletterSubscriber::where('token', $token)->firstOrFail();

        return view('storefront.newsletter.unsubscribe', [
            'subscriber' => $subscriber,
            'seo' => Seo::make('Unsubscribe')->noindex(),
        ]);
    }

    public function confirmUnsubscribe(string $token)
    {
        $subscriber = NewsletterSubscriber::where('token', $token)->firstOrFail();
        $subscriber->update(['status' => NewsletterSubscriber::STATUS_UNSUBSCRIBED, 'unsubscribed_at' => now()]);

        return view('storefront.newsletter.result', [
            'heading' => 'You\'ve been unsubscribed',
            'body' => 'You won\'t receive studio notes from us any more. Project and support emails are not affected.',
            'subscriber' => $subscriber,
            'seo' => Seo::make('Unsubscribed')->noindex(),
        ]);
    }
}
