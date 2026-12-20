<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminOrderNotificationMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public function __construct(public Order $order, public string $event, public ?string $previousStatus = null) {}

    public function envelope(): Envelope
    {
        $label = Order::STATUSES[$this->order->status] ?? $this->order->status;
        $subject = $this->event === 'new'
            ? "New order {$this->order->reference}: {$this->order->product_name} ({$this->order->formattedAmount()})"
            : "Order {$this->order->reference} is now {$label}";

        if ($this->order->needs_attention) {
            $subject = '[Action needed] ' . $subject;
        }
        if ($this->order->is_test) {
            $subject = '[Test] ' . $subject;
        }

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.admin-order-notification');
    }
}
