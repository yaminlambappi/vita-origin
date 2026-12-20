<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ProjectLeadAcknowledgementMail extends Mailable implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address(config('storefront_launch.project_inquiries_to'))],
            subject: 'Vita-Origin received your project inquiry',
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.project-lead-acknowledgement');
    }
}
