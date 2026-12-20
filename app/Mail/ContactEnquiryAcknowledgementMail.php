<?php

namespace App\Mail;

use App\Models\ContactEnquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactEnquiryAcknowledgementMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public ContactEnquiry $enquiry) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address(config('storefront_launch.project_inquiries_to'))],
            subject: 'We received your message: ' . $this->enquiry->subject,
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.contact-enquiry-acknowledgement');
    }
}
