<?php

namespace App\Mail;

use App\Models\Product;
use App\Models\ProductVersion;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ProductUpdateMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public Product $product, public ProductVersion $version, public string $libraryUrl) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->product->name} {$this->version->version} is available");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.product-update');
    }
}
