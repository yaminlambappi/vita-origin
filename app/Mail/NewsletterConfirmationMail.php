<?php

namespace App\Mail;

use App\Models\NewsletterSubscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewsletterConfirmationMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public NewsletterSubscriber $subscriber) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address(config('storefront_launch.project_inquiries_to'))],
            subject: 'Confirm your ' . config('app.name') . ' subscription',
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.newsletter-confirmation', with: [
            'confirmUrl' => route('storefront.newsletter.confirm', $this->subscriber->token),
        ]);
    }
}
