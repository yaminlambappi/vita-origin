<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PurchaseConfirmationMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public Order $order, public string $libraryUrl) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Your {$this->order->product_name} purchase — order {$this->order->reference}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.purchase-confirmation');
    }
}
