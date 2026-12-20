<?php

namespace App\Mail;

use App\Models\Customer;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CustomerLoginLinkMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public Customer $customer, public string $url, public int $minutes) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your ' . config('app.name') . ' sign-in link');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.customer-login-link');
    }
}
