<?php

namespace App\Mail;

use App\Models\ContactEnquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Notifies the team of a new contact enquiry. Reply-To is the customer.
 */
class ContactEnquiryReceivedMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public function __construct(public ContactEnquiry $enquiry) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->enquiry->email, $this->enquiry->name)],
            subject: '[' . (ContactEnquiry::TYPES[$this->enquiry->type] ?? 'Enquiry') . '] ' . $this->enquiry->subject,
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.contact-enquiry-received');
    }
}
